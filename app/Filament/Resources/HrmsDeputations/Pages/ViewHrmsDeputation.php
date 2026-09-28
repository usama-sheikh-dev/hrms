<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDeputations\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDeputations\HrmsDeputationResource;
use App\Models\HrmsDeputation;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsDeputation extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDeputationResource::class;

    protected string $view = 'filament.resources.hrms.deputations.view-hrms-deputation';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->load(['employee.designation', 'deputationAgainstDesignation']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsDeputation $deputation */
        $deputation = $this->record;
        $resource = static::getResource();

        return [
            'deputation' => $deputation,
            'breadcrumbLabel' => __('View Deputation Out'),
            'sectionLabel' => $resource::getNavigationLabel() ?? __('Deputation Out'),
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => null,
        ];
    }
}
