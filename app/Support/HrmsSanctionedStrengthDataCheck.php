<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\Hrms\HrmsSanctionedStrengthService;

/**
 * Sanctioned strength snapshot (Master Data workbook + live hrms_posts aggregates).
 */
final class HrmsSanctionedStrengthDataCheck
{
    /**
     * @return array<string, mixed>
     */
    public static function dataset(): array
    {
        return HrmsSanctionedStrengthService::dataset();
    }

    /**
     * @return array<string, mixed>
     */
    public static function staticDataset(): array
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
        return self::staticDataset()['rows'] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function naibQasidRows(): array
    {
        return self::staticDataset()['naibQasidByOffice'] ?? [];
    }

    /**
     * @return list<string>
     */
    public static function footnotes(): array
    {
        return self::staticDataset()['footnotes'] ?? [];
    }
}
