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

class HrmsOrganizationalStructureSubCreate extends Page
{
    use InteractsWithHrmsFilamentTheme;
    use ManagesOrganizationalStructureForms;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Create Sub Office';

    protected static string $routePath = HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_SUB_CREATE;

    protected static ?string $slug = HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_SUB_CREATE;

    protected string $view = 'filament.pages.organizational-structure-form';

    /** @var array{name: string, status: string, sortOrder: int|string, regionalOfficeId: int|string|null} */
    public array $form = [
        'name' => '',
        'status' => 'active',
        'sortOrder' => 0,
        'regionalOfficeId' => null,
    ];

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_SUB_CREATE;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user && Hrms::can($user, HrmsOrganizationalStructure::PERMISSION, 'create');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        $this->form = $this->emptyForm(true);
        $this->form['sortOrder'] = $this->nextSubSortOrder(null);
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
            'breadcrumbLabel' => __('Create Sub Office'),
            'boxTitle' => __('Sub Office'),
            'kind' => 'sub',
            'isCreate' => true,
            'regionalOfficeOptions' => $this->regionalOfficeOptions(),
        ];
    }

    public function save(): void
    {
        $this->validate($this->subValidationRules());

        $regionalId = (int) $this->form['regionalOfficeId'];

        HrmsOrgSubOffice::query()->create([
            'regionalOfficeId' => $regionalId,
            'name' => trim((string) $this->form['name']),
            'status' => $this->form['status'] ?? 'active',
            'sortOrder' => (int) ($this->form['sortOrder'] ?? $this->nextSubSortOrder($regionalId)),
            'isFixed' => false,
        ]);

        $this->rebuildOrgMirror();

        session()->flash('alertType', 'success');
        session()->flash('alertMessage', __('Sub Office was created.'));
        $this->redirect(HrmsOrganizationalStructure::getUrl().'?tab=sub');
    }
}
