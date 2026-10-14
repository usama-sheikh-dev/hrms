@php
    $existingDocuments = collect();
    if (
        isset($this->record)
        && $this->record instanceof \App\Models\HrmsEmployee
        && $this->record->exists
    ) {
        $existingDocuments = $this->record->relationLoaded('documents')
            ? $this->record->documents
            : $this->record->documents()->orderByDesc('createdAt')->get();
    }

    $hasPending = count($this->pendingDocumentTypes) > 0;
    $hasExisting = $existingDocuments->isNotEmpty();
    $showTable = $hasPending || $hasExisting;
@endphp

<div class="hrms-pending-documents-field w-full">
    <div class="mb-3">
        <p class="ti-form-label mb-0.5">{{ __('Documents') }}</p>
        <p class="text-[11px] text-slate-500 mb-0">{{ __('Document Type and Document File are required for each row. PDF or image, max 5MB.') }}</p>
    </div>

    @if($showTable)
        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="ti-custom-table mb-0 w-full min-w-[520px]">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700 w-[42%]">
                                {{ __('Document Type') }} <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700">
                                {{ __('Document File') }} <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-end text-sm font-semibold text-slate-700 w-14">
                                <span class="sr-only">{{ __('Remove') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($existingDocuments as $document)
                            <tr wire:key="existing-doc-{{ $document->id }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-top">
                                    <div class="hrms-pending-doc-input-cell">
                                        <input
                                            type="text"
                                            class="form-control w-full hrms-pending-doc-text-input bg-slate-50"
                                            value="{{ $document->documentType }}"
                                            readonly
                                        />
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="hrms-pending-doc-input-cell">
                                        <div class="hrms-file-upload-field hrms-file-upload-field--compact w-full">
                                            <div class="form-control hrms-saved-doc-file-input flex items-stretch !p-0 overflow-hidden rounded-sm border border-gray-200 bg-white">
                                                <span class="inline-flex items-center shrink-0 px-4 text-sm font-medium text-slate-700 bg-slate-100 border-r border-gray-200 h-[2.65rem]">
                                                    {{ __('Choose File') }}
                                                </span>
                                                <span class="inline-flex items-center min-w-0 flex-1 px-3 text-sm text-slate-700 truncate h-[2.65rem]" title="{{ $document->fileName }}">
                                                    {{ $document->fileName }}
                                                </span>
                                            </div>
                                            <div class="mt-1 flex items-center gap-2 text-xs flex-wrap">
                                                <div class="flex items-center gap-1 text-muted">
                                                    <i class="ri-attachment-2 text-primary"></i>
                                                    <span class="font-medium">{{ __('Current:') }}</span>
                                                </div>
                                                <span
                                                    class="text-defaulttextcolor dark:text-white font-medium truncate"
                                                    style="max-width: 180px;"
                                                    title="{{ $document->fileName }}"
                                                >{{ $document->fileName }}</span>
                                                @if(filled($document->filePath))
                                                    <button
                                                        type="button"
                                                        class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                                                        title="{{ __('View file') }}"
                                                        onclick="window.openMediaPreview && window.openMediaPreview(@js($document->fileName), @js($document->filePath))"
                                                    >
                                                        <i class="ri-eye-line text-sm"></i>
                                                        <span>{{ __('View') }}</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top text-end">
                                    <div class="hrms-pending-doc-action-cell">
                                        <button
                                            type="button"
                                            wire:click="deleteEmployeeDocument({{ $document->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="deleteEmployeeDocument"
                                            class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                            title="{{ __('Remove document') }}"
                                        >
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($this->pendingDocumentTypes as $key => $type)
                            <tr wire:key="pending-doc-{{ $key }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-top">
                                    <div class="hrms-pending-doc-input-cell">
                                        <input
                                            type="text"
                                            wire:model.defer="pendingDocumentTypes.{{ $key }}"
                                            class="form-control w-full hrms-pending-doc-text-input"
                                            placeholder="{{ __('e.g. CNIC, degree, appointment letter') }}"
                                            maxlength="100"
                                        />
                                        @error('pendingDocumentTypes.'.$key)
                                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="hrms-pending-doc-input-cell">
                                        {{-- Create form still uses Livewire upload on pick (main create submit). Edit Documents module uses deferred pick. --}}
                                        <div class="hrms-file-upload-field hrms-file-upload-field--compact w-full">
                                            <x-reusable-file-picker
                                                wireModel="pendingDocumentFiles.{{ $key }}"
                                                :enableWireModel="true"
                                                :hideLabel="true"
                                                :compact="true"
                                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                                :maxSizeBytes="5242880"
                                                :helpText="__('Accepted: .pdf, .jpg, .jpeg, .png | Maximum file size: 5 MB')"
                                                errorKey="pendingDocumentFiles.{{ $key }}"
                                                colSpan=""
                                            />
                                        </div>
                                        @error('pendingDocumentFiles.'.$key)
                                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top text-end">
                                    <div class="hrms-pending-doc-action-cell">
                                        <button
                                            type="button"
                                            wire:click="removePendingDocument('{{ $key }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="removePendingDocument"
                                            class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                            title="{{ __('Remove document') }}"
                                        >
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">{{ __('No documents added yet.') }}</p>
        </div>
    @endif

    <button
        type="button"
        wire:click="addPendingDocument"
        wire:loading.attr="disabled"
        wire:target="addPendingDocument"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <i class="ri-add-line me-1"></i>{{ __('Add Document') }}
    </button>
</div>
