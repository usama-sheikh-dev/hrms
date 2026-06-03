<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsEmployee;
use App\Models\HrmsInterview;
use App\Models\HrmsJob;
use App\Models\HrmsJobApplication;
use App\Services\Hrms\HrmsRecruitmentInterviewService;
use App\Support\Hrms;
use App\Support\HrmsRouting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class HrmsInterviewSchedule extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Schedule interview';

    protected static string $routePath = HrmsRouting::PAGE_RECRUITMENTS_INTERVIEW_SCHEDULES;

    protected static ?string $slug = HrmsRouting::PAGE_RECRUITMENTS_INTERVIEW_SCHEDULES;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-interview-schedule';

    public ?int $filterJobId = null;

    public ?int $applicationId = null;

    public string $scheduledAt = '';

    public ?int $interviewerId = null;

    public string $location = '';

    public string $alertType = '';

    public string $alertMessage = '';

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u !== null && Hrms::can($u, 'HRMS_RECRUITMENT', 'create');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->scheduledAt = now()->addDay()->minute(0)->second(0)->format('Y-m-d\TH:i');
    }

    public function updatedFilterJobId(?int $value): void
    {
        $this->applicationId = null;
    }

    public function saveInterview(): void
    {
        abort_unless(Hrms::ability(auth()->user(), 'recruitment.create'), 403);

        $this->alertMessage = '';
        $this->alertType = '';

        $this->validate([
            'filterJobId' => ['required', 'integer', 'exists:hrms_jobs,id'],
            'applicationId' => [
                'required',
                'integer',
                Rule::exists('hrms_job_applications', 'id')->where('jobId', $this->filterJobId),
            ],
            'scheduledAt' => ['required', 'date'],
            'interviewerId' => ['required', 'integer', 'exists:hrms_employees,id'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $slots = app(HrmsRecruitmentInterviewService::class);

        try {
            $slots->assertNoInterviewerConflict(
                (int) $this->interviewerId,
                \Carbon\Carbon::parse($this->scheduledAt),
                null
            );
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();

            return;
        }

        HrmsInterview::query()->create([
            'applicationId' => (int) $this->applicationId,
            'scheduledAt' => \Carbon\Carbon::parse($this->scheduledAt),
            'location' => $this->location !== '' ? $this->location : null,
            'interviewerId' => (int) $this->interviewerId,
            'status' => 'scheduled',
        ]);

        $this->applicationId = null;
        $this->location = '';
        $this->interviewerId = null;
        $this->scheduledAt = now()->addDay()->minute(0)->second(0)->format('Y-m-d\TH:i');

        Notification::make()
            ->success()
            ->title('Interview scheduled')
            ->body('The interview has been saved.')
            ->seconds(6)
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $jobs = HrmsJob::query()->orderBy('title')->get(['id', 'title', 'status']);

        $applications = collect();
        if ($this->filterJobId) {
            $applications = HrmsJobApplication::query()
                ->where('jobId', $this->filterJobId)
                ->with('candidate')
                ->orderByDesc('appliedAt')
                ->get(['id', 'jobId', 'candidateId', 'stage', 'appliedAt']);
        }

        $interviewers = HrmsEmployee::query()
            ->where('isActive', true)
            ->orderBy('lastName')
            ->orderBy('firstName')
            ->get(['id', 'firstName', 'lastName', 'employeeCode']);

        return [
            'sectionLabel' => 'Hiring pipeline',
            'pageLabel' => 'Schedule interview',
            'listUrl' => \App\Filament\Pages\HrmsRecruitmentPipeline::getUrl(),
            'backLabel' => 'Back to pipeline',
            'breadcrumbLabel' => 'Schedule interview',
            'boxTitle' => 'Schedule an interview',
            'jobs' => $jobs,
            'applications' => $applications,
            'interviewers' => $interviewers,
        ];
    }
}
