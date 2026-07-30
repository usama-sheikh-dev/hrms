<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsPost;
use App\Support\HrmsSanctionedStrengthDataCheck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Builds sanctioned-strength dashboard datasets from hrms_posts / hrms_employee_postings.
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
            return HrmsSanctionedStrengthDataCheck::dataset();
        }

        $catalog = HrmsSanctionedStrengthDataCheck::staticDataset();
        $rows = [];

        foreach ($catalog['rows'] as $catalogRow) {
            $rowType = (string) ($catalogRow['rowType'] ?? '');

            if ($rowType === 'data') {
                $serial = (int) ($catalogRow['serial'] ?? 0);
                $rows[] = array_merge($catalogRow, self::aggregateCadreRow($serial));
            } elseif (in_array($rowType, ['total', 'grand_total'], true)) {
                $rows[] = $catalogRow;
            }
        }

        $rows = self::recomputeTotals($rows);
        $naibQasidByOffice = self::naibQasidByOfficeRows();

        return [
            'title' => $catalog['title'] ?? 'Approved posts & vacancy summary',
            'source' => 'hrms_posts / hrms_employee_postings',
            'asOf' => $catalog['asOf'] ?? now()->toDateString(),
            'rows' => $rows,
            'footnotes' => $catalog['footnotes'] ?? [],
            'naibQasidByOffice' => $naibQasidByOffice,
        ];
    }

    /**
     * @return array<string, int|null>
     */
    private static function aggregateCadreRow(int $serial): array
    {
        $prefix = 'SS-'.str_pad((string) $serial, 3, '0', STR_PAD_LEFT).'-';

        $posts = HrmsPost::query()
            ->where('postCode', 'like', $prefix.'%')
            ->get(['id', 'status', 'quotaType']);

        if ($posts->isEmpty()) {
            return [];
        }

        $postIds = $posts->pluck('id')->all();

        $liveFilledIds = DB::table('hrms_employee_postings')
            ->whereIn('postId', $postIds)
            ->where('isCurrent', true)
            ->pluck('postId')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $sanctioned = $posts->count();
        $filled = $posts->filter(function ($post) use ($liveFilledIds): bool {
            return ($post->status === 'filled') || in_array((int) $post->id, $liveFilledIds, true);
        })->count();

        $regular = $posts->where('quotaType', 'regular')->count();
        $deputation = $posts->where('quotaType', 'deputation')->count();
        $contingentDpl = $posts->whereIn('quotaType', ['contingent', 'dpl'])->count();

        $filledRegular = self::countFilledByQuota($postIds, $liveFilledIds, 'regular');

        return [
            'sanctioned' => $sanctioned,
            'regular' => $regular,
            'deputation' => $deputation,
            'filled' => $filled,
            'vacant' => max(0, $sanctioned - $filled),
            'contingentDpl' => $contingentDpl > 0 ? $contingentDpl : null,
            'actualRegularStrength' => $filledRegular > 0 ? $filledRegular : null,
        ];
    }

    /**
     * @param  list<int>  $postIds
     * @param  list<int>  $liveFilledIds
     */
    private static function countFilledByQuota(array $postIds, array $liveFilledIds, string $quotaType): int
    {
        return (int) HrmsPost::query()
            ->whereIn('id', $postIds)
            ->where('quotaType', $quotaType)
            ->where(function ($query) use ($liveFilledIds): void {
                $query->where('status', 'filled');
                if ($liveFilledIds !== []) {
                    $query->orWhereIn('id', $liveFilledIds);
                }
            })
            ->count();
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
            ->selectRaw("SUM(CASE WHEN p.status = 'filled' OR EXISTS (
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
}
