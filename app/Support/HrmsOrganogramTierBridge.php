<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgWing;

final class HrmsOrganogramTierBridge
{
    /**
     * Fill wing / section / head from the deepest selected tier id.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function enrichPlacementFromTierIds(array $data): array
    {
        if (! HrmsOrganogram::usesTierTables()) {
            return $data;
        }

        if (filled($data['assistantDirectorId'] ?? null)) {
            $ss2 = HrmsOrgAssistantDirector::query()->find((int) $data['assistantDirectorId']);
            if ($ss2 && filled($ss2->deputyDirectorId)) {
                $data['deputyDirectorId'] = $ss2->deputyDirectorId;
            }
        }

        if (filled($data['deputyDirectorId'] ?? null)) {
            $ss1 = HrmsOrgDeputyDirector::query()->find((int) $data['deputyDirectorId']);
            if ($ss1 && filled($ss1->directorId)) {
                $data['directorId'] = $ss1->directorId;
            }
        }

        if (filled($data['directorId'] ?? null)) {
            $section = HrmsOrgDirector::query()->find((int) $data['directorId']);
            if ($section && filled($section->wingId)) {
                $data['orgWingId'] = $section->wingId;
            }
        }

        if (filled($data['orgWingId'] ?? null)) {
            $wing = HrmsOrgWing::query()->find((int) $data['orgWingId']);
            if ($wing) {
                $data['orgHeadId'] = $wing->headId ?? HrmsOrganogram::headUnitId();
                $data['orgRegionalOfficeId'] = $wing->regionalOfficeId;
                $data['orgSubOfficeId'] = $wing->subOfficeId;
            }
        }

        if (filled($data['orgSubOfficeId'] ?? null)) {
            $so = HrmsOrgSubOffice::query()->find((int) $data['orgSubOfficeId']);
            if ($so) {
                $data['orgRegionalOfficeId'] = $so->regionalOfficeId;
            }
        }

        if (blank($data['orgHeadId'] ?? null)) {
            $data['orgHeadId'] = HrmsOrganogram::headUnitId();
        }

        return $data;
    }

    /**
     * @return array<int, string>
     */
    public static function tierOptionsForParent(
        string $childLevel,
        int $parentTierId,
        ?string $filterRoleCode,
    ): array {
        if (! HrmsOrganogram::usesTierTables()) {
            return [];
        }

        return match ($childLevel) {
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()
                ->active()
                ->where('headId', $parentTierId)
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'headId', 'status'])
                ->filter(fn (HrmsOrgWing $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier(
                    $unit,
                    $filterRoleCode,
                ))
                ->mapWithKeys(fn (HrmsOrgWing $unit): array => [$unit->id => $unit->name])
                ->all(),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgDirector::query()
                ->active()
                ->where('wingId', $parentTierId)
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'wingId', 'status'])
                ->filter(fn (HrmsOrgDirector $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier(
                    $unit,
                    $filterRoleCode,
                ))
                ->mapWithKeys(fn (HrmsOrgDirector $unit): array => [$unit->id => $unit->name])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgDeputyDirector::query()
                ->active()
                ->where('directorId', $parentTierId)
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'directorId', 'status'])
                ->filter(fn (HrmsOrgDeputyDirector $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier(
                    $unit,
                    $filterRoleCode,
                ))
                ->mapWithKeys(fn (HrmsOrgDeputyDirector $unit): array => [$unit->id => $unit->name])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgAssistantDirector::query()
                ->active()
                ->where('deputyDirectorId', $parentTierId)
                ->with('department:id,name')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'deputyDirectorId', 'status'])
                ->filter(fn (HrmsOrgAssistantDirector $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier(
                    $unit,
                    $filterRoleCode,
                ))
                ->mapWithKeys(fn (HrmsOrgAssistantDirector $unit): array => [$unit->id => $unit->name])
                ->all(),
            default => [],
        };
    }

    public static function tierNameForLevel(string $level, int $tierId): ?string
    {
        return match ($level) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::query()->with('department:id,name')->whereKey($tierId)->first()?->name,
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => ($name = HrmsOrgRegionalOffice::query()->whereKey($tierId)->value('name'))
                ? HrmsOfficeScope::formatOfficeBranchLabel((string) $name, 'RO')
                : null,
            HrmsOrganogram::LEVEL_SUB_OFFICE => ($name = HrmsOrgSubOffice::query()->whereKey($tierId)->value('name'))
                ? HrmsOfficeScope::formatOfficeBranchLabel((string) $name, 'SO')
                : null,
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()->with('department:id,name')->whereKey($tierId)->first()?->name,
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgDirector::query()->with('department:id,name')->whereKey($tierId)->first()?->name,
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgDeputyDirector::query()->with('department:id,name')->whereKey($tierId)->first()?->name,
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgAssistantDirector::query()->with('department:id,name')->whereKey($tierId)->first()?->name,
            default => null,
        };
    }

    /**
     * Wing options under a Regional / Sub Office branch for Director·DD·AD cascade.
     * Option keys are hrms_org_wings.id (tier PKs).
     *
     * @return \Illuminate\Support\Collection<int|string, string>
     */
    public static function orgUnitWingOptionsForBranchUiScope(string $uiScope, int $branchTierId): \Illuminate\Support\Collection
    {
        if ($branchTierId <= 0 || ! HrmsOfficeScope::isRegionalAndSubUi($uiScope)) {
            return collect();
        }

        $wings = HrmsOrgWing::query()
            ->active()
            ->with(['designation:id,name', 'department:id,name'])
            ->when(
                $uiScope === HrmsOfficeScope::SUB_OFFICE,
                fn ($q) => $q->where('subOfficeId', $branchTierId),
                fn ($q) => $q->where('regionalOfficeId', $branchTierId)->whereNull('subOfficeId'),
            )
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();

        return self::tierSelectOptionsWithDesignationDepartment($wings);
    }

    /**
     * HQ (Head Office) wing options — keys are hrms_org_wings.id.
     *
     * @return \Illuminate\Support\Collection<int|string, string>
     */
    public static function headOfficeWingSelectOptions(): \Illuminate\Support\Collection
    {
        $wings = HrmsOrgWing::query()
            ->active()
            ->with(['designation:id,name', 'department:id,name'])
            ->whereNotNull('headId')
            ->whereNull('regionalOfficeId')
            ->whereNull('subOfficeId')
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();

        return self::tierSelectOptionsWithDesignationDepartment($wings);
    }

    /**
     * Director options under a wing — keys are hrms_org_directors.id.
     *
     * @return \Illuminate\Support\Collection<int|string, string>
     */
    public static function directorSelectOptionsForWing(int $wingTierId): \Illuminate\Support\Collection
    {
        if ($wingTierId <= 0) {
            return collect();
        }

        $rows = HrmsOrgDirector::query()
            ->active()
            ->with(['designation:id,name', 'department:id,name'])
            ->where('wingId', $wingTierId)
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();

        return self::tierSelectOptionsWithDesignationDepartment($rows);
    }

    /**
     * DD options under a director — keys are hrms_org_deputy_directors.id.
     *
     * @return \Illuminate\Support\Collection<int|string, string>
     */
    public static function deputyDirectorSelectOptionsForDirector(int $directorTierId): \Illuminate\Support\Collection
    {
        if ($directorTierId <= 0) {
            return collect();
        }

        $rows = HrmsOrgDeputyDirector::query()
            ->active()
            ->with(['designation:id,name', 'department:id,name'])
            ->where('directorId', $directorTierId)
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();

        return self::tierSelectOptionsWithDesignationDepartment($rows);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Database\Eloquent\Model>  $rows
     * @return \Illuminate\Support\Collection<int|string, string>
     */
    public static function tierSelectOptionsWithDesignationDepartment(\Illuminate\Support\Collection $rows): \Illuminate\Support\Collection
    {
        $options = collect();

        foreach ($rows as $row) {
            $designation = filled($row->designation?->name) ? (string) $row->designation->name : null;
            $department = filled($row->department?->name) ? (string) $row->department->name : null;
            $label = match (true) {
                filled($designation) && filled($department) => $designation.' ('.$department.')',
                filled($designation) => $designation,
                filled($department) => $department,
                default => '—',
            };

            $options->put((int) $row->getKey(), $label);
        }

        return $options;
    }
}
