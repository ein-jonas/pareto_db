<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['code_hash', 'code_challenge', 'callback_url', 'expires_at', 'consumed_at'])]
#[Hidden(['code_hash'])]
class AuthorizationCode extends Model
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
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
