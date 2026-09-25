<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsKnowledgeArticle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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
        /** @var list<array{id: string, fileName: string, filePath: string, sortOrder: int, uploadedBy: int|null}> $attachments */
        $attachments = array_values(array_filter(
            is_array($article->attachments) ? $article->attachments : [],
            static fn ($row) => is_array($row),
        ));
        $sortBase = (int) collect($attachments)->max('sortOrder');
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

            $attachments[] = [
                'id' => (string) Str::uuid(),
                'fileName' => $fileName,
                'filePath' => $path,
                'sortOrder' => ++$sortBase,
                'uploadedBy' => $uploadedBy !== null ? (int) $uploadedBy : null,
            ];
            $stored++;
        }

        if ($stored > 0) {
            $article->attachments = $attachments;
            $article->save();
        }

        return $stored;
    }

    /**
     * @param  list<string>  $fileIds
     */
    public static function deleteByIds(HrmsKnowledgeArticle $article, array $fileIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $fileIds))));
        if ($ids === []) {
            return;
        }

        /** @var list<array{id?: string, fileName?: string, filePath?: string, sortOrder?: int, uploadedBy?: int|null}> $attachments */
        $attachments = array_values(array_filter(
            is_array($article->attachments) ? $article->attachments : [],
            static fn ($row) => is_array($row),
        ));

        $kept = [];
        $changed = false;

        foreach ($attachments as $row) {
            $id = (string) ($row['id'] ?? '');
            if ($id !== '' && in_array($id, $ids, true)) {
                self::deleteStoredFile(isset($row['filePath']) ? (string) $row['filePath'] : null);
                $changed = true;

                continue;
            }

            $kept[] = $row;
        }

        if ($changed) {
            $article->attachments = $kept;
            $article->save();
        }
    }

    public static function deleteAllForArticle(HrmsKnowledgeArticle $article): void
    {
        $attachments = is_array($article->attachments) ? $article->attachments : [];
        foreach ($attachments as $row) {
            if (! is_array($row)) {
                continue;
            }
            self::deleteStoredFile(isset($row['filePath']) ? (string) $row['filePath'] : null);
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
