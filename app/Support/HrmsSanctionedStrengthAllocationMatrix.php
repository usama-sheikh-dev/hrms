<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsSanctionedStrength;
use Illuminate\Support\Collection;

/**
 * Builds the Sanctioned Strength seat-distribution matrix
 * (Post × BPS × HQs / RO groups / Total), matching the NAVTTC sheet layout.
 */
final class HrmsSanctionedStrengthAllocationMatrix
{
    /**
     * @param  Collection<int, HrmsSanctionedStrength>|iterable<HrmsSanctionedStrength>  $strengths
     * @return array{
     *     groups: list<array{key: string, label: string, colspan: int, rowspan: int, children: list<array{key: string, label: string}>}>,
     *     leaves: list<array{key: string, label: string}>,
     *     rows: list<array{postName: string, bps: string, cells: array<string, int|null>, total: int, strengthId: int}>,
     *     columnTotals: array<string, int>,
     *     grandTotal: int
     * }
     */
    public static function build(iterable $strengths): array
    {
        $groups = self::columnGroups();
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
     * @return list<array{key: string, label: string, colspan: int, rowspan: int, children: list<array{key: string, label: string}>}>
     */
    public static function columnGroups(): array
    {
        $groups = [
            [
                'key' => 'hq',
                'label' => __('HQs'),
                'colspan' => 1,
                'rowspan' => 2,
                'children' => [],
            ],
        ];

        $regionals = HrmsOrgRegionalOffice::query()
            ->active()
            ->with(['subOffices' => fn ($q) => $q->active()->orderBy('sortOrder')->orderBy('name')])
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get();

        foreach ($regionals as $ro) {
            $roId = (int) $ro->id;
            $children = [
                [
                    'key' => 'ro:'.$roId,
                    'label' => __('RO'),
                ],
            ];

            foreach ($ro->subOffices as $so) {
                $children[] = [
                    'key' => 'so:'.(int) $so->id,
                    'label' => self::shortSubOfficeLabel((string) $so->name),
                ];
            }

            $groups[] = [
                'key' => 'ro_group:'.$roId,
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

        if (preg_match('/^RO\b/i', $name) === 1) {
            return $name;
        }

        return 'RO '.$name;
    }

    private static function shortSubOfficeLabel(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return __('SO');
        }

        if (preg_match('/^SO\b/i', $name) === 1) {
            return $name;
        }

        // "SO (Multan)" / "Multan" → keep compact.
        if (preg_match('/^\((.+)\)$/', $name, $m) === 1) {
            return 'SO '.$m[1];
        }

        return 'SO '.$name;
    }
}
