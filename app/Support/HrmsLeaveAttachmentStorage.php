<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsLeaveRequest;
use Illuminate\Support\Facades\Storage;

final class HrmsLeaveAttachmentStorage
{
    public static function storeForLeaveRequest(HrmsLeaveRequest $request, mixed $raw): void
    {
        $upload = HrmsEmployeeDocumentStorage::resolveUploadedFile($raw);
        if ($upload === null) {
            return;
        }

        HrmsEmployeeDocumentStorage::validateUpload($upload);

        $existingPath = filled($request->attachmentFilePath) ? (string) $request->attachmentFilePath : null;
        if ($existingPath !== null && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        $path = $upload->store('hrms/leave-requests/'.$request->getKey(), 'public');

        $request->attachmentFileName = $upload->getClientOriginalName();
        $request->attachmentFilePath = $path;
        $request->save();
    }
}
