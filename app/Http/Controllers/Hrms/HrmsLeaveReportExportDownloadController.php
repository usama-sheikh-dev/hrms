<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Http\Controllers\Controller;
use App\Support\Hrms;
use App\Support\HrmsLeaveReportExportStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

final class HrmsLeaveReportExportDownloadController extends Controller
{
    public function download(string $token): BinaryFileResponse|Response
    {
        $userId = (int) (auth()->id() ?? 0);
        abort_unless($userId > 0, 403);
        abort_unless(Hrms::canDownloadGeneratedExports(Auth::user()), 403);
        abort_unless((bool) preg_match('/^[a-f0-9]{32}$/', $token), 404);

        $payload = HrmsLeaveReportExportStatus::pullDownload($userId, $token);
        abort_unless($payload !== null, 404);

        $absolute = Storage::disk('local')->path($payload['path']);
        abort_unless(is_file($absolute), 404);

        $format = (string) ($payload['format'] ?? HrmsLeaveReportExportStatus::FORMAT_PDF);
        $filename = (string) $payload['filename'];

        if ($format === HrmsLeaveReportExportStatus::FORMAT_PRINT) {
            return response()->file($absolute, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ])->deleteFileAfterSend(true);
        }

        $contentType = $format === HrmsLeaveReportExportStatus::FORMAT_CSV
            ? 'text/csv; charset=UTF-8'
            : 'application/pdf';

        return response()->download($absolute, $filename, [
            'Content-Type' => $contentType,
        ])->deleteFileAfterSend(true);
    }
}
