<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployee;
use App\Models\HrmsPost;
use App\Models\HrmsSanctionedStrength;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsSanctionedStrengthDataCheck;
use Illuminate\Database\Query\Builder as QueryBuilder;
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
    /** @var array<string, bool> */
    private static array $tableExistsCache = [];

    /** @var array<string, bool> */
    private static array $columnExistsCache = [];

    private static function tableExists(string $table): bool
    {
        return self::$tableExistsCache[$table] ??= Schema::hasTable($table);
    }

    private static function columnExists(string $table, string $column): bool
    {
        $key = $table.'.'.$column;

        return self::$columnExistsCache[$key] ??= Schema::hasColumn($table, $column);
    }

    public static function isDatabaseReady(): bool
    {
        return self::tableExists('hrms_posts')
            && HrmsPost::query()->where('postCode', 'like', 'SS-%')->exists();
    }

    public static function isCatalogReady(): bool
    {
        return HrmsSanctionedStrengthDataCheck::catalogIsReady();
    }

    /** @var array<string, array<string, mixed>> */
    private static array $datasetByTypeCache = [];

    /**
     * @param  int|null  $employeeTypeId  Null = Regular catalog (legacy dashboard default), unless $allTypes.
     * @param  bool  $allTypes  When true, include every employment-type catalog.
     * @param  list<int>|null  $employeeTypeIds  Multi-select Settings catalog type ids.
     * @return array<string, mixed>
     */
    public static function dataset(
        ?int $employeeTypeId = null,
        bool $allTypes = false,
        ?array $employeeTypeIds = null,
    ): array {
        $normalizedIds = HrmsSanctionedStrengthDataCheck::normalizeEmployeeTypeIds($employeeTypeIds);
        if ($normalizedIds !== []) {
            $cacheKey = 'ids:'.implode(',', $normalizedIds);

            return self::$datasetByTypeCache[$cacheKey]
                ??= self::buildDataset(null, false, $normalizedIds);
        }

        if ($allTypes) {
            return self::$datasetByTypeCache['all']
                ??= self::buildDataset(null, true);
        }

        $resolvedTypeId = $employeeTypeId
            ?? HrmsSanctionedStrengthDataCheck::regularEmployeeTypeId();
        $cacheKey = (string) ($resolvedTypeId ?? 'default');

        return self::$datasetByTypeCache[$cacheKey]
            ??= self::buildDataset($resolvedTypeId, false);
    }

    /**
     * @param  list<int>|null  $employeeTypeIds
     * @return array<string, mixed>
     */
    private static function buildDataset(
        ?int $employeeTypeId = null,
        bool $allTypes = false,
        ?array $employeeTypeIds = null,
    ): array {
        $catalog = HrmsSanctionedStrengthDataCheck::staticDataset($employeeTypeId, $allTypes, $employeeTypeIds);
        $catalogTypeCode = (string) ($catalog['employeeTypeCode'] ?? '');
        if ($catalogTypeCode === '' && ! $allTypes) {
            $catalogTypeCode = HrmsEmployeeTypeCatalog::CODE_REGULAR;
        }

        if (! self::isDatabaseReady()) {
            $fallback = self::withEmployeeOccupancyOnGrandTotal($catalog, $catalogTypeCode);
            $fallback['employeeTypeId'] = $catalog['employeeTypeId'] ?? $employeeTypeId;
            $fallback['employeeTypeCode'] = $catalog['employeeTypeCode'] ?? ($catalogTypeCode !== '' ? $catalogTypeCode : null);

            return $fallback;
        }

        $postsByStrengthId = self::loadCadrePostsByStrengthId();
        $employeeCounts = self::preloadActiveEmployeeCountBuckets();
        $rows = [];

        foreach ($catalog['rows'] as $catalogRow) {
            $rowType = (string) ($catalogRow['rowType'] ?? '');

            if ($rowType === 'data') {
                $strengthId = (int) ($catalogRow['sanctionedStrengthId'] ?? 0);
                $sanctioned = (int) ($catalogRow['sanctioned'] ?? 0);
                $postName = trim((string) ($catalogRow['postName'] ?? ''));
                $rowTypeCode = (string) ($catalogRow['employeeTypeCode'] ?? $catalogTypeCode);
                $posts = $postsByStrengthId[$strengthId] ?? [];
                $live = self::aggregateCadreRowFromCache(
                    $postName,
                    $sanctioned,
                    $posts,
                    $employeeCounts,
                    $rowTypeCode,
                );

                $merged = array_merge($catalogRow, $live);
                if (trim((string) ($merged['bps'] ?? '')) === '') {
                    $merged['bps'] = self::payScaleLabelFromDesignationName($postName);
                }

                $rows[] = $merged;
            } elseif (in_array($rowType, ['total', 'grand_total'], true)) {
                $rows[] = $catalogRow;
            }
        }

        $rows = self::recomputeTotals($rows);
        $naibQasidByOffice = ! $allTypes
            && ($catalogTypeCode === HrmsEmployeeTypeCatalog::CODE_REGULAR || $catalogTypeCode === '')
            ? self::naibQasidByOfficeRows()
            : [];

        return [
            'title' => $catalog['title'] ?? 'Approved posts & vacancy summary',
            'source' => 'hrms_posts / hrms_employees / hrms_sanctioned_strengths',
            'asOf' => $catalog['asOf'] ?? now()->toDateString(),
            'employeeTypeId' => $catalog['employeeTypeId'] ?? $employeeTypeId,
            'employeeTypeCode' => $catalog['employeeTypeCode'] ?? ($catalogTypeCode !== '' ? $catalogTypeCode : null),
            'rows' => $rows,
            'footnotes' => $catalog['footnotes'] ?? [],
            'naibQasidByOffice' => $naibQasidByOffice,
        ];
    }

    /**
     * @param  array<string, mixed>  $dataset
     * @return array<string, mixed>
     */
    private static function withEmployeeOccupancyOnGrandTotal(array $dataset, string $catalogTypeCode = ''): array
    {
        $rows = $dataset['rows'] ?? [];
        if (! is_array($rows)) {
            return $dataset;
        }

        $dataset['rows'] = array_map(static function (array $row) use ($catalogTypeCode): array {
            $rowType = (string) ($row['rowType'] ?? '');

            if ($rowType === 'data') {
                $sanctioned = (int) ($row['sanctioned'] ?? 0);
                $postName = trim((string) ($row['postName'] ?? ''));
                $typeCode = (string) ($row['employeeTypeCode'] ?? $catalogTypeCode);

                return array_merge($row, self::liveOccupancyForPost($postName, [], $sanctioned, $typeCode));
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
     * Live occupancy for catalog list rows (same rules as the Sanctioned Strength report).
     *
     * Regular catalog type: regular + deputation headcount → filled / vacant.
     * Other types: headcount for that employment type only → filled / vacant.
     *
     * @param  iterable<HrmsSanctionedStrength>  $strengths
     * @return array<int, array{regular: int, deputation: int, filled: int, vacant: int}>
     */
    public static function occupancyByCatalogStrengthId(iterable $strengths, string $catalogTypeCode = ''): array
    {
        $out = [];

        foreach ($strengths as $strength) {
            if (! $strength instanceof HrmsSanctionedStrength) {
                continue;
            }

            $strengthId = (int) $strength->id;
            $postName = trim((string) ($strength->designation?->name ?? ''));
            $designationId = (int) ($strength->designationId ?? 0);
            $sanctioned = max(0, (int) ($strength->sanctioned ?? 0));
            $typeCode = $catalogTypeCode !== ''
                ? $catalogTypeCode
                : (string) ($strength->employeeType?->code ?? '');

            $designationIds = $designationId > 0 ? [$designationId] : [];
            $occupancy = self::liveOccupancyForPost(
                $postName,
                $designationIds,
                $sanctioned,
                $typeCode,
            );

            $out[$strengthId] = [
                'regular' => (int) ($occupancy['regular'] ?? 0),
                'deputation' => (int) ($occupancy['deputation'] ?? 0),
                'filled' => (int) ($occupancy['filled'] ?? 0),
                'vacant' => (int) ($occupancy['vacant'] ?? 0),
            ];
        }

        return $out;
    }

    /**
     * Prefer a BPS label already stored on cadre posts (e.g. BPS-17 → 17).
     *
     * @param  list<object>  $posts
     */
    private static function bpsLabelFromPosts(array $posts): ?string
    {
        foreach ($posts as $post) {
            $grade = trim((string) ($post->payScaleGrade ?? ''));
            if ($grade === '') {
                continue;
            }

            $bps = \App\Support\HrmsNavttcRoleLevels::parseBpsFromLevel($grade);
            if ($bps !== null && $bps > 0) {
                return (string) $bps;
            }

            if (preg_match('/(\d+)\s*\/\s*(\d+)/', $grade, $m) === 1) {
                return $m[1].'/'.$m[2];
            }
        }

        return null;
    }

    /**
     * Designation pay-scale catalog label.
     */
    private static function payScaleLabelFromDesignationName(string $postName): ?string
    {
        $postName = trim($postName);
        if ($postName === '' || ! self::tableExists('hrms_designations')) {
            return null;
        }

        $designation = \App\Models\HrmsDesignation::query()
            ->with('payScale:id,name')
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($postName)])
            ->first(['id', 'payScaleId']);

        if ($designation === null) {
            $designation = \App\Models\HrmsDesignation::query()
                ->with('payScale:id,name')
                ->where('name', 'like', $postName.'%')
                ->orderBy('id')
                ->first(['id', 'payScaleId']);
        }

        $label = $designation?->payScaleLabel();

        return filled($label) ? (string) $label : null;
    }

    /**
     * @deprecated Prefer payScaleLabelFromDesignationName() — kept for any legacy callers.
     */
    private static function bpsLabelFromDesignationName(string $postName): ?string
    {
        return self::payScaleLabelFromDesignationName($postName);
    }

    /**
     * Load cadre SS-* posts keyed by sanctionedStrengthId (excludes Naib Qasid SS-NQ-*).
     *
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}|null  $location
     * @return array<int, list<object>>
     */
    private static function loadCadrePostsByStrengthId(?array $location = null): array
    {
        if (! self::tableExists('hrms_posts')) {
            return [];
        }

        $columns = ['id', 'quotaType', 'designationId', 'postCode', 'payScaleGrade'];
        foreach (['orgHeadId', 'orgRegionalOfficeId', 'orgSubOfficeId', 'centreId', 'sanctionedStrengthId'] as $col) {
            if (self::columnExists('hrms_posts', $col)) {
                $columns[] = $col;
            }
        }

        $query = HrmsPost::query()
            ->where('postCode', 'like', 'SS-%')
            ->where('postCode', 'not like', 'SS-NQ-%');

        self::applyPostLocationFilter($query, $location);

        $posts = $query->get($columns);
        $hasStrengthFk = self::columnExists('hrms_posts', 'sanctionedStrengthId');

        $byStrengthId = [];
        foreach ($posts as $post) {
            if ($hasStrengthFk) {
                $strengthId = (int) ($post->sanctionedStrengthId ?? 0);
                if ($strengthId > 0) {
                    $byStrengthId[$strengthId][] = $post;

                    continue;
                }
            }

            // Legacy fallback: SS-NNN-* where NNN matches catalog sortOrder.
            if (! preg_match('/^SS-(\d{3})-/', (string) $post->postCode, $matches)) {
                continue;
            }
            $sortOrder = (int) $matches[1];
            $legacyId = (int) (HrmsSanctionedStrengthDataCheck::strengthIdForSortOrder($sortOrder) ?? 0);
            if ($legacyId > 0) {
                $byStrengthId[$legacyId][] = $post;
            }
        }

        return $byStrengthId;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\HrmsPost>|\Illuminate\Database\Eloquent\Builder  $query
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}|null  $location
     */
    private static function applyPostLocationFilter($query, ?array $location): void
    {
        if ($location === null || self::locationFiltersEmpty($location)) {
            return;
        }

        if (! self::columnExists('hrms_posts', 'orgRegionalOfficeId')
            || ! self::columnExists('hrms_posts', 'orgSubOfficeId')
        ) {
            return;
        }

        $officeType = trim((string) ($location['officeType'] ?? ''));
        $roId = filled($location['orgRegionalOfficeId'] ?? null) ? (int) $location['orgRegionalOfficeId'] : null;
        $soId = filled($location['orgSubOfficeId'] ?? null) ? (int) $location['orgSubOfficeId'] : null;

        if ($officeType === HrmsOfficeScope::HEAD_OFFICE) {
            $query->whereNull('orgRegionalOfficeId')->whereNull('orgSubOfficeId');

            return;
        }

        if ($officeType === HrmsOfficeScope::REGIONAL_OFFICE) {
            $query->whereNotNull('orgRegionalOfficeId')->whereNull('orgSubOfficeId');
            if ($roId !== null && $roId > 0) {
                $query->where('orgRegionalOfficeId', $roId);
            }

            return;
        }

        if ($officeType === HrmsOfficeScope::SUB_OFFICE) {
            $query->whereNotNull('orgSubOfficeId');
            if ($soId !== null && $soId > 0) {
                $query->where('orgSubOfficeId', $soId);
            } elseif ($roId !== null && $roId > 0) {
                $query->where('orgRegionalOfficeId', $roId);
            }

            return;
        }

        if ($soId !== null && $soId > 0) {
            $query->where('orgSubOfficeId', $soId);

            return;
        }

        if ($roId !== null && $roId > 0) {
            $query->where('orgRegionalOfficeId', $roId)->whereNull('orgSubOfficeId');
        }
    }

    /**
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}  $location
     */
    private static function locationFiltersEmpty(array $location): bool
    {
        return trim((string) ($location['officeType'] ?? '')) === ''
            && ! filled($location['orgRegionalOfficeId'] ?? null)
            && ! filled($location['orgSubOfficeId'] ?? null);
    }

    /**
     * @param  QueryBuilder  $query
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}|null  $location
     */
    private static function applyEmployeeLocationFilter(QueryBuilder $query, ?array $location): void
    {
        if ($location === null || self::locationFiltersEmpty($location)) {
            return;
        }

        if (! self::columnExists('hrms_employees', 'orgRegionalOfficeId')
            || ! self::columnExists('hrms_employees', 'orgSubOfficeId')
        ) {
            return;
        }

        $officeType = trim((string) ($location['officeType'] ?? ''));
        $roId = filled($location['orgRegionalOfficeId'] ?? null) ? (int) $location['orgRegionalOfficeId'] : null;
        $soId = filled($location['orgSubOfficeId'] ?? null) ? (int) $location['orgSubOfficeId'] : null;

        if ($officeType === HrmsOfficeScope::HEAD_OFFICE) {
            $query->whereNull('e.orgRegionalOfficeId')->whereNull('e.orgSubOfficeId');

            return;
        }

        if ($officeType === HrmsOfficeScope::REGIONAL_OFFICE) {
            $query->whereNotNull('e.orgRegionalOfficeId')->whereNull('e.orgSubOfficeId');
            if ($roId !== null && $roId > 0) {
                $query->where('e.orgRegionalOfficeId', $roId);
            }

            return;
        }

        if ($officeType === HrmsOfficeScope::SUB_OFFICE) {
            $query->whereNotNull('e.orgSubOfficeId');
            if ($soId !== null && $soId > 0) {
                $query->where('e.orgSubOfficeId', $soId);
            } elseif ($roId !== null && $roId > 0) {
                $query->where('e.orgRegionalOfficeId', $roId);
            }

            return;
        }

        if ($soId !== null && $soId > 0) {
            $query->where('e.orgSubOfficeId', $soId);

            return;
        }

        if ($roId !== null && $roId > 0) {
            $query->where('e.orgRegionalOfficeId', $roId)->whereNull('e.orgSubOfficeId');
        }
    }

    /**
     * SQL-aggregated active headcounts for cadre matching (avoids loading every employee).
     *
     * Buckets mirror the previous per-employee OR match:
     * designationId in post designations OR designation name equals post name
     * (name-only rows exclude designationIds already counted).
     *
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}|null  $location
     * @return array{
     *     hasTypes: bool,
     *     hasDesignations: bool,
     *     hasPosition: bool,
     *     byDesignationId: array<int, array{regular: int, deputation: int}>,
     *     byDesignationName: array<string, array{regular: int, deputation: int}>,
     *     byPosition: array<string, array{regular: int, deputation: int}>,
     *     nameRows: list<array{designationId: int, name: string, regular: int, deputation: int}>
     * }
     */
    private static function preloadActiveEmployeeCountBuckets(?array $location = null): array
    {
        $empty = [
            'hasTypes' => false,
            'hasDesignations' => false,
            'hasPosition' => false,
            'byDesignationId' => [],
            'byDesignationName' => [],
            'byPosition' => [],
            'nameRows' => [],
        ];

        if (! self::tableExists('hrms_employees')) {
            return $empty;
        }

        $hasTypes = self::tableExists('hrms_employee_types') && method_exists(HrmsEmployee::class, 'employeeType');
        $hasDesignations = self::tableExists('hrms_designations') && method_exists(HrmsEmployee::class, 'designation');
        $hasPosition = self::columnExists('hrms_employees', 'position');

        $query = DB::table('hrms_employees as e')
            ->where('e.isActive', true)
            ->where('e.status', 'active');

        self::applyEmployeeLocationFilter($query, $location);

        $select = ['e.designationId'];
        $groupBy = ['e.designationId'];

        if ($hasDesignations) {
            $query->leftJoin('hrms_designations as d', 'd.id', '=', 'e.designationId');
            $select[] = 'd.name as designation_name';
            $groupBy[] = 'd.name';
        }

        if ($hasPosition) {
            $select[] = 'e.position';
            $groupBy[] = 'e.position';
        }

        if ($hasTypes) {
            $query->leftJoin('hrms_employee_types as t', 't.id', '=', 'e.employeeTypeId');
            $select[] = 't.code as type_code';
            $groupBy[] = 't.code';
        }

        $select[] = DB::raw('COUNT(*) as cnt');
        $rows = $query->select($select)->groupBy($groupBy)->get();

        $byDesignationId = [];
        $byDesignationName = [];
        $byPosition = [];
        /** @var array<string, array{designationId: int, name: string, regular: int, deputation: int}> */
        $nameRowIndex = [];

        foreach ($rows as $row) {
            $designationId = (int) ($row->designationId ?? 0);
            $name = trim((string) ($row->designation_name ?? ''));
            $position = trim((string) ($row->position ?? ''));
            $cnt = (int) ($row->cnt ?? 0);

            if ($cnt <= 0) {
                continue;
            }

            if ($hasTypes) {
                $typeCode = (string) ($row->type_code ?? '');
                $regular = $typeCode === HrmsEmployeeTypeCatalog::CODE_REGULAR ? $cnt : 0;
                $deputation = $typeCode === HrmsEmployeeTypeCatalog::CODE_DEPUTATION ? $cnt : 0;
            } else {
                $typeCode = HrmsEmployeeTypeCatalog::CODE_REGULAR;
                $regular = $cnt;
                $deputation = 0;
            }

            if ($designationId > 0) {
                if (! isset($byDesignationId[$designationId])) {
                    $byDesignationId[$designationId] = ['regular' => 0, 'deputation' => 0, 'byType' => []];
                }
                $byDesignationId[$designationId]['regular'] += $regular;
                $byDesignationId[$designationId]['deputation'] += $deputation;
                if ($typeCode !== '') {
                    $byDesignationId[$designationId]['byType'][$typeCode]
                        = ((int) ($byDesignationId[$designationId]['byType'][$typeCode] ?? 0)) + $cnt;
                }
            }

            if ($hasDesignations && $name !== '') {
                if (! isset($byDesignationName[$name])) {
                    $byDesignationName[$name] = ['regular' => 0, 'deputation' => 0, 'byType' => []];
                }
                $byDesignationName[$name]['regular'] += $regular;
                $byDesignationName[$name]['deputation'] += $deputation;
                if ($typeCode !== '') {
                    $byDesignationName[$name]['byType'][$typeCode]
                        = ((int) ($byDesignationName[$name]['byType'][$typeCode] ?? 0)) + $cnt;
                }

                $nameKey = $name."\0".$designationId;
                if (! isset($nameRowIndex[$nameKey])) {
                    $nameRowIndex[$nameKey] = [
                        'designationId' => $designationId,
                        'name' => $name,
                        'regular' => 0,
                        'deputation' => 0,
                        'byType' => [],
                    ];
                }
                $nameRowIndex[$nameKey]['regular'] += $regular;
                $nameRowIndex[$nameKey]['deputation'] += $deputation;
                if ($typeCode !== '') {
                    $nameRowIndex[$nameKey]['byType'][$typeCode]
                        = ((int) ($nameRowIndex[$nameKey]['byType'][$typeCode] ?? 0)) + $cnt;
                }
            }

            if ($hasPosition && $position !== '') {
                if (! isset($byPosition[$position])) {
                    $byPosition[$position] = ['regular' => 0, 'deputation' => 0, 'byType' => []];
                }
                $byPosition[$position]['regular'] += $regular;
                $byPosition[$position]['deputation'] += $deputation;
                if ($typeCode !== '') {
                    $byPosition[$position]['byType'][$typeCode]
                        = ((int) ($byPosition[$position]['byType'][$typeCode] ?? 0)) + $cnt;
                }
            }
        }

        return [
            'hasTypes' => $hasTypes,
            'hasDesignations' => $hasDesignations,
            'hasPosition' => $hasPosition,
            'byDesignationId' => $byDesignationId,
            'byDesignationName' => $byDesignationName,
            'byPosition' => $byPosition,
            'nameRows' => array_values($nameRowIndex),
        ];
    }

    /**
     * @param  list<object>  $posts
     * @param  array{
     *     hasTypes: bool,
     *     hasDesignations: bool,
     *     hasPosition: bool,
     *     byDesignationId: array<int, array{regular: int, deputation: int}>,
     *     byDesignationName: array<string, array{regular: int, deputation: int}>,
     *     byPosition: array<string, array{regular: int, deputation: int}>,
     *     nameRows: list<array{designationId: int, name: string, regular: int, deputation: int}>
     * }  $employeeCounts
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
    private static function aggregateCadreRowFromCache(
        string $postName,
        int $catalogSanctioned,
        array $posts,
        array $employeeCounts,
        string $catalogTypeCode = '',
    ): array {
        $sanctioned = $posts !== [] ? count($posts) : max(0, $catalogSanctioned);
        $designationIds = [];
        $contingentDpl = 0;

        foreach ($posts as $post) {
            $id = (int) ($post->designationId ?? 0);
            if ($id > 0) {
                $designationIds[$id] = true;
            }
            $quota = (string) ($post->quotaType ?? '');
            if (in_array($quota, ['contingent', 'dpl'], true)) {
                $contingentDpl++;
            }
        }

        $hasDesignations = (bool) ($employeeCounts['hasDesignations'] ?? false);
        $hasPosition = (bool) ($employeeCounts['hasPosition'] ?? false);
        $postName = trim($postName);
        $useTypedOccupancy = $catalogTypeCode !== ''
            && $catalogTypeCode !== HrmsEmployeeTypeCatalog::CODE_REGULAR;

        $regular = 0;
        $deputation = 0;
        $typed = 0;

        foreach (array_keys($designationIds) as $designationId) {
            $bucket = $employeeCounts['byDesignationId'][$designationId] ?? null;
            if ($bucket === null) {
                continue;
            }
            if ($useTypedOccupancy) {
                $typed += (int) ($bucket['byType'][$catalogTypeCode] ?? 0);
            } else {
                $regular += (int) $bucket['regular'];
                $deputation += (int) $bucket['deputation'];
            }
        }

        // Name match for employees whose designationId is not already in the post's designation set
        // (same OR semantics as the previous per-employee loop — each employee counted once).
        if ($postName !== '' && $hasDesignations) {
            foreach ($employeeCounts['nameRows'] as $nameRow) {
                if (($nameRow['name'] ?? '') !== $postName) {
                    continue;
                }
                $rowDesignationId = (int) ($nameRow['designationId'] ?? 0);
                if ($rowDesignationId > 0 && isset($designationIds[$rowDesignationId])) {
                    continue;
                }
                if ($useTypedOccupancy) {
                    $typed += (int) ($nameRow['byType'][$catalogTypeCode] ?? 0);
                } else {
                    $regular += (int) ($nameRow['regular'] ?? 0);
                    $deputation += (int) ($nameRow['deputation'] ?? 0);
                }
            }
        }

        if ($postName !== '' && $designationIds === [] && ! $hasDesignations && $hasPosition) {
            $bucket = $employeeCounts['byPosition'][$postName] ?? null;
            if ($bucket !== null) {
                if ($useTypedOccupancy) {
                    $typed += (int) ($bucket['byType'][$catalogTypeCode] ?? 0);
                } else {
                    $regular += (int) $bucket['regular'];
                    $deputation += (int) $bucket['deputation'];
                }
            }
        }

        if ($useTypedOccupancy) {
            $occupancy = self::occupancyFromCounts(
                ['regular' => $typed, 'deputation' => 0],
                $sanctioned,
            );
            // For non-Regular catalogs, "regular" column is unused; filled = typed headcount.
            $occupancy['regular'] = 0;
            $occupancy['deputation'] = 0;
            $occupancy['filled'] = $typed;
            $occupancy['vacant'] = max(0, $sanctioned - $typed);
            $occupancy['actualRegularStrength'] = null;
        } else {
            $occupancy = self::occupancyFromCounts(
                ['regular' => $regular, 'deputation' => $deputation],
                $sanctioned,
            );
        }

        return array_merge(
            $occupancy,
            [
                'contingentDpl' => $contingentDpl > 0 ? $contingentDpl : null,
            ],
        );
    }

    /**
     * @param  array{regular: int, deputation: int}  $counts
     * @return array{
     *     sanctioned: int,
     *     regular: int,
     *     deputation: int,
     *     filled: int,
     *     vacant: int,
     *     actualRegularStrength: int|null
     * }
     */
    private static function occupancyFromCounts(array $counts, int $sanctioned): array
    {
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
    private static function liveOccupancyForPost(
        string $postName,
        array $designationIds,
        int $sanctioned,
        string $catalogTypeCode = '',
    ): array {
        $useTyped = $catalogTypeCode !== ''
            && $catalogTypeCode !== HrmsEmployeeTypeCatalog::CODE_REGULAR;

        if ($useTyped) {
            $typed = self::liveTypedEmployeeCountForPost($postName, $designationIds, $catalogTypeCode);

            return [
                'sanctioned' => $sanctioned,
                'regular' => 0,
                'deputation' => 0,
                'filled' => $typed,
                'vacant' => max(0, $sanctioned - $typed),
                'actualRegularStrength' => null,
            ];
        }

        return self::occupancyFromCounts(
            self::liveEmployeeTypeCountsForPost($postName, $designationIds),
            $sanctioned,
        );
    }

    /**
     * @param  list<int>  $designationIds
     */
    private static function liveTypedEmployeeCountForPost(
        string $postName,
        array $designationIds,
        string $typeCode,
    ): int {
        $postName = trim($postName);
        if (! self::tableExists('hrms_employees') || $typeCode === '') {
            return 0;
        }

        $base = HrmsEmployee::query()->active();
        $base->whereHas('employeeType', static function ($q) use ($typeCode): void {
            $q->where('code', $typeCode);
        });

        if ($designationIds !== [] || $postName !== '') {
            $base->where(function ($q) use ($designationIds, $postName): void {
                $matched = false;

                if ($designationIds !== []) {
                    $q->whereIn('designationId', $designationIds);
                    $matched = true;
                }

                if ($postName !== '' && self::tableExists('hrms_designations') && method_exists(HrmsEmployee::class, 'designation')) {
                    $method = $matched ? 'orWhereHas' : 'whereHas';
                    $q->{$method}('designation', static function ($dq) use ($postName): void {
                        $dq->where('name', $postName);
                    });
                }
            });
        }

        return (int) $base->count();
    }

    /**
     * @param  list<int>  $designationIds
     * @return array{regular: int, deputation: int}
     */
    private static function liveEmployeeTypeCountsForPost(string $postName, array $designationIds): array
    {
        $postName = trim($postName);
        if (! self::tableExists('hrms_employees')) {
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

                if ($postName !== '' && self::tableExists('hrms_designations') && method_exists(HrmsEmployee::class, 'designation')) {
                    $method = $matched ? 'orWhereHas' : 'whereHas';
                    $q->{$method}('designation', static function ($dq) use ($postName): void {
                        $dq->where('name', $postName);
                    });
                    $matched = true;
                }

                if (! $matched && $postName !== '' && self::columnExists('hrms_employees', 'position')) {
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

        if (! self::tableExists('hrms_employee_types') || ! method_exists(HrmsEmployee::class, 'employeeType')) {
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

        $management = array_values(array_filter(
            $dataRows,
            static function (array $r): bool {
                $group = (string) ($r['cadreGroup'] ?? '');
                if ($group !== '') {
                    return $group === 'management';
                }

                $serial = (int) ($r['serial'] ?? 0);

                return $serial >= 1 && $serial <= 8;
            }
        ));
        $support = array_values(array_filter(
            $dataRows,
            static function (array $r) use ($management): bool {
                foreach ($management as $m) {
                    $mId = (int) ($m['sanctionedStrengthId'] ?? 0);
                    $rId = (int) ($r['sanctionedStrengthId'] ?? 0);
                    if ($mId > 0 && $rId > 0 && $mId === $rId) {
                        return false;
                    }
                    if ((int) ($m['serial'] ?? 0) === (int) ($r['serial'] ?? 0)) {
                        return false;
                    }
                }

                return true;
            }
        ));

        $result = [];
        $managementTotalApplied = false;
        $supportTotalApplied = false;

        foreach ($rows as $row) {
            $rowType = (string) ($row['rowType'] ?? '');

            if ($rowType === 'total') {
                if (! $managementTotalApplied) {
                    $result[] = array_merge($row, self::summarizeSubset($management));
                    $managementTotalApplied = true;
                    continue;
                }
                if (! $supportTotalApplied) {
                    $result[] = array_merge($row, self::summarizeSubset($support));
                    $supportTotalApplied = true;
                    continue;
                }
            }

            if ($rowType === 'grand_total') {
                $result[] = array_merge($row, self::summarizeSubset(array_merge($management, $support)));
                continue;
            }

            $result[] = $row;
        }

        return $result;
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
        if (! self::tableExists('hrms_employees')) {
            return 0;
        }

        return (int) HrmsEmployee::query()->active()->count();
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
        $catalogRows = HrmsSanctionedStrengthDataCheck::naibQasidRows();
        if ($catalogRows === []) {
            return [];
        }

        if (! self::tableExists('hrms_posts')) {
            return $catalogRows;
        }

        $filledBySlug = [];
        $posts = DB::table('hrms_posts')
            ->where('postCode', 'like', 'SS-NQ-%')
            ->select(['id', 'postCode'])
            ->get();

        $hasPostings = self::tableExists('hrms_employee_postings');
        $filledPostIds = [];
        if ($hasPostings && $posts->isNotEmpty()) {
            $filledPostIds = DB::table('hrms_employee_postings')
                ->where('isCurrent', 1)
                ->whereIn('postId', $posts->pluck('id')->all())
                ->pluck('postId')
                ->map(static fn ($id): int => (int) $id)
                ->flip()
                ->all();
        }

        foreach ($posts as $post) {
            $code = (string) $post->postCode;
            // SS-NQ-{SLUG}-001
            if (preg_match('/^SS-NQ-(.+)-(\d{3})$/', $code, $m) !== 1) {
                continue;
            }
            $slug = $m[1];
            $filledBySlug[$slug]['sanctioned'] = ($filledBySlug[$slug]['sanctioned'] ?? 0) + 1;
            if (isset($filledPostIds[(int) $post->id])) {
                $filledBySlug[$slug]['filled'] = ($filledBySlug[$slug]['filled'] ?? 0) + 1;
            }
        }

        $rows = [];
        $totalSan = 0;
        $totalFill = 0;

        foreach ($catalogRows as $row) {
            if (($row['rowType'] ?? '') === 'total') {
                continue;
            }

            $office = (string) ($row['office'] ?? '');
            $slug = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $office) ?: 'OFFICE');
            $sanctioned = (int) ($row['sanctioned'] ?? 0);
            $filled = (int) ($filledBySlug[$slug]['filled'] ?? 0);
            if ($sanctioned > 0) {
                $filled = min($filled, $sanctioned);
            }

            $totalSan += $sanctioned;
            $totalFill += $filled;

            $rows[] = [
                'office' => $office,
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
     * Wireframe donor labels for sanctioned strength analysis (by sheet sort order).
     */
    public static function donorForSerial(int $sortOrder): string
    {
        return HrmsSanctionedStrengthDataCheck::defaultDonor($sortOrder);
    }

    /**
     * Cadre group for a data-row sheet order (management 1–8, support 9+).
     */
    public static function cadreGroupForSerial(int $sortOrder): string
    {
        return HrmsSanctionedStrengthDataCheck::defaultCadreGroup($sortOrder);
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
    public static function filterFacetOptions(?int $employeeTypeId = null, bool $allTypes = false): array
    {
        $posts = [];
        $bpsValues = [];

        foreach (self::enrichedDataRows(null, $employeeTypeId, $allTypes) as $row) {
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
        $allTypes = (bool) ($filters['allTypes'] ?? false);
        $employeeTypeIds = HrmsSanctionedStrengthDataCheck::normalizeEmployeeTypeIds(
            isset($filters['employeeTypeIds']) && is_array($filters['employeeTypeIds'])
                ? $filters['employeeTypeIds']
                : null,
        );
        $employeeTypeId = null;
        if ($employeeTypeIds === [] && ! $allTypes && isset($filters['employeeTypeId']) && filled($filters['employeeTypeId'])) {
            $employeeTypeId = (int) $filters['employeeTypeId'];
        }

        $dataset = self::dataset(
            $employeeTypeId,
            $allTypes && $employeeTypeIds === [],
            $employeeTypeIds !== [] ? $employeeTypeIds : null,
        );
        $location = [
            'officeType' => $filters['officeType'] ?? null,
            'orgRegionalOfficeId' => $filters['orgRegionalOfficeId'] ?? null,
            'orgSubOfficeId' => $filters['orgSubOfficeId'] ?? null,
        ];
        $enriched = self::enrichedDataRows(
            self::locationFiltersEmpty($location) ? null : $location,
            $employeeTypeId,
            $allTypes && $employeeTypeIds === [],
            $employeeTypeIds !== [] ? $employeeTypeIds : null,
        );

        $search = trim((string) ($filters['search'] ?? ''));
        $donors = array_values(array_filter(array_map('strval', $filters['donors'] ?? [])));
        $cadreGroup = filled($filters['cadreGroup'] ?? null) ? (string) $filters['cadreGroup'] : null;
        $occupancy = filled($filters['occupancy'] ?? null) ? (string) $filters['occupancy'] : null;
        $postName = trim((string) ($filters['postName'] ?? ''));
        $postNames = array_values(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            is_array($filters['postNames'] ?? null) ? $filters['postNames'] : [],
        )));
        if ($postName !== '' && $postNames === []) {
            $postNames = [$postName];
        }
        $bps = trim((string) ($filters['bps'] ?? ''));
        $bpsList = array_values(array_filter(array_map(
            static fn ($v): string => trim((string) $v),
            is_array($filters['bpsList'] ?? null) ? $filters['bpsList'] : [],
        )));
        if ($bps !== '' && $bpsList === []) {
            $bpsList = [$bps];
        }
        $quota = filled($filters['quota'] ?? null) ? (string) $filters['quota'] : null;
        $projectId = filled($filters['projectId'] ?? null) ? (int) $filters['projectId'] : null;

        $filtered = array_values(array_filter($enriched, static function (array $row) use (
            $search,
            $donors,
            $cadreGroup,
            $occupancy,
            $postNames,
            $bpsList,
            $quota,
            $projectId,
        ): bool {
            if ($donors !== [] && ! in_array((string) ($row['donor'] ?? ''), $donors, true)) {
                return false;
            }
            if ($cadreGroup !== null && $cadreGroup !== '' && ($row['cadreGroup'] ?? '') !== $cadreGroup) {
                return false;
            }
            if ($postNames !== [] && ! in_array(trim((string) ($row['postName'] ?? '')), $postNames, true)) {
                return false;
            }
            if ($bpsList !== [] && ! in_array(trim((string) ($row['bps'] ?? '')), $bpsList, true)) {
                return false;
            }
            if ($projectId !== null && $projectId > 0) {
                $rowProjectId = filled($row['projectId'] ?? null) ? (int) $row['projectId'] : null;
                if ($rowProjectId !== $projectId) {
                    return false;
                }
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
            if ($search !== '') {
                $haystack = strtolower(
                    trim(
                        ((string) ($row['postName'] ?? '')).' '.
                        ((string) ($row['bps'] ?? '')).' '.
                        ((string) ($row['projectName'] ?? '')).' '.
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
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}|null  $location
     * @param  list<int>|null  $employeeTypeIds
     * @return list<array<string, mixed>>
     */
    private static function enrichedDataRows(
        ?array $location = null,
        ?int $employeeTypeId = null,
        bool $allTypes = false,
        ?array $employeeTypeIds = null,
    ): array {
        if ($location !== null && ! self::locationFiltersEmpty($location)) {
            return self::enrichedDataRowsForLocation($location, $employeeTypeId, $allTypes, $employeeTypeIds);
        }

        $dataset = self::dataset($employeeTypeId, $allTypes, $employeeTypeIds);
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
                'donor' => (string) ($row['donor'] ?? self::donorForSerial($serial)),
                'cadreGroup' => (string) ($row['cadreGroup'] ?? self::cadreGroupForSerial($serial)),
                'sanctioned' => $sanctioned,
                'filled' => $filled,
                'vacant' => $vacant,
                'fillRate' => $sanctioned > 0 ? round(($filled / $sanctioned) * 100, 1) : 0.0,
            ]);
        }, $dataRows);
    }

    /**
     * Rebuild cadre rows for a geographic scope (office type / RO / Sub Office).
     *
     * @param  array{officeType?: string|null, orgRegionalOfficeId?: int|string|null, orgSubOfficeId?: int|string|null}  $location
     * @return list<array<string, mixed>>
     */
    private static function enrichedDataRowsForLocation(
        array $location,
        ?int $employeeTypeId = null,
        bool $allTypes = false,
        ?array $employeeTypeIds = null,
    ): array {
        $catalog = HrmsSanctionedStrengthDataCheck::staticDataset($employeeTypeId, $allTypes, $employeeTypeIds);
        $catalogTypeCode = (string) ($catalog['employeeTypeCode'] ?? '');
        $normalizedIds = HrmsSanctionedStrengthDataCheck::normalizeEmployeeTypeIds($employeeTypeIds);
        if ($catalogTypeCode === '' && ! $allTypes && $normalizedIds === []) {
            $catalogTypeCode = HrmsEmployeeTypeCatalog::CODE_REGULAR;
        }
        $postsByStrengthId = self::loadCadrePostsByStrengthId($location);
        $employeeCounts = self::preloadActiveEmployeeCountBuckets($location);
        $rows = [];

        foreach ($catalog['rows'] as $catalogRow) {
            if (($catalogRow['rowType'] ?? '') !== 'data') {
                continue;
            }

            $strengthId = (int) ($catalogRow['sanctionedStrengthId'] ?? 0);
            $posts = $postsByStrengthId[$strengthId] ?? [];
            if ($posts === []) {
                continue;
            }

            $postName = trim((string) ($catalogRow['postName'] ?? ''));
            $catalogSanctioned = (int) ($catalogRow['sanctioned'] ?? 0);
            $sortOrder = (int) ($catalogRow['serial'] ?? 0);
            $rowTypeCode = (string) ($catalogRow['employeeTypeCode'] ?? $catalogTypeCode);
            $live = self::aggregateCadreRowFromCache(
                $postName,
                $catalogSanctioned,
                $posts,
                $employeeCounts,
                $rowTypeCode,
            );

            $merged = array_merge($catalogRow, $live);
            if (trim((string) ($merged['bps'] ?? '')) === '') {
                $merged['bps'] = self::payScaleLabelFromDesignationName($postName);
            }

            $sanctioned = (int) ($merged['sanctioned'] ?? 0);
            $filled = (int) ($merged['filled'] ?? 0);
            $vacant = (int) ($merged['vacant'] ?? max(0, $sanctioned - $filled));

            $rows[] = array_merge($merged, [
                'donor' => (string) ($merged['donor'] ?? self::donorForSerial($sortOrder)),
                'cadreGroup' => (string) ($merged['cadreGroup'] ?? self::cadreGroupForSerial($sortOrder)),
                'sanctioned' => $sanctioned,
                'filled' => $filled,
                'vacant' => $vacant,
                'fillRate' => $sanctioned > 0 ? round(($filled / $sanctioned) * 100, 1) : 0.0,
            ]);
        }

        return $rows;
    }
}
