<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeOnboarding;
use App\Support\Hrms;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

class HrmsOnboardingChecklist extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Onboarding checklist';

    protected static string $routePath = 'hrms/onboarding-checklist';

    protected static ?string $slug = 'hrms/onboarding-checklist';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-onboarding-checklist';

    #[Url(as: 'employee')]
    public ?int $employee = null;

    public string $alertType = '';

    public string $alertMessage = '';

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u !== null && Hrms::can($u, 'HRMS_EMPLOYEES', 'read');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function markComplete(int $rowId): void
    {
        abort_unless(
            auth()->user() !== null && Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'update'),
            403
        );

        $row = HrmsEmployeeOnboarding::query()->findOrFail($rowId);

        if ($this->employee !== null && (int) $row->employeeId !== (int) $this->employee) {
            abort(403);
        }

        if ($row->status === 'completed') {
            return;
        }

        $row->status = 'completed';
        $row->completedBy = (int) auth()->id();
        $row->completedAt = now();
        $row->save();

        $this->alertType = 'success';
        $this->alertMessage = 'Task marked complete.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $employees = HrmsEmployee::query()
            ->where('isActive', true)
            ->orderBy('lastName')
            ->orderBy('firstName')
            ->get(['id', 'firstName', 'lastName', 'employeeCode']);

        $rows = collect();
        $selectedEmployee = null;

        if ($this->employee !== null) {
            $selectedEmployee = HrmsEmployee::query()->find($this->employee);
            $rows = HrmsEmployeeOnboarding::query()
                ->where('employeeId', $this->employee)
                ->with('task')
                ->orderBy('taskId')
                ->get();
        }

        return [
            'breadcrumbLabel' => 'Onboarding checklist',
            'boxTitle' => 'New hire onboarding tasks',
            'employees' => $employees,
            'rows' => $rows,
            'selectedEmployee' => $selectedEmployee,
            'canComplete' => auth()->user() !== null && Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'update'),
        ];
    }
}
