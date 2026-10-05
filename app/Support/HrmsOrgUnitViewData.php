<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgUnit;

final class HrmsOrgUnitViewData
{
    /**
     * Named placement fields for org-unit view header / details (create-form context).
     *
     * @return list<array{label: string, value: string}>
     */
    public static function placementFields(HrmsOrgUnit $unit): array
    {
        $ancestorsByLevel = [];
        $cursor = $unit->relationLoaded('parent')
            ? $unit->parent
            : $unit->parent()->with(['parent.parent.parent'])->first();

        while ($cursor instanceof HrmsOrgUnit) {
            $ancestorsByLevel[$cursor->level] = $cursor;
            $cursor = $cursor->relationLoaded('parent')
                ? $cursor->parent
                : $cursor->parent()->first();
        }

        $placementFields = [];

        if ($unit->level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $head = $ancestorsByLevel[HrmsOrganogram::LEVEL_HEAD] ?? HrmsOrganogram::headUnit();
            if ($head) {
                $placementFields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD],
                    'value' => (string) $head->name,
                ];
            }
        } elseif ($unit->level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $regional = $ancestorsByLevel[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? null;
            if ($regional) {
                $placementFields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
                    'value' => (string) $regional->name,
                ];
            }
        } elseif ($unit->level === HrmsOrganogram::LEVEL_WING) {
            $branch = $ancestorsByLevel[HrmsOrganogram::LEVEL_SUB_OFFICE]
                ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]
                ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_HEAD]
                ?? null;

            $placementFields = array_merge($placementFields, self::fieldsFromBranch($branch));

            if ($placementFields === [] && in_array((string) $unit->officeScope, [
                HrmsOfficeScope::HEAD_OFFICE,
                HrmsOfficeScope::ADMIN_POOL,
            ], true)) {
                $headName = HrmsOrganogram::headUnitName();
                if (filled($headName)) {
                    $placementFields[] = [
                        'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD],
                        'value' => $headName,
                    ];
                }
            }
        } elseif (in_array($unit->level, [
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true)) {
            $wing = $ancestorsByLevel[HrmsOrganogram::LEVEL_WING] ?? null;

            $wingBranch = null;
            if ($wing) {
                $wingBranch = $wing->parent;
                if (! $wingBranch) {
                    $wingBranch = $ancestorsByLevel[HrmsOrganogram::LEVEL_SUB_OFFICE]
                        ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]
                        ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_HEAD]
                        ?? null;
                }
            } else {
                $wingBranch = $ancestorsByLevel[HrmsOrganogram::LEVEL_SUB_OFFICE]
                    ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]
                    ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_HEAD]
                    ?? null;
            }

            $placementFields = array_merge($placementFields, self::fieldsFromBranch($wingBranch));

            if ($placementFields === [] && in_array((string) ($unit->officeScope ?: $wing?->officeScope), [
                HrmsOfficeScope::HEAD_OFFICE,
                HrmsOfficeScope::ADMIN_POOL,
            ], true)) {
                $headName = HrmsOrganogram::headUnitName();
                if (filled($headName)) {
                    $placementFields[] = [
                        'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD],
                        'value' => $headName,
                    ];
                }
            }

            if ($wing) {
                $placementFields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING],
                    'value' => (string) $wing->name,
                ];
            }

            if (in_array($unit->level, [
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
            ], true)) {
                $director = $ancestorsByLevel[HrmsOrganogram::LEVEL_SECTION] ?? null;
                if ($director) {
                    $placementFields[] = [
                        'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION],
                        'value' => (string) $director->name,
                    ];
                }
            }

            if ($unit->level === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
                $deputy = $ancestorsByLevel[HrmsOrganogram::LEVEL_SUB_SECTION_1] ?? null;
                if ($deputy) {
                    $placementFields[] = [
                        'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1],
                        'value' => (string) $deputy->name,
                    ];
                }
            }
        }

        return array_values(array_filter(
            $placementFields,
            static fn (array $row): bool => filled($row['value'] ?? null)
        ));
    }

    /**
     * @return array{designation: ?string, department: ?string}
     */
    public static function designationAndDepartment(HrmsOrgUnit $unit): array
    {
        $department = filled($unit->name) ? (string) $unit->name : null;
        $designation = null;

        $tierLevels = [
            HrmsOrganogram::LEVEL_HEAD,
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ];

        if (! in_array((string) $unit->level, $tierLevels, true)) {
            return [
                'designation' => null,
                'department' => $department,
            ];
        }

        $tierLabel = HrmsOrganogramTierBridge::orgUnitSelectOptionsWithDesignationDepartment(
            collect([$unit]),
            (string) $unit->level,
        )->get($unit->id);

        if (filled($tierLabel) && $tierLabel !== '—') {
            if (preg_match('/^(.*?)\s*\((.*)\)\s*$/', (string) $tierLabel, $m)) {
                $designation = trim($m[1]) ?: null;
                $department = trim($m[2]) ?: $department;
            } else {
                $designation = (string) $tierLabel;
            }
        }

        return [
            'designation' => $designation,
            'department' => $department,
        ];
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private static function fieldsFromBranch(?HrmsOrgUnit $branch): array
    {
        if (! $branch) {
            return [];
        }

        if ($branch->level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $fields = [];
            $regional = $branch->parent;
            if ($regional && $regional->level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
                $fields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
                    'value' => (string) $regional->name,
                ];
            }
            $fields[] = [
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE],
                'value' => (string) $branch->name,
            ];

            return $fields;
        }

        if ($branch->level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            return [[
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
                'value' => (string) $branch->name,
            ]];
        }

        if ($branch->level === HrmsOrganogram::LEVEL_HEAD) {
            return [[
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD],
                'value' => (string) $branch->name,
            ]];
        }

        return [];
    }
}
