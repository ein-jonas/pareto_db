<?php

namespace App\Http\Middleware;

use App\AccessMode;
use App\Models\AppGrant;
use App\Models\GrantCredential;
use App\Models\Record;
use App\Models\StoredFile;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDatahortApi
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $hasGrantCredential = $request->bearerToken() !== null
            || $request->hasHeader('X-Datahort-Grant');
        if (! $hasGrantCredential) {
            $sessionUser = Auth::user();
            if ($sessionUser instanceof User) {
                $request->setUserResolver(fn (): User => $sessionUser);
                $request->attributes->set('datahort_auth_source', 'session');

                return $next($request);
            }
        }

        $grant = $this->grantFromRequest($request);
        if ($grant === null || $grant->revoked_at !== null) {
            return response()->json(['detail' => 'Authentication required'], 401);
        }

        $scopes = $grant->scopes;
        $origin = $request->header('Origin');
        if (is_string($origin) && $origin !== '') {
            $originRule = $grant->origins()->where('origin', $origin)->first();
            if ($originRule === null) {
                return response()->json(['detail' => 'Origin is not allowed for this grant'], 403);
            }
            $scopes = $originRule->scopes;
        }

        if (! in_array($this->requiredScope($request), $scopes, true)) {
            return response()->json(['detail' => 'Missing required scope'], 403);
        }
        if (! $this->resourceBelongsToGrant($request, $grant)) {
            abort(404);
        }

        $owner = $grant->owner;
        if (! $owner instanceof User || ! $owner->is_active) {
            return response()->json(['detail' => 'Authentication required'], 401);
        }

        $request->setUserResolver(fn (): User => $owner);
        $request->attributes->set('datahort_auth_source', 'grant');
        $request->attributes->set('datahort_grant', $grant);

        return $next($request);
    }

    private function grantFromRequest(Request $request): ?AppGrant
    {
        $token = $request->bearerToken();
        if (is_string($token) && $token !== '') {
            $credential = GrantCredential::query()
                ->with(['grant.owner', 'grant.origins'])
                ->where('token_hash', hash('sha256', $token))
                ->whereNull('revoked_at')
                ->where(function ($query): void {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->first();

            return $credential?->grant;
        }

        $publicGrantId = $request->header('X-Datahort-Grant');
        if (! is_string($publicGrantId) || $publicGrantId === '') {
            return null;
        }

        return AppGrant::query()
            ->with(['owner', 'origins'])
            ->whereKey($publicGrantId)
            ->where('access_mode', AccessMode::Public->value)
            ->whereNull('revoked_at')
            ->first();
    }

    private function requiredScope(Request $request): string
    {
        $routeName = (string) $request->route()?->getName();
        $isFileRoute = str_starts_with($routeName, 'api.v1.files.');
        $isRead = in_array($request->method(), ['GET', 'HEAD'], true);

        return ($isFileRoute ? 'files:' : 'db:').($isRead ? 'read' : 'write');
    }

    private function resourceBelongsToGrant(Request $request, AppGrant $grant): bool
    {
        $appId = $request->route('appId');
        if (is_string($appId) && $appId !== $grant->app_id) {
            return false;
        }

        $recordId = $request->route('recordId');
        if (is_string($recordId)) {
            return Record::query()
                ->whereKey($recordId)
                ->whereHas('collection', fn ($query) => $query->where('app_id', $grant->app_id))
                ->exists();
        }

        $fileId = $request->route('fileId');
        if (is_string($fileId)) {
            return StoredFile::query()
                ->whereKey($fileId)
                ->where('app_id', $grant->app_id)
                ->exists();
        }

        return true;
    }
}
