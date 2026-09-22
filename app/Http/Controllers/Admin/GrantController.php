<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGrantRequest;
use App\Models\App;
use App\Models\AppGrant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GrantController extends Controller
{
    public function update(UpdateGrantRequest $request, string $appId, string $grantId): RedirectResponse
    {
        [, $grant] = $this->ownedGrant($request, $appId, $grantId);
        abort_if($grant->revoked_at !== null, 404);

        $validated = $request->validated();
        $scopes = array_values(array_unique($validated['scopes']));
        sort($scopes);

        DB::transaction(function () use ($grant, $request, $scopes, $validated): void {
            $grant->update([
                'scopes' => $scopes,
                'max_storage_bytes' => isset($validated['max_storage_mb'])
                    ? (int) round((float) $validated['max_storage_mb'] * 1024 * 1024)
                    : null,
            ]);
            $grant->origins()->delete();
            $grant->origins()->create([
                'origin' => $request->normalizedOrigin(),
                'scopes' => $scopes,
            ]);
        });

        return back()->with('status', 'Verbindungseinstellungen wurden gespeichert.');
    }

    public function destroy(Request $request, string $appId, string $grantId): RedirectResponse
    {
        [, $grant] = $this->ownedGrant($request, $appId, $grantId);

        DB::transaction(function () use ($grant): void {
            $revokedAt = now();
            $grant->update(['revoked_at' => $revokedAt]);
            $grant->credentials()->whereNull('revoked_at')->update(['revoked_at' => $revokedAt]);
            $grant->authorizationCodes()->delete();
        });

        return back()->with('status', 'Verbindung wurde widerrufen. Die App muss erneut verbunden werden.');
    }

    /** @return array{App, AppGrant} */
    private function ownedGrant(Request $request, string $appId, string $grantId): array
    {
        $owner = $request->user();
        abort_unless($owner instanceof User, 401);
        $app = $owner->apps()->findOrFail($appId);
        $grant = $app->grants()->findOrFail($grantId);

        return [$app, $grant];
    }
}
