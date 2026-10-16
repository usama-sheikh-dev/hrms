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

    /** @var array<int|string, TemporaryUploadedFile|null> Replacement uploads for saved documents (keyed by document id). */
    public array $existingDocumentReplacementFiles = [];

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
        $rules = [];
        $messages = [];

        foreach ($this->pendingDocumentTypes as $key => $type) {
            $type = trim((string) $type);
            $file = $this->pendingDocumentFiles[$key] ?? null;

            if ($type === '' && $file === null) {
                continue;
            }

            $rules['pendingDocumentTypes.'.$key] = ['required', 'string', 'max:100'];
            $rules['pendingDocumentFiles.'.$key] = ['required'];
            $messages['pendingDocumentTypes.'.$key.'.required'] = __('Document type is required when a file is uploaded.');
            $messages['pendingDocumentFiles.'.$key.'.required'] = __('Please choose a file for this document type.');
        }

        foreach ($this->existingDocuments ?? [] as $index => $document) {
            if (! is_array($document)) {
                continue;
            }
            $rules['existingDocuments.'.$index.'.documentType'] = ['required', 'string', 'max:100'];
            $messages['existingDocuments.'.$index.'.documentType.required'] = __('Document type is required.');
        }

        $hasExisting = collect($this->existingDocuments ?? [])->isNotEmpty();

        if ($rules === [] && ! $hasExisting) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'pendingDocumentTypes' => __('Add at least one document before saving.'),
            ]);
        }

        if ($rules !== []) {
            $this->validate($rules, $messages);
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

            if ($type === '' || $file === null) {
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
        $this->existingDocumentReplacementFiles = [];
    }
}
