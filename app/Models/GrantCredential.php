<?php

namespace App\Models;

use App\CredentialType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['credential_type', 'token_hash', 'expires_at', 'revoked_at', 'last_used_at'])]
#[Hidden(['token_hash'])]
class GrantCredential extends Model
{
    use HasUuids;

    /** @return BelongsTo<AppGrant, $this> */
    public function grant(): BelongsTo
    {
        return $this->belongsTo(AppGrant::class, 'grant_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'credential_type' => CredentialType::class,
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }
}
