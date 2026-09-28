<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ManagesOrganizationalStructureForms;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Models\HrmsOrgSubOffice;
use App\Support\Hrms;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;

class HrmsOrganizationalStructureSubEdit extends Page
{
    use InteractsWithHrmsFilamentTheme;
    use ManagesOrganizationalStructureForms;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Edit Sub Office';

    protected static string $routePath = HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_SUB_EDIT;

    protected static ?string $slug = HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_SUB_EDIT;

    protected string $view = 'filament.pages.organizational-structure-form';

    public ?HrmsOrgSubOffice $record = null;

    /** @var array{name: string, status: string, sortOrder: int|string, regionalOfficeId: int|string|null} */
    public array $form = [
        'name' => '',
        'status' => 'active',
        'sortOrder' => 0,
        'regionalOfficeId' => null,
    ];

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_SUB_EDIT;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user && Hrms::can($user, HrmsOrganizationalStructure::PERMISSION, 'update');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        $this->record = HrmsOrgSubOffice::query()->findOrFail($record);
        $this->form = [
            'name' => (string) $this->record->name,
            'status' => (string) $this->record->status,
            'sortOrder' => (int) $this->record->sortOrder,
            'regionalOfficeId' => (string) $this->record->regionalOfficeId,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'regionalOfficeId' => __('Regional Office'),
            'name' => __('Name'),
            'status' => __('Status'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        return [
            'dashboardUrl' => Dashboard::getUrl(),
            'listUrl' => HrmsOrganizationalStructure::getUrl().'?tab=sub',
            'breadcrumbLabel' => __('Edit Sub Office'),
            'boxTitle' => __('Sub Office'),
            'kind' => 'sub',
            'isCreate' => false,
            'regionalOfficeOptions' => $this->regionalOfficeOptions(),
        ];
    }

    public function save(): void
    {
        if (! $this->record) {
            return;
        }

        $this->validate($this->subValidationRules((int) $this->record->id));

        $this->record->update([
            'regionalOfficeId' => (int) $this->form['regionalOfficeId'],
            'name' => trim((string) $this->form['name']),
            'status' => $this->form['status'] ?? 'active',
            'sortOrder' => (int) ($this->form['sortOrder'] ?? 0),
        ]);

        $this->rebuildOrgMirror();

        session()->flash('alertType', 'success');
        session()->flash('alertMessage', __('Sub Office was updated.'));
        $this->redirect(HrmsOrganizationalStructure::getUrl().'?tab=sub');
    }
}
