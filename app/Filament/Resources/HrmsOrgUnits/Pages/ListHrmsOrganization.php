<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits\Pages;

use App\Filament\Resources\HrmsOrgUnits\HrmsOrganizationResource;
use App\Support\HrmsOrganogram;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class ListHrmsOrganization extends ListHrmsOrgUnits
{
    protected static string $resource = HrmsOrganizationResource::class;

    /**
     * Filament ListRecords already binds activeTab → ?tab=.
     * Redeclare with keep/history so the slug is never wiped to empty on load.
     */
    #[Url(as: 'tab', history: true, keep: true)]
    public ?string $activeTab = 'head';

    public string $orgLevel = HrmsOrganogram::LEVEL_HEAD;

    public static function getResource(): string
    {
        return HrmsOrganizationResource::class;
    }

    protected function usesOrganizationTabs(): bool
    {
        return true;
    }

    public function mount(): void
    {
        $this->applyTabToOrgLevel($this->activeTab ?: request()->query('tab'));

        parent::mount();

        // Parent may reset orgLevel from the hub resource default — re-apply tab.
        $this->applyTabToOrgLevel($this->activeTab ?: request()->query('tab'));
        $this->activeTab = HrmsOrganogram::urlSlugForLevel($this->orgLevel);

        // Bare /organization → /organization?tab=head (preserve current tab slug).
        if (! filled(request()->query('tab'))) {
            $this->redirect(HrmsOrganogram::organizationIndexUrl($this->orgLevel), navigate: true);
        }
    }

    public function getTitle(): string|Htmlable
    {
        return __('Organization');
    }
}
