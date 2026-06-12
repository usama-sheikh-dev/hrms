<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Static "data check" sanctioned strength snapshot (Master Data workbook).
 */
final class HrmsSanctionedStrengthDataCheck
{
    /**
     * @return array<string, mixed>
     */
    public static function dataset(): array
    {
        /** @var array<string, mixed> $data */
        $data = require database_path('seeders/data/navttc_sanctioned_strength_data_check.php');

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function tableRows(): array
    {
        return self::dataset()['rows'] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function naibQasidRows(): array
    {
        return self::dataset()['naibQasidByOffice'] ?? [];
    }

    /**
     * @return list<string>
     */
    public static function footnotes(): array
    {
        return self::dataset()['footnotes'] ?? [];
    }
}
