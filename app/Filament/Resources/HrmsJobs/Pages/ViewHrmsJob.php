<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Models\HrmsJob;
use App\Services\Hrms\HrmsJobAnnouncementPdfService;
use App\Support\HrmsJobPosting;
use App\Support\HrmsReportPrintBrowser;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Livewire\Attributes\Renderless;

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

        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = (string) session('alertType');
            $this->alertMessage = (string) session('alertMessage');
            session()->forget(['alertType', 'alertMessage']);
        } elseif (session()->has('success')) {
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

    /**
     * Same UX as HRMS reports: preparing loader → browser print dialog
     * (silent iframe — stays on this page, no new tab).
     */
    #[Renderless]
    public function printAnnouncement(): void
    {
        /** @var HrmsJob $job */
        $job = $this->record;

        if (! HrmsJobResource::canView($job)) {
            abort(403);
        }

        try {
            $html = app(HrmsJobAnnouncementPdfService::class)->renderHtml($job);
        } catch (\Throwable $e) {
            report($e);
            $this->js('window.hideLoadingModal && window.hideLoadingModal()');
            Notification::make()
                ->title(__('Unable to prepare the print view. Please try again.'))
                ->danger()
                ->send();

            return;
        }

        $this->js(
            'window.hideLoadingModal && window.hideLoadingModal();'
            .HrmsReportPrintBrowser::openFromHtmlJs($html)
        );
    }

    public function updatePostingStatus(string $status): void
    {
        if ($status !== 'open') {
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
        $job->loadMissing(['appointmentMode', 'experienceLevel']);
        $resource = static::getResource();

        return [
            'job' => $job,
            'breadcrumbLabel' => __('View Job Posting'),
            'sectionLabel' => $resource::getNavigationLabel() ?? 'Job postings',
            'listUrl' => $resource::getUrl('index'),
            'downloadUrl' => route('hrms.jobs.announcement.download', ['job' => $job]),
            'editUrl' => $resource::canEdit($job) ? $resource::getUrl('edit', ['record' => $job]) : null,
            'canEdit' => $resource::canEdit($job),
            'statusLabel' => HrmsJobPosting::statusLabel((string) $job->status),
            'publishSummary' => HrmsJobPosting::formatPublishChannelsSummary($job),
            'publishChannels' => HrmsJobPosting::publishChannelOptions(),
        ];
    }
}
