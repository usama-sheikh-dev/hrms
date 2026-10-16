@php
    $existingFiles = collect();
    if (
        isset($this->record)
        && $this->record instanceof \App\Models\HrmsKnowledgeArticle
        && $this->record->exists
    ) {
        $removed = $this->removedKnowledgeFileIds ?? [];
        $existingFiles = $this->record->files->reject(
            fn ($file) => in_array((string) $file->id, $removed, true),
        )->values();
    }

    $hasPending = count($this->knowledgeFileNames ?? []) > 0;
    $hasExisting = $existingFiles->isNotEmpty();
    $showTable = $hasPending || $hasExisting;
    $isCreate = ! (isset($this->record) && $this->record && $this->record->exists);
@endphp

<div
    class="hrms-knowledge-files-field hrms-pending-documents-field w-full xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12"
    x-data="{ adding: false }"
>
    <div class="mb-3">
        <p class="ti-form-label mb-0">{{ __('Attachments') }}</p>
    </div>

    @if($showTable)
        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="ti-custom-table mb-0 w-full min-w-[560px]">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700 w-[38%]">
                                {{ __('File name') }} <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700">
                                {{ __('Document') }} <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-end text-sm font-semibold text-slate-700 whitespace-nowrap">
                                <span class="sr-only">{{ __('Remove') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($existingFiles as $file)
                            @php
                                $displayName = pathinfo((string) $file->fileName, PATHINFO_FILENAME);
                                if ($displayName === '') {
                                    $displayName = (string) $file->fileName;
                                }
                            @endphp
                            <tr wire:key="existing-kh-file-{{ $file->id }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-top">
                                    <div class="hrms-pending-doc-input-cell">
                                        <input
                                            type="text"
                                            class="form-control w-full hrms-pending-doc-text-input bg-slate-50"
                                            value="{{ $displayName }}"
                                            readonly
                                        />
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="hrms-pending-doc-input-cell">
                                        @if(filled($file->filePath))
                                            <button
                                                type="button"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                                                title="{{ __('View file') }}"
                                                onclick="window.openMediaPreview && window.openMediaPreview(@js($displayName), @js($file->filePath))"
                                            >
                                                <i class="ri-eye-line text-sm"></i>
                                                <span>{{ __('View') }}</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top text-end">
                                    <div class="hrms-pending-doc-action-cell flex justify-end">
                                        <button
                                            type="button"
                                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                                            title="{{ __('Remove') }}"
                                            aria-label="{{ __('Remove document') }}"
                                            x-data="{ removing: false }"
                                            x-on:click.prevent="
                                                if (removing || adding) { return; }
                                                const rid = 'remove-kh-existing-{{ $file->id }}-' + Date.now();
                                                const handler = (e) => {
                                                    if (e?.detail?.id !== rid) { return; }
                                                    window.removeEventListener('confirmation-modal:result', handler);
                                                    if (! e?.detail?.accepted) { return; }
                                                    removing = true;
                                                    $wire.removeExistingKnowledgeFile(@js((string) $file->id))
                                                        .then(() => {
                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                                            removing = false;
                                                        })
                                                        .catch(() => {
                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                                            removing = false;
                                                        });
                                                };
                                                window.addEventListener('confirmation-modal:result', handler);
                                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
                                                    detail: {
                                                        id: rid,
                                                        title: @js(__('Remove document')),
                                                        message: @js(__('Are you sure you want to remove this document?')),
                                                        acceptText: @js(__('Remove')),
                                                        cancelText: @js(__('Cancel')),
                                                        variant: 'danger',
                                                    },
                                                }));
                                            "
                                            x-bind:disabled="removing || adding"
                                            x-bind:class="{ 'opacity-70 cursor-wait': removing }"
                                        >
                                            <span x-show="! removing" class="inline-flex items-center">
                                                <i class="ri-delete-bin-line me-1"></i>{{ __('Remove') }}
                                            </span>
                                            <span x-show="removing" x-cloak class="inline-flex items-center">
                                                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Removing…') }}
                                            </span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($this->knowledgeFileNames as $key => $name)
                            <tr wire:key="pending-kh-file-{{ $key }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-top">
                                    <div class="hrms-pending-doc-input-cell">
                                        <input
                                            type="text"
                                            class="form-control w-full hrms-pending-doc-text-input"
                                            wire:model.defer="knowledgeFileNames.{{ $key }}"
                                            placeholder="{{ __('File name') }}"
                                            maxlength="255"
                                        />
                                        @error('knowledgeFileNames.'.$key)
                                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="hrms-pending-doc-input-cell">
                                        <div class="hrms-file-upload-field hrms-file-upload-field--compact w-full">
                                            <x-reusable-file-upload
                                                wireModel="knowledgeFileUploads.{{ $key }}"
                                                :hideLabel="true"
                                                :compact="true"
                                                accept=".pdf,application/pdf"
                                                maxSize="5MB"
                                                :helpText="__('Accepted formats: PDF (Max: 5MB)')"
                                                colSpan=""
                                            />
                                        </div>
                                        @error('knowledgeFileUploads.'.$key)
                                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-top text-end">
                                    <div class="hrms-pending-doc-action-cell flex justify-end">
                                        <button
                                            type="button"
                                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                                            title="{{ __('Remove') }}"
                                            aria-label="{{ __('Remove document') }}"
                                            x-data="{ removing: false }"
                                            x-on:click.prevent="
                                                if (removing || adding) { return; }
                                                const rid = 'remove-kh-pending-{{ $key }}-' + Date.now();
                                                const handler = (e) => {
                                                    if (e?.detail?.id !== rid) { return; }
                                                    window.removeEventListener('confirmation-modal:result', handler);
                                                    if (! e?.detail?.accepted) { return; }
                                                    removing = true;
                                                    $wire.removeKnowledgeFile(@js($key))
                                                        .then(() => {
                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                                            removing = false;
                                                        })
                                                        .catch(() => {
                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                                            removing = false;
                                                        });
                                                };
                                                window.addEventListener('confirmation-modal:result', handler);
                                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
                                                    detail: {
                                                        id: rid,
                                                        title: @js(__('Remove document')),
                                                        message: @js(__('Are you sure you want to remove this document row?')),
                                                        acceptText: @js(__('Remove')),
                                                        cancelText: @js(__('Cancel')),
                                                        variant: 'danger',
                                                    },
                                                }));
                                            "
                                            x-bind:disabled="removing || adding"
                                            x-bind:class="{ 'opacity-70 cursor-wait': removing }"
                                        >
                                            <span x-show="! removing" class="inline-flex items-center">
                                                <i class="ri-delete-bin-line me-1"></i>{{ __('Remove') }}
                                            </span>
                                            <span x-show="removing" x-cloak class="inline-flex items-center">
                                                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Removing…') }}
                                            </span>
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
            <p class="text-sm text-textmuted mb-0">
                {{ $isCreate
                    ? __('Please click Add Document to start.')
                    : __('No documents yet. Click “Add Document” to upload.') }}
            </p>
        </div>
    @endif

    <button
        type="button"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
        x-on:click="
            if (adding) { return; }
            adding = true;
            $wire.addKnowledgeFile()
                .then(() => { adding = false; })
                .catch(() => { adding = false; })
        "
        x-bind:disabled="adding"
        x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
    >
        <span x-show="! adding" class="inline-flex items-center">
            <i class="ri-add-line me-1"></i>{{ __('Add Document') }}
        </span>
        <span x-show="adding" x-cloak class="inline-flex items-center">
            <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
        </span>
    </button>
</div>
