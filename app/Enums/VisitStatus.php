<?php

namespace App\Enums;

/**
 * Institute visit lifecycle status.
 * Value = stored in DB (reg_institute_visits.status). Use ->value for queries/updates.
 * Use ->label() for UI display only.
 */
enum VisitStatus: string
{
    case PENDING = 'pending';
    case PENDING_INVITATION = 'pending_invitation';
    case IN_PROGRESS = 'in_progress';
    case VISITED = 'visited';
    case RECOMMENDED = 'recommended';
    case NOT_RECOMMENDED = 'not_recommended';
    case PRINTED = 'printed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::PENDING_INVITATION => 'Pending Invitation',
            self::IN_PROGRESS => 'In Progress',
            self::VISITED => 'Visited',
            self::RECOMMENDED => 'Recommended',
            self::NOT_RECOMMENDED => 'Not Recommended',
            self::PRINTED => 'Printed',
        };
    }

    /** For validation rules: allowed values as string. */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
