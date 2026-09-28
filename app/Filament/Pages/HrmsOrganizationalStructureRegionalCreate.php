<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ManagesOrganizationalStructureForms;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Models\HrmsOrgRegionalOffice;
use App\Support\Hrms;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;

class HrmsOrganizationalStructureRegionalCreate extends Page
{
    use InteractsWithHrmsFilamentTheme;
    use ManagesOrganizationalStructureForms;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Create Regional Office';

    protected static string $routePath = HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_REGIONAL_CREATE;

    protected static ?string $slug = HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_REGIONAL_CREATE;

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
        return HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE_REGIONAL_CREATE;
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
        $this->form = $this->emptyForm();
        $this->form['sortOrder'] = $this->nextRegionalSortOrder();
    }

    /**
     * @return array<string, string>
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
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
            'listUrl' => HrmsOrganizationalStructure::getUrl().'?tab=regional',
            'breadcrumbLabel' => __('Create Regional Office'),
            'boxTitle' => __('Regional Office'),
            'kind' => 'regional',
            'isCreate' => true,
            'regionalOfficeOptions' => [],
        ];
    }

    public function save(): void
    {
        $this->validate($this->regionalValidationRules());

        $headId = $this->defaultHeadId();
        if (! $headId) {
            session()->flash('alertType', 'error');
            session()->flash('alertMessage', __('Head Office is missing. Seed the organogram head first.'));
            $this->redirect(HrmsOrganizationalStructure::getUrl().'?tab=regional');

            return;
        }

        HrmsOrgRegionalOffice::query()->create([
            'headId' => $headId,
            'name' => trim((string) $this->form['name']),
            'status' => $this->form['status'] ?? 'active',
            'sortOrder' => (int) ($this->form['sortOrder'] ?? 0),
            'isFixed' => false,
        ]);

        $this->rebuildOrgMirror();

        session()->flash('alertType', 'success');
        session()->flash('alertMessage', __('Regional Office was created.'));
        $this->redirect(HrmsOrganizationalStructure::getUrl().'?tab=regional');
    }
}
