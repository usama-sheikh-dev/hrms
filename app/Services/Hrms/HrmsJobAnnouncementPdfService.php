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
        $filename = ($job->jobCode ?: 'job-'.$job->id).'-announcement.pdf';

        return Pdf::loadView('filament.resources.hrms.jobs.job-announcement-pdf', $this->viewData($job))
            ->download($filename);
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
