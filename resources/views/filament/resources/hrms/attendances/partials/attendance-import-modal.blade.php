@if($this->showImportModal)
    {{-- visible: hide instantly on Cancel/Escape/backdrop; Livewire close runs in background. --}}
    <div
        class="fixed inset-0 z-[200] flex items-center justify-center p-4"
        x-data="{
            visible: true,
            contentReady: false,
            uploading: false,
            uploadFailed: false,
            fileReady: false,
            closeNow() {
                this.visible = false;
                this.$wire.closeImportModal();
            },
        }"
        x-show="visible"
        x-cloak
        x-init="
            $nextTick(() => {
                setTimeout(() => { contentReady = true; }, 180);
            });
        "
        @keydown.escape.window="if (visible) closeNow()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="hrms-attendance-import-title"
    >
        <div
            class="absolute inset-0 bg-black/60"
            aria-hidden="true"
            @click="closeNow()"
        ></div>

        <div
            class="relative z-10 w-full max-w-lg box flex flex-col !bg-white dark:!bg-bodybg shadow-lg border border-defaultborder dark:border-defaultborder/20"
            @click.stop
            @attendance-import-reset-file.window="
                if ($refs.attImportFile) { $refs.attImportFile.value = ''; }
                uploading = false;
                uploadFailed = false;
                fileReady = false;
            "
            x-on:livewire-upload-start="uploading = true; uploadFailed = false; fileReady = false"
            x-on:livewire-upload-finish="uploading = false; uploadFailed = false; fileReady = true"
            x-on:livewire-upload-cancel="uploading = false; fileReady = false"
            x-on:livewire-upload-error="
                uploading = false;
                uploadFailed = true;
                fileReady = false;
                window.dispatchEvent(new CustomEvent('attendance-import-toast', {
                    detail: {
                        type: 'error',
                        message: @js(__('File upload failed. On live, set APP_URL to the exact https public URL and ensure the reverse proxy sends X-Forwarded-Proto.')),
                    },
                }));
            "
        >
            <div class="box-header border-b border-defaultborder dark:border-defaultborder/10 shrink-0">
                <h5 class="box-title mb-0 flex items-center gap-2" id="hrms-attendance-import-title">
                    <i class="ri-upload-2-line text-primary" aria-hidden="true"></i>
                    <span>{{ __('Import Attendance') }}</span>
                </h5>
            </div>

            {{-- Loader while modal content prepares --}}
            <div
                x-show="!contentReady"
                x-cloak
                class="box-body flex flex-col items-center justify-center gap-3 min-h-[220px]"
                role="status"
                aria-live="polite"
            >
                <span
                    class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin"
                    aria-hidden="true"
                ></span>
                <span class="text-sm font-semibold text-primary">{{ __('Loading…') }}</span>
            </div>

            <div x-show="contentReady" x-cloak>
                <div class="box-body space-y-4">
                    <div class="space-y-2.5 text-sm text-defaulttextcolor">
                        <div class="flex items-start gap-2.5">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">1</span>
                            <p class="mb-0 pt-0.5">{{ __('Download the sample CSV template.') }}</p>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">2</span>
                            <p class="mb-0 pt-0.5">{{ __('Fill Name, Title, Wing, Date, and Status (required). In and Out are optional.') }}</p>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">3</span>
                            <p class="mb-0 pt-0.5">{{ __('Choose the file and click Import.') }}</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-primary btn-wave inline-flex items-center"
                        wire:click="downloadAttendanceImportTemplate"
                        wire:loading.attr="disabled"
                        wire:target="downloadAttendanceImportTemplate"
                    >
                        <i class="ri-download-2-line me-1"></i>{{ __('Download sample CSV template') }}
                    </button>

                    <div>
                        <label class="ti-form-label mb-2 block">
                            {{ __('Attendance file') }} <span class="text-danger">*</span>
                        </label>
                        <input
                            type="file"
                            wire:model="importFile"
                            x-ref="attImportFile"
                            accept=".xlsx,.xls,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
                            class="form-control w-full @error('importFile') border-danger @enderror"
                        >
                        <p class="text-xs text-textmuted mt-1 mb-0">
                            {{ __('Accepted: .xlsx, .xls, or .csv (max 3 MB). Keep the template header row.') }}
                        </p>
                        <div class="mt-3 flex items-start gap-2 rounded-lg border border-primary/20 bg-primary/5 px-3 py-2">
                            <i class="ri-information-line text-primary text-base shrink-0 mt-0.5"></i>
                            <p class="text-xs text-primary mb-0 leading-snug">
                                {{ __('Re-importing the same Name + Date + Wing will update the existing record.') }}
                            </p>
                        </div>
                        @error('importFile')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                        <div x-show="uploading" x-cloak class="text-sm text-primary mt-2">
                            <i class="ri-loader-4-line animate-spin me-1"></i>{{ __('Uploading file…') }}
                        </div>
                        <div x-show="uploadFailed" x-cloak class="text-sm text-danger mt-2">
                            {{ __('Upload failed. Check the file type, or try the sample CSV template.') }}
                        </div>
                        <div x-show="fileReady && !uploading && !uploadFailed" x-cloak class="text-sm text-success mt-2">
                            <i class="ri-checkbox-circle-line me-1"></i>{{ __('File ready. Click Import to continue.') }}
                        </div>
                        @if($importValidationErrors !== [])
                            <div class="mt-3 rounded-lg border border-danger/20 bg-danger/5 px-3 py-2.5">
                                <p class="text-sm text-danger mb-0">
                                    {{ $importValidationErrors[0] }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="box-footer flex justify-end gap-2 border-t border-defaultborder dark:border-defaultborder/10 shrink-0 bg-white dark:bg-bodybg">
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                        @click="closeNow()"
                    >
                        <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                    </button>
                    <button
                        type="button"
                        class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center"
                        wire:click="importAttendance"
                        wire:loading.attr="disabled"
                        wire:target="importAttendance,importFile"
                        x-bind:disabled="uploading || uploadFailed"
                        x-bind:class="{ 'pointer-events-none opacity-60': uploading || uploadFailed }"
                    >
                        <span wire:loading.remove wire:target="importAttendance" class="inline-flex items-center">
                            <i class="ri-upload-2-line me-1"></i>{{ __('Import') }}
                        </span>
                        <span wire:loading wire:target="importAttendance" class="inline-flex items-center">
                            <i class="ri-loader-4-line animate-spin me-1"></i>{{ __('Importing…') }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
