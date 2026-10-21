<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsJob;
use App\Support\HrmsJobAnnouncementTemplate;
use App\Support\HrmsJobPosting;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

final class HrmsJobAnnouncementPdfService
{
    public function download(HrmsJob $job): Response
    {
        return $this->makePdf($job)->download($this->filename($job));
    }

    /**
     * Inline PDF for browser preview / download fallbacks.
     */
    public function stream(HrmsJob $job): Response
    {
        return $this->makePdf($job)->stream($this->filename($job));
    }

    /**
     * HTML announcement document for silent iframe print (same as HRMS reports).
     */
    public function renderHtml(HrmsJob $job): string
    {
        return view('filament.resources.hrms.jobs.job-announcement-pdf', $this->viewData($job))->render();
    }

    public function filename(HrmsJob $job): string
    {
        return ($job->jobCode ?: 'job-'.$job->id).'-announcement.pdf';
    }

    /**
     * @return \Barryvdh\DomPDF\PDF
     */
    private function makePdf(HrmsJob $job)
    {
        return Pdf::loadView('filament.resources.hrms.jobs.job-announcement-pdf', $this->viewData($job));
    }

    /**
     * @return array<string, mixed>
     */
    public function viewData(HrmsJob $job): array
    {
        $job->loadMissing(['appointmentMode', 'experienceLevel']);

        return [
            'job' => $job,
            'statusLabel' => HrmsJobPosting::statusLabel((string) $job->status),
            'publishSummary' => HrmsJobPosting::formatPublishChannelsSummary($job),
            'experienceLabel' => HrmsJobAnnouncementTemplate::experienceLabel($job),
            'sections' => HrmsJobAnnouncementTemplate::contentSections($job),
            'publishChannels' => collect(HrmsJobPosting::publishChannelOptions())
                ->filter(static fn (array $channel): bool => (bool) ($job->{$channel['field']} ?? false))
                ->values()
                ->all(),
        ];
    }
}
