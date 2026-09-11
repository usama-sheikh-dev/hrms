@php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
    use App\Support\Hrms;

    $isDaily = $this->attendanceViewTab === ListHrmsAttendances::TAB_DAILY;
    $listBoxTitle = $isDaily ? __('Daily Attendance') : __('Monthly Attendance');
    $canEditList = Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update');
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <x-hrms.toast />

    <div
        wire:loading.flex
        wire:target="importAttendance"
        class="fixed inset-0 z-[12000] items-center justify-center bg-black/35 backdrop-blur-[2px]"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="flex flex-col items-center gap-3 rounded-xl bg-white px-8 py-6 shadow-2xl border border-slate-200">
            <span class="inline-block size-11 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin" role="status" aria-label="{{ __('Importing attendance') }}"></span>
            <p class="text-sm font-semibold text-slate-800 mb-0">{{ __('Starting import…') }}</p>
        </div>
    </div>

    <div
        wire:loading.delay.none.flex
        wire:target="exportCsv,exportPdf"
        class="fixed inset-0 z-[12000] items-center justify-center bg-black/35 backdrop-blur-[2px]"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="flex flex-col items-center gap-3 rounded-xl bg-white px-8 py-6 shadow-2xl border border-slate-200">
            <span class="inline-block size-11 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin" role="status" aria-label="{{ __('Preparing export') }}"></span>
            <p class="text-sm font-semibold text-slate-800 mb-0">{{ __('Preparing your export…') }}</p>
        </div>
    </div>

    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex flex-wrap items-center gap-2">
                    @if(filled($createUrl ?? null))
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary btn-wave">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
                    @endif
                    @if(!empty($canImportAttendance))
                        <button
                            type="button"
                            wire:click="openImportModal"
                            class="ti-btn ti-btn-outline-primary btn-wave shrink-0"
                        >
                            <i class="ri-upload-2-line me-1"></i>{{ __('Import') }}
                        </button>
                    @endif
                </div>
            </div>

            @error('importFile')
                <div class="mb-3 rounded-lg border border-danger/20 bg-danger/5 px-4 py-2 text-danger text-sm" role="alert">{{ $message }}</div>
            @enderror

            @if($this->importInBackground)
                <div
                    wire:poll.4s="checkAttendanceImportStatus"
                    class="mb-3 flex items-start gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sky-900"
                    role="status"
                    aria-live="polite"
                >
                    <span class="mt-0.5 inline-block size-5 shrink-0 rounded-full border-2 border-sky-200 border-t-sky-600 animate-spin" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold mb-0">{{ __('Attendance import is running in the background.') }}</p>
                        <p class="text-xs mb-0 mt-0.5">{{ __('You can keep using this page. The list will refresh when the import finishes.') }}</p>
                    </div>
                </div>
            @endif

            @include('filament.resources.hrms.attendances.partials.attendance-export-banner')

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$this->attendanceViewTab"
                :tabs="[
                    ['id' => ListHrmsAttendances::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => ListHrmsAttendances::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ]"
                :ariaLabel="__('Attendance views')"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="attendances-box">
                        <div wire:key="attendance-list-filters-{{ $this->attendanceViewTab }}">
                            @include('filament.resources.hrms.attendances.partials.attendance-list-filters', [
                                'boxTitle' => $listBoxTitle,
                                'activeTab' => $this->attendanceViewTab,
                                'statusOptions' => $statusOptions,
                                'showReset' => $showFiltersReset,
                                'showExport' => true,
                            ])
                        </div>

                        <div class="box-body" id="hrms-attendances-list-box-body" wire:key="attendance-view-{{ $this->attendanceViewTab }}">
                            @if($isDaily)
                                @include('filament.resources.hrms.attendances.partials.attendance-list-table', [
                                    'records' => $this->getDailyRecords(),
                                    'showDate' => true,
                                    'canEdit' => $canEditList,
                                ])
                            @else
                                @include('filament.resources.hrms.attendances.partials.attendance-list-table', [
                                    'records' => $this->getMonthlyRecords(),
                                    'showDate' => true,
                                    'canEdit' => $canEditList,
                                ])
                            @endif
                        </div>

                        <div
                            wire:loading.flex
                            wire:target="setActiveTab"
                            class="absolute inset-0 z-[1105] flex items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md pointer-events-auto rounded-sm"
                            aria-live="polite"
                            aria-busy="true"
                        >
                            <div class="flex flex-col items-center gap-2 rounded-md bg-white dark:bg-bodybg px-5 py-3 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                <span
                                    class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
                                    role="status"
                                    aria-label="{{ __('Loading list') }}"
                                ></span>
                                <span class="text-sm font-semibold">{{ __('Loading list…') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.attendances.partials.attendance-import-modal')
    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
    <x-hrms.list-filter-month-init />
</div>
