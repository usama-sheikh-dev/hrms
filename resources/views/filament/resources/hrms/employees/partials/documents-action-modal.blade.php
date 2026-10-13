@php
    $existingDocuments = collect($this->existingDocuments ?? []);
    $hasPending = count($this->pendingDocumentTypes ?? []) > 0;
    $hasExisting = $existingDocuments->isNotEmpty();
    $showRows = $hasPending || $hasExisting;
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

{{--
  registration_sys 14-stepper pattern:
  pick file client-side (no Livewire upload on change) → preview locally → upload only on Save.
--}}
<div
    class="hrms-documents-panel w-full"
    x-init="bindTouchRefresh()"
    x-data="{
        adding: false,
        saving: false,
        touchRev: 0,
        get isBusy() { return this.adding || this.saving; },
        touchApi() {
            const form = this.$el?.closest?.('.hrms-module-touch-form')
                || document.getElementById('hrms-module-documents-form');
            if (! form || ! window.Alpine || typeof window.Alpine.$data !== 'function') {
                return null;
            }
            try {
                return window.Alpine.$data(form);
            } catch (_) {
                return null;
            }
        },
        showErr(key) {
            void this.touchRev;
            const api = this.touchApi();
            return api && typeof api.showErr === 'function' ? api.showErr(key) : '';
        },
        ctlErrClass(key) {
            void this.touchRev;
            const api = this.touchApi();
            return api && typeof api.ctlErrClass === 'function' ? api.ctlErrClass(key) : '';
        },
        bindTouchRefresh() {
            const form = this.$el?.closest?.('.hrms-module-touch-form')
                || document.getElementById('hrms-module-documents-form');
            if (! form) {
                return;
            }
            if (this._touchHandler) {
                form.removeEventListener('hrms-touch-validated', this._touchHandler);
            }
            this._touchHandler = () => {
                this.touchRev += 1;
            };
            form.addEventListener('hrms-touch-validated', this._touchHandler);
        },
        syncDeferredTypes() {
            const root = this.$el;
            if (! this.$wire) return;
            root.querySelectorAll('input[data-pending-doc-type]').forEach((input) => {
                const key = input.getAttribute('data-pending-doc-type');
                if (! key) return;
                try {
                    this.$wire.set('pendingDocumentTypes.' + key, String(input.value || '').trim(), false);
                } catch (_) {}
            });
            root.querySelectorAll('input[data-existing-doc-index]').forEach((input) => {
                const index = input.getAttribute('data-existing-doc-index');
                if (index === null || index === '') return;
                try {
                    this.$wire.set(
                        'existingDocuments.' + index + '.documentType',
                        String(input.value || '').trim(),
                        false
                    );
                } catch (_) {}
            });
        },
        collectDeferredUploads() {
            const root = this.$el;
            const uploads = [];
            root.querySelectorAll('input.js-lw-file-picker[data-lw-model]').forEach((input) => {
                const model = String(input.getAttribute('data-lw-model') || '');
                if (
                    ! model.startsWith('pendingDocumentFiles.')
                    && ! model.startsWith('existingDocumentReplacementFiles.')
                ) {
                    return;
                }
                const file = input.files && input.files[0] ? input.files[0] : null;
                if (file) {
                    uploads.push({ model, file });
                }
            });
            return uploads;
        },
        uploadOne(model, file) {
            return new Promise((resolve, reject) => {
                if (! this.$wire || typeof this.$wire.upload !== 'function') {
                    reject(new Error('upload unavailable'));
                    return;
                }
                this.$wire.upload(
                    model,
                    file,
                    () => resolve(),
                    () => reject(new Error('upload failed')),
                    () => {}
                );
            });
        },
        async flushDeferredFiles() {
            this.syncDeferredTypes();
            const uploads = this.collectDeferredUploads();
            for (const item of uploads) {
                await this.uploadOne(item.model, item.file);
            }
        },
        async flushAndSave() {
            if (this.saving || this.adding) return;
            this.saving = true;
            try {
                await this.flushDeferredFiles();
                if (this.$wire && typeof this.$wire.saveDocumentsAction === 'function') {
                    await this.$wire.saveDocumentsAction();
                }
            } catch (_) {
                // Livewire / picker show their own errors; keep Save usable.
            } finally {
                this.saving = false;
            }
        },
    }"
>
{{-- Inline so alignment wins without waiting on a Vite rebuild of filament-hrms.css --}}
<style>
    .hrms-documents-panel .hrms-doc-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) 2.25rem;
        column-gap: 0.5rem;
        align-items: start;
    }
    .hrms-documents-panel .hrms-doc-row--head { margin-bottom: 0.15rem; }
    .hrms-documents-panel .hrms-doc-type,
    .hrms-documents-panel .hrms-doc-file { min-width: 0; }
    .hrms-documents-panel .hrms-doc-control,
    .hrms-documents-panel .hrms-file-upload-field--compact .form-control[type="file"] {
        height: 2.5rem !important;
        min-height: 2.5rem !important;
        margin: 0 !important;
    }
    .hrms-documents-panel .hrms-file-upload-field--compact .form-control[type="file"] {
        padding: 0 !important;
        line-height: 2.5rem;
        font-size: 0.8125rem;
    }
    .hrms-documents-panel .hrms-file-upload-field--compact .form-control[type="file"]::file-selector-button {
        height: 2.5rem !important;
        min-height: 2.5rem !important;
        padding: 0 1rem !important;
        margin: 0 0.75rem 0 0 !important;
        border: 0;
        background: #f1f5f9;
        color: #334155;
        font-weight: 500;
        vertical-align: middle;
    }
    /* Delete stays on the Choose-file line; Selected preview can grow under Document File only. */
    .hrms-documents-panel .hrms-doc-delete {
        display: inline-flex;
        width: 2.25rem;
        height: 2.5rem;
        align-items: center;
        justify-content: center;
        align-self: start;
    }
    .hrms-documents-panel .hrms-doc-row--head .hrms-doc-delete {
        height: auto;
        min-height: 0;
    }
    .hrms-documents-panel .hrms-file-picker-hint {
        display: inline-block !important;
        margin-top: 0.25rem;
        font-size: 0.7125rem;
        font-weight: 400;
        color: #6e829f !important;
        line-height: 1.35;
    }
</style>

<div class="hrms-pending-documents-field w-full mb-4">
    @if($showRows)
        <div class="space-y-3">
            <div class="hrms-doc-row hrms-doc-row--head">
                <div class="hrms-doc-type">
                    <label class="ti-form-label text-xs mb-0 block">
                        {{ __('Document Type') }} <span class="text-danger">*</span>
                    </label>
                </div>
                <div class="hrms-doc-file">
                    <label class="ti-form-label text-xs mb-0 block">
                        {{ __('Document File') }} <span class="text-danger">*</span>
                    </label>
                </div>
                <div class="hrms-doc-delete" aria-hidden="true"></div>
            </div>

            @foreach($existingDocuments as $index => $document)
                @php
                    $docId = (int) ($document['id'] ?? 0);
                    $docType = (string) ($document['documentType'] ?? '');
                    $docPath = (string) ($document['filePath'] ?? '');
                @endphp
                <div class="hrms-doc-row" wire:key="existing-doc-{{ $docId }}">
                    <div
                        class="hrms-doc-type"
                        x-bind:class="typeof ctlErrClass === 'function' ? ctlErrClass(@js('existingDocuments.'.$index.'.documentType')) : ''"
                    >
                        <input
                            type="text"
                            data-existing-doc-type="{{ $docId }}"
                            data-existing-doc-index="{{ $index }}"
                            value="{{ $docType }}"
                            class="form-control w-full text-sm hrms-doc-control"
                            placeholder="{{ __('e.g. CNIC, degree, appointment letter') }}"
                            maxlength="100"
                            x-on:change="$wire.set('existingDocuments.{{ $index }}.documentType', $event.target.value, false)"
                            x-on:blur="$wire.set('existingDocuments.{{ $index }}.documentType', $event.target.value, false)"
                        />
                        @error('existingDocuments.'.$index.'.documentType')
                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                        @if(! $errors->has('existingDocuments.'.$index.'.documentType'))
                            <template x-if="typeof showErr === 'function' && showErr(@js('existingDocuments.'.$index.'.documentType'))">
                                <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js('existingDocuments.'.$index.'.documentType'))"></span>
                            </template>
                        @endif
                    </div>
                    <div class="hrms-doc-file">
                        {{-- Same deferred picker as new rows; Current file shown via savedPath; Choose file replaces on Save. --}}
                        <div
                            class="hrms-file-upload-field hrms-file-upload-field--compact w-full"
                            wire:key="existing-doc-file-{{ $docId }}-{{ substr(md5($docPath), 0, 10) }}"
                            wire:ignore
                        >
                            <x-reusable-file-picker
                                wireModel="existingDocumentReplacementFiles.{{ $docId }}"
                                :enableWireModel="false"
                                :hideLabel="true"
                                :compact="true"
                                :savedPath="$docPath"
                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                :maxSizeBytes="5242880"
                                :helpText="__('Accepted: .pdf, .jpg, .jpeg, .png | Maximum file size: 5 MB')"
                                errorKey="existingDocumentReplacementFiles.{{ $docId }}"
                                colSpan=""
                            />
                        </div>
                        @error('existingDocumentReplacementFiles.'.$docId)
                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="hrms-doc-delete">
                        <button
                            type="button"
                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                            title="{{ __('Remove') }}"
                            aria-label="{{ __('Remove document') }}"
                            x-data="{ removing: false }"
                            x-on:click.prevent="
                                if (removing || isBusy) { return; }
                                const rid = 'remove-doc-{{ $docId }}-' + Date.now();
                                const handler = (e) => {
                                    if (e?.detail?.id !== rid) { return; }
                                    window.removeEventListener('confirmation-modal:result', handler);
                                    if (! e?.detail?.accepted) { return; }
                                    removing = true;
                                    $wire.deleteEmployeeDocument({{ $docId }})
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
                            x-bind:disabled="removing || isBusy"
                            x-bind:class="{ 'opacity-70 cursor-wait': removing }"
                        >
                            <span x-show="! removing" class="inline-flex items-center justify-center">
                                <i class="ri-delete-bin-line"></i>
                            </span>
                            <span x-show="removing" x-cloak class="inline-flex items-center justify-center">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin" aria-hidden="true"></i>
                            </span>
                        </button>
                    </div>
                </div>
            @endforeach

            @foreach($this->pendingDocumentTypes as $key => $type)
                <div class="hrms-doc-row" wire:key="pending-doc-{{ $key }}">
                    <div
                        class="hrms-doc-type"
                        x-bind:class="typeof ctlErrClass === 'function' ? ctlErrClass(@js('pendingDocumentTypes.'.$key)) : ''"
                    >
                        {{-- Local input + sync on Save (avoids remorph wiping deferred file picks). --}}
                        <input
                            type="text"
                            data-pending-doc-type="{{ $key }}"
                            value="{{ $type }}"
                            class="form-control w-full text-sm hrms-doc-control"
                            placeholder="{{ __('e.g. CNIC, degree, appointment letter') }}"
                            maxlength="100"
                            x-on:change="$wire.set('pendingDocumentTypes.{{ $key }}', $event.target.value, false)"
                            x-on:blur="$wire.set('pendingDocumentTypes.{{ $key }}', $event.target.value, false)"
                        />
                        @error('pendingDocumentTypes.'.$key)
                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                        @if(! $errors->has('pendingDocumentTypes.'.$key))
                            <template x-if="typeof showErr === 'function' && showErr(@js('pendingDocumentTypes.'.$key))">
                                <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js('pendingDocumentTypes.'.$key))"></span>
                            </template>
                        @endif
                    </div>
                    <div
                        class="hrms-doc-file"
                        x-bind:class="typeof ctlErrClass === 'function' ? ctlErrClass(@js('pendingDocumentFiles.'.$key)) : ''"
                    >
                        {{-- wire:ignore keeps native file selection across Livewire morphs (registration_sys deferred pick). --}}
                        <div
                            class="hrms-file-upload-field hrms-file-upload-field--compact w-full"
                            wire:key="pending-doc-file-{{ $key }}-hint-v3"
                            wire:ignore
                        >
                            <x-reusable-file-picker
                                wireModel="pendingDocumentFiles.{{ $key }}"
                                :enableWireModel="false"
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
                        @if(! $errors->has('pendingDocumentFiles.'.$key))
                            <template x-if="typeof showErr === 'function' && showErr(@js('pendingDocumentFiles.'.$key))">
                                <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js('pendingDocumentFiles.'.$key))"></span>
                            </template>
                        @endif
                    </div>
                    <div class="hrms-doc-delete">
                        <button
                            type="button"
                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                            title="{{ __('Remove') }}"
                            aria-label="{{ __('Remove document') }}"
                            x-data="{ removing: false }"
                            x-on:click.prevent="
                                if (removing || isBusy) { return; }
                                const rid = 'remove-pending-doc-{{ $key }}-' + Date.now();
                                const handler = (e) => {
                                    if (e?.detail?.id !== rid) { return; }
                                    window.removeEventListener('confirmation-modal:result', handler);
                                    if (! e?.detail?.accepted) { return; }
                                    removing = true;
                                    $wire.removePendingDocument(@js($key))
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
                            x-bind:disabled="removing || isBusy"
                            x-bind:class="{ 'opacity-70 cursor-wait': removing }"
                        >
                            <span x-show="! removing" class="inline-flex items-center justify-center">
                                <i class="ri-delete-bin-line"></i>
                            </span>
                            <span x-show="removing" x-cloak class="inline-flex items-center justify-center">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin" aria-hidden="true"></i>
                            </span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">{{ __('No documents yet. Click “Add document” to upload.') }}</p>
        </div>
    @endif

    <button
        type="button"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
        x-on:click="
            if (adding || saving) { return; }
            adding = true;
            syncDeferredTypes();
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
            <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add document') }}
        </span>
        <span x-show="adding" x-cloak class="inline-flex items-center">
            <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
        </span>
    </button>
</div>

@unless($suppressInlineSave ?? false)
    <div class="flex flex-col items-end gap-2">
        <div class="flex justify-end gap-2">
            @unless($inline ?? false)
                <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
            @endunless
            <button
                type="button"
                class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center hrms-lw-save-btn"
                x-on:click="
                    $el.classList.add('is-saving');
                    flushAndSave().finally(() => $el.classList.remove('is-saving'));
                "
                x-bind:disabled="isBusy"
                x-bind:class="{ 'pointer-events-none opacity-60 is-saving': isBusy }"
            >
                <span class="hrms-lw-save-btn__idle inline-flex items-center">
                    <i class="ri-save-line me-1" aria-hidden="true"></i>{{ __('Save record') }}
                </span>
                <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
                    <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>
                    <span>{{ __('Saving...') }}</span>
                </span>
            </button>
        </div>
    </div>
@endunless
</div>
