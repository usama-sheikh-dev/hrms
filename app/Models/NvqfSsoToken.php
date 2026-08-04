<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Shared-table SSO hand-off (same schema as registry_sys `tbl_nvqf_sso_tokens`).
 *
 * @property string $token_hash
 * @property int $login_id
 * @property string $target_slug
 * @property \Illuminate\Support\Carbon $expires_at
 * @property \Illuminate\Support\Carbon|null $consumed_at
 */
class NvqfSsoToken extends Model
{
    protected $table = 'tbl_nvqf_sso_tokens';

    protected $fillable = [
        'token_hash',
        'login_id',
        'target_slug',
        'sso_intent',
        'source_system_id',
        'issued_by_login_id',
        'expires_at',
        'consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'source_system_id' => 'integer',
            'issued_by_login_id' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
