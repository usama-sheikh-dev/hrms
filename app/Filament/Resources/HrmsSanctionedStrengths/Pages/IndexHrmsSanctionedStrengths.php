<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource;
use App\Models\HrmsSanctionedStrength;
use App\Support\HrmsEmployeeTypeCatalog;
use Filament\Resources\Pages\Page;

class IndexHrmsSanctionedStrengths extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsSanctionedStrengthResource::class;

    protected string $view = 'filament.resources.hrms.sanctioned-strengths.index-hrms-sanctioned-strengths';

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return HrmsSanctionedStrengthResource::getNavigationLabel() ?? __('Sanctioned Strengths');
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
    public function typeCards(): array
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
            $count = $this->countForType((int) $typeId);

            $cards[] = [
                'id' => (int) $typeId,
                'title' => (string) $typeName,
                'description' => $count === 1
                    ? __('1 sanctioned post in this employment type.')
                    : __(':count sanctioned posts in this employment type.', ['count' => $count]),
                'icon' => $icons[$code] ?? 'ti ti-building',
                'variant' => $variants[$index % count($variants)],
                'count' => $count,
                'url' => HrmsSanctionedStrengthResource::listUrlForEmployeeType((int) $typeId),
            ];
            $index++;
        }

        return $cards;
    }

    protected function countForType(int $employeeTypeId): int
    {
        return (int) HrmsSanctionedStrength::query()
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
            'breadcrumbLabel' => $resource::getNavigationLabel() ?? __('Sanctioned Strengths'),
            'cards' => $this->typeCards(),
        ];
    }
}
