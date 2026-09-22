<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgWing;
use App\Models\HrmsQualification;
use Illuminate\Database\Eloquent\Builder;

/**
 * Employee Analytics report filter options and query helpers.
 */
final class HrmsEmployeeReportFilterCatalog
{
    /**
     * @return list<array{id: string, name: string}>
     */
    public static function designationOptions(): array
    {
        return HrmsDesignation::toFilterOptions(
            HrmsDesignation::query()
                ->active()
                ->withNonEmptyName()
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'roleLevelCode', 'orgSubSection2Id'])
        );
    }

    /**
     * Designations for the deepest selected org path (AD → DD → section → wing).
     * Prefers designations mapped to that unit; falls back to titles used by employees there.
     *
     * @param  list<string|int>  $wingIds
     * @param  list<string|int>  $sectionIds
     * @param  list<string|int>  $subSection1Ids
     * @param  list<string|int>  $subSection2Ids
     * @return list<array{id: string, name: string}>
     */
    public static function designationOptionsForOrgPath(
        array $wingIds = [],
        array $sectionIds = [],
        array $subSection1Ids = [],
        array $subSection2Ids = [],
    ): array {
        $wings = self::intIds($wingIds);
        $sections = self::expandOrgSectionIds($sectionIds);
        $dds = self::intIds($subSection1Ids);
        $ads = self::intIds($subSection2Ids);

        if ($wings === [] && $sections === [] && $dds === [] && $ads === []) {
            return [];
        }

        $mapped = HrmsDesignation::query()->active()->withNonEmptyName()->orderBy('name');

        if ($ads !== []) {
            $mapped->whereIn('orgSubSection2Id', $ads);
        } elseif ($dds !== []) {
            $mapped->whereIn('orgSubSection1Id', $dds);
        } elseif ($sections !== []) {
            $mapped->whereIn('orgSectionId', $sections);
        } else {
            $mapped->whereIn('orgWingId', $wings);
        }

        $options = HrmsDesignation::toFilterOptions(
            $mapped->get(['id', 'name', 'roleLevelCode', 'orgSubSection2Id'])
        );

        if ($options !== []) {
            return $options;
        }

        $employeeQuery = HrmsEmployee::query()->whereNotNull('designationId');
        if ($ads !== []) {
            $employeeQuery->whereIn('orgSubSection2Id', $ads);
        } elseif ($dds !== []) {
            $employeeQuery->whereIn('orgSubSection1Id', $dds);
        } elseif ($sections !== []) {
            $employeeQuery->whereIn('orgSectionId', $sections);
        } else {
            $employeeQuery->whereIn('orgWingId', $wings);
        }

        $designationIds = $employeeQuery->distinct()->pluck('designationId')->filter()->all();
        if ($designationIds === []) {
            return [];
        }

        return HrmsDesignation::toFilterOptions(
            HrmsDesignation::query()
                ->active()
                ->withNonEmptyName()
                ->whereIn('id', $designationIds)
                ->orderBy('name')
                ->get(['id', 'name', 'roleLevelCode', 'orgSubSection2Id'])
        );
    }

    /**
     * Designation filter options for Employee Analytics.
     * All designations by default; narrow by org path and/or employment-type codes when selected.
     *
     * @param  list<string|int>  $wingIds
     * @param  list<string|int>  $sectionIds
     * @param  list<string|int>  $subSection1Ids
     * @param  list<string|int>  $subSection2Ids
     * @param  list<string>  $employmentTypeCodes  filter values (codes / legacy slugs)
     * @return list<array{id: string, name: string}>
     */
    /**
     * Designation filter options for Employee Analytics.
     *
     * - No employment type selected → all active designations.
     * - Employment type(s) selected → only designations associated with those types
     *   (FK employeeTypeId and/or designation↔type pivot).
     *
     * Org path arguments are accepted for call-site compatibility but do not narrow
     * this catalog; organization is filtered on the employee query separately.
     *
     * @param  list<string|int>  $wingIds
     * @param  list<string|int>  $sectionIds
     * @param  list<string|int>  $subSection1Ids
     * @param  list<string|int>  $subSection2Ids
     * @param  list<string>  $employmentTypeCodes  filter values (codes / legacy slugs)
     * @return list<array{id: string, name: string}>
     */
    public static function designationOptionsForAnalyticsFilters(
        array $wingIds = [],
        array $sectionIds = [],
        array $subSection1Ids = [],
        array $subSection2Ids = [],
        array $employmentTypeCodes = [],
    ): array {
        unset($wingIds, $sectionIds, $subSection1Ids, $subSection2Ids);

        $typeCodes = self::employeeTypeCodesForFilter($employmentTypeCodes);
        if ($typeCodes === []) {
            return self::designationOptions();
        }

        $typeIds = HrmsEmployeeType::query()
            ->whereIn('code', $typeCodes)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($typeIds === []) {
            return [];
        }

        return HrmsDesignation::toFilterOptions(
            HrmsDesignation::query()
                ->active()
                ->withNonEmptyName()
                ->where(function (Builder $q) use ($typeIds): void {
                    $q->whereIn('employeeTypeId', $typeIds)
                        ->orWhereHas(
                            'employeeTypes',
                            fn (Builder $rel) => $rel->whereIn('hrms_employee_types.id', $typeIds),
                        );
                })
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'roleLevelCode', 'orgSubSection2Id']),
        );
    }

    /**
     * @deprecated Use designationOptions()
     *
     * @return list<array{id: string, name: string}>
     */
    public static function postNameOptions(): array
    {
        return self::designationOptions();
    }

    /**
     * Unique pay scales from the designation table (BPS, PPS, SPPS, Lump-Sum, …).
     *
     * When designation IDs are provided, only payscales used by those designations.
     * Otherwise returns every distinct active payscale.
     *
     * @param  list<string|int>  $designationIds
     * @return list<array{id: string, name: string}>
     */
    public static function bpsBandOptions(array $designationIds = []): array
    {
        $seen = [];
        $options = [];

        $query = HrmsDesignation::query()
            ->active()
            ->whereNotNull('payScaleGrade')
            ->where('payScaleGrade', '!=', '');

        $ids = self::intIds($designationIds);
        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        foreach ($query->pluck('payScaleGrade') as $grade) {
            $normalized = HrmsPayScaleGrades::normalize((string) $grade);
            if (! filled($normalized)) {
                continue;
            }

            $id = (string) $normalized;
            if (isset($seen[$id])) {
                continue;
            }

            $seen[$id] = true;
            $options[] = ['id' => $id, 'name' => $id];
        }

        usort($options, static fn (array $a, array $b): int => self::comparePayScaleGradeLabels($a['id'], $b['id']));

        return $options;
    }

    /**
     * Sort BPS numerically, then PPS, SPPS, then other labels alphabetically.
     */
    private static function comparePayScaleGradeLabels(string $a, string $b): int
    {
        $rank = static function (string $grade): array {
            if (preg_match('/^BPS-(\d+)$/i', $grade, $m)) {
                return [0, (int) $m[1], $grade];
            }
            if (preg_match('/^PPS-0*(\d+)$/i', $grade, $m)) {
                return [1, (int) $m[1], $grade];
            }
            if (preg_match('/^SPPS-/i', $grade)) {
                return [2, 0, $grade];
            }

            return [3, 0, $grade];
        };

        return $rank($a) <=> $rank($b);
    }

    /**
     * Employment-type filter options for reports / analytics.
     * AD portals only see types they own (AD-I vs AD-II).
     *
     * @return list<array{id: string, name: string}>
     */
    public static function appointmentModeOptions(?\App\Models\User $user = null): array
    {
        $query = HrmsEmployeeType::query()
            ->active()
            ->listed()
            ->orderBy('sortOrder')
            ->orderBy('name');

        $allowed = HrmsAdPortalAccess::managedEmploymentTypeCodes($user);
        if ($allowed !== null) {
            $query->whereIn('code', $allowed);
        }

        return $query
            ->get()
            ->map(fn (HrmsEmployeeType $type): array => [
                'id' => (string) $type->code,
                'name' => $type->formLabel,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function statusOptions(): array
    {
        return [
            ['id' => '', 'name' => __('All statuses')],
            ['id' => 'active', 'name' => __('Active')],
            ['id' => 'inactive', 'name' => __('Inactive')],
        ];
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function orgHeadOptions(): array
    {
        return HrmsOrgHead::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (HrmsOrgHead $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<string|int>  $headIds
     * @return list<array{id: string, name: string}>
     */
    public static function orgRegionalOfficeOptions(array $headIds = []): array
    {
        $query = HrmsOrgRegionalOffice::query()->active()->orderBy('sortOrder')->orderBy('name');
        $ids = self::intIds($headIds);
        if ($ids !== []) {
            $query->whereIn('headId', $ids);
        }

        return $query->get(['id', 'name'])
            ->map(fn (HrmsOrgRegionalOffice $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<string|int>  $regionalOfficeIds
     * @return list<array{id: string, name: string}>
     */
    public static function orgSubOfficeOptions(array $regionalOfficeIds = []): array
    {
        $query = HrmsOrgSubOffice::query()->active()->orderBy('sortOrder')->orderBy('name');
        $ids = self::intIds($regionalOfficeIds);
        if ($ids !== []) {
            $query->whereIn('regionalOfficeId', $ids);
        }

        return $query->get(['id', 'name'])
            ->map(fn (HrmsOrgSubOffice $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Wings scoped to an office type (and optional regional/sub parents).
     *
     * @param  list<string|int>  $regionalOfficeIds
     * @param  list<string|int>  $subOfficeIds
     * @return list<array{id: string, name: string}>
     */
    public static function orgWingOptionsForOfficeType(
        string $officeType,
        array $regionalOfficeIds = [],
        array $subOfficeIds = [],
    ): array {
        $scope = HrmsOfficeScope::organogramScope($officeType);
        $query = HrmsOrgWing::query()
            ->active()
            ->where('officeScope', $scope)
            ->orderBy('sortOrder')
            ->orderBy('name');

        $regionals = self::intIds($regionalOfficeIds);
        $subs = self::intIds($subOfficeIds);

        if ($officeType === HrmsOfficeScope::REGIONAL_OFFICE) {
            if ($regionals !== []) {
                $query->whereIn('regionalOfficeId', $regionals);
            } else {
                $query->whereNotNull('regionalOfficeId');
            }
        } elseif ($officeType === HrmsOfficeScope::SUB_OFFICE) {
            if ($subs !== []) {
                $query->whereIn('subOfficeId', $subs);
            } elseif ($regionals !== []) {
                $subIds = HrmsOrgSubOffice::query()
                    ->whereIn('regionalOfficeId', $regionals)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
                if ($subIds === []) {
                    return [];
                }
                $query->whereIn('subOfficeId', $subIds);
            } else {
                $query->whereNotNull('subOfficeId');
            }
        } else {
            // Head office / Admin pool share HQ wings.
            $query->where(function (Builder $q): void {
                $q->whereNotNull('headId')
                    ->orWhere(function (Builder $hq): void {
                        $hq->whereNull('regionalOfficeId')->whereNull('subOfficeId');
                    });
            });
        }

        return $query->get(['id', 'name'])
            ->map(fn (HrmsOrgWing $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    public static function applyOfficeTypeFilter($query, string $officeType): void
    {
        $officeType = trim($officeType);
        if ($officeType === '') {
            return;
        }

        if ($officeType === HrmsOfficeScope::ADMIN_POOL) {
            $query->whereHas('currentPosting', function (Builder $posting): void {
                $posting
                    ->where('isCurrent', true)
                    ->where('officeScope', HrmsOfficeScope::ADMIN_POOL);
            });

            return;
        }

        if ($officeType === HrmsOfficeScope::REGIONAL_OFFICE) {
            $query->whereNotNull('orgRegionalOfficeId')
                ->whereNull('orgSubOfficeId');

            return;
        }

        if ($officeType === HrmsOfficeScope::SUB_OFFICE) {
            $query->whereNotNull('orgSubOfficeId');

            return;
        }

        // Head office: HQ placement, excluding employees currently posted to Admin Pool.
        $query->whereNull('orgRegionalOfficeId')
            ->whereNull('orgSubOfficeId')
            ->whereDoesntHave('currentPosting', function (Builder $posting): void {
                $posting
                    ->where('isCurrent', true)
                    ->where('officeScope', HrmsOfficeScope::ADMIN_POOL);
            });
    }

    /**
     * Wings scoped by head / regional / sub parents (legacy multi-select helper).
     *
     * @param  list<string|int>  $headIds
     * @param  list<string|int>  $regionalOfficeIds
     * @param  list<string|int>  $subOfficeIds
     * @return list<array{id: string, name: string}>
     */
    public static function orgWingOptions(
        array $headIds = [],
        array $regionalOfficeIds = [],
        array $subOfficeIds = [],
    ): array {
        $query = HrmsOrgWing::query()->active()->orderBy('sortOrder')->orderBy('name');

        $heads = self::intIds($headIds);
        $regionals = self::intIds($regionalOfficeIds);
        $subs = self::intIds($subOfficeIds);

        if ($heads !== [] || $regionals !== [] || $subs !== []) {
            $query->where(function (Builder $q) use ($heads, $regionals, $subs): void {
                if ($heads !== []) {
                    $q->orWhereIn('headId', $heads);
                }
                if ($regionals !== []) {
                    $q->orWhereIn('regionalOfficeId', $regionals);
                }
                if ($subs !== []) {
                    $q->orWhereIn('subOfficeId', $subs);
                }
            });
        }

        return $query->get(['id', 'name'])
            ->map(fn (HrmsOrgWing $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<string|int>  $wingIds
     * @return list<array{id: string, name: string}>
     */
    public static function orgSectionOptions(array $wingIds = []): array
    {
        $query = HrmsOrgSection::query()->active()->orderBy('sortOrder')->orderBy('name');
        $ids = self::intIds($wingIds);
        if ($ids !== []) {
            $query->whereIn('wingId', $ids);
        }

        return $query->get(['id', 'name'])
            ->unique(static fn (HrmsOrgSection $row): string => self::normalizeLabel((string) $row->name))
            ->values()
            ->map(fn (HrmsOrgSection $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->all();
    }

    /**
     * Expand selected section IDs to every active section sharing those names
     * (e.g. four "Director" rows under different wings → all four IDs).
     *
     * @param  list<string|int>  $sectionIds
     * @return list<int>
     */
    public static function expandOrgSectionIds(array $sectionIds): array
    {
        $ids = self::intIds($sectionIds);
        if ($ids === []) {
            return [];
        }

        $names = HrmsOrgSection::query()
            ->whereIn('id', $ids)
            ->pluck('name')
            ->map(static fn ($name): string => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($names === []) {
            return $ids;
        }

        return HrmsOrgSection::query()
            ->active()
            ->whereIn('name', $names)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<string|int>  $sectionIds
     * @return list<array{id: string, name: string}>
     */
    public static function orgSubSection1Options(array $sectionIds = []): array
    {
        $query = HrmsOrgSection1::query()->active()->orderBy('sortOrder')->orderBy('name');
        $ids = self::intIds($sectionIds);
        if ($ids !== []) {
            $query->whereIn('sectionId', $ids);
        }

        return $query->get(['id', 'name'])
            ->map(fn (HrmsOrgSection1 $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<string|int>  $subSection1Ids
     * @return list<array{id: string, name: string}>
     */
    public static function orgSubSection2Options(array $subSection1Ids = []): array
    {
        $query = HrmsOrgSection2::query()->active()->orderBy('sortOrder')->orderBy('name');
        $ids = self::intIds($subSection1Ids);
        if ($ids !== []) {
            $query->whereIn('section1Id', $ids);
        }

        return $query->get(['id', 'name'])
            ->map(fn (HrmsOrgSection2 $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @deprecated Centre filter replaced by org hierarchy.
     *
     * @return list<array{id: string, name: string}>
     */
    public static function centreOptions(): array
    {
        $options = [
            ['id' => 'hq', 'name' => __('NAVTTC HQs')],
        ];

        foreach (HrmsOrgRegionalOffice::query()->orderBy('name')->get(['id', 'name']) as $office) {
            $options[] = [
                'id' => (string) $office->id,
                'name' => (string) $office->name,
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function genderOptions(): array
    {
        $options = [
            ['id' => '', 'name' => __('All genders')],
        ];
        $seen = [];

        foreach (HrmsEmployee::query()
            ->whereNotNull('gender')
            ->where('gender', '!=', '')
            ->distinct()
            ->orderBy('gender')
            ->pluck('gender') as $gender) {
            $value = strtolower(trim((string) $gender));
            if ($value === '' || isset($seen[$value])) {
                continue;
            }

            $seen[$value] = true;
            $options[] = [
                'id' => $value,
                'name' => ucfirst($value),
            ];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function qualificationOptions(): array
    {
        $options = [];
        $seen = [];

        foreach (HrmsQualification::optionsForSelect() as $id => $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $key = strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $options[] = [
                'id' => (string) $id,
                'name' => $name,
            ];
        }

        return $options;
    }

    public static function bpsMatchesBand(?int $bps, string $band): bool
    {
        if ($bps === null) {
            return false;
        }

        $band = trim($band);
        if ($band === '') {
            return false;
        }

        if (str_contains($band, '/')) {
            $parts = array_map('intval', explode('/', $band, 2));
            $min = min($parts[0], $parts[1] ?? $parts[0]);
            $max = max($parts[0], $parts[1] ?? $parts[0]);

            return $bps >= $min && $bps <= $max;
        }

        if (preg_match('/^\d+$/', $band)) {
            return $bps === (int) $band;
        }

        $normalized = HrmsPayScaleGrades::normalize($band);
        $fromNormalized = HrmsNavttcRoleLevels::parseBpsFromLevel($normalized);

        return $fromNormalized !== null && $bps === $fromNormalized;
    }

    /**
     * Whether a stored payScaleGrade matches a BPS-scale filter value
     * (numeric band, BPS-N, PPS-NN, SPPS-*, Lump-Sum Pay, …).
     */
    public static function payScaleGradeMatchesFilter(?string $grade, string $filter): bool
    {
        $filter = trim($filter);
        if ($filter === '' || ! filled($grade)) {
            return false;
        }

        $normalizedGrade = HrmsPayScaleGrades::normalize((string) $grade);
        if (! filled($normalizedGrade)) {
            return false;
        }

        if (str_contains($filter, '/')) {
            $bps = HrmsNavttcRoleLevels::parseBpsFromLevel($normalizedGrade);

            return self::bpsMatchesBand($bps, $filter);
        }

        if (preg_match('/^\d+$/', $filter)) {
            return HrmsNavttcRoleLevels::parseBpsFromLevel($normalizedGrade) === (int) $filter;
        }

        $normalizedFilter = HrmsPayScaleGrades::normalize($filter);
        if (! filled($normalizedFilter)) {
            return false;
        }

        return strcasecmp($normalizedGrade, $normalizedFilter) === 0;
    }

    /**
     * @param  list<string>  $bands
     */
    public static function bpsMatchesAnyBand(?int $bps, array $bands): bool
    {
        if ($bps === null || $bands === []) {
            return false;
        }

        foreach ($bands as $band) {
            if (self::bpsMatchesBand($bps, (string) $band)) {
                return true;
            }
        }

        return false;
    }

    public static function resolveEmployeeBps(HrmsEmployee $employee): ?int
    {
        $fromEmployee = HrmsNavttcRoleLevels::parseBpsFromLevel($employee->payScaleGrade);
        if ($fromEmployee !== null) {
            return $fromEmployee;
        }

        $fromDesignation = HrmsNavttcRoleLevels::parseBpsFromLevel($employee->designation?->payScaleGrade);
        if ($fromDesignation !== null) {
            return $fromDesignation;
        }

        $role = HrmsNavttcRoleLevels::get($employee->roleLevelCode);
        if ($role !== null) {
            return (int) $role['bps'];
        }

        return null;
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     * @param  list<string>  $bands
     */
    public static function applyBpsBandFilters($query, array $bands): void
    {
        if ($bands === []) {
            return;
        }

        $designationIds = self::designationIdsMatchingBands($bands);
        $roleCodes = array_values(array_filter(
            self::roleLevelCodesMatchingBands($bands),
            static fn (string $code): bool => ! in_array($code, [
                HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
                HrmsNavttcRoleLevels::ROLE_ASSISTANT,
            ], true),
        ));

        $query->where(function (Builder $outer) use ($bands, $designationIds, $roleCodes): void {
            if ($designationIds !== []) {
                $outer->orWhereIn('designationId', $designationIds);
            }

            foreach ($bands as $band) {
                $outer->orWhere(function (Builder $inner) use ($band): void {
                    self::applyEmployeePayScaleGradeConstraint($inner, (string) $band);
                });
            }

            if ($roleCodes !== []) {
                $outer->orWhere(function (Builder $roleQuery) use ($roleCodes): void {
                    $roleQuery
                        ->whereIn('roleLevelCode', $roleCodes)
                        ->where(function (Builder $withoutBps): void {
                            $withoutBps
                                ->where(function (Builder $emptyEmployeeGrade): void {
                                    $emptyEmployeeGrade
                                        ->whereNull('payScaleGrade')
                                        ->orWhere('payScaleGrade', '');
                                })
                                ->where(function (Builder $noDesignationBps): void {
                                    $noDesignationBps
                                        ->whereNull('designationId')
                                        ->orWhereHas('designation', function (Builder $designationQuery): void {
                                            $designationQuery->where(function (Builder $gradeQuery): void {
                                                $gradeQuery
                                                    ->whereNull('payScaleGrade')
                                                    ->orWhere('payScaleGrade', '');
                                            });
                                        });
                                });
                        });
                });
            }

            if ($designationIds === [] && $roleCodes === []) {
                $outer->orWhereRaw('0 = 1');
            }
        });
    }

    /**
     * @param  Builder<HrmsEmployee>  $query
     */
    private static function applyEmployeePayScaleGradeConstraint($query, string $band): void
    {
        $band = trim($band);
        if ($band === '') {
            $query->whereRaw('0 = 1');

            return;
        }

        if (str_contains($band, '/')) {
            $parts = array_map('intval', explode('/', $band, 2));
            $min = min($parts[0], $parts[1] ?? $parts[0]);
            $max = max($parts[0], $parts[1] ?? $parts[0]);

            $query->where(function (Builder $gradeQuery) use ($min, $max): void {
                for ($bps = $min; $bps <= $max; $bps++) {
                    $gradeQuery
                        ->orWhere('payScaleGrade', 'like', '%BPS '.$bps.'%')
                        ->orWhere('payScaleGrade', 'like', '%BPS-'.$bps.'%')
                        ->orWhere('payScaleGrade', (string) $bps);
                }
            });

            return;
        }

        if (preg_match('/^\d+$/', $band)) {
            $bps = (int) $band;
            $query->where(function (Builder $gradeQuery) use ($bps): void {
                $gradeQuery
                    ->where('payScaleGrade', 'like', '%BPS '.$bps.'%')
                    ->orWhere('payScaleGrade', 'like', '%BPS-'.$bps.'%')
                    ->orWhere('payScaleGrade', (string) $bps)
                    ->orWhere('payScaleGrade', 'BPS-'.$bps);
            });

            return;
        }

        $normalized = HrmsPayScaleGrades::normalize($band);
        if (! filled($normalized)) {
            $query->whereRaw('0 = 1');

            return;
        }

        $variants = array_values(array_unique(array_filter([
            $normalized,
            $band,
            // Common storage variants for padded BPS / PPS.
            preg_match('/^BPS-(\d+)$/i', $normalized, $m) ? 'BPS-'.str_pad($m[1], 2, '0', STR_PAD_LEFT) : null,
            preg_match('/^PPS-(\d+)$/i', $normalized, $m) ? 'PPS-'.(int) $m[1] : null,
        ])));

        $query->where(function (Builder $gradeQuery) use ($variants): void {
            foreach ($variants as $variant) {
                $gradeQuery->orWhere('payScaleGrade', $variant);
            }
        });
    }

    public static function appointmentModeLabel(HrmsEmployee $employee): string
    {
        $type = $employee->employeeType;
        if (! $type instanceof HrmsEmployeeType) {
            return '—';
        }

        return filled($type->name) ? (string) $type->name : $type->categoryLabel();
    }

    public static function centreLabel(HrmsEmployee $employee): string
    {
        return self::officePathLabel($employee);
    }

    public static function officePathLabel(HrmsEmployee $employee): string
    {
        $parts = array_values(array_filter([
            $employee->orgHead?->name,
            $employee->orgRegionalOffice?->name,
            $employee->orgSubOffice?->name,
            $employee->orgWing?->name,
            $employee->orgSection?->name,
            $employee->orgSubSection1?->name,
            $employee->orgSubSection2?->name,
        ], static fn ($v): bool => filled($v)));

        if ($parts !== []) {
            return implode(' › ', $parts);
        }

        if (filled($employee->orgRegionalOfficeId)) {
            return __('Regional office');
        }

        return __('NAVTTC HQs');
    }

    public static function bpsLabel(HrmsEmployee $employee): string
    {
        $bps = self::resolveEmployeeBps($employee);

        return $bps !== null ? (string) $bps : '—';
    }

    /**
     * @param  list<string>  $selectedModes
     * @return list<string>
     */
    public static function employeeTypeCodesForFilter(array $selectedModes): array
    {
        if ($selectedModes === []) {
            return [];
        }

        $legacySlugs = ['regular', 'deputation', 'contract', 'charge'];
        $codes = [];

        foreach ($selectedModes as $mode) {
            $key = strtolower(trim((string) $mode));

            if (in_array($key, $legacySlugs, true)) {
                $codes = array_merge($codes, match ($key) {
                    'regular' => ['regular', 'promotion'],
                    'deputation' => ['deputation'],
                    'contract' => ['contract_psdp', 'contract_spps', 'short_term_expert'],
                    'charge' => ['resource_person'],
                    default => [],
                });
            } else {
                $codes[] = $key;
            }
        }

        return array_values(array_unique($codes));
    }

    /**
     * @param  list<string>  $selectedDesignationIds
     * @return list<int>
     */
    public static function designationIdsFromFilter(array $selectedDesignationIds): array
    {
        return self::intIds($selectedDesignationIds);
    }

    /**
     * @param  list<string>  $selectedPosts
     * @return list<int>
     */
    public static function designationIdsMatchingPosts(array $selectedPosts): array
    {
        // Backward compatible: treat values as designation IDs when numeric.
        $asIds = self::intIds($selectedPosts);
        if ($asIds !== [] && count($asIds) === count($selectedPosts)) {
            return $asIds;
        }

        if ($selectedPosts === []) {
            return [];
        }

        return HrmsDesignation::query()
            ->active()
            ->get(['id', 'name'])
            ->filter(fn (HrmsDesignation $designation): bool => self::postMatchesAny(
                (string) $designation->name,
                $selectedPosts,
            ))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public static function postMatchesSelection(string $designationName, string $postName): bool
    {
        $designation = self::normalizeLabel($designationName);
        $post = self::normalizeLabel($postName);

        if ($designation === '' || $post === '') {
            return false;
        }

        if ($designation === $post) {
            return true;
        }

        if (str_contains($designation, $post)) {
            return self::postPatternMatches($designation, $post);
        }

        return false;
    }

    /**
     * @param  list<string>  $selectedPosts
     */
    public static function postMatchesAny(string $designationName, array $selectedPosts): bool
    {
        if ($selectedPosts === []) {
            return true;
        }

        foreach ($selectedPosts as $post) {
            if (self::postMatchesSelection($designationName, (string) $post)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $bands
     * @return list<string>
     */
    public static function roleLevelCodesMatchingBands(array $bands): array
    {
        if ($bands === []) {
            return [];
        }

        $codes = [];
        foreach (HrmsNavttcRoleLevels::all() as $code => $role) {
            if (self::bpsMatchesAnyBand((int) $role['bps'], $bands)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /**
     * @param  list<string>  $bands
     * @return list<int>
     */
    public static function designationIdsMatchingBands(array $bands): array
    {
        if ($bands === []) {
            return [];
        }

        return HrmsDesignation::query()
            ->active()
            ->get(['id', 'payScaleGrade'])
            ->filter(function (HrmsDesignation $designation) use ($bands): bool {
                foreach ($bands as $band) {
                    if (self::payScaleGradeMatchesFilter($designation->payScaleGrade, (string) $band)) {
                        return true;
                    }
                }

                return false;
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Ordered export keys for the Resource Person / SPPS downloadable report.
     *
     * @return list<string>
     */
    public static function resourcePersonSppsExportColumnKeys(): array
    {
        return [
            'srNo',
            'rpName',
            'rpDesignation',
            'joiningDate',
            'dateOfExpiry',
            'rpPlaceOfPosting',
            'rpSection',
        ];
    }

    /**
     * True when the employment-type filter resolves to Resource Person and/or Contract (SPPS).
     *
     * @param  list<string>  $employmentTypeCodes
     */
    public static function isResourcePersonOrSppsFilter(array $employmentTypeCodes): bool
    {
        $codes = self::employeeTypeCodesForFilter($employmentTypeCodes);

        return count(array_intersect($codes, ['resource_person', 'contract_spps'])) > 0;
    }

    /**
     * Export column catalog — modules (employee actions + personal info + RP/SPPS report).
     *
     * @return list<array{key: string, label: string, group: string}>
     */
    public static function exportColumnCatalog(): array
    {
        $g = static fn (string $group, string $key, string $label): array => [
            'key' => $key,
            'label' => __($label),
            'group' => __($group),
        ];

        return [
            // 1. Personal information (hrms_employees) — same fields as the employee form
            $g('Personal information', 'fullName', 'Full Name'),
            $g('Personal information', 'empNumber', 'File Number'),
            $g('Personal information', 'employeeCode', 'Employee code'),
            $g('Personal information', 'fatherName', "Father's name"),
            $g('Personal information', 'maritalStatus', 'Marital status'),
            $g('Personal information', 'spouseName', 'Spouse Name'),
            $g('Personal information', 'spouseInService', 'Whether spouse is in-service?'),
            $g('Personal information', 'spouseDepartment', 'Name of department with city'),
            $g('Personal information', 'email', 'Email Address (Personal)'),
            $g('Personal information', 'officialEmail', 'Email Address (Official) (If any)'),
            $g('Personal information', 'phone', 'Mobile Number'),
            $g('Personal information', 'officePhone', 'Office Phone No. (If any)'),
            $g('Personal information', 'emergencyContactNumber', 'Emergency contact number'),
            $g('Personal information', 'emergencyContactName', 'Name of the person to contact in case of emergency'),
            $g('Personal information', 'emergencyContactRelationship', 'Relationship'),
            $g('Personal information', 'dualNationality', 'Dual Nationality'),
            $g('Personal information', 'dualNationalityCountry', 'Name of the Country'),
            $g('Personal information', 'cnic', 'CNIC No.'),
            $g('Personal information', 'passportNo', 'Passport No. (Optional)'),
            $g('Personal information', 'dateOfBirth', 'Date of Birth'),
            $g('Personal information', 'domicileProvinceId', 'Domicile (Province)'),
            $g('Personal information', 'domicileDistrictId', 'Domicile (District)'),
            $g('Personal information', 'placeOfBirth', 'Place of Birth'),
            $g('Personal information', 'gender', 'Gender'),
            $g('Personal information', 'bloodGroup', 'Blood group'),
            $g('Personal information', 'chronicDisease', 'Chronic Disease (if any)'),
            $g('Personal information', 'address', 'Residential/Postal Address'),
            $g('Personal information', 'permanentAddress', 'Permanent Address'),
            $g('Personal information', 'bankBranchName', 'Bank / Branch Name'),
            $g('Personal information', 'accountNumberIban', 'Account Number (IBAN)'),
            $g('Personal information', 'accountTitle', 'Title of Account'),

            // 2. Posting
            $g('Posting', 'designationId', 'Designation'),
            $g('Posting', 'payScaleGrade', 'Pay scale'),
            $g('Posting', 'employeeTypeId', 'Employment type'),
            $g('Posting', 'status', 'Status'),
            $g('Posting', 'posting.placeOfPosting', 'Place of posting'),
            $g('Posting', 'posting.officeScope', 'Office type'),
            $g('Posting', 'posting.dateFrom', 'Posting from'),
            $g('Posting', 'posting.dateTo', 'Posting to'),
            $g('Posting', 'posting.duration', 'Posting duration'),
            $g('Posting', 'posting.workingAsDesignation', 'Working as designation'),
            $g('Posting', 'posting.sanctionedDesignation', 'Sanctioned designation'),

            // 3. Service records
            $g('Service records', 'service.sanctionedDesignation', 'Sanctioned designation'),
            $g('Service records', 'service.workingAsDesignation', 'Working as designation'),
            $g('Service records', 'service.dateFrom', 'From date'),
            $g('Service records', 'service.dateTo', 'To date'),
            $g('Service records', 'service.isCurrent', 'Is current'),

            // 4. Extension
            $g('Extension', 'extension.periodFrom', 'Period from'),
            $g('Extension', 'extension.periodTo', 'Period to'),
            $g('Extension', 'extension.extensionFrom', 'Extension from'),
            $g('Extension', 'extension.extensionTo', 'Extension to'),
            $g('Extension', 'extension.status', 'Extension status'),

            // 5. Transfer
            $g('Transfer', 'transfer.orderNumber', 'Order number'),
            $g('Transfer', 'transfer.orderDate', 'Order date'),
            $g('Transfer', 'transfer.effectiveDate', 'Effective date'),
            $g('Transfer', 'transfer.reason', 'Reason'),
            $g('Transfer', 'transfer.status', 'Transfer status'),
            $g('Transfer', 'transfer.remarks', 'Remarks'),
            $g('Transfer', 'transfer.fromOfficeScope', 'From office type'),
            $g('Transfer', 'transfer.toOfficeScope', 'To office type'),

            // 6. Death case
            $g('Death case', 'death.dateOfDeath', 'Date of death'),
            $g('Death case', 'death.placeOfDeath', 'Place of death'),
            $g('Death case', 'death.causeOfDeath', 'Cause of death'),
            $g('Death case', 'death.deathCertificateNo', 'Death certificate no'),
            $g('Death case', 'death.intimationDate', 'Intimation date'),
            $g('Death case', 'death.caseReference', 'Case reference'),
            $g('Death case', 'death.nextOfKinName', 'Next of kin name'),
            $g('Death case', 'death.nextOfKinRelation', 'Next of kin relation'),
            $g('Death case', 'death.nextOfKinContact', 'Next of kin contact'),
            $g('Death case', 'death.remarks', 'Remarks'),

            // 7. Disciplinary
            $g('Disciplinary proceedings', 'disciplinary.actionType', 'Action type'),
            $g('Disciplinary proceedings', 'disciplinary.actionDate', 'Action date'),
            $g('Disciplinary proceedings', 'disciplinary.authority', 'Authority'),
            $g('Disciplinary proceedings', 'disciplinary.penalty', 'Penalty'),
            $g('Disciplinary proceedings', 'disciplinary.remarks', 'Remarks'),

            // 8. Deputation
            $g('Deputation', 'deputation.parentOffice', 'Parent office'),
            $g('Deputation', 'deputation.parentOfficeDesignation', 'Parent office designation'),
            $g('Deputation', 'deputation.parentOfficePayScale', 'Parent office pay scale'),
            $g('Deputation', 'deputation.dateOfJoiningInNavttc', 'Joining in NAVTTC'),
            $g('Deputation', 'deputation.dateOfCompletionOfDeputation', 'Completion of deputation'),
            $g('Deputation', 'deputation.initialDeputationPeriodYears', 'Initial period (years)'),
            $g('Deputation', 'deputation.deputationFileNo', 'Deputation file no'),
            $g('Deputation', 'deputation.deputationTermNumber', 'Term number'),
            $g('Deputation', 'deputation.status', 'Deputation status'),

            // 9. Education
            $g('Education', 'qualificationId', 'Qualification'),
            $g('Education', 'education.degreeName', 'Degree name'),
            $g('Education', 'education.specialization', 'Specialization'),
            $g('Education', 'education.technicalQualification', 'Technical qualification'),

            // 10. Training
            $g('Training', 'training.title', 'Training title'),
            $g('Training', 'training.locationType', 'Location type'),
            $g('Training', 'training.organizedBy', 'Organized by'),
            $g('Training', 'training.countryCity', 'Country / city'),
            $g('Training', 'training.dateFrom', 'Training from'),
            $g('Training', 'training.dateTo', 'Training to'),

            // 11. Documents
            $g('Documents', 'document.documentType', 'Document type'),
            $g('Documents', 'document.fileName', 'File name'),

            // 12. House requisition
            $g('House requisition', 'house.typeOfAccommodation', 'Type of accommodation'),
            $g('House requisition', 'house.accommodationAllottedBy', 'Allotted by'),
            $g('House requisition', 'house.allottedAccommodationAddress', 'Allotted address'),
            $g('House requisition', 'house.hiringType', 'Hiring type'),
            $g('House requisition', 'house.nameOfOwner', 'Owner name'),
            $g('House requisition', 'house.hiredHouseAddress', 'Hired house address'),
            $g('House requisition', 'house.hiringRate', 'Hiring rate'),
            $g('House requisition', 'house.standardRentRatePerMonth', 'Standard rent / month'),
            $g('House requisition', 'house.startDateOfLeaseAgreement', 'Lease start'),
            $g('House requisition', 'house.endDateOfLeaseAgreement', 'Lease end'),

            // 13. Medical reimbursement
            $g('Medical reimbursement', 'medical.reimbursementAmount', 'Reimbursement amount'),
            $g('Medical reimbursement', 'medical.dateOfSanction', 'Date of sanction'),
            $g('Medical reimbursement', 'medical.natureOfTreatment', 'Nature of treatment'),
            $g('Medical reimbursement', 'medical.designation', 'Designation (claim)'),
            $g('Medical reimbursement', 'medical.payScaleGrade', 'Pay scale (claim)'),
            $g('Medical reimbursement', 'medical.employmentType', 'Employment type (claim)'),

            // 14. Resource Person / SPPS downloadable report (dedicated keys to avoid catalog clashes)
            $g('Resource Person / SPPS', 'srNo', 'Sr. #'),
            $g('Resource Person / SPPS', 'rpName', 'Name'),
            $g('Resource Person / SPPS', 'rpDesignation', 'Designation'),
            $g('Resource Person / SPPS', 'joiningDate', 'Date of Joining'),
            $g('Resource Person / SPPS', 'dateOfExpiry', 'Date of Expiry'),
            $g('Resource Person / SPPS', 'rpPlaceOfPosting', 'Place of posting'),
            $g('Resource Person / SPPS', 'rpSection', 'Section'),
        ];
    }

    /**
     * @return list<string>
     */
    public static function defaultExportColumns(): array
    {
        return [];
    }

    /**
     * @param  list<string>  $selectedKeys
     * @return array{headers: list<string>, values: list<string>}
     */
    public static function exportRow(HrmsEmployee $employee, array $selectedKeys, int $rowIndex = 0): array
    {
        $catalog = collect(self::exportColumnCatalog())->keyBy('key');
        $headers = [];
        $values = [];

        foreach ($selectedKeys as $key) {
            $meta = $catalog->get($key);
            if (! is_array($meta)) {
                continue;
            }
            $headers[] = (string) $meta['label'];
            $values[] = self::exportCellValue($employee, $key, $rowIndex);
        }

        return ['headers' => $headers, 'values' => $values];
    }

    public static function exportCellValue(HrmsEmployee $employee, string $key, int $rowIndex = 0): string
    {
        if ($key === 'srNo') {
            return $rowIndex > 0 ? (string) $rowIndex : '';
        }

        if (str_contains($key, '.')) {
            [$module, $field] = explode('.', $key, 2);

            return self::moduleCellValue($employee, $module, $field);
        }

        $boolLabel = static function (mixed $value): string {
            if ($value === null || $value === '') {
                return '';
            }

            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? __('Yes') : __('No');
        };

        $yesNoLabel = static function (mixed $value): string {
            return match ((string) $value) {
                'yes' => __('Yes'),
                'no' => __('No'),
                default => $value === null || $value === '' ? '' : (string) $value,
            };
        };

        $maritalStatusLabel = static function (mixed $value): string {
            return match ((string) $value) {
                'married', 'yes' => __('Married'),
                'single', 'no' => __('Single'),
                default => $value === null || $value === '' ? '' : ucfirst((string) $value),
            };
        };

        return match ($key) {
            'employeeCode' => (string) ($employee->employeeCode ?? ''),
            'empNumber' => (string) ($employee->empNumber ?? ''),
            'fullName' => (string) ($employee->full_name ?? $employee->fullName ?? ''),
            'fatherName' => (string) ($employee->fatherName ?? ''),
            'maritalStatus' => $maritalStatusLabel($employee->maritalStatus ?? null),
            'spouseName' => (string) ($employee->spouseName ?? ''),
            'spouseInService' => $yesNoLabel($employee->spouseInService ?? null),
            'spouseDepartment' => (string) ($employee->spouseDepartment ?? ''),
            'email' => (string) ($employee->email ?? ''),
            'officialEmail' => (string) ($employee->officialEmail ?? ''),
            'phone' => (string) ($employee->phone ?? ''),
            'officePhone' => (string) ($employee->officePhone ?? ''),
            'emergencyContactNumber' => (string) ($employee->emergencyContactNumber ?? ''),
            'emergencyContactName' => (string) ($employee->emergencyContactName ?? ''),
            'emergencyContactRelationship' => (string) ($employee->emergencyContactRelationship ?? ''),
            'dualNationality' => $yesNoLabel($employee->dualNationality ?? null),
            'dualNationalityCountry' => (string) ($employee->dualNationalityCountry ?? ''),
            'cnic' => (string) ($employee->cnic ?? ''),
            'passportNo' => (string) ($employee->passportNo ?? ''),
            'dateOfBirth' => self::formatDate($employee->dateOfBirth ?? null),
            'domicileProvinceId' => (string) ($employee->domicileProvince?->provinceName ?? ''),
            'domicileDistrictId' => (string) ($employee->domicileDistrict?->districtName ?? ''),
            'placeOfBirth' => (string) ($employee->placeOfBirth ?? ''),
            'gender' => filled($employee->gender) ? ucfirst((string) $employee->gender) : '',
            'bloodGroup' => (string) ($employee->bloodGroup ?? ''),
            'chronicDisease' => (string) ($employee->chronicDisease ?? ''),
            'address' => (string) ($employee->address ?? ''),
            'permanentAddress' => (string) ($employee->permanentAddress ?? ''),
            'bankBranchName' => (string) ($employee->bankBranchName ?? ''),
            'accountNumberIban' => (string) ($employee->accountNumberIban ?? ''),
            'accountTitle' => (string) ($employee->accountTitle ?? ''),
            'designationId' => (string) ($employee->designation?->name ?? ''),
            'payScaleGrade' => (string) ($employee->payScaleGrade ?? ''),
            'employeeTypeId' => (string) ($employee->employeeType?->name ?? ''),
            'status' => ucfirst((string) ($employee->status ?? '')),
            'qualificationId' => (string) ($employee->hrQualification?->name ?? ''),
            'isActive' => $boolLabel($employee->isActive ?? null),
            'rpName' => (string) ($employee->full_name ?? $employee->fullName ?? ''),
            'rpDesignation' => (string) ($employee->designation?->name ?? ''),
            'joiningDate' => self::formatDate($employee->joiningDate ?? null),
            'dateOfExpiry' => self::formatDate($employee->dateOfRetirement ?? null),
            'rpPlaceOfPosting' => (string) (($employee->currentPosting ?? $employee->postings?->first())?->placeOfPosting ?? ''),
            'rpSection' => (string) ($employee->orgSection?->name ?? ''),
            default => '',
        };
    }

    private static function moduleCellValue(HrmsEmployee $employee, string $module, string $field): string
    {
        $record = match ($module) {
            'posting' => $employee->currentPosting ?? $employee->postings?->first(),
            'service' => $employee->serviceRecords?->first(),
            'extension' => $employee->appointmentPeriods?->sortByDesc('id')->first(),
            'transfer' => $employee->transfers?->sortByDesc('id')->first(),
            'death' => $employee->deathCases?->sortByDesc('id')->first(),
            'disciplinary' => $employee->disciplinaryActions?->first(),
            'deputation' => $employee->deputations?->sortByDesc('id')->first(),
            'education' => $employee->educations?->sortByDesc('id')->first(),
            'training' => $employee->trainings?->first(),
            'document' => $employee->documents?->sortByDesc('id')->first(),
            'house' => $employee->houseRequisitions?->sortByDesc('id')->first(),
            'medical' => $employee->medicalReimbursements?->sortByDesc('id')->first(),
            default => null,
        };

        if ($record === null) {
            return '';
        }

        $value = $record->{$field} ?? null;

        if ($value instanceof \DateTimeInterface) {
            return self::formatDate($value);
        }

        if (is_bool($value)) {
            return $value ? __('Yes') : __('No');
        }

        if ($module === 'education' && $field === 'qualificationId') {
            return (string) ($record->qualification?->name ?? $value ?? '');
        }

        if ($module === 'posting' && $field === 'designationId') {
            return (string) ($record->designation?->name ?? $value ?? '');
        }

        return $value === null ? '' : (string) $value;
    }

    private static function formatDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        try {
            return \Illuminate\Support\Carbon::parse($value)->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    /**
     * @param  list<string|int>  $values
     * @return list<int>
     */
    private static function intIds(array $values): array
    {
        $ids = [];
        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }
            if (! is_numeric($value)) {
                continue;
            }
            $ids[] = (int) $value;
        }

        return array_values(array_unique($ids));
    }

    private static function normalizeLabel(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return $value;
    }

    private static function postPatternMatches(string $designation, string $post): bool
    {
        return match ($post) {
            'director' => (bool) preg_match('/\bdirector\b/', $designation)
                && ! preg_match('/general|deputy|assistant|executive/', $designation),
            'director general' => (bool) preg_match('/director general|\bdg\b/', $designation)
                && ! preg_match('/deputy|assistant|executive/', $designation),
            'deputy director' => (bool) preg_match('/deputy director|dy\.?\s*director|\bdd\b/', $designation)
                && ! preg_match('/assistant/', $designation),
            'assistant director' => (bool) preg_match('/assistant director|\bad\b/', $designation),
            'executive director' => (bool) preg_match('/executive director/', $designation)
                && ! preg_match('/general|deputy|assistant/', $designation),
            'assistant' => ($designation === 'assistant' || str_starts_with($designation, 'assistant '))
                && ! preg_match('/director|general|deputy|executive|accounts|private/', $designation),
            default => str_contains($designation, $post),
        };
    }
}
