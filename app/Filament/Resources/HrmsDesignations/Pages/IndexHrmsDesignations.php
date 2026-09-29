<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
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
            'deputation' => 'ti ti-building-community',
            'short_term_expert' => 'ti ti-clock-hour-4',
            'resource_person' => 'ti ti-user-star',
            'contract_psdp' => 'ti ti-file-certificate',
            'contract_spps' => 'ti ti-file-text',
        ];

        $cards = [];
        $index = 0;

        foreach (HrmsEmployeeType::employmentDetailSelectOptions() as $typeId => $typeName) {
            $type = HrmsEmployeeType::query()->find((int) $typeId);
            $code = (string) ($type?->code ?? '');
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
                'url' => HrmsDesignationResource::getUrl('list').'?employeeTypeFilter='.(string) $typeId,
            ];
            $index++;
        }

        return $cards;
    }

    protected function designationCountForType(int $employeeTypeId): int
    {
        // Catalog membership for employment-type hubs is the pivot
        // (hrms_designation_employee_types), not employeeTypeId alone.
        // Regular/Deputation sanctioned list is 25 posts on the pivot;
        // employeeTypeId also appears on many NAVTTC master title rows.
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
            'createLabel' => 'Create '.($resource::getModelLabel() ?? 'Designation'),
            'createUrl' => $resource::canCreate() ? $resource::getUrl('create') : null,
            'cards' => $this->designationTypeCards(),
        ];
    }
}
