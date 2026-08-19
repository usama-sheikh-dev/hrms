@php
    use App\Support\HrmsAttendanceStatuses;

    $columns = [
        [
            'name' => 'Name',
            'required' => true,
            'hint' => __('Employee full name as in the roster.'),
        ],
        [
            'name' => 'Title',
            'required' => false,
            'hint' => __('Designation / post title.'),
        ],
        [
            'name' => 'Wing',
            'required' => false,
            'hint' => __('e.g. Accreditation & Certification.'),
        ],
        [
            'name' => 'Date',
            'required' => true,
            'hint' => __('DD/MM/YYYY or a normal Excel date cell.'),
        ],
        [
            'name' => 'In',
            'required' => false,
            'hint' => __('Check-in — 12-hour or 24-hour, or Excel time.'),
        ],
        [
            'name' => 'Out',
            'required' => false,
            'hint' => __('Check-out — same formats as In.'),
        ],
        [
            'name' => 'Status',
            'required' => false,
            'hint' => __('Defaults to Absent if left blank.'),
        ],
    ];

    $statusNames = HrmsAttendanceStatuses::names();
@endphp

@if($this->showImportModal)
    <div
        class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4"
        wire:keydown.escape.window="$wire.closeImportModal()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="hrms-attendance-import-title"
    >
        <div
            class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl"
            @click.stop
        >
            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="min-w-0">
                    <h3 id="hrms-attendance-import-title" class="text-lg font-semibold text-slate-900 mb-1">
                        {{ __('Import attendance') }}
                    </h3>
                    <p class="text-sm text-slate-600 mb-0">
                        {{ __('Download the sample CSV, keep the header row exactly as shown, then upload your file. Import runs in the background so the page will not time out.') }}
                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                    wire:click="closeImportModal"
                    title="{{ __('Close') }}"
                    aria-label="{{ __('Close') }}"
                >
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>

            <div class="mb-4 flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    class="ti-btn ti-btn-outline-primary btn-wave inline-flex items-center"
                    wire:click="downloadAttendanceImportTemplate"
                    wire:loading.attr="disabled"
                    wire:target="downloadAttendanceImportTemplate"
                >
                    <i class="ri-download-2-line me-1"></i>{{ __('Download sample CSV template') }}
                </button>
                <span class="text-xs text-slate-500">
                    {{ __('Includes headers and two example rows.') }}
                </span>
            </div>

            {{-- How it works --}}
            <div class="mb-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">1</span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 mb-0">{{ __('Download template') }}</p>
                        <p class="text-xs text-slate-500 mb-0">{{ __('Use the sample CSV headers.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">2</span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 mb-0">{{ __('Fill the rows') }}</p>
                        <p class="text-xs text-slate-500 mb-0">{{ __('One attendance day per row.') }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">3</span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 mb-0">{{ __('Upload & import') }}</p>
                        <p class="text-xs text-slate-500 mb-0">{{ __('Choose your file and click Import.') }}</p>
                    </div>
                </div>
            </div>

            {{-- Required columns --}}
            <div class="mb-4">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-0">
                        {{ __('Sheet columns') }}
                    </p>
                    <span class="text-[11px] text-slate-500">
                        {{ __('Headers must match exactly') }}
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($columns as $column)
                        <div class="flex items-start gap-3 rounded-lg border border-slate-200 px-3 py-2.5 bg-white">
                            <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-slate-100 text-slate-600">
                                <i class="ri-table-line text-base"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 mb-0.5">
                                    <span class="font-mono text-sm font-semibold text-slate-900">{{ $column['name'] }}</span>
                                    @if($column['required'])
                                        <span class="inline-flex items-center rounded-full bg-danger/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-danger">
                                            {{ __('Required') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                            {{ __('Optional') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 mb-0 leading-snug">{{ $column['hint'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Allowed statuses --}}
            <div class="mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">
                    {{ __('Allowed status values') }}
                </p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($statusNames as $statusName)
                        <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700">
                            {{ $statusName }}
                        </span>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500 mt-2 mb-0">
                    {{ __('If Status is empty, the row is saved as Absent.') }}
                </p>
            </div>

            {{-- Tip --}}
            <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2.5">
                <i class="ri-information-line text-sky-600 text-lg shrink-0 mt-0.5"></i>
                <p class="text-sm text-sky-900 mb-0 leading-snug">
                    {{ __('Re-importing the same Name + Date + Wing updates the existing attendance row instead of creating a duplicate.') }}
                </p>
            </div>

            <div
                class="mb-5"
                x-data="{
                    uploading: false,
                    uploadFailed: false,
                    fileReady: false,
                }"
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
                <p class="text-xs text-slate-500 mt-1 mb-0">
                    {{ __('Accepted: .xlsx, .xls, or .csv (max 3 MB). The file is queued and imported in the background.') }}
                </p>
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

                <div class="flex justify-end gap-2 mt-5">
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-primary btn-wave"
                        wire:click="closeImportModal"
                        wire:loading.attr="disabled"
                        wire:target="importAttendance,importFile"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        type="button"
                        class="ti-btn ti-btn-primary btn-wave inline-flex items-center"
                        wire:click="importAttendance"
                        wire:loading.attr="disabled"
                        wire:target="importAttendance,importFile"
                        x-bind:disabled="uploading || uploadFailed"
                        x-bind:class="{ 'pointer-events-none opacity-60': uploading || uploadFailed }"
                    >
                        <span wire:loading.remove wire:target="importAttendance">
                            <i class="ri-upload-2-line me-1"></i>{{ __('Import') }}
                        </span>
                        <span wire:loading wire:target="importAttendance">
                            <i class="ri-loader-4-line animate-spin me-1"></i>{{ __('Importing…') }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
