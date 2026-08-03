<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Support\Hrms;
use App\Support\HrmsBudgetCalculator;
use App\Support\HrmsFyBudgetService;
use App\Support\HrmsRouting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;

class HrmsBudgetSettings extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Budget Settings';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_BUDGET_SETTINGS;

    protected static ?string $slug = HrmsRouting::PAGE_BUDGET_SETTINGS;

    protected string $view = 'filament.pages.budget-settings';

    /** @var array<string, mixed> */
    public array $medicalForm = [];

    /** @var array<string, mixed> */
    public array $houseForm = [];

    public string $alertType = '';

    public string $alertMessage = '';

    public static function getSlug(?Panel $panel = null): string
    {
        return HrmsRouting::PAGE_BUDGET_SETTINGS;
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::can($user, 'HRMS_BUDGET_SETTINGS', 'read');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        $this->loadFormsFromSnapshots();
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $fy = HrmsFyBudgetService::pakistanFy();
        $canUpdate = Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update');

        return [
            'breadcrumbLabel' => __('Budget Settings'),
            'boxTitle' => __('FY Budget Settings'),
            'dashboardUrl' => Dashboard::getUrl(),
            'fyLabel' => $fy['label'],
            'fyRange' => $fy['start']->format('d-m-Y').' – '.$fy['end']->format('d-m-Y'),
            'canUpdate' => $canUpdate,
        ];
    }

    public function saveMedicalBudget(): void
    {
        $this->persistBudget('medical', $this->medicalForm);
    }

    public function saveHouseBudget(): void
    {
        $this->persistBudget('house', $this->houseForm);
    }

    /**
     * @param  array<string, mixed>  $form
     */
    protected function persistBudget(string $category, array $form): void
    {
        if (! Hrms::can(Auth::user(), 'HRMS_BUDGET_SETTINGS', 'update')) {
            $this->alertType = 'error';
            $this->alertMessage = __('You do not have permission to update budget settings.');

            return;
        }

        $prefix = $category === 'house' ? 'houseForm' : 'medicalForm';

        $validated = $this->validate([
            "{$prefix}.totalBudget" => ['required', 'numeric', 'min:0'],
        ]);

        $data = $validated[$prefix];

        HrmsFyBudgetService::upsertSettings(
            $category === 'house'
                ? HrmsFyBudgetService::CATEGORY_HOUSE
                : HrmsFyBudgetService::CATEGORY_MEDICAL,
            $data['totalBudget'] ?? 0,
            0,
        );

        $this->loadFormsFromSnapshots();

        $label = $category === 'house' ? __('House Requisition') : __('Medical Reimbursement');
        $this->alertType = 'success';
        $this->alertMessage = __(':label budget saved for the current financial year.', ['label' => $label]);

        Notification::make()
            ->success()
            ->title(__('Budget saved'))
            ->body($this->alertMessage)
            ->send();
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    protected function loadFormsFromSnapshots(): void
    {
        $medical = HrmsFyBudgetService::medicalSnapshot();
        $house = HrmsFyBudgetService::houseSnapshot();

        $this->medicalForm = $this->formFromSnapshot($medical);
        $this->houseForm = $this->formFromSnapshot($house);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    protected function formFromSnapshot(array $snapshot): array
    {
        $totalBudget = HrmsBudgetCalculator::toFloat($snapshot['budgetAllocatedRaw'] ?? 0)
            + HrmsBudgetCalculator::toFloat($snapshot['reappropriationRaw'] ?? 0);

        return [
            'fyLabel' => $snapshot['fyLabel'],
            'totalBudget' => (string) $totalBudget,
            'expenditure' => $snapshot['expenditure'],
            'balance' => $snapshot['balance'],
            'claimCount' => $snapshot['claimCount'],
        ];
    }
}
