<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployee;
use App\Models\HrmsPost;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsSanctionedStrengthDataCheck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Builds sanctioned-strength dashboard datasets from hrms_posts / hrms_employees.
 *
 * Sanctioned totals come from the approved posts catalog (hrms_posts SS-* slots).
 * Regular / Deputation are live active employee counts by employment type for that post.
 * Filled = Regular + Deputation; Vacant = Sanctioned − Filled.
 */
final class HrmsSanctionedStrengthService
{
    public static function isDatabaseReady(): bool
    {
        return Schema::hasTable('hrms_posts')
            && HrmsPost::query()->where('postCode', 'like', 'SS-%')->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public static function dataset(): array
    {
        if (! self::isDatabaseReady()) {
            return self::withEmployeeOccupancyOnGrandTotal(HrmsSanctionedStrengthDataCheck::staticDataset());
        }

        $catalog = HrmsSanctionedStrengthDataCheck::staticDataset();
        $rows = [];

        foreach ($catalog['rows'] as $catalogRow) {
            $rowType = (string) ($catalogRow['rowType'] ?? '');

            if ($rowType === 'data') {
                $serial = (int) ($catalogRow['serial'] ?? 0);
                $sanctioned = (int) ($catalogRow['sanctioned'] ?? 0);
                $postName = trim((string) ($catalogRow['postName'] ?? ''));
                $live = self::aggregateCadreRow($serial, $postName, $sanctioned);

                $rows[] = array_merge($catalogRow, $live);
            } elseif (in_array($rowType, ['total', 'grand_total'], true)) {
                $rows[] = $catalogRow;
            }
        }

        $rows = self::recomputeTotals($rows);
        $naibQasidByOffice = self::naibQasidByOfficeRows();

        return [
            'title' => $catalog['title'] ?? 'Approved posts & vacancy summary',
            'source' => 'hrms_posts / hrms_employees',
            'asOf' => $catalog['asOf'] ?? now()->toDateString(),
            'rows' => $rows,
            'footnotes' => $catalog['footnotes'] ?? [],
            'naibQasidByOffice' => $naibQasidByOffice,
        ];
    }

    /**
     * @param  array<string, mixed>  $dataset
     * @return array<string, mixed>
     */
    private static function withEmployeeOccupancyOnGrandTotal(array $dataset): array
    {
        $rows = $dataset['rows'] ?? [];
        if (! is_array($rows)) {
            return $dataset;
        }

        $dataset['rows'] = array_map(static function (array $row): array {
            $rowType = (string) ($row['rowType'] ?? '');

            if ($rowType === 'data') {
                $sanctioned = (int) ($row['sanctioned'] ?? 0);
                $postName = trim((string) ($row['postName'] ?? ''));

                return array_merge($row, self::liveOccupancyForPost($postName, [], $sanctioned));
            }

            return $row;
        }, $rows);

        $dataset['rows'] = self::recomputeTotals($dataset['rows']);

        return $dataset;
    }

    /**
     * Count active employees whose designation (or legacy position title) matches a sanctioned post name.
     */
    public static function employeeCountForPostName(string $postName): int
    {
        $counts = self::liveEmployeeTypeCountsForPost($postName, []);

        return $counts['regular'] + $counts['deputation'];
    }

    /**
     * @return array{
     *     sanctioned: int,
     *     regular: int,
     *     deputation: int,
     *     filled: int,
     *     vacant: int,
     *     contingentDpl: int|null,
     *     actualRegularStrength: int|null
     * }
     */
    private static function aggregateCadreRow(int $serial, string $postName, int $catalogSanctioned): array
    {
        $prefix = 'SS-'.str_pad((string) $serial, 3, '0', STR_PAD_LEFT).'-';

        $posts = HrmsPost::query()
            ->where('postCode', 'like', $prefix.'%')
            ->get(['id', 'quotaType', 'designationId']);

        $sanctioned = $posts->isNotEmpty() ? $posts->count() : max(0, $catalogSanctioned);
        $designationIds = $posts
            ->pluck('designationId')
            ->filter(static fn ($id): bool => filled($id) && (int) $id > 0)
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $contingentDpl = $posts->whereIn('quotaType', ['contingent', 'dpl'])->count();

        return array_merge(
            self::liveOccupancyForPost($postName, $designationIds, $sanctioned),
            [
                'contingentDpl' => $contingentDpl > 0 ? $contingentDpl : null,
            ],
        );
    }

    /**
     * Live Regular / Deputation headcount for a cadre post.
     *
     * @param  list<int>  $designationIds
     * @return array{
     *     sanctioned: int,
     *     regular: int,
     *     deputation: int,
     *     filled: int,
     *     vacant: int,
     *     actualRegularStrength: int|null
     * }
     */
    private static function liveOccupancyForPost(string $postName, array $designationIds, int $sanctioned): array
    {
        $counts = self::liveEmployeeTypeCountsForPost($postName, $designationIds);
        $regular = $counts['regular'];
        $deputation = $counts['deputation'];
        $filled = $regular + $deputation;

        return [
            'sanctioned' => $sanctioned,
            'regular' => $regular,
            'deputation' => $deputation,
            'filled' => $filled,
            'vacant' => max(0, $sanctioned - $filled),
            'actualRegularStrength' => $regular > 0 ? $regular : null,
        ];
    }

    /**
     * @param  list<int>  $designationIds
     * @return array{regular: int, deputation: int}
     */
    private static function liveEmployeeTypeCountsForPost(string $postName, array $designationIds): array
    {
        $postName = trim($postName);
        if (! Schema::hasTable('hrms_employees')) {
            return ['regular' => 0, 'deputation' => 0];
        }

        $base = HrmsEmployee::query()->active();

        if ($designationIds !== [] || $postName !== '') {
            $base->where(function ($q) use ($designationIds, $postName): void {
                $matched = false;

                if ($designationIds !== []) {
                    $q->whereIn('designationId', $designationIds);
                    $matched = true;
                }

                if ($postName !== '' && Schema::hasTable('hrms_designations') && method_exists(HrmsEmployee::class, 'designation')) {
                    $method = $matched ? 'orWhereHas' : 'whereHas';
                    $q->{$method}('designation', static function ($dq) use ($postName): void {
                        $dq->where('name', $postName);
                    });
                    $matched = true;
                }

                if (! $matched && $postName !== '' && Schema::hasColumn('hrms_employees', 'position')) {
                    $q->where('position', $postName);
                    $matched = true;
                }

                if (! $matched) {
                    $q->whereRaw('1 = 0');
                }
            });
        } else {
            return ['regular' => 0, 'deputation' => 0];
        }

        if (! Schema::hasTable('hrms_employee_types') || ! method_exists(HrmsEmployee::class, 'employeeType')) {
            $total = (int) (clone $base)->count();

            return ['regular' => $total, 'deputation' => 0];
        }

        $regular = (int) (clone $base)
            ->whereHas('employeeType', static function ($q): void {
                $q->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR);
            })
            ->count();

        $deputation = (int) (clone $base)
            ->whereHas('employeeType', static function ($q): void {
                $q->where('code', HrmsEmployeeTypeCatalog::CODE_DEPUTATION);
            })
            ->count();

        return [
            'regular' => $regular,
            'deputation' => $deputation,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private static function recomputeTotals(array $rows): array
    {
        $dataRows = array_values(array_filter($rows, fn (array $r): bool => ($r['rowType'] ?? '') === 'data'));

        $management = array_values(array_filter($dataRows, fn (array $r): bool => (int) ($r['serial'] ?? 0) >= 1 && (int) ($r['serial'] ?? 0) <= 8));
        $support = array_values(array_filter($dataRows, fn (array $r): bool => (int) ($r['serial'] ?? 0) >= 9 && (int) ($r['serial'] ?? 0) <= 25));

        $rows = self::applyTotalRow($rows, 114, $management);
        $rows = self::applyTotalRow($rows, 218, $support);

        $all = array_merge($management, $support);

        return array_map(function (array $row) use ($all): array {
            if (($row['rowType'] ?? '') !== 'grand_total') {
                return $row;
            }

            return array_merge($row, self::summarizeSubset($all));
        }, $rows);
    }

    /**
     * Overall filled/vacant from live employees: vacant = sanctioned − employees.
     *
     * @return array{filled: int, vacant: int}
     */
    public static function occupancyFromEmployeeHeadcount(int $sanctioned): array
    {
        $filled = self::employeeFilledCount();
        if ($sanctioned > 0) {
            $filled = min($filled, $sanctioned);
        }

        return [
            'filled' => $filled,
            'vacant' => max(0, $sanctioned - $filled),
        ];
    }

    public static function employeeFilledCount(): int
    {
        if (! Schema::hasTable('hrms_employees')) {
            return 0;
        }

        return (int) HrmsEmployee::query()->active()->count();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array<string, mixed>>  $subset
     * @return list<array<string, mixed>>
     */
    private static function applyTotalRow(array $rows, int $sanctionedMarker, array $subset): array
    {
        return array_map(function (array $row) use ($sanctionedMarker, $subset): array {
            if (($row['rowType'] ?? '') !== 'total' || (int) ($row['sanctioned'] ?? 0) !== $sanctionedMarker) {
                return $row;
            }

            return array_merge($row, self::summarizeSubset($subset));
        }, $rows);
    }

    /**
     * @param  list<array<string, mixed>>  $subset
     * @return array<string, int|null>
     */
    private static function summarizeSubset(array $subset): array
    {
        $sum = static fn (string $key): int => (int) collect($subset)->sum(fn (array $r): int => (int) ($r[$key] ?? 0));

        return [
            'sanctioned' => $sum('sanctioned'),
            'regular' => $sum('regular'),
            'deputation' => $sum('deputation'),
            'filled' => $sum('filled'),
            'vacant' => $sum('vacant'),
            'contingentDpl' => $sum('contingentDpl') ?: null,
            'actualRegularStrength' => $sum('actualRegularStrength') ?: null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function naibQasidByOfficeRows(): array
    {
        if (! Schema::hasTable('hrms_posts')) {
            return HrmsSanctionedStrengthDataCheck::naibQasidRows();
        }

        $hasOrgCols = Schema::hasColumn('hrms_posts', 'orgHeadId')
            && Schema::hasColumn('hrms_posts', 'orgRegionalOfficeId')
            && Schema::hasColumn('hrms_posts', 'orgSubOfficeId');

        if (! $hasOrgCols) {
            return HrmsSanctionedStrengthDataCheck::naibQasidRows();
        }

        $officeRows = DB::table('hrms_posts as p')
            ->leftJoin('hrms_org_heads as h', 'h.id', '=', 'p.orgHeadId')
            ->leftJoin('hrms_org_regional_offices as ro', 'ro.id', '=', 'p.orgRegionalOfficeId')
            ->leftJoin('hrms_org_sub_offices as so', 'so.id', '=', 'p.orgSubOfficeId')
            ->where('p.postCode', 'like', 'SS-NQ-%')
            ->selectRaw("CASE
                WHEN p.orgSubOfficeId IS NOT NULL THEN COALESCE(so.name, 'Sub Office')
                WHEN p.orgRegionalOfficeId IS NOT NULL THEN COALESCE(ro.name, 'Regional Office')
                WHEN p.orgHeadId IS NOT NULL THEN COALESCE(h.name, 'Head Office')
                ELSE 'Unknown'
            END as office")
            ->selectRaw('COUNT(*) as sanctioned')
            ->selectRaw("SUM(CASE WHEN EXISTS (
                SELECT 1 FROM hrms_employee_postings ep
                WHERE ep.postId = p.id AND ep.isCurrent = 1
            ) THEN 1 ELSE 0 END) as filled")
            ->groupByRaw("CASE
                WHEN p.orgSubOfficeId IS NOT NULL THEN COALESCE(so.name, 'Sub Office')
                WHEN p.orgRegionalOfficeId IS NOT NULL THEN COALESCE(ro.name, 'Regional Office')
                WHEN p.orgHeadId IS NOT NULL THEN COALESCE(h.name, 'Head Office')
                ELSE 'Unknown'
            END")
            ->orderBy('office')
            ->get();

        if ($officeRows->isEmpty()) {
            return HrmsSanctionedStrengthDataCheck::naibQasidRows();
        }

        $rows = [];
        $totalSan = 0;
        $totalFill = 0;

        foreach ($officeRows as $row) {
            $sanctioned = (int) $row->sanctioned;
            $filled = (int) $row->filled;
            $totalSan += $sanctioned;
            $totalFill += $filled;

            $rows[] = [
                'office' => (string) $row->office,
                'sanctioned' => $sanctioned,
                'filled' => $filled,
                'vacant' => max(0, $sanctioned - $filled),
            ];
        }

        $rows[] = [
            'office' => 'Total',
            'sanctioned' => $totalSan,
            'filled' => $totalFill,
            'vacant' => max(0, $totalSan - $totalFill),
            'rowType' => 'total',
        ];

        return $rows;
    }

    /**
     * Wireframe donor labels for sanctioned strength analysis.
     */
    public static function donorForSerial(int $serial): string
    {
        return match (true) {
            $serial >= 1 && $serial <= 5 => 'Government of Pakistan',
            $serial >= 6 && $serial <= 8 => 'Deputation Pool',
            $serial >= 9 && $serial <= 15 => 'PSDP / Development Budget',
            $serial >= 16 && $serial <= 20 => 'Development Partners',
            default => 'Contingent / DPL',
        };
    }

    /**
     * Cadre group for a data-row serial (management 1–8, support 9–25).
     */
    public static function cadreGroupForSerial(int $serial): string
    {
        return $serial >= 1 && $serial <= 8 ? 'management' : 'support';
    }

    /**
     * @return list<string>
     */
    public static function donorOptions(): array
    {
        return [
            'Government of Pakistan',
            'Deputation Pool',
            'PSDP / Development Budget',
            'Development Partners',
            'Contingent / DPL',
        ];
    }

    /**
     * Unique post / BPS facet options for the sanctioned-strength list filters.
     *
     * @return array{
     *     posts: list<array{id: string, name: string}>,
     *     bps: list<array{id: string, name: string}>
     * }
     */
    public static function filterFacetOptions(): array
    {
        $posts = [];
        $bpsValues = [];

        foreach (self::enrichedDataRows() as $row) {
            $postName = trim((string) ($row['postName'] ?? ''));
            if ($postName !== '') {
                $posts[$postName] = $postName;
            }
            $bps = trim((string) ($row['bps'] ?? ''));
            if ($bps !== '') {
                $bpsValues[$bps] = $bps;
            }
        }

        natcasesort($posts);
        uksort($bpsValues, static function (string $a, string $b): int {
            $na = (int) preg_replace('/\D+/', '', $a);
            $nb = (int) preg_replace('/\D+/', '', $b);
            if ($na !== $nb) {
                return $na <=> $nb;
            }

            return strnatcasecmp($a, $b);
        });

        return [
            'posts' => array_values(array_map(
                static fn (string $name): array => ['id' => $name, 'name' => $name],
                $posts
            )),
            'bps' => array_values(array_map(
                static fn (string $value): array => ['id' => $value, 'name' => $value],
                $bpsValues
            )),
        ];
    }

    /**
     * Detail page payload: KPIs, donor breakdown, and filterable cadre rows.
     *
     * @param  array{
     *     search?: string|null,
     *     donors?: list<string>,
     *     cadreGroup?: string|null,
     *     occupancy?: string|null,
     *     postName?: string|null,
     *     bps?: string|null,
     *     quota?: string|null
     * }  $filters
     * @return array{
     *     asOf: string|null,
     *     title: string,
     *     summary: array{sanctioned: int, filled: int, vacant: int, fillRate: float},
     *     donorBreakdown: list<array{donor: string, sanctioned: int, filled: int, vacant: int, fillRate: float}>,
     *     rows: list<array<string, mixed>>
     * }
     */
    public static function detailDataset(array $filters = []): array
    {
        $dataset = self::dataset();
        $enriched = self::enrichedDataRows();

        $search = trim((string) ($filters['search'] ?? ''));
        $donors = array_values(array_filter(array_map('strval', $filters['donors'] ?? [])));
        $cadreGroup = filled($filters['cadreGroup'] ?? null) ? (string) $filters['cadreGroup'] : null;
        $occupancy = filled($filters['occupancy'] ?? null) ? (string) $filters['occupancy'] : null;
        $postName = trim((string) ($filters['postName'] ?? ''));
        $bps = trim((string) ($filters['bps'] ?? ''));
        $quota = filled($filters['quota'] ?? null) ? (string) $filters['quota'] : null;

        $filtered = array_values(array_filter($enriched, static function (array $row) use (
            $search,
            $donors,
            $cadreGroup,
            $occupancy,
            $postName,
            $bps,
            $quota,
        ): bool {
            if ($donors !== [] && ! in_array((string) ($row['donor'] ?? ''), $donors, true)) {
                return false;
            }
            if ($cadreGroup !== null && $cadreGroup !== '' && ($row['cadreGroup'] ?? '') !== $cadreGroup) {
                return false;
            }
            if ($postName !== '' && trim((string) ($row['postName'] ?? '')) !== $postName) {
                return false;
            }
            if ($bps !== '' && trim((string) ($row['bps'] ?? '')) !== $bps) {
                return false;
            }
            if ($quota === 'regular' && (int) ($row['regular'] ?? 0) <= 0) {
                return false;
            }
            if ($quota === 'deputation' && (int) ($row['deputation'] ?? 0) <= 0) {
                return false;
            }
            if ($occupancy === 'filled' && (int) ($row['filled'] ?? 0) <= 0) {
                return false;
            }
            if ($occupancy === 'vacant' && (int) ($row['vacant'] ?? 0) <= 0) {
                return false;
            }
            if ($occupancy === 'partial') {
                $sanctioned = (int) ($row['sanctioned'] ?? 0);
                $filled = (int) ($row['filled'] ?? 0);
                $vacant = (int) ($row['vacant'] ?? 0);
                if ($sanctioned <= 0 || $filled <= 0 || $vacant <= 0) {
                    return false;
                }
            }
            if ($search !== '') {
                $haystack = strtolower(
                    trim(
                        ((string) ($row['postName'] ?? '')).' '.
                        ((string) ($row['bps'] ?? '')).' '.
                        ((string) ($row['remarks'] ?? ''))
                    )
                );
                if (! str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            return true;
        }));

        $donorMap = [];
        foreach ($filtered as $row) {
            $donor = (string) ($row['donor'] ?? 'Unassigned');
            if (! isset($donorMap[$donor])) {
                $donorMap[$donor] = [
                    'donor' => $donor,
                    'sanctioned' => 0,
                    'filled' => 0,
                    'vacant' => 0,
                ];
            }
            $donorMap[$donor]['sanctioned'] += (int) ($row['sanctioned'] ?? 0);
            $donorMap[$donor]['filled'] += (int) ($row['filled'] ?? 0);
            $donorMap[$donor]['vacant'] += (int) ($row['vacant'] ?? 0);
        }

        $donorBreakdown = array_values(array_map(static function (array $item): array {
            $sanctioned = (int) $item['sanctioned'];
            $filled = (int) $item['filled'];

            return [
                'donor' => $item['donor'],
                'sanctioned' => $sanctioned,
                'filled' => $filled,
                'vacant' => (int) $item['vacant'],
                'fillRate' => $sanctioned > 0 ? round(($filled / $sanctioned) * 100, 1) : 0.0,
            ];
        }, $donorMap));

        usort($donorBreakdown, static fn (array $a, array $b): int => $b['sanctioned'] <=> $a['sanctioned']);

        $sanctioned = (int) collect($filtered)->sum(fn (array $r): int => (int) ($r['sanctioned'] ?? 0));
        $filled = (int) collect($filtered)->sum(fn (array $r): int => (int) ($r['filled'] ?? 0));
        $vacant = (int) collect($filtered)->sum(fn (array $r): int => (int) ($r['vacant'] ?? 0));

        return [
            'asOf' => $dataset['asOf'] ?? null,
            'title' => (string) ($dataset['title'] ?? 'Sanctioned Strength'),
            'summary' => [
                'sanctioned' => $sanctioned,
                'filled' => $filled,
                'vacant' => $vacant,
                'fillRate' => $sanctioned > 0 ? round(($filled / $sanctioned) * 100, 1) : 0.0,
            ],
            'donorBreakdown' => $donorBreakdown,
            'rows' => $filtered,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function enrichedDataRows(): array
    {
        $dataset = self::dataset();
        $dataRows = array_values(array_filter(
            $dataset['rows'] ?? [],
            static fn (array $row): bool => ($row['rowType'] ?? '') === 'data'
        ));

        return array_map(static function (array $row): array {
            $serial = (int) ($row['serial'] ?? 0);
            $sanctioned = (int) ($row['sanctioned'] ?? 0);
            $filled = (int) ($row['filled'] ?? 0);
            $vacant = (int) ($row['vacant'] ?? max(0, $sanctioned - $filled));

            return array_merge($row, [
                'donor' => self::donorForSerial($serial),
                'cadreGroup' => self::cadreGroupForSerial($serial),
                'sanctioned' => $sanctioned,
                'filled' => $filled,
                'vacant' => $vacant,
                'fillRate' => $sanctioned > 0 ? round(($filled / $sanctioned) * 100, 1) : 0.0,
            ]);
        }, $dataRows);
    }
}
