<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Http\Controllers\Controller;
use App\Support\Hrms;
use App\Support\HrmsEmployeeProfileExportStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class HrmsEmployeeProfileExportDownloadController extends Controller
{
    public function download(string $token): BinaryFileResponse
    {
        $userId = (int) (auth()->id() ?? 0);
        abort_unless($userId > 0, 403);
        abort_unless(Hrms::canDownloadGeneratedExports(Auth::user()), 403);
        abort_unless((bool) preg_match('/^[a-f0-9]{32}$/', $token), 404);

        $payload = HrmsEmployeeProfileExportStatus::pullDownload($userId, $token);
        abort_unless($payload !== null, 404);

        $absolute = Storage::disk('local')->path($payload['path']);
        abort_unless(is_file($absolute), 404);

        return response()->download($absolute, $payload['filename'], [
            'Content-Type' => 'application/pdf',
        ])->deleteFileAfterSend(true);
    }
}
