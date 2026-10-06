<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsPayScales\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource;
use App\Models\HrmsPayScale;
use App\Support\HrmsEmployeeTypeCatalog;
use Filament\Resources\Pages\Page;

class IndexHrmsPayScales extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsPayScaleResource::class;

    protected string $view = 'filament.resources.hrms.pay-scales.index-hrms-pay-scales';

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return HrmsPayScaleResource::getNavigationLabel() ?? __('Pay Scales');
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
    public function payScaleTypeCards(): array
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
            $count = $this->payScaleCountForType((int) $typeId);

            $cards[] = [
                'id' => (int) $typeId,
                'title' => (string) $typeName,
                'description' => $count === 1
                    ? __('1 pay scale in this employment type.')
                    : __(':count pay scales in this employment type.', ['count' => $count]),
                'icon' => $icons[$code] ?? 'ti ti-coin',
                'variant' => $variants[$index % count($variants)],
                'count' => $count,
                'url' => HrmsPayScaleResource::listUrlForEmployeeType((int) $typeId),
            ];
            $index++;
        }

        return $cards;
    }

    protected function payScaleCountForType(int $employeeTypeId): int
    {
        return (int) HrmsPayScale::query()
            ->where('employeeTypeId', $employeeTypeId)
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();

        return [
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? __('Pay Scales'),
            'cards' => $this->payScaleTypeCards(),
        ];
    }
}
