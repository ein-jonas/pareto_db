<?php

namespace App\Http\Controllers\Api\V1;

use App\AccessMode;
use App\CredentialType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ExchangeConnectTokenRequest;
use App\Models\AuthorizationCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConnectTokenController extends Controller
{
    public function __invoke(ExchangeConnectTokenRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = DB::transaction(function () use ($validated): ?array {
            $authorizationCode = AuthorizationCode::query()
                ->where('code_hash', hash('sha256', $validated['code']))
                ->lockForUpdate()
                ->first();
            $challenge = rtrim(strtr(base64_encode(hash('sha256', $validated['code_verifier'], true)), '+/', '-_'), '=');

            if ($authorizationCode === null
                || $authorizationCode->consumed_at !== null
                || $authorizationCode->expires_at->isPast()
                || ! hash_equals($authorizationCode->callback_url, $validated['callback_url'])
                || ! hash_equals($authorizationCode->code_challenge, $challenge)) {
                return null;
            }

            $grant = $authorizationCode->grant()->whereNull('revoked_at')->first();
            if ($grant === null) {
                return null;
            }

            $credential = null;
            $tokenType = null;
            if ($grant->access_mode !== AccessMode::Public) {
                $credentialType = $grant->access_mode === AccessMode::AppToken
                    ? CredentialType::AppToken
                    : CredentialType::ApiKey;
                $credential = ($credentialType === CredentialType::AppToken ? 'dhat_' : 'dhak_').Str::random(43);
                $grant->credentials()->create([
                    'credential_type' => $credentialType,
                    'token_hash' => hash('sha256', $credential),
                ]);
                $tokenType = 'Bearer';
            }

            $authorizationCode->update(['consumed_at' => now()]);

            return [
                'access_mode' => $grant->access_mode->value,
                'credential' => $credential,
                'token_type' => $tokenType,
                'app_id' => $grant->app_id,
                'grant_id' => $grant->id,
                'scopes' => $grant->scopes,
            ];
        });

        if ($result === null) {
            return response()->json(['detail' => 'Invalid authorization code'], 400);
        }

        return response()->json($result);
    }
}
