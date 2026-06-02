<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgWing;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Performance is scoped by organogram: Wing → Section → DD → AD.
 * Chairman and Executive Director have HQ-wide access (all wings / sections / units).
 */
final class HrmsPerformanceHierarchy
{
    /** @var list<string> */
    public const HQ_WIDE_ACCESS_ROLES = [
        HrmsNavttcRoleLevels::ROLE_CHAIRMAN,
        HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
    ];

    /** @var array<string, string> */
    private const SUBORDINATE_ROLE = [
        HrmsNavttcRoleLevels::ROLE_CHAIRMAN => HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
        HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR => HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
        HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => HrmsNavttcRoleLevels::ROLE_DIRECTOR,
        HrmsNavttcRoleLevels::ROLE_DIRECTOR => HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
        HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
        HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
        HrmsNavttcRoleLevels::ROLE_ASSISTANT => HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
    ];

    public static function hasHqWideAccess(?string $roleLevelCode): bool
    {
        return $roleLevelCode !== null
            && in_array($roleLevelCode, self::HQ_WIDE_ACCESS_ROLES, true);
    }

    public static function reviewerHasHqWideAccess(?User $user, ?HrmsEmployee $reviewer = null): bool
    {
        if ($reviewer === null) {
            $empId = HrmsLeaveAccess::authEmployeeId($user);
            $reviewer = $empId ? HrmsEmployee::query()->find($empId) : null;
        }

        if ($reviewer && self::hasHqWideAccess($reviewer->roleLevelCode)) {
            return true;
        }

        if ($user !== null && Hrms::systemId()) {
            return $user->hasRoleInSystem(['ORG_EXECUTIVE_DIRECTOR', 'ORG_CHAIRMAN'], Hrms::systemId());
        }

        return false;
    }

    public static function canManageEmployee(int $reviewerEmployeeId, int $targetEmployeeId): bool
    {
        if ($reviewerEmployeeId === $targetEmployeeId) {
            return false;
        }

        $reviewer = HrmsEmployee::query()->find($reviewerEmployeeId);
        $target = HrmsEmployee::query()->find($targetEmployeeId);

        if (! $reviewer || ! $target || ! $target->isActive) {
            return false;
        }

        if (self::hasHqWideAccess($reviewer->roleLevelCode)) {
            return self::isSubordinateInHqTree($reviewer, $target);
        }

        if ((int) $target->managerId === $reviewerEmployeeId) {
            return self::sharesOrganogramBranch($reviewer, $target);
        }

        $subRole = self::subordinateRoleCode($reviewer->roleLevelCode);
        if ($subRole === null || $target->roleLevelCode !== $subRole) {
            return false;
        }

        return self::targetInReviewerOrgScope($reviewer, $target);
    }

    /**
     * @return Collection<int, HrmsEmployee>
     */
    public static function manageableEmployees(int $reviewerEmployeeId, bool $includeHrAll = false): Collection
    {
        if ($includeHrAll) {
            return HrmsEmployee::query()
                ->where('isActive', true)
                ->where('status', 'active')
                ->with(['orgWing', 'orgSection', 'orgSubSection1', 'orgSubSection2'])
                ->orderBy('lastName')
                ->orderBy('firstName')
                ->get();
        }

        $reviewer = HrmsEmployee::query()->find($reviewerEmployeeId);
        if (! $reviewer) {
            return collect();
        }

        if (self::hasHqWideAccess($reviewer->roleLevelCode)) {
            return self::hqWideManageableEmployees($reviewer);
        }

        $ids = collect();

        HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->where('managerId', $reviewerEmployeeId)
            ->pluck('id')
            ->each(function (int $id) use ($reviewer, &$ids): void {
                $target = HrmsEmployee::query()->find($id);
                if ($target && self::sharesOrganogramBranch($reviewer, $target)) {
                    $ids->push($id);
                }
            });

        $subRole = self::subordinateRoleCode($reviewer->roleLevelCode);
        if ($subRole !== null) {
            $ids = $ids->merge(
                self::hierarchySubordinateQuery($reviewer, $subRole)->pluck('id'),
            )->unique();
        }

        if ($ids->isEmpty()) {
            return collect();
        }

        return HrmsEmployee::query()
            ->with(['orgWing', 'orgSection', 'orgSubSection1', 'orgSubSection2'])
            ->whereIn('id', $ids)
            ->orderBy('lastName')
            ->orderBy('firstName')
            ->get();
    }

    /**
     * @return Collection<int, HrmsOrgWing>
     */
    public static function wingFilterOptions(?int $reviewerEmployeeId): Collection
    {
        $reviewer = $reviewerEmployeeId
            ? HrmsEmployee::query()->find($reviewerEmployeeId)
            : null;

        $query = HrmsOrgWing::query()->orderBy('sortOrder')->orderBy('name');

        if ($reviewer?->orgHeadId) {
            $query->where('headId', $reviewer->orgHeadId);
        }

        return $query->get();
    }

    /**
     * @return Collection<int, \App\Models\HrmsOrgSection>
     */
    public static function sectionFilterOptions(?int $wingId): Collection
    {
        if (! $wingId) {
            return collect();
        }

        return \App\Models\HrmsOrgSection::query()
            ->where('wingId', $wingId)
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get();
    }

    public static function subordinateRoleCode(?string $reviewerRoleCode): ?string
    {
        if (! $reviewerRoleCode) {
            return null;
        }

        return self::SUBORDINATE_ROLE[$reviewerRoleCode] ?? null;
    }

    public static function subordinateRoleLabel(?string $reviewerRoleCode): ?string
    {
        $code = self::subordinateRoleCode($reviewerRoleCode);

        return $code ? HrmsNavttcRoleLevels::get($code)['title'] ?? $code : null;
    }

    public static function orgScopeDescription(?int $reviewerEmployeeId): ?string
    {
        if (! $reviewerEmployeeId) {
            return null;
        }

        $reviewer = HrmsEmployee::query()
            ->with(['orgWing', 'orgSection', 'orgSubSection1', 'orgSubSection2'])
            ->find($reviewerEmployeeId);

        if (! $reviewer) {
            return null;
        }

        if (self::hasHqWideAccess($reviewer->roleLevelCode)) {
            return __('HQ-wide access') . ' · ' . __('All wings, sections, DD and AD units under Head Office');
        }

        $parts = [];

        if ($reviewer->orgWing) {
            $parts[] = __('Wing').': '.$reviewer->orgWing->name;
        }

        if ($reviewer->orgSection) {
            $parts[] = __('Section').': '.$reviewer->orgSection->name;
        }

        if ($reviewer->orgSubSection1) {
            $parts[] = __('DD unit').': '.$reviewer->orgSubSection1->name;
        }

        if ($reviewer->orgSubSection2) {
            $parts[] = __('AD unit').': '.$reviewer->orgSubSection2->name;
        }

        $sub = self::subordinateRoleLabel($reviewer->roleLevelCode);
        if ($sub) {
            $parts[] = __('Reviews').': '.$sub;
        }

        return $parts !== [] ? implode(' · ', $parts) : null;
    }

    /**
     * @return Collection<int, HrmsEmployee>
     */
    private static function hqWideManageableEmployees(HrmsEmployee $reviewer): Collection
    {
        $reviewerOrder = self::roleOrder($reviewer->roleLevelCode);

        $query = HrmsEmployee::query()
            ->with(['orgWing', 'orgSection', 'orgSubSection1', 'orgSubSection2'])
            ->where('isActive', true)
            ->where('status', 'active')
            ->where('id', '!=', $reviewer->id);

        if ($reviewer->orgHeadId) {
            $query->where('orgHeadId', $reviewer->orgHeadId);
        }

        return $query
            ->orderBy('lastName')
            ->orderBy('firstName')
            ->get()
            ->filter(fn (HrmsEmployee $employee): bool => self::isSubordinateInHqTree($reviewer, $employee));
    }

    private static function isSubordinateInHqTree(HrmsEmployee $reviewer, HrmsEmployee $target): bool
    {
        if (! $target->isActive || (int) $target->id === (int) $reviewer->id) {
            return false;
        }

        $reviewerOrder = self::roleOrder($reviewer->roleLevelCode);
        if (filled($target->roleLevelCode)) {
            $targetOrder = self::roleOrder($target->roleLevelCode);
            if ($targetOrder <= $reviewerOrder) {
                return false;
            }
        }

        if ($reviewer->orgHeadId) {
            if ($target->orgHeadId) {
                return (int) $reviewer->orgHeadId === (int) $target->orgHeadId;
            }

            return filled($target->orgWingId) || filled($target->orgSectionId);
        }

        return HrmsNavttcRoleLevels::isHqHierarchy($target->roleLevelCode)
            || filled($target->orgWingId);
    }

    private static function roleOrder(?string $roleCode): int
    {
        $role = HrmsNavttcRoleLevels::get($roleCode);

        return $role['order'] ?? 999;
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    private static function hierarchySubordinateQuery(HrmsEmployee $reviewer, string $subRole): Builder
    {
        $query = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->where('roleLevelCode', $subRole)
            ->where('id', '!=', $reviewer->id);

        return match ($reviewer->roleLevelCode) {
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => self::scopeDirectorsInWing($query, $reviewer),
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => self::scopeDeputyDirectorsInSection($query, $reviewer),
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => self::scopeAssistantDirectorsUnderDd($query, $reviewer),
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => self::scopeStaffUnderAd($query, $reviewer),
            default => $query->whereRaw('0 = 1'),
        };
    }

    private static function targetInReviewerOrgScope(HrmsEmployee $reviewer, HrmsEmployee $target): bool
    {
        return self::hierarchySubordinateQuery(
            $reviewer,
            (string) $target->roleLevelCode,
        )->where('id', $target->id)->exists();
    }

    private static function sharesOrganogramBranch(HrmsEmployee $reviewer, HrmsEmployee $target): bool
    {
        if (self::hasHqWideAccess($reviewer->roleLevelCode)) {
            return self::isSubordinateInHqTree($reviewer, $target);
        }

        if ($reviewer->orgWingId && $target->orgWingId) {
            if ((int) $reviewer->orgWingId !== (int) $target->orgWingId) {
                return false;
            }
        } elseif ($reviewer->orgWingId || $target->orgWingId) {
            return false;
        }

        if ($reviewer->orgHeadId && $target->orgHeadId
            && (int) $reviewer->orgHeadId !== (int) $target->orgHeadId) {
            return false;
        }

        if ($reviewer->roleLevelCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR
            && $reviewer->orgSectionId) {
            return self::employeeBelongsToSection($target, (int) $reviewer->orgSectionId);
        }

        if ($reviewer->roleLevelCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR
            && $reviewer->orgSubSection1Id) {
            return self::employeeBelongsToDdUnit($target, (int) $reviewer->orgSubSection1Id);
        }

        if ($reviewer->roleLevelCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR
            && $reviewer->orgSubSection2Id) {
            return (int) $target->orgSubSection2Id === (int) $reviewer->orgSubSection2Id;
        }

        return true;
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    private static function scopeDirectorsInWing(Builder $query, HrmsEmployee $reviewer): Builder
    {
        if (! $reviewer->orgWingId) {
            return $query->whereRaw('0 = 1');
        }

        return $query
            ->where('orgWingId', $reviewer->orgWingId)
            ->where('roleLevelCode', HrmsNavttcRoleLevels::ROLE_DIRECTOR);
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    private static function scopeDeputyDirectorsInSection(Builder $query, HrmsEmployee $reviewer): Builder
    {
        if (! $reviewer->orgWingId || ! $reviewer->orgSectionId) {
            return $query->whereRaw('0 = 1');
        }

        $ddUnitIds = self::ddUnitIdsForSection((int) $reviewer->orgSectionId);

        return $query
            ->where('orgWingId', $reviewer->orgWingId)
            ->where('roleLevelCode', HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR)
            ->where(function (Builder $inner) use ($reviewer, $ddUnitIds): void {
                $inner->where('orgSectionId', $reviewer->orgSectionId);
                if ($ddUnitIds->isNotEmpty()) {
                    $inner->orWhereIn('orgSubSection1Id', $ddUnitIds);
                }
            });
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    private static function scopeAssistantDirectorsUnderDd(Builder $query, HrmsEmployee $reviewer): Builder
    {
        if (! $reviewer->orgWingId || ! $reviewer->orgSubSection1Id) {
            return $query->whereRaw('0 = 1');
        }

        $adUnitIds = self::adUnitIdsForDd((int) $reviewer->orgSubSection1Id);

        return $query
            ->where('orgWingId', $reviewer->orgWingId)
            ->where('roleLevelCode', HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR)
            ->where(function (Builder $inner) use ($reviewer, $adUnitIds): void {
                $inner->where('orgSubSection1Id', $reviewer->orgSubSection1Id);
                if ($adUnitIds->isNotEmpty()) {
                    $inner->orWhereIn('orgSubSection2Id', $adUnitIds);
                }
            });
    }

    /**
     * @return Builder<HrmsEmployee>
     */
    private static function scopeStaffUnderAd(Builder $query, HrmsEmployee $reviewer): Builder
    {
        if (! $reviewer->orgWingId || ! $reviewer->orgSubSection2Id) {
            return $query->whereRaw('0 = 1');
        }

        return $query
            ->where('orgWingId', $reviewer->orgWingId)
            ->where('orgSubSection2Id', $reviewer->orgSubSection2Id)
            ->whereIn('roleLevelCode', [
                HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
            ]);
    }

    private static function employeeBelongsToSection(HrmsEmployee $employee, int $sectionId): bool
    {
        if ((int) $employee->orgSectionId === $sectionId) {
            return true;
        }

        if ($employee->orgSubSection1Id) {
            return HrmsOrgSection1::query()
                ->whereKey($employee->orgSubSection1Id)
                ->where('sectionId', $sectionId)
                ->exists();
        }

        if ($employee->orgSubSection2Id) {
            $section1Id = HrmsOrgSection2::query()
                ->whereKey($employee->orgSubSection2Id)
                ->value('section1Id');

            if ($section1Id) {
                return HrmsOrgSection1::query()
                    ->whereKey($section1Id)
                    ->where('sectionId', $sectionId)
                    ->exists();
            }
        }

        return false;
    }

    private static function employeeBelongsToDdUnit(HrmsEmployee $employee, int $section1Id): bool
    {
        if ((int) $employee->orgSubSection1Id === $section1Id) {
            return true;
        }

        if ($employee->orgSubSection2Id) {
            return (int) HrmsOrgSection2::query()
                ->whereKey($employee->orgSubSection2Id)
                ->value('section1Id') === $section1Id;
        }

        return false;
    }

    /**
     * @return Collection<int, int>
     */
    private static function ddUnitIdsForSection(int $sectionId): Collection
    {
        return HrmsOrgSection1::query()
            ->where('sectionId', $sectionId)
            ->pluck('id');
    }

    /**
     * @return Collection<int, int>
     */
    private static function adUnitIdsForDd(int $section1Id): Collection
    {
        return HrmsOrgSection2::query()
            ->where('section1Id', $section1Id)
            ->pluck('id');
    }
}
