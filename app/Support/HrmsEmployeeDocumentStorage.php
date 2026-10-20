<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class HrmsEmployeeDocumentStorage
{
    /** @var list<string> */
    public const ALLOWED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    /**
     * @param  list<array{documentType?: string, file?: mixed}>|null  $rows
     * @return int Number of documents stored
     */
    public static function storePendingForEmployee(HrmsEmployee $employee, ?array $rows): int
    {
        if (! is_array($rows) || $rows === []) {
            return 0;
        }

        $employeeId = (int) $employee->getKey();
        $uploadedBy = Auth::user()?->getAttribute('loginId');
        $stored = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $type = trim((string) ($row['documentType'] ?? ''));
            $file = self::resolveUploadedFile($row['file'] ?? null);

            if ($type === '' || $file === null) {
                continue;
            }

            self::validateUpload($file);

            $dir = 'hrms/employees/'.$employeeId.'/documents';
            $path = $file->store($dir, 'public');

            HrmsEmployeeDocument::query()->create([
                'employeeId' => $employeeId,
                'documentType' => $type,
                'fileName' => $file->getClientOriginalName(),
                'filePath' => $path,
                'uploadedBy' => $uploadedBy,
            ]);
            $stored++;
        }

        return $stored;
    }

    public static function resolveUploadedFile(mixed $raw): TemporaryUploadedFile|UploadedFile|null
    {
        if ($raw instanceof TemporaryUploadedFile || $raw instanceof UploadedFile) {
            return $raw;
        }

        if (! is_array($raw)) {
            return null;
        }

        foreach ($raw as $item) {
            $resolved = self::resolveUploadedFile($item);
            if ($resolved !== null) {
                return $resolved;
            }
        }

        return null;
    }

    public static function storeProfilePhoto(mixed $raw, ?string $existingPath = null): ?string
    {
        if ($raw === null || $raw === '') {
            if (filled($existingPath) && Storage::disk('public')->exists($existingPath)) {
                Storage::disk('public')->delete($existingPath);
            }

            return null;
        }

        if (is_string($raw)) {
            return $raw;
        }

        $upload = self::resolveUploadedFile($raw);
        if ($upload === null) {
            return $existingPath;
        }

        self::validateProfilePhoto($upload);

        if (filled($existingPath) && Storage::disk('public')->exists($existingPath)) {
            Storage::disk('public')->delete($existingPath);
        }

        return $upload->store('hrms/profile-photos', 'public');
    }

    public static function validateProfilePhoto(TemporaryUploadedFile|UploadedFile $file): void
    {
        Validator::make(
            ['profilePhoto' => $file],
            [
                'profilePhoto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            ],
            [
                'profilePhoto.max' => __('The profile photo must not be larger than 2 MB.'),
                'profilePhoto.mimes' => __('The profile photo must be a JPG or PNG image.'),
            ],
        )->validate();
    }

    public static function validateUpload(TemporaryUploadedFile|UploadedFile $file): void
    {
        Validator::make(
            ['document_file' => $file],
            [
                'document_file' => [
                    'required',
                    'file',
                    'max:5120',
                    'mimetypes:'.implode(',', self::ALLOWED_MIMES),
                    'mimes:pdf,jpg,jpeg,png',
                ],
            ],
            [
                'document_file.max' => __('Each document must not be larger than 5 MB.'),
                'document_file.mimetypes' => __('Documents must be PDF, JPG, or PNG files.'),
            ],
        )->validate();
    }

    /**
     * Replace the stored file on an existing employee document (same DB row).
     */
    public static function replaceDocumentFile(HrmsEmployeeDocument $document, mixed $raw): bool
    {
        $upload = self::resolveUploadedFile($raw);
        if ($upload === null) {
            return false;
        }

        self::validateUpload($upload);

        $employeeId = (int) ($document->employeeId ?? 0);
        $dir = 'hrms/employees/'.$employeeId.'/documents';
        $path = $upload->store($dir, 'public');

        $oldPath = (string) ($document->filePath ?? '');
        $document->update([
            'fileName' => $upload->getClientOriginalName(),
            'filePath' => $path,
        ]);

        if ($oldPath !== '' && $oldPath !== $path && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return true;
    }
}
