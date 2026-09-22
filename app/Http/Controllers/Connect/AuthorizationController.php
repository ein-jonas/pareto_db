<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Http\Requests\Connect\ApproveConnectRequest;
use App\Http\Requests\Connect\StartConnectRequest;
use App\Models\App;
use App\Models\AppGrant;
use App\Models\ConnectRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthorizationController extends Controller
{
    /** @var list<string> */
    private const VALID_SCOPES = ['db:read', 'db:write', 'files:read', 'files:write'];

    public function start(StartConnectRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $appOrigin = $this->origin($validated['app_url']);
        $callbackOrigin = $this->origin($validated['callback_url']);
        if ($appOrigin !== $callbackOrigin || parse_url($validated['callback_url'], PHP_URL_FRAGMENT)) {
            throw ValidationException::withMessages([
                'callback_url' => 'Die Callback-Adresse muss denselben Ursprung wie die App verwenden und darf kein Fragment enthalten.',
            ]);
        }

        $connectRequest = ConnectRequest::query()->create([
            'app_name' => $validated['app_name'],
            'app_url' => $validated['app_url'],
            'callback_url' => $validated['callback_url'],
            'state' => $validated['state'],
            'code_challenge' => $validated['code_challenge'],
            'requested_scopes' => $this->scopes($validated['scopes'] ?? 'db:read,db:write'),
            'expires_at' => now()->addMinutes(10),
        ]);

        return redirect()->route('connect.show', $connectRequest);
    }

    public function show(string $requestId): View
    {
        return view('connect.authorize', [
            'connectRequest' => $this->activeRequest($requestId),
        ]);
    }

    public function approve(ApproveConnectRequest $request, string $requestId): RedirectResponse
    {
        $connectRequest = $this->activeRequest($requestId);
        $validated = $request->validated();
        if ($validated['decision'] !== 'approve') {
            $connectRequest->update(['consumed_at' => now()]);

            return $this->callback($connectRequest, [
                'error' => 'access_denied',
                'state' => $connectRequest->state,
            ]);
        }

        $approvedScopes = array_values(array_unique($validated['scopes'] ?? []));
        if (array_diff($approvedScopes, $connectRequest->requested_scopes) !== []) {
            throw ValidationException::withMessages(['scopes' => 'Es wurden nicht angefragte Rechte ausgewählt.']);
        }

        $owner = $request->user();
        abort_unless($owner instanceof User, 401);
        [$rawCode, $grant] = DB::transaction(function () use (
            $approvedScopes,
            $connectRequest,
            $owner,
            $validated,
        ): array {
            $connectRequest = ConnectRequest::query()
                ->whereKey($connectRequest->id)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->firstOrFail();
            $app = $this->findOrCreateApp($owner, $connectRequest);
            $grant = AppGrant::query()
                ->whereBelongsTo($owner, 'owner')
                ->whereBelongsTo($app)
                ->first();
            if ($grant === null) {
                $grant = new AppGrant;
                $grant->owner()->associate($owner);
                $grant->app()->associate($app);
            }

            if ($grant->exists) {
                $grant->credentials()->whereNull('revoked_at')->update(['revoked_at' => now()]);
                $grant->authorizationCodes()->delete();
            }

            $grant->fill([
                'app_name' => $connectRequest->app_name,
                'app_url' => $connectRequest->app_url,
                'callback_url' => $connectRequest->callback_url,
                'access_mode' => $validated['access_mode'],
                'scopes' => $approvedScopes,
                'max_storage_bytes' => isset($validated['max_storage_mb'])
                    ? (int) round((float) $validated['max_storage_mb'] * 1024 * 1024)
                    : null,
                'revoked_at' => null,
            ]);
            $grant->save();
            $grant->origins()->updateOrCreate(
                ['origin' => $this->origin($connectRequest->app_url)],
                ['scopes' => $approvedScopes],
            );

            $rawCode = $this->secret('dhc');
            $grant->authorizationCodes()->create([
                'code_hash' => hash('sha256', $rawCode),
                'code_challenge' => $connectRequest->code_challenge,
                'callback_url' => $connectRequest->callback_url,
                'expires_at' => now()->addMinutes(2),
            ]);
            $connectRequest->update(['consumed_at' => now()]);

            return [$rawCode, $grant];
        });

        return $this->callback($connectRequest, [
            'code' => $rawCode,
            'state' => $connectRequest->state,
            'grant_id' => $grant->id,
        ]);
    }

    private function activeRequest(string $requestId): ConnectRequest
    {
        return ConnectRequest::query()
            ->whereKey($requestId)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->firstOrFail();
    }

    private function findOrCreateApp(User $owner, ConnectRequest $connectRequest): App
    {
        $app = $owner->apps()->where('source_url', $connectRequest->app_url)->first();
        if ($app instanceof App) {
            return $app;
        }

        $host = (string) parse_url($connectRequest->app_url, PHP_URL_HOST);
        $base = Str::limit(Str::slug($host) ?: 'app', 90, '');
        $suffix = 1;
        do {
            $slug = $base.'-'.$suffix++;
        } while ($owner->apps()->where('slug', $slug)->exists());

        return $owner->apps()->create([
            'slug' => $slug,
            'name' => $connectRequest->app_name,
            'source_url' => $connectRequest->app_url,
        ]);
    }

    private function origin(string $url): string
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $port = parse_url($url, PHP_URL_PORT);
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw ValidationException::withMessages(['app_url' => 'Es ist eine absolute HTTP(S)-Adresse erforderlich.']);
        }
        if (parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
            throw ValidationException::withMessages(['app_url' => 'Adressen mit eingebetteten Zugangsdaten sind nicht erlaubt.']);
        }
        if ($scheme === 'http' && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
            throw ValidationException::withMessages(['app_url' => 'Außerhalb der lokalen Entwicklung ist HTTPS erforderlich.']);
        }
        if (($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)) {
            $port = null;
        }

        return $scheme.'://'.$host.($port === null ? '' : ':'.$port);
    }

    /** @return list<string> */
    private function scopes(string $scopes): array
    {
        $result = array_values(array_unique(array_filter(array_map('trim', explode(',', $scopes)))));
        sort($result);
        if (array_diff($result, self::VALID_SCOPES) !== []) {
            throw ValidationException::withMessages(['scopes' => 'Die Anfrage enthält unbekannte Rechte.']);
        }

        return $result;
    }

    /** @param array<string, string> $parameters */
    private function callback(ConnectRequest $connectRequest, array $parameters): RedirectResponse
    {
        $separator = str_contains($connectRequest->callback_url, '?') ? '&' : '?';

        return redirect()->away($connectRequest->callback_url.$separator.http_build_query($parameters));
    }

    private function secret(string $prefix): string
    {
        return $prefix.'_'.Str::random(43);
    }
}
