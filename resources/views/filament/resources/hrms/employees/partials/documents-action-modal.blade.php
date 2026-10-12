@php
    $existingDocuments = collect($this->existingDocuments ?? []);
    $hasPending = count($this->pendingDocumentTypes ?? []) > 0;
    $hasExisting = $existingDocuments->isNotEmpty();
    $showTable = $hasPending || $hasExisting;
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Documents') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

<div
    class="hrms-documents-panel w-full"
    x-data="{
        uploadingCount: 0,
        adding: false,
        get isUploading() { return this.uploadingCount > 0; },
        get isBusy() { return this.adding || this.isUploading; },
        onUploadStart() { this.uploadingCount++; },
        onUploadEnd() { this.uploadingCount = Math.max(0, this.uploadingCount - 1); },
    }"
    x-on:livewire-upload-start="onUploadStart()"
    x-on:livewire-upload-finish="onUploadEnd()"
    x-on:livewire-upload-cancel="onUploadEnd()"
    x-on:livewire-upload-error="onUploadEnd()"
>
<div class="hrms-pending-documents-field w-full mb-4">
    <div class="mb-3">
        <p class="ti-form-label mb-0.5">{{ __('Documents') }}</p>
        <p class="text-[11px] text-slate-500 mb-0">{{ __('Document Type and Document File are required for each new row. PDF or image, max 5MB. Wait until upload reaches 100% before saving.') }}</p>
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
                            @php
                                $docId = (int) ($document['id'] ?? 0);
                                $docType = (string) ($document['documentType'] ?? '');
                                $docName = (string) ($document['fileName'] ?? '');
                                $docPath = (string) ($document['filePath'] ?? '');
                            @endphp
                            <tr wire:key="existing-doc-{{ $docId }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-middle">
                                    <input
                                        type="text"
                                        class="form-control w-full bg-slate-50"
                                        value="{{ $docType }}"
                                        readonly
                                    />
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-sm text-slate-800 truncate min-w-0 flex-1" title="{{ $docName }}">{{ $docName }}</span>
                                        @if(filled($docPath))
                                            <button
                                                type="button"
                                                class="inline-flex items-center justify-center gap-1 h-[38px] px-2.5 shrink-0 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                                                title="{{ __('View file') }}"
                                                onclick="window.openMediaPreview && window.openMediaPreview(@js($docName), @js($docPath))"
                                            >
                                                <i class="ri-eye-line text-sm"></i>
                                                <span>{{ __('View') }}</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle text-end">
                                    <button
                                        type="button"
                                        wire:click="deleteEmployeeDocument({{ $docId }})"
                                        wire:loading.attr="disabled"
                                        wire:target="deleteEmployeeDocument"
                                        class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                        title="{{ __('Remove document') }}"
                                    >
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($this->pendingDocumentTypes as $key => $type)
                            <tr wire:key="pending-doc-{{ $key }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-top">
                                    {{-- defer: blur/live sync mid-upload remorphs the row and cancels Livewire file upload --}}
                                    <input type="text" wire:model.defer="pendingDocumentTypes.{{ $key }}" class="form-control w-full" placeholder="{{ __('e.g. CNIC, degree, appointment letter') }}" maxlength="100" />
                                    @error('pendingDocumentTypes.'.$key)<span class="text-danger text-xs mt-1 block">{{ $message }}</span>@enderror
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <x-reusable-file-upload wireModel="pendingDocumentFiles.{{ $key }}" :hideLabel="true" :compact="true" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" maxSize="5MB" colSpan="" />
                                    @error('pendingDocumentFiles.'.$key)<span class="text-danger text-xs mt-1 block">{{ $message }}</span>@enderror
                                </td>
                                <td class="px-4 py-3 align-top text-end">
                                    <button
                                        type="button"
                                        wire:click="removePendingDocument('{{ $key }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="removePendingDocument"
                                        class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                        x-bind:disabled="isBusy"
                                    ><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">{{ __('No documents yet. Click “Add document” to upload.') }}</p>
        </div>
    @endif

    <button
        type="button"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
        x-on:click="
            if (adding || isUploading) { return; }
            adding = true;
            $wire.addPendingDocument()
                .then(() => { adding = false; })
                .catch(() => { adding = false; })
        "
        x-bind:disabled="isBusy"
        x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
        wire:loading.attr="disabled"
        wire:target="addPendingDocument"
    >
        <span x-show="! adding" class="inline-flex items-center">
            <i class="ri-add-line me-1"></i>{{ __('Add document') }}
        </span>
        <span x-show="adding" x-cloak class="inline-flex items-center">
            <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
        </span>
    </button>
</div>

@unless($suppressInlineSave ?? false)
    <div class="flex flex-col items-end gap-2">
        <p class="text-xs text-amber-700 mb-0" x-show="isUploading" x-cloak>{{ __('Upload in progress — Save is disabled until it finishes.') }}</p>
        <div class="flex justify-end gap-2">
            @unless($inline ?? false)
                <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
            @endunless
            <button
                type="button"
                class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center hrms-lw-save-btn"
                onclick="this.classList.add('is-saving')"
                wire:click="saveDocumentsAction"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-70 cursor-wait is-saving"
                wire:target="saveDocumentsAction"
                x-bind:disabled="isBusy"
                x-bind:class="{ 'pointer-events-none opacity-60': isBusy }"
            >
                <span class="hrms-lw-save-btn__idle inline-flex items-center">
                    <i class="ri-save-line me-1" aria-hidden="true"></i>{{ __('Save record') }}
                </span>
                <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
                    <span>{{ __('Saving...') }}</span>
                </span>
            </button>
        </div>
    </div>
@else
    <p class="text-xs text-amber-700 mb-0 mt-2 text-end" x-show="isUploading" x-cloak>{{ __('Upload in progress — Save is disabled until it finishes.') }}</p>
@endunless
</div>
