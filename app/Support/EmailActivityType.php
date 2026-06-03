<?php

namespace App\Support;

/**
 * Canonical {@see email_activity_logs.email_type} values for reporting and filters.
 */
final class EmailActivityType
{
    public const VISIT_INVITATION = 'visit_invitation';

    public const OTHER = 'other';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VISIT_INVITATION,
            self::OTHER,
        ];
    }

    public static function label(?string $type): string
    {
        if ($type === null || $type === '') {
            return 'Other';
        }

        return match ($type) {
            self::VISIT_INVITATION => 'Visit invitation',
            self::OTHER => 'Other',
            default => $type,
        };
    }
}
