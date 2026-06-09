<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgWing;
use App\Support\HrmsEmployeeDesignationOptions;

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

        $wingModel = HrmsOrgWing::query()->where('name', $wing)->first();
        if ($wingModel) {
            $data['orgWingId'] = $wingModel->id;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL) {
            $data['orgSectionId'] = null;
            $data['orgSubSection1Id'] = null;
            $data['orgSubSection2Id'] = null;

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

        $section = HrmsOrgSection::query()
            ->where('name', $director)
            ->when($wingModel, fn ($q) => $q->where('wingId', $wingModel->id))
            ->first();

        if ($section) {
            $data['orgSectionId'] = $section->id;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR) {
            $data['orgSubSection1Id'] = null;
            $data['orgSubSection2Id'] = null;
        }

        $ddModel = null;

        if (filled($dd)) {
            $ddModel = HrmsOrgSection1::query()
                ->where('name', $dd)
                ->when($section, fn ($q) => $q->where('sectionId', $section->id))
                ->first();

            if ($ddModel) {
                $data['orgSubSection1Id'] = $ddModel->id;
            }
        } else {
            $data['orgSubSection1Id'] = null;
            $data['orgSubSection2Id'] = null;
        }

        if (filled($adPost)) {
            $adModel = HrmsOrgSection2::query()
                ->where('name', $adPost)
                ->when(isset($ddModel) && $ddModel, fn ($q) => $q->where('section1Id', $ddModel->id))
                ->first();

            if ($adModel) {
                $data['orgSubSection2Id'] = $adModel->id;
            }
        } else {
            $data['orgSubSection2Id'] = null;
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
            'orgSectionId' => $mapped['orgSectionId'] ?? null,
            'orgSubSection1Id' => $mapped['orgSubSection1Id'] ?? null,
            'orgSubSection2Id' => $mapped['orgSubSection2Id'] ?? null,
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
        $section = $sectionId ? HrmsOrgSection::query()->find($sectionId) : null;
        $dd = $ddId ? HrmsOrgSection1::query()->find($ddId) : null;
        $ad = $adId ? HrmsOrgSection2::query()->find($adId) : null;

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
