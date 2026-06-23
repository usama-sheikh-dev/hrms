<?php

declare(strict_types=1);

namespace App\Support;

/**
 * NAVTTC regional / sub office organogram (April 2024 PDF).
 * HQ hierarchy remains in {@see NavttcHqHierarchy} — do not duplicate those wing IDs.
 */
final class NavttcRegionalHierarchy
{
    /**
     * @return list<array{parentExternalId: string, officeScope: string, wings: list<array<string, mixed>>}>
     */
    public static function branches(): array
    {
        return require database_path('seeders/data/navttc_regional_hierarchy.php');
    }

    /**
     * @param  list<array{name: string, ddBranches: list<array{dd: string, ad?: string|null}>}>  $sections
     * @return array<string, mixed>
     */
    public static function wingWithSections(
        string $externalId,
        string $code,
        string $name,
        string $officeScope,
        array $sections,
    ): array {
        $wing = [
            'id' => $externalId,
            'code' => $code,
            'name' => $name,
            'level' => HrmsOrganogram::LEVEL_WING,
            'officeScope' => $officeScope,
            'children' => [],
        ];

        foreach ($sections as $i => $sectionDef) {
            $sectionId = $externalId.'-sec-'.($i + 1);
            $section = [
                'id' => $sectionId,
                'code' => self::orgCode('SEC', $sectionId),
                'name' => $sectionDef['name'],
                'level' => HrmsOrganogram::LEVEL_SECTION,
                'officeScope' => $officeScope,
                'children' => [],
            ];

            foreach ($sectionDef['ddBranches'] as $j => $branch) {
                $ddId = $sectionId.'-dd-'.($j + 1);
                $ddChild = [
                    'id' => $ddId,
                    'code' => self::orgCode('SS1', $ddId),
                    'name' => $branch['dd'],
                    'level' => HrmsOrganogram::LEVEL_SUB_SECTION_1,
                    'officeScope' => $officeScope,
                    'children' => [],
                ];

                if (filled($branch['ad'] ?? null)) {
                    $ddChild['children'][] = [
                        'id' => $ddId.'-ad',
                        'code' => self::orgCode('SS2', $ddId.'-ad'),
                        'name' => (string) $branch['ad'],
                        'level' => HrmsOrganogram::LEVEL_SUB_SECTION_2,
                        'officeScope' => $officeScope,
                    ];
                }

                $section['children'][] = $ddChild;
            }

            $wing['children'][] = $section;
        }

        return $wing;
    }

    /**
     * @param  list<array{dd: string, ad?: string|null}>  $ddBranches
     * @return array<string, mixed>
     */
    public static function wingNode(
        string $externalId,
        string $code,
        string $name,
        string $officeScope,
        string $sectionName,
        array $ddBranches,
    ): array {
        $sectionId = $externalId.'-sec';
        $section = [
            'id' => $sectionId,
            'code' => $code.'-SEC',
            'name' => $sectionName,
            'level' => HrmsOrganogram::LEVEL_SECTION,
            'officeScope' => $officeScope,
            'children' => [],
        ];

        foreach ($ddBranches as $i => $branch) {
            $ddId = $sectionId.'-dd-'.($i + 1);
            $ddChild = [
                'id' => $ddId,
                'code' => self::orgCode('SS1', $ddId),
                'name' => $branch['dd'],
                'level' => HrmsOrganogram::LEVEL_SUB_SECTION_1,
                'officeScope' => $officeScope,
                'children' => [],
            ];

            if (filled($branch['ad'] ?? null)) {
                $ddChild['children'][] = [
                    'id' => $ddId.'-ad',
                    'code' => self::orgCode('SS2', $ddId.'-ad'),
                    'name' => (string) $branch['ad'],
                    'level' => HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    'officeScope' => $officeScope,
                ];
            }

            $section['children'][] = $ddChild;
        }

        return [
            'id' => $externalId,
            'code' => $code,
            'name' => $name,
            'level' => HrmsOrganogram::LEVEL_WING,
            'officeScope' => $officeScope,
            'children' => [$section],
        ];
    }

    private static function orgCode(string $prefix, string $uniquePath): string
    {
        $hash = strtoupper(substr(md5($uniquePath), 0, 8));

        return substr($prefix.'-'.$hash, 0, 40);
    }
}
