<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDeputationOuts\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsDeputationOuts\HrmsDeputationOutResource;
use App\Models\HrmsDeputationOut;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsDeputationOut extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsDeputationOutResource::class;

    protected string $view = 'filament.resources.hrms.deputation-outs.view-hrms-deputation-out';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->load(['employee.designation']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsDeputationOut $deputationOut */
        $deputationOut = $this->record;
        $resource = static::getResource();

        return [
            'deputationOut' => $deputationOut,
            'breadcrumbLabel' => __('View Deputation Out'),
            'sectionLabel' => $resource::getNavigationLabel() ?? __('Deputation Out'),
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => null,
        ];
    }
}
