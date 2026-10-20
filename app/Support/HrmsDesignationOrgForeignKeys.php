<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Legacy helper: designation org FK repair.
 *
 * Organogram columns were removed from hrms_designations; this class is kept
 * so older seeders that call it remain safe no-ops.
 */
final class HrmsDesignationOrgForeignKeys
{
    /** @var array<string, string> */
    public const COLUMN_TABLES = [];

    /**
     * @return bool true when a repair was applied
     */
    public static function ensureTierForeignKeys(): bool
    {
        return false;
    }

    public static function alreadyPointsToTierTables(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public static function currentReferences(): array
    {
        return [];
    }
}
