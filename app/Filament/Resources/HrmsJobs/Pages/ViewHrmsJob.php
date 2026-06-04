<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Models\HrmsJob;
use App\Support\HrmsJobAnnouncementTemplate;
use App\Support\HrmsJobPosting;
use Filament\Resources\Pages\ViewRecord;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewHrmsJob extends ViewRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsJobResource::class;

    protected string $view = 'filament.resources.hrms.jobs.view-hrms-job';

    public string $alertType = '';

    public string $alertMessage = '';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (session()->has('success')) {
            $this->alertType = 'success';
            $this->alertMessage = (string) session('success');
            session()->forget('success');
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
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

    public function updatePostingStatus(string $status): void
    {
        if (! in_array($status, HrmsJob::STATUSES, true)) {
            return;
        }

        /** @var HrmsJob $job */
        $job = $this->record;

        if (! HrmsJobResource::canEdit($job)) {
            $this->alertType = 'error';
            $this->alertMessage = 'You do not have permission to update this job posting.';

            return;
        }

        if ($status === 'open') {
            $channelData = [
                'publishChannelJobPortal' => $job->publishChannelJobPortal,
                'publishChannelNavttc' => $job->publishChannelNavttc,
                'publishChannelMedia' => $job->publishChannelMedia,
            ];

            if (! HrmsJobPosting::hasActivePublishChannel($channelData)) {
                $this->alertType = 'error';
                $this->alertMessage = 'Select at least one publish channel before publishing. Edit the posting to configure channels.';

                return;
            }

            if (! filled($job->applicationEmail)) {
                $this->alertType = 'error';
                $this->alertMessage = 'Add an application email before publishing. Edit the posting to add one.';

                return;
            }

            $summary = trim((string) ($job->summary ?? ''));
            $resp = trim((string) ($job->responsibilities ?? ''));
            $req = trim((string) ($job->requirements ?? ''));

            if ($summary === '' && $resp === '' && $req === '') {
                $this->alertType = 'error';
                $this->alertMessage = 'Add a summary or key responsibilities / requirements before publishing.';

                return;
            }
        }

        $job->status = $status;

        if ($status === 'open' && $job->publishedAt === null) {
            $job->publishedAt = now();
        }

        $job->save();
        $this->record->refresh();

        $this->alertType = 'success';
        $this->alertMessage = 'Status updated to '.HrmsJobPosting::statusLabel($status).'.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var HrmsJob $job */
        $job = $this->record;
        $resource = static::getResource();

        return [
            'job' => $job,
            'breadcrumbLabel' => $job->title,
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Job postings',
            'listUrl' => $resource::getUrl('index'),
            'editUrl' => $resource::canEdit($job) ? $resource::getUrl('edit', ['record' => $job]) : null,
            'canEdit' => $resource::canEdit($job),
            'statusLabel' => HrmsJobPosting::statusLabel((string) $job->status),
            'publishSummary' => HrmsJobPosting::formatPublishChannelsSummary($job),
            'publishChannels' => HrmsJobPosting::publishChannelOptions(),
        ];
    }
}
