<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Filament\Resources\HrmsJobs\HrmsJobResource;
use App\Http\Controllers\Controller;
use App\Models\HrmsJob;
use App\Services\Hrms\HrmsJobAnnouncementPdfService;
use Symfony\Component\HttpFoundation\Response;

final class HrmsJobAnnouncementDownloadController extends Controller
{
    public function download(HrmsJob $job, HrmsJobAnnouncementPdfService $pdf): Response
    {
        if (! HrmsJobResource::canView($job)) {
            abort(403);
        }

        return $pdf->download($job);
    }

    public function print(HrmsJob $job, HrmsJobAnnouncementPdfService $pdf): Response
    {
        if (! HrmsJobResource::canView($job)) {
            abort(403);
        }

        return $pdf->stream($job);
    }
}
