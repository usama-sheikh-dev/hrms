<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsKnowledgeArticle;
use App\Models\HrmsKnowledgeArticleFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class HrmsKnowledgeArticleFileStorage
{
    public const MAX_KB = 5120;

    /** @var list<string> */
    public const ALLOWED_MIMES = [
        'application/pdf',
    ];

    /**
     * @param  list<array{fileName?: string, file?: mixed}>  $rows
     * @return int Number of files stored
     */
    public static function storePendingForArticle(HrmsKnowledgeArticle $article, array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $articleId = (int) $article->getKey();
        $uploadedBy = Auth::user()?->getAttribute('loginId');
        $sortBase = (int) $article->files()->max('sortOrder');
        $stored = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $file = self::resolveUploadedFile($row['file'] ?? null);
            if ($file === null) {
                continue;
            }

            self::validateUpload($file);

            $fileName = trim((string) ($row['fileName'] ?? ''));
            if ($fileName === '') {
                $fileName = $file->getClientOriginalName();
            }
            if (! str_ends_with(strtolower($fileName), '.pdf')) {
                $fileName .= '.pdf';
            }

            $dir = 'hrms/knowledge-hub/'.$articleId;
            $path = $file->storeAs(
                $dir,
                now()->format('YmdHis').'_'.self::safeFileName($fileName),
                'public',
            );

            HrmsKnowledgeArticleFile::query()->create([
                'knowledgeArticleId' => $articleId,
                'fileName' => $fileName,
                'filePath' => $path,
                'sortOrder' => ++$sortBase,
                'uploadedBy' => $uploadedBy,
            ]);
            $stored++;
        }

        return $stored;
    }

    /**
     * @param  list<int>  $fileIds
     */
    public static function deleteByIds(HrmsKnowledgeArticle $article, array $fileIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $fileIds))));
        if ($ids === []) {
            return;
        }

        $files = $article->files()->whereIn('id', $ids)->get();
        foreach ($files as $file) {
            self::deleteStoredFile($file->filePath);
            $file->delete();
        }
    }

    public static function deleteStoredFile(?string $path): void
    {
        if (! filled($path)) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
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

    public static function validateUpload(TemporaryUploadedFile|UploadedFile $file): void
    {
        Validator::make(
            ['file' => $file],
            [
                'file' => [
                    'required',
                    'file',
                    'max:'.self::MAX_KB,
                    'mimes:pdf',
                    'mimetypes:'.implode(',', self::ALLOWED_MIMES),
                ],
            ],
            [
                'file.mimes' => __('Only PDF documents are allowed.'),
                'file.mimetypes' => __('Only PDF documents are allowed.'),
                'file.max' => __('Each document must be :max KB or smaller.', ['max' => self::MAX_KB]),
            ],
        )->validate();
    }

    private static function safeFileName(string $name): string
    {
        $name = basename($name);
        $name = preg_replace('/[^\w.\- ()]+/u', '_', $name) ?? $name;

        return $name !== '' ? $name : 'document.pdf';
    }
}
