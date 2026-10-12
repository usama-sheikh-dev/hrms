<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Support\HrmsEmployeeTypeCatalog;
use Filament\Resources\Pages\Page;

class IndexHrmsDesignations extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDesignationResource::class;

    protected string $view = 'filament.resources.hrms.designations.index-hrms-designations';

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return HrmsDesignationResource::getNavigationLabel() ?? __('Designations');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return list<array{
     *     id: int,
     *     title: string,
     *     description: string,
     *     icon: string,
     *     variant: string,
     *     count: int,
     *     url: string
     * }>
     */
    public function designationTypeCards(): array
    {
        $variants = ['analytics', 'attendance', 'late', 'absent', 'checkout', 'leave'];
        $icons = [
            'regular' => 'ti ti-briefcase',
            'short_term_expert' => 'ti ti-clock-hour-4',
            'resource_person' => 'ti ti-user-star',
            'contract_spps' => 'ti ti-file-text',
            'contract_psdp' => 'ti ti-file-certificate',
            'contract_1' => 'ti ti-file-text',
            'contract_2' => 'ti ti-file-certificate',
            'contract' => 'ti ti-file-certificate',
        ];

        $cards = [];
        $index = 0;

        foreach (HrmsEmployeeTypeCatalog::settingsCatalogTypeOptions() as $typeId => $typeName) {
            $code = (string) (HrmsEmployeeTypeCatalog::codeForTypeId((int) $typeId) ?? '');
            $count = $this->designationCountForType((int) $typeId);

            $cards[] = [
                'id' => (int) $typeId,
                'title' => (string) $typeName,
                'description' => $count === 1
                    ? __('1 designation in this employment type.')
                    : __(':count designations in this employment type.', ['count' => $count]),
                'icon' => $icons[$code] ?? 'ti ti-briefcase',
                'variant' => $variants[$index % count($variants)],
                'count' => $count,
                'url' => HrmsDesignationResource::listUrlForEmployeeType((int) $typeId),
            ];
            $index++;
        }

        return $cards;
    }

    protected function designationCountForType(int $employeeTypeId): int
    {
        // Catalog membership for employment-type hubs is the pivot
        // (hrms_designation_employee_types), not employeeTypeId alone.
        return (int) HrmsDesignation::query()
            ->whereHas(
                'employeeTypes',
                fn ($rel) => $rel->where('hrms_employee_types.id', $employeeTypeId),
            )
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? __('Designations'),
            'cards' => $this->designationTypeCards(),
        ];
    }
}
