<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgWing;
use App\Support\HrmsEmployeeDesignationOptions;
use App\Support\HrmsOfficeScope;

final class NavttcHqHierarchyMapper
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyToEmployeeData(array $data): array
    {
        $roleCode = $data['roleLevelCode'] ?? null;
        if (! NavttcHqHierarchy::isHqPostRole($roleCode)) {
            return $data;
        }

        $officeScope = $data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        if (! HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null)) {
            return self::applyFromTierPlacement($data);
        }

        $wing = $data['navttcWing'] ?? null;
        $director = $data['navttcDirector'] ?? null;
        $dd = $data['navttcDd'] ?? null;
        $adPost = $data['navttcAdPost'] ?? null;

        $designationLabel = NavttcHqHierarchy::resolvedDesignation(
            is_string($roleCode) ? $roleCode : null,
            is_string($wing) ? $wing : null,
            is_string($director) ? $director : null,
            is_string($dd) ? $dd : null,
            is_string($adPost) ? $adPost : null,
        );

        $data['hqDesignationLabel'] = $designationLabel;

        if (! filled($wing)) {
            return $data;
        }

        $data['orgHeadId'] = HrmsOrganogram::headUnitId();

        $wingModel = NavttcHqHierarchy::resolveWingModel(is_string($wing) ? $wing : null);
        if ($wingModel) {
            $data['orgWingId'] = $wingModel->id;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL) {
            $data['directorId'] = null;
            $data['deputyDirectorId'] = null;
            $data['assistantDirectorId'] = null;

            if (filled($designationLabel)) {
                $catalogId = HrmsDesignation::query()
                    ->active()
                    ->whereRaw('LOWER(name) = ?', [strtolower($designationLabel)])
                    ->value('id');

                if ($catalogId) {
                    $data['designationId'] = (int) $catalogId;
                }
            }

            HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);

            unset(
                $data['navttcWing'],
                $data['navttcDirector'],
                $data['navttcDd'],
                $data['navttcAdPost'],
                $data['hqDesignationLabel'],
                $data['designationPick'],
            );

            return HrmsEmployeeOrgPlacement::normalizeForSave($data);
        }

        if (! filled($director)) {
            return $data;
        }

        $section = NavttcHqHierarchy::resolveDirectorModel(
            is_string($director) ? $director : null,
            $wingModel,
        );

        if ($section) {
            $data['directorId'] = $section->id;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR) {
            $data['deputyDirectorId'] = null;
            $data['assistantDirectorId'] = null;
        }

        $ddModel = null;

        if (filled($dd)) {
            $ddModel = NavttcHqHierarchy::resolveDeputyDirectorModel(
                is_string($dd) ? $dd : null,
                $section,
            );

            if ($ddModel) {
                $data['deputyDirectorId'] = $ddModel->id;
            }
        } else {
            $data['deputyDirectorId'] = null;
            $data['assistantDirectorId'] = null;
        }

        if (filled($adPost)) {
            $adModel = NavttcHqHierarchy::resolveAssistantDirectorModel(
                is_string($adPost) ? $adPost : null,
                $ddModel,
            );

            if ($adModel) {
                $data['assistantDirectorId'] = $adModel->id;
            }
        } else {
            $data['assistantDirectorId'] = null;
        }

        if (filled($designationLabel)) {
            $catalogId = HrmsDesignation::query()
                ->active()
                ->whereRaw('LOWER(name) = ?', [strtolower($designationLabel)])
                ->value('id');

            if ($catalogId) {
                $data['designationId'] = (int) $catalogId;
            }
        }

        HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);

        unset(
            $data['navttcWing'],
            $data['navttcDirector'],
            $data['navttcDd'],
            $data['navttcAdPost'],
            $data['hqDesignationLabel'],
            $data['designationPick'],
        );

        return HrmsEmployeeOrgPlacement::normalizeForSave($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function applyFromTierPlacement(array $data): array
    {
        $data['orgHeadId'] = HrmsOrganogram::headUnitId();
        HrmsEmployeeDesignationOptions::resolveDesignationFromOrgPlacement($data);

        unset(
            $data['navttcWing'],
            $data['navttcDirector'],
            $data['navttcDd'],
            $data['navttcAdPost'],
            $data['hqDesignationLabel'],
            $data['designationPick'],
            $data['officeScope'],
        );

        return HrmsEmployeeOrgPlacement::normalizeForSave($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fillOfficeScopeKeys(array $data): array
    {
        if (filled($data['officeScope'] ?? null)) {
            return $data;
        }

        if (filled($data['orgSubOfficeId'] ?? null)) {
            $data['officeScope'] = HrmsOfficeScope::SUB_OFFICE;

            return $data;
        }

        if (filled($data['orgRegionalOfficeId'] ?? null)) {
            $data['officeScope'] = HrmsOfficeScope::REGIONAL_OFFICE;

            return $data;
        }

        if (filled($data['orgWingId'] ?? null)) {
            $wing = HrmsOrgWing::query()->find((int) $data['orgWingId']);
            $data['officeScope'] = $wing?->officeScope ?? HrmsOfficeScope::HEAD_OFFICE;

            return $data;
        }

        // Head-office attachment without wing (e.g. Chairman / ED) — only when placement exists.
        if (
            filled($data['orgHeadId'] ?? null)
            && (
                NavttcHqHierarchy::isHqPostRole(
                    HrmsNavttcRoleLevels::normalizeEmployeeFormRole($data['roleLevelCode'] ?? null)
                )
                || filled($data['directorId'] ?? null)
                || filled($data['deputyDirectorId'] ?? null)
                || filled($data['assistantDirectorId'] ?? null)
            )
        ) {
            $data['officeScope'] = HrmsOfficeScope::HEAD_OFFICE;

            return $data;
        }

        // Leave empty so Place of Posting shows its placeholder until the user selects.
        return $data;
    }

    /**
     * Resolve organogram tier ids from NAVTTC hierarchy keys (form sync only).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function resolvePlacement(array $data): array
    {
        $mapped = self::applyToEmployeeData($data);

        return [
            'orgHeadId' => $mapped['orgHeadId'] ?? HrmsOrganogram::headUnitId(),
            'orgWingId' => $mapped['orgWingId'] ?? null,
            'directorId' => $mapped['directorId'] ?? null,
            'deputyDirectorId' => $mapped['deputyDirectorId'] ?? null,
            'assistantDirectorId' => $mapped['assistantDirectorId'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function hierarchyKeysFromEmployee(
        ?string $roleCode,
        ?int $wingId,
        ?int $sectionId,
        ?int $ddId,
        ?int $adId,
    ): array {
        if (! NavttcHqHierarchy::isHqPostRole($roleCode)) {
            return [];
        }

        $wing = $wingId ? HrmsOrgWing::query()->find($wingId) : null;

        if ($wing && $wing->officeScope !== HrmsOfficeScope::HEAD_OFFICE) {
            return [];
        }

        $section = $sectionId
            ? HrmsOrgDirector::query()->with('department:id,name')->find($sectionId)
            : null;
        $dd = $ddId
            ? HrmsOrgDeputyDirector::query()->with('department:id,name')->find($ddId)
            : null;
        $ad = $adId
            ? HrmsOrgAssistantDirector::query()->with('department:id,name')->find($adId)
            : null;

        return [
            'navttcWing' => $wing?->name,
            'navttcDirector' => $section?->name,
            'navttcDd' => $dd?->name,
            'navttcAdPost' => $ad?->name,
            'hqDesignationLabel' => NavttcHqHierarchy::resolvedDesignation(
                $roleCode,
                $wing?->name,
                $section?->name,
                $dd?->name,
                $ad?->name,
            ),
        ];
    }
}
