<?php

namespace App\Enums;

/**
 * SSO hand-off intent stored on tbl_nvqf_sso_tokens.sso_intent.
 */
enum NvqfSsoIntent: string
{
    case AdminPortal = 'admin_portal';
    case RoleBased = 'role_based';

    public static function tryFromRequest(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::tryFrom($value);
    }
}
