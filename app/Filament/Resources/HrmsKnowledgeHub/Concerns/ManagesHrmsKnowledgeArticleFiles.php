<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsKnowledgeHub\Concerns;

use App\Models\HrmsKnowledgeArticle;
use App\Support\HrmsKnowledgeArticleFileStorage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

trait ManagesHrmsKnowledgeArticleFiles
{
    /** @var array<string, string> */
    public array $knowledgeFileNames = [];

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $knowledgeFileUploads = [];

    /** @var list<string> */
    public array $removedKnowledgeFileIds = [];

    public function addKnowledgeFile(): void
    {
        $key = 'file_'.Str::lower(Str::random(8));
        $this->knowledgeFileNames[$key] = '';
        // Livewire file uploads require the nested path to exist before upload starts.
        $this->knowledgeFileUploads[$key] = null;
    }

    public function removeKnowledgeFile(string $key): void
    {
        unset($this->knowledgeFileNames[$key], $this->knowledgeFileUploads[$key]);
    }

    public function removeExistingKnowledgeFile(string $fileId): void
    {
        $fileId = trim($fileId);
        if ($fileId === '') {
            return;
        }

        if (! in_array($fileId, $this->removedKnowledgeFileIds, true)) {
            $this->removedKnowledgeFileIds[] = $fileId;
        }
    }

    public function updatedKnowledgeFileUploads(mixed $value, ?string $key = null): void
    {
        if (! is_string($key) || $key === '') {
            return;
        }

        $file = HrmsKnowledgeArticleFileStorage::resolveUploadedFile($value);
        if ($file === null) {
            return;
        }

        $currentName = trim((string) ($this->knowledgeFileNames[$key] ?? ''));
        if ($currentName === '') {
            $this->knowledgeFileNames[$key] = $file->getClientOriginalName();
        }
    }

    protected function validateKnowledgeFiles(): void
    {
        $rules = [];
        $messages = [];

        foreach ($this->knowledgeFileNames as $key => $name) {
            $name = trim((string) $name);
            $file = $this->knowledgeFileUploads[$key] ?? null;

            if ($name === '' && $file === null) {
                continue;
            }

            $rules['knowledgeFileNames.'.$key] = ['required', 'string', 'max:255'];
            $rules['knowledgeFileUploads.'.$key] = [
                'required',
                'file',
                'max:'.HrmsKnowledgeArticleFileStorage::MAX_KB,
                'mimes:pdf',
            ];
            $messages['knowledgeFileNames.'.$key.'.required'] = __('File name is required when a file is uploaded.');
            $messages['knowledgeFileUploads.'.$key.'.required'] = __('Please choose a document for this row.');
            $messages['knowledgeFileUploads.'.$key.'.mimes'] = __('Only PDF documents are allowed.');
            $messages['knowledgeFileUploads.'.$key.'.max'] = __('Each document must be 5MB or smaller.');
        }

        if ($rules !== []) {
            $this->validate($rules, $messages);
        }
    }

    /**
     * @return list<array{fileName: string, file: TemporaryUploadedFile|null}>
     */
    protected function buildPendingKnowledgeFilesFromUploads(): array
    {
        $rows = [];

        foreach ($this->knowledgeFileNames as $key => $name) {
            $name = trim((string) $name);
            $file = HrmsKnowledgeArticleFileStorage::resolveUploadedFile(
                $this->knowledgeFileUploads[$key] ?? null,
            );

            if ($file === null) {
                continue;
            }

            if ($name === '') {
                $name = $file->getClientOriginalName();
            }

            $rows[] = [
                'fileName' => $name,
                'file' => $file,
            ];
        }

        return $rows;
    }

    protected function persistKnowledgeArticleFiles(HrmsKnowledgeArticle $article): void
    {
        if ($this->removedKnowledgeFileIds !== []) {
            HrmsKnowledgeArticleFileStorage::deleteByIds($article, $this->removedKnowledgeFileIds);
            $this->removedKnowledgeFileIds = [];
        }

        $pending = $this->buildPendingKnowledgeFilesFromUploads();
        if ($pending !== []) {
            HrmsKnowledgeArticleFileStorage::storePendingForArticle($article, $pending);
        }

        $this->clearKnowledgeFileUploads();
    }

    protected function clearKnowledgeFileUploads(): void
    {
        $this->knowledgeFileNames = [];
        $this->knowledgeFileUploads = [];
    }
}
