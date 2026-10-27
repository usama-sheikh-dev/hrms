<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsSanctionedStrength;
use Illuminate\Support\Collection;

/**
 * Builds the Sanctioned Strength seat-distribution matrix
 * (Post �— BPS �— HQs / RO groups / Total), matching the NAVTTC sheet layout.
 */
final class HrmsSanctionedStrengthAllocationMatrix
{
    /**
     * @param  Collection<int, HrmsSanctionedStrength>|iterable<HrmsSanctionedStrength>  $strengths
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}|null  $officeFilters
     * @return array{
     *     groups: list<array{key: string, label: string, colspan: int, rowspan: int, children: list<array{key: string, label: string}>}>,
     *     leaves: list<array{key: string, label: string}>,
     *     rows: list<array{postName: string, bps: string, cells: array<string, int|null>, total: int, strengthId: int}>,
     *     columnTotals: array<string, int>,
     *     grandTotal: int
     * }
     */
    public static function build(iterable $strengths, ?array $officeFilters = null): array
    {
        $officeFilters = self::normalizeOfficeFilters($officeFilters);
        $groups = self::columnGroups($officeFilters);
        $leaves = [];
        foreach ($groups as $group) {
            if (($group['key'] ?? '') === 'total') {
                continue;
            }
            if ($group['children'] === []) {
                $leaves[] = [
                    'key' => $group['key'],
                    'label' => $group['label'],
                ];
            } else {
                foreach ($group['children'] as $child) {
                    $leaves[] = $child;
                }
            }
        }

        $rows = [];
        $columnTotals = [];
        foreach ($leaves as $leaf) {
            $columnTotals[$leaf['key']] = 0;
        }
        $grandTotal = 0;
        $officeFilterActive = self::officeFiltersActive($officeFilters);

        foreach ($strengths as $strength) {
            if (! $strength instanceof HrmsSanctionedStrength) {
                continue;
            }

            $cells = [];
            foreach ($leaves as $leaf) {
                $cells[$leaf['key']] = null;
            }

            $strength->loadMissing([
                'designation:id,name,payScaleId',
                'designation.payScale:id,name',
                'allocations',
            ]);

            foreach ($strength->allocations as $allocation) {
                $key = self::allocationColumnKey(
                    (string) ($allocation->officeScope ?? ''),
                    $allocation->orgRegionalOfficeId !== null ? (int) $allocation->orgRegionalOfficeId : null,
                    $allocation->orgSubOfficeId !== null ? (int) $allocation->orgSubOfficeId : null,
                );

                if ($key === null || ! array_key_exists($key, $cells)) {
                    continue;
                }

                $seats = max(0, (int) $allocation->seats);
                $cells[$key] = ($cells[$key] ?? 0) + $seats;
            }

            $rowTotal = 0;
            foreach ($cells as $key => $value) {
                if ($value !== null) {
                    $rowTotal += (int) $value;
                    $columnTotals[$key] = ($columnTotals[$key] ?? 0) + (int) $value;
                }
            }

            // When office filters are on, hide posts with no seats in the visible columns.
            if ($officeFilterActive && $rowTotal <= 0) {
                continue;
            }

            $grandTotal += $rowTotal;

            $bps = trim((string) ($strength->designation?->payScaleLabel() ?? ''));
            $rows[] = [
                'strengthId' => (int) $strength->id,
                'postName' => (string) ($strength->designation?->name ?? '—'),
                'bps' => $bps !== '' ? $bps : '—',
                'cells' => $cells,
                'total' => $rowTotal,
            ];
        }

        return [
            'groups' => $groups,
            'leaves' => $leaves,
            'rows' => $rows,
            'columnTotals' => $columnTotals,
            'grandTotal' => $grandTotal,
        ];
    }

    /**
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}|null  $officeFilters
     * @return list<array{key: string, label: string, colspan: int, rowspan: int, children: list<array{key: string, label: string}>}>
     */
    public static function columnGroups(?array $officeFilters = null): array
    {
        $officeFilters = self::normalizeOfficeFilters($officeFilters);
        $officeType = (string) ($officeFilters['officeType'] ?? '');
        $roId = $officeFilters['orgRegionalOfficeId'];
        $soId = $officeFilters['orgSubOfficeId'];

        $groups = [];

        $includeHq = $officeType === '' || $officeType === HrmsOfficeScope::HEAD_OFFICE;
        if ($officeType === HrmsOfficeScope::REGIONAL_OFFICE || $officeType === HrmsOfficeScope::SUB_OFFICE) {
            $includeHq = false;
        }

        if ($includeHq) {
            $groups[] = [
                'key' => 'hq',
                'label' => __('HQs'),
                'colspan' => 1,
                'rowspan' => 2,
                'children' => [],
            ];
        }

        // Head Office only: HQ + Total.
        if ($officeType === HrmsOfficeScope::HEAD_OFFICE) {
            $groups[] = [
                'key' => 'total',
                'label' => __('Total'),
                'colspan' => 1,
                'rowspan' => 2,
                'children' => [],
            ];

            return $groups;
        }

        $regionals = HrmsOrgRegionalOffice::query()
            ->active()
            ->with(['subOffices' => fn ($q) => $q->active()->orderBy('sortOrder')->orderBy('name')])
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get();

        if ($roId !== null) {
            $regionals = $regionals->where('id', $roId)->values();
        }

        $includeRegionalLeaf = $officeType === '' || $officeType === HrmsOfficeScope::REGIONAL_OFFICE;
        $includeSubLeaves = $officeType === '' || $officeType === HrmsOfficeScope::SUB_OFFICE;

        foreach ($regionals as $ro) {
            $currentRoId = (int) $ro->id;
            $children = [];

            if ($includeRegionalLeaf) {
                $children[] = [
                    'key' => 'ro:'.$currentRoId,
                    'label' => __('RO'),
                ];
            }

            if ($includeSubLeaves) {
                foreach ($ro->subOffices as $so) {
                    $currentSoId = (int) $so->id;
                    if ($soId !== null && $currentSoId !== $soId) {
                        continue;
                    }
                    $children[] = [
                        'key' => 'so:'.$currentSoId,
                        'label' => self::shortSubOfficeLabel((string) $so->name),
                    ];
                }
            }

            if ($children === []) {
                continue;
            }

            $groups[] = [
                'key' => 'ro_group:'.$currentRoId,
                'label' => self::regionalGroupLabel((string) $ro->name),
                'colspan' => count($children),
                'rowspan' => 1,
                'children' => $children,
            ];
        }

        $groups[] = [
            'key' => 'total',
            'label' => __('Total'),
            'colspan' => 1,
            'rowspan' => 2,
            'children' => [],
        ];

        return $groups;
    }

    /**
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}|null  $officeFilters
     * @return array{officeType: string, orgRegionalOfficeId: int|null, orgSubOfficeId: int|null}
     */
    public static function normalizeOfficeFilters(?array $officeFilters): array
    {
        $officeType = trim((string) ($officeFilters['officeType'] ?? ''));
        $roId = filled($officeFilters['orgRegionalOfficeId'] ?? null)
            ? (int) $officeFilters['orgRegionalOfficeId']
            : null;
        $soId = filled($officeFilters['orgSubOfficeId'] ?? null)
            ? (int) $officeFilters['orgSubOfficeId']
            : null;

        if ($roId !== null && $roId <= 0) {
            $roId = null;
        }
        if ($soId !== null && $soId <= 0) {
            $soId = null;
        }

        return [
            'officeType' => $officeType,
            'orgRegionalOfficeId' => $roId,
            'orgSubOfficeId' => $soId,
        ];
    }

    /**
     * @param  array{officeType: string, orgRegionalOfficeId: int|null, orgSubOfficeId: int|null}  $officeFilters
     */
    public static function officeFiltersActive(array $officeFilters): bool
    {
        return ($officeFilters['officeType'] ?? '') !== ''
            || ($officeFilters['orgRegionalOfficeId'] ?? null) !== null
            || ($officeFilters['orgSubOfficeId'] ?? null) !== null;
    }

    public static function formatCell(?int $value): string
    {
        if ($value === null || $value <= 0) {
            return '-';
        }

        return (string) $value;
    }

    /**
     * Flat headers for CSV/Excel: Post | BPS | leaf offices… | Total.
     *
     * @param  array{groups?: list<array<string, mixed>>, leaves?: list<array{key: string, label: string}>}  $matrix
     * @return list<string>
     */
    public static function flatExportHeaders(array $matrix): array
    {
        $headers = [__('Post'), __('Pay Scale')];
        foreach ($matrix['leaves'] ?? [] as $leaf) {
            $headers[] = self::flatExportLeafLabel($matrix, (string) ($leaf['key'] ?? ''), (string) ($leaf['label'] ?? ''));
        }
        $headers[] = __('Total');

        return $headers;
    }

    /**
     * Flat data rows for CSV/Excel (includes column Total footer).
     *
     * @param  array{
     *     leaves?: list<array{key: string, label: string}>,
     *     rows?: list<array{postName: string, bps: string, cells: array<string, int|null>, total: int}>,
     *     columnTotals?: array<string, int>,
     *     grandTotal?: int
     * }  $matrix
     * @return list<list<string>>
     */
    public static function flatExportRows(array $matrix): array
    {
        $leaves = $matrix['leaves'] ?? [];
        $exportRows = [];

        foreach ($matrix['rows'] ?? [] as $row) {
            $line = [
                (string) ($row['postName'] ?? '—'),
                (string) ($row['bps'] ?? '—'),
            ];
            foreach ($leaves as $leaf) {
                $key = (string) ($leaf['key'] ?? '');
                $value = $row['cells'][$key] ?? null;
                $line[] = self::formatCell($value !== null ? (int) $value : null);
            }
            $line[] = self::formatCell((int) ($row['total'] ?? 0) ?: null);
            $exportRows[] = $line;
        }

        if (($matrix['rows'] ?? []) !== []) {
            $totalLine = [__('Total'), ''];
            foreach ($leaves as $leaf) {
                $sum = (int) (($matrix['columnTotals'] ?? [])[$leaf['key']] ?? 0);
                $totalLine[] = self::formatCell($sum > 0 ? $sum : null);
            }
            $grand = (int) ($matrix['grandTotal'] ?? 0);
            $totalLine[] = self::formatCell($grand > 0 ? $grand : null);
            $exportRows[] = $totalLine;
        }

        return $exportRows;
    }

    /**
     * @param  array{groups?: list<array<string, mixed>>}  $matrix
     */
    private static function flatExportLeafLabel(array $matrix, string $key, string $label): string
    {
        if ($key === 'hq' || $key === '') {
            return $label !== '' ? $label : __('HQs');
        }

        foreach ($matrix['groups'] ?? [] as $group) {
            foreach ($group['children'] ?? [] as $child) {
                if (($child['key'] ?? '') === $key) {
                    $groupLabel = trim((string) ($group['label'] ?? ''));
                    $childLabel = trim((string) ($child['label'] ?? $label));

                    return $groupLabel !== ''
                        ? $groupLabel.' — '.$childLabel
                        : $childLabel;
                }
            }
        }

        return $label !== '' ? $label : $key;
    }

    private static function allocationColumnKey(
        string $officeScope,
        ?int $orgRegionalOfficeId,
        ?int $orgSubOfficeId,
    ): ?string {
        if ($orgSubOfficeId !== null && $orgSubOfficeId > 0) {
            return 'so:'.$orgSubOfficeId;
        }

        if ($orgRegionalOfficeId !== null && $orgRegionalOfficeId > 0) {
            return 'ro:'.$orgRegionalOfficeId;
        }

        if (HrmsOfficeScope::isHeadOfficeLike($officeScope) || $officeScope === '') {
            return 'hq';
        }

        return null;
    }

    private static function regionalGroupLabel(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return __('RO');
        }

        return HrmsOfficeScope::formatOfficeBranchLabel($name, 'RO');
    }

    private static function shortSubOfficeLabel(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return __('SO');
        }

        return HrmsOfficeScope::formatOfficeBranchLabel($name, 'SO');
    }
}
