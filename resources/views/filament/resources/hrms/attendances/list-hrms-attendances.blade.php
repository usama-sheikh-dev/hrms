@php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
    use App\Support\Hrms;

    $isDaily = $this->attendanceViewTab === ListHrmsAttendances::TAB_DAILY;
    $isEmployeeWise = $this->attendanceViewTab === ListHrmsAttendances::TAB_EMPLOYEE_WISE;
    $listBoxTitle = $isDaily
        ? __('Daily Attendance')
        : ($isEmployeeWise ? __('Employee Wise Attendance') : __('Monthly Attendance'));
    $canEditList = Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update');
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <x-hrms.toast />

    <div
        wire:loading.flex
        wire:target="importAttendance"
        class="hidden fixed inset-0 z-[12000] items-center justify-center bg-black/35 backdrop-blur-[2px]"
        style="display: none"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="flex flex-col items-center gap-3 rounded-xl bg-white px-8 py-6 shadow-2xl border border-slate-200">
            <span class="inline-block size-11 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin" role="status" aria-label="{{ __('Importing attendance') }}"></span>
            <p class="text-sm font-semibold text-slate-800 mb-0">{{ __('Starting import…') }}</p>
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
                            wire:loading.attr="disabled"
                            wire:target="openImportModal"
                            class="ti-btn ti-btn-outline-primary btn-wave shrink-0 inline-flex items-center"
                        >
                            <span wire:loading.remove wire:target="openImportModal" class="inline-flex items-center">
                                <i class="ri-upload-2-line me-1"></i>{{ __('Import') }}
                            </span>
                            <span wire:loading wire:target="openImportModal" class="inline-flex items-center">
                                <i class="ri-loader-4-line animate-spin me-1"></i>{{ __('Opening…') }}
                            </span>
                        </button>
                    @endif
                </div>
            </div>

            @error('importFile')
                <div class="mb-3 rounded-lg border border-danger/20 bg-danger/5 px-4 py-2 text-danger text-sm" role="alert">{{ $message }}</div>
            @enderror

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
                    ['id' => ListHrmsAttendances::TAB_EMPLOYEE_WISE, 'label' => __('Employee Wise'), 'icon' => 'ti ti-users'],
                ]"
                :ariaLabel="__('Attendance views')"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="attendances-box">
                        {{-- Same filter shell as /admin/reports/attendance (hrms-ss-report-filters). --}}
                        <div wire:key="attendance-list-filters-{{ $this->attendanceViewTab }}-{{ $filtersUiKey ?? 0 }}">
                            @include('filament.pages.hrms-reports.partials.attendance-report-filters', [
                                'boxTitle' => $listBoxTitle,
                                'activeTab' => $this->attendanceViewTab,
                                'filtersUiKey' => $filtersUiKey ?? 0,
                                'statusOptions' => $statusOptions ?? [],
                                'employeeOptions' => $employeeOptions ?? [],
                                'designationOptions' => $designationOptions ?? [],
                                'wingOptions' => $wingOptions ?? [],
                                'showReset' => $showFiltersReset,
                                'showExport' => true,
                                'isExporting' => $this->isExporting ?? false,
                            ])
                        </div>

                        <div class="box-body" id="hrms-attendances-list-box-body" wire:key="attendance-view-{{ $this->attendanceViewTab }}-{{ $filtersUiKey ?? 0 }}">
                            @if($isDaily)
                                @include('filament.resources.hrms.attendances.partials.attendance-list-table', [
                                    'records' => $this->getDailyRecords(),
                                    'showDate' => true,
                                    'canEdit' => $canEditList,
                                ])
                            @elseif($isEmployeeWise)
                                @include('filament.resources.hrms.attendances.partials.attendance-employee-wise-table', [
                                    'records' => $this->getEmployeeWiseRecords(),
                                    'workingDays' => ($reportPeriod['workingDays'] ?? 0),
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
</div>
