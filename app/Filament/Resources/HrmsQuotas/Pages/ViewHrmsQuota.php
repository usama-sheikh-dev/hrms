<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsQuotas\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsQuotas\HrmsQuotaResource;
use App\Models\HrmsQuota;
use Filament\Resources\Pages\ViewRecord;

class ViewHrmsQuota extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsQuotaResource::class;

    protected string $view = 'filament.resources.hrms.quotas.view-hrms-quota';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsQuota $quota */
        $quota = $this->record;
        $resource = static::getResource();

        return [
            'quota' => $quota,
            'breadcrumbLabel' => __('View Quota'),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Quotas',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($quota)
                ? $resource::getUrl('edit', ['record' => $quota])
                : null,
        ];
    }
}
