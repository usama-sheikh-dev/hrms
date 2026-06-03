<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Models\HrmsJob;
use App\Models\HrmsJobApplication;
use App\Support\HrmsJobAnnouncementTemplate;
use App\Support\HrmsJobPosting;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewHrmsJob extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsJobResource::class;

    protected string $view = 'filament.resources.hrms.jobs.view-hrms-job';

    public string $applicantSearch = '';

    public int $applicantPage = 1;

    public int $applicantPerPage = 10;

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function downloadAnnouncement(): StreamedResponse
    {
        /** @var HrmsJob $job */
        $job = $this->record;
        $text = HrmsJobAnnouncementTemplate::build($job);
        $filename = ($job->jobCode ?: 'job-'.$job->id).'-announcement.txt';

        return response()->streamDownload(
            static function () use ($text): void {
                echo $text;
            },
            $filename,
            ['Content-Type' => 'text/plain; charset=UTF-8'],
        );
    }

    public function getApplicantsPaginator(): LengthAwarePaginator
    {
        /** @var HrmsJob $job */
        $job = $this->record;

        $query = HrmsJobApplication::query()
            ->with('candidate')
            ->where('jobId', $job->id);

        if ($this->applicantSearch !== '') {
            $search = '%'.$this->applicantSearch.'%';
            $query->whereHas('candidate', function ($q) use ($search): void {
                $q->where('name', 'LIKE', $search)
                    ->orWhere('email', 'LIKE', $search)
                    ->orWhere('phone', 'LIKE', $search);
            });
        }

        return $query
            ->orderByDesc('appliedAt')
            ->paginate($this->applicantPerPage, ['*'], 'applicantPage', $this->applicantPage);
    }

    public function applicantStageLabel(string $stage): string
    {
        return ucfirst(str_replace('_', ' ', $stage));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsJob $job */
        $job = $this->record->load(['department']);
        $resource = static::getResource();

        return [
            'job' => $job,
            'breadcrumbLabel' => $job->title,
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Job postings',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($job) ? $resource::getUrl('edit', ['record' => $job]) : null,
            'pipelineUrl' => \App\Filament\Pages\HrmsRecruitmentPipeline::getUrl().'?job='.$job->id,
            'statusLabel' => HrmsJobPosting::statusLabel((string) $job->status),
            'publishSummary' => HrmsJobPosting::formatPublishChannelsSummary($job),
            'publishChannels' => HrmsJobPosting::publishChannelOptions(),
            'applicants' => $this->getApplicantsPaginator(),
        ];
    }
}
