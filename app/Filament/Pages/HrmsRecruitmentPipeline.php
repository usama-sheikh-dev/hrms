<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\DispatchesFilterReset;
use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsJob;
use App\Models\HrmsJobApplication;
use App\Support\Hrms;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

class HrmsRecruitmentPipeline extends Page
{
    use DispatchesFilterReset;
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Hiring pipeline';

    protected static string $routePath = HrmsRouting::PAGE_RECRUITMENTS_PIPELINES;

    protected static ?string $slug = HrmsRouting::PAGE_RECRUITMENTS_PIPELINES;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.hrms-recruitment-pipeline';

    #[Url(as: 'job')]
    public ?int $job = null;

    public string $alertType = '';

    public string $alertMessage = '';

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return $u !== null && Hrms::can($u, 'HRMS_RECRUITMENT', 'read');
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        if ($this->job !== null && ! HrmsJob::query()->whereKey($this->job)->exists()) {
            $this->job = null;
        }

        if ($this->job === null) {
            $first = HrmsJob::query()->orderByDesc('updatedAt')->value('id');
            if ($first !== null) {
                $this->job = (int) $first;
            }
        }
    }

    public function updatedJob(?int $value): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
        if ($value !== null && ! HrmsJob::query()->whereKey($value)->exists()) {
            $this->job = null;
        }
    }

    public function resetFilters(): void
    {
        $this->job = null;
        $this->dispatchFiltersReset();
    }

    public function moveToStage(int $applicationId, string $stage): void
    {
        abort_unless(Hrms::ability(auth()->user(), 'recruitment.manage'), 403);
        abort_unless(in_array($stage, HrmsJobApplication::STAGES, true), 400);
        abort_unless($this->job !== null, 400);

        $app = HrmsJobApplication::query()->findOrFail($applicationId);
        abort_unless((int) $app->jobId === (int) $this->job, 403);

        if ($app->convertedEmployeeId !== null) {
            $this->alertType = 'error';
            $this->alertMessage = 'This application was converted to an employee; pipeline stage cannot be changed.';

            return;
        }

        $app->stage = $stage;
        $app->save();

        $this->alertType = 'success';
        $this->alertMessage = 'Candidate moved to “'.str_replace('_', ' ', $stage).'”.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $jobs = HrmsJob::query()->orderByDesc('updatedAt')->get(['id', 'title', 'status']);
        $stages = HrmsJobApplication::STAGES;
        $columns = [];
        foreach ($stages as $s) {
            $columns[$s] = [];
        }

        $currentJob = null;
        if ($this->job !== null) {
            $currentJob = HrmsJob::query()->with('department')->find($this->job);
            $apps = HrmsJobApplication::query()
                ->where('jobId', $this->job)
                ->with(['candidate', 'convertedEmployee'])
                ->orderByDesc('appliedAt')
                ->get();
            foreach ($stages as $s) {
                $columns[$s] = $apps->where('stage', $s)->values()->all();
            }
        }

        $u = auth()->user();

        return [
            'breadcrumbLabel' => 'Hiring pipeline',
            'boxTitle' => 'Candidate pipeline (kanban)',
            'jobs' => $jobs,
            'stages' => $stages,
            'columns' => $columns,
            'currentJob' => $currentJob,
            'canMove' => $u !== null && Hrms::ability($u, 'recruitment.manage'),
            'canConvertToEmployee' => $u !== null
                && Hrms::ability($u, 'recruitment.manage')
                && Hrms::ability($u, 'employee.create'),
            'scheduleInterviewUrl' => \App\Filament\Pages\HrmsInterviewSchedule::getUrl(),
        ];
    }
}
