<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsDepartment;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsOrganogram;
use App\Support\HrmsNavttcRoleLevels;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsDesignation extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    protected string $view = 'filament.resources.hrms.designations.view-hrms-designation';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsDesignation $designation */
        $designation = $this->record->load(['department']);
        $resource = static::getResource();

        $roleCode = $this->resolveRoleCodeFromDesignationName((string) $designation->name);

        // Mapping strategy for unified org units:
        // In this DB, `legacyDepartmentId` is NULL for both WINGS and SECTIONS.
        // So we map the wing by matching wing.name to department.name/code, then
        // walk down the tree using parent-child relationships.
        $wing = null;
        if ($designation->departmentId) {
            $department = HrmsDepartment::query()->find((int) $designation->departmentId);

            $wingQuery = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_WING)
                ->with('parent');

            if ($department) {
                $wingQuery->where(function ($q) use ($department): void {
                    $q->where('name', $department->name)
                        ->orWhere('name', 'LIKE', '%'.$department->name.'%')
                        ->orWhere('code', $department->code)
                        ->orWhere('name', 'LIKE', '%'.($department->code ?? '').'%');
                });
            }

            $wing = $wingQuery->orderBy('sortOrder')->orderBy('name')->first();
        }

        $head = $wing?->parent;

        $section = null;
        if ($wing) {
            $section = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_SECTION)
                ->where('parentId', (int) $wing->id)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->first();
        }

        $section1 = null;
        if ($section) {
            $section1 = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_1)
                ->where('parentId', (int) $section->id)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->first();
        }

        $section2 = null;
        if ($section1) {
            $section2 = HrmsOrgUnit::query()
                ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_2)
                ->where('parentId', (int) $section1->id)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->first();
        }

        $headLabel = $head?->name ?? '—';
        $wingLabel = $wing?->name ?? '—';
        $sectionLabel = $section?->name ?? '—';
        $section1Label = $section1?->name ?? '—';
        $section2Label = $section2?->name ?? '—';

        // Control what we show based on roleCode.
        if (in_array($roleCode, [
            HrmsNavttcRoleLevels::ROLE_CHAIRMAN,
            HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
        ], true)) {
            $wingLabel = '—';
            $sectionLabel = '—';
            $section1Label = '—';
            $section2Label = '—';
        } elseif ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL) {
            $sectionLabel = '—';
            $section1Label = '—';
            $section2Label = '—';
        } elseif ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR) {
            $section1Label = '—';
            $section2Label = '—';
        } elseif ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR) {
            $section2Label = '—';
        } elseif ($roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR) {
            // show all (section + section1 + section2)
        } else {
            // For Assistant/Employee, show head/wing/section but hide deeper mapping by default.
            $section2Label = '—';
            $section1Label = $section1Label ?? '—';
        }

        return [
            'designation' => $designation,
            'breadcrumbLabel' => $designation->name ?: 'View Designation',
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Designations',
            'listUrl' => $resource::getUrl('index'),
            'treeMapping' => [
                'head' => $headLabel,
                'wing' => $wingLabel,
                'section' => $sectionLabel,
                'section1' => $section1Label,
                'section2' => $section2Label,
            ],
            'roleLabel' => $roleCode ? HrmsNavttcRoleLevels::label($roleCode) : '—',
        ];
    }

    private function resolveRoleCodeFromDesignationName(string $designationName): ?string
    {
        foreach (HrmsNavttcRoleLevels::HQ_HIERARCHY_CODES as $roleCode) {
            if (HrmsNavttcRoleLevels::designationTitleMatchesRole($designationName, $roleCode)) {
                return $roleCode;
            }
        }

        return null;
    }
}
