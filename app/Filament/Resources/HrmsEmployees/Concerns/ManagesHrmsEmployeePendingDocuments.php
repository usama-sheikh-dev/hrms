<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

trait ManagesHrmsEmployeePendingDocuments
{
    /** @var array<string, string> */
    public array $pendingDocumentTypes = [];

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $pendingDocumentFiles = [];

    public function addPendingDocument(): void
    {
        $key = 'doc_'.Str::lower(Str::random(8));
        $this->pendingDocumentTypes[$key] = '';
        // Livewire file uploads require the nested path to exist before upload starts.
        $this->pendingDocumentFiles[$key] = null;
    }

    public function removePendingDocument(string $key): void
    {
        unset($this->pendingDocumentTypes[$key], $this->pendingDocumentFiles[$key]);
    }

    protected function validatePendingDocuments(): void
    {
        foreach ($this->pendingDocumentTypes as $key => $type) {
            $type = trim((string) $type);
            $file = $this->pendingDocumentFiles[$key] ?? null;

            if ($type === '' && $file === null) {
                continue;
            }

            if ($type === '') {
                $this->addError('pendingDocumentTypes.'.$key, __('Document type is required when a file is uploaded.'));

                continue;
            }

            if ($file === null) {
                $this->addError('pendingDocumentFiles.'.$key, __('Please choose a file for this document type.'));

                continue;
            }

            if (strlen($type) > 100) {
                $this->addError('pendingDocumentTypes.'.$key, __('Document type must not exceed 100 characters.'));
            }
        }
    }

    /**
     * @return list<array{documentType: string, file: TemporaryUploadedFile|null}>
     */
    protected function buildPendingDocumentsFromUploads(): array
    {
        $rows = [];

        foreach ($this->pendingDocumentTypes as $key => $type) {
            $type = trim((string) $type);
            $file = $this->pendingDocumentFiles[$key] ?? null;

            if ($type === '' && $file === null) {
                continue;
            }

            $rows[] = [
                'documentType' => $type,
                'file' => $file,
            ];
        }

        return $rows;
    }

    protected function clearPendingDocumentUploads(): void
    {
        $this->pendingDocumentTypes = [];
        $this->pendingDocumentFiles = [];
    }
}
