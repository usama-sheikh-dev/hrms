<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class HrmsEmployeeRecordStorage
{
    /** @var list<string> */
    public const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public static function storeDisciplinaryDocument(int $employeeId, mixed $file, ?string $existingPath = null): ?string
    {
        $resolved = HrmsEmployeeDocumentStorage::resolveUploadedFile($file);
        if ($resolved === null) {
            return $existingPath;
        }

        self::validateUpload($resolved);

        if ($existingPath && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        return $resolved->store('hrms/employees/'.$employeeId.'/disciplinary', 'public');
    }

    public static function storeDeathCaseDocument(int $employeeId, mixed $file, ?string $existingPath = null): ?string
    {
        $resolved = HrmsEmployeeDocumentStorage::resolveUploadedFile($file);
        if ($resolved === null) {
            return $existingPath;
        }

        self::validateUpload($resolved);

        if ($existingPath && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        return $resolved->store('hrms/employees/'.$employeeId.'/death-cases', 'public');
    }

    public static function deleteIfExists(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private static function validateUpload(TemporaryUploadedFile|UploadedFile $file): void
    {
        Validator::make(
            ['file' => $file],
            ['file' => ['file', 'max:5120', 'mimes:pdf,jpg,jpeg,png']],
        )->validate();
    }
}
