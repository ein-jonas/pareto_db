<?php

namespace App\Models;

use App\AccessMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['app_name', 'app_url', 'callback_url', 'access_mode', 'scopes', 'max_storage_bytes', 'revoked_at'])]
class AppGrant extends Model
{
    use HasUuids;

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsTo<App, $this> */
    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    /** @return HasMany<GrantOrigin, $this> */
    public function origins(): HasMany
    {
        return $this->hasMany(GrantOrigin::class, 'grant_id');
    }

    /** @return HasMany<GrantCredential, $this> */
    public function credentials(): HasMany
    {
        return $this->hasMany(GrantCredential::class, 'grant_id');
    }

    /** @return HasMany<AuthorizationCode, $this> */
    public function authorizationCodes(): HasMany
    {
        return $this->hasMany(AuthorizationCode::class, 'grant_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'access_mode' => AccessMode::class,
            'scopes' => 'array',
            'max_storage_bytes' => 'integer',
            'revoked_at' => 'datetime',
        ];
    }
}
