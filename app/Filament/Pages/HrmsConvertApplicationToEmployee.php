<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsJobApplication;
use App\Services\Hrms\HrmsCandidateToEmployeeConversionService;
use App\Support\Hrms;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class HrmsConvertApplicationToEmployee extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Convert to employee';

    protected static string $routePath = HrmsRouting::PAGE_RECRUITMENTS_APPLICATION_EMPLOYEE_CONVERSIONS;

    protected static ?string $slug = HrmsRouting::PAGE_RECRUITMENTS_APPLICATION_EMPLOYEE_CONVERSIONS;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-convert-application-to-employee';

    public ?int $application = null;

    public ?int $designationId = null;

    public ?int $managerId = null;

    public string $joiningDate = '';

    public ?int $employeeTypeId = null;

    public string $password = '';

    public string $alertType = '';

    public string $alertMessage = '';

    public static function canAccess(): bool
    {
        $u = Auth::user();

        return $u !== null
            && Hrms::ability($u, 'recruitment.manage')
            && Hrms::ability($u, 'employee.create');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $routeApplication = request()->route('application');
        $this->application = $routeApplication !== null ? (int) $routeApplication : null;

        if ($this->application === null) {
            abort(404, 'Application is required.');
        }

        $app = HrmsJobApplication::query()->find($this->application);
        if ($app === null) {
            abort(404);
        }
        if ($app->stage !== 'selected') {
            abort(403, 'Only applications in the selected stage can be converted.');
        }
        if ($app->convertedEmployeeId !== null) {
            abort(403, 'This application has already been converted.');
        }

        $this->joiningDate = now()->format('Y-m-d');
        $this->employeeTypeId = HrmsEmployeeType::query()
            ->active()
            ->where('code', 'full_time')
            ->value('id');
    }

    public function submitConversion(HrmsCandidateToEmployeeConversionService $conversion): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'application' => ['required', 'integer', 'exists:hrms_job_applications,id'],
            'designationId' => ['required', 'integer', 'exists:hrms_designations,id'],
            'managerId' => ['nullable', 'integer', 'exists:hrms_employees,id'],
            'joiningDate' => ['required', 'date'],
            'employeeTypeId' => ['required', 'integer', 'exists:hrms_employee_types,id'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ]);

        try {
            $result = $conversion->convertFromApplication((int) $this->application, [
                'designation_id' => (int) $this->designationId,
                'manager_id' => $this->managerId ? (int) $this->managerId : null,
                'joining_date' => $this->joiningDate,
                'employee_type_id' => (int) $this->employeeTypeId,
                'password' => $this->password !== '' ? $this->password : null,
            ], (int) auth()->id());
        } catch (\InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();

            return;
        }

        $emp = $result['employee'];
        $pw = $result['temporary_password'];
        $this->alertType = 'success';
        $this->alertMessage = $pw !== null
            ? 'Employee created. Temporary password: '.$pw.' — share securely with the new hire and ask them to change it after first login.'
            : 'Employee created. The employee list has been updated.';

        session()->flash('success', $this->alertMessage);

        $this->redirect(HrmsEmployeeResource::getUrl('edit', ['record' => $emp->id]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $app = $this->application !== null
            ? HrmsJobApplication::query()->with(['candidate', 'job.department', 'convertedEmployee'])->find($this->application)
            : null;

        $designations = collect();
        $managers = collect();
        $departmentId = null;

        if ($app && $app->job) {
            $departmentId = (int) $app->job->departmentId;
            $designations = HrmsDesignation::query()
                ->where('departmentId', $departmentId)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']);

            $managers = HrmsEmployee::query()
                ->where('status', 'active')
                ->where('isActive', true)
                ->where('departmentId', $departmentId)
                ->orderBy('lastName')
                ->orderBy('firstName')
                ->get(['id', 'firstName', 'lastName', 'employeeCode']);
        }

        return [
            'breadcrumbLabel' => 'Convert to employee',
            'sectionLabel' => 'Hiring pipeline',
            'listUrl' => \App\Filament\Pages\HrmsRecruitmentPipeline::getUrl(),
            'boxTitle' => 'Convert selected candidate to employee',
            'applicationModel' => $app,
            'designations' => $designations,
            'managers' => $managers,
            'departmentId' => $departmentId,
            'employeeTypes' => HrmsEmployeeType::query()->active()->orderBy('sortOrder')->orderBy('name')->get(['id', 'name']),
        ];
    }
}
