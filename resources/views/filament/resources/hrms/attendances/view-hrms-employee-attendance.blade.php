@php
    use App\Support\HrmsAttendanceTabs;

    $employee = $attendanceEmployee ?? $this->getAttendanceEmployee();
    $employeeName = $employee->full_name ?: __('Employee');
    $employeeCode = $employee->employeeCode ?? '';
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item">
                                <a href="{{ $this->employeeWiseIndexUrl() }}">{{ $breadcrumbLabel }}</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $employeeName }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex flex-wrap items-center gap-2">
                    <a href="{{ $this->employeeWiseIndexUrl() }}" class="ti-btn ti-btn-outline-secondary btn-wave">
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back to Employee Wise') }}
                    </a>
                </div>
            </div>

            <div class="mb-4">
                <h1 class="text-xl font-semibold text-defaulttextcolor mb-1">{{ $employeeName }}</h1>
                @if(filled($employeeCode))
                    <p class="text-sm text-textmuted mb-0 font-mono">{{ $employeeCode }}</p>
                @endif
                @if(filled($employee->designation?->name) || filled($employee->orgWing?->name))
                    <p class="text-sm text-textmuted mb-0 mt-1">
                        {{ $employee->designation?->name ?: '—' }}
                        @if(filled($employee->orgWing?->name))
                            <span class="mx-1">·</span>{{ $employee->orgWing->name }}
                        @endif
                    </p>
                @endif
            </div>

            <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50/60 px-4 py-3">
                    <p class="text-xs text-textmuted mb-1">{{ __('Total Days') }}</p>
                    <p class="text-2xl font-semibold tabular-nums mb-0">{{ $summary['workingDays'] }}</p>
                </div>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 px-4 py-3">
                    <p class="text-xs text-textmuted mb-1">{{ __('Present') }}</p>
                    <p class="text-2xl font-semibold tabular-nums text-emerald-700 mb-0">{{ $summary['presentDays'] }}</p>
                </div>
                <div class="rounded-lg border border-rose-200 bg-rose-50/50 px-4 py-3">
                    <p class="text-xs text-textmuted mb-1">{{ __('Absent') }}</p>
                    <p class="text-2xl font-semibold tabular-nums text-rose-700 mb-0">{{ $summary['absentDays'] }}</p>
                </div>
                <div class="rounded-lg border border-sky-200 bg-sky-50/50 px-4 py-3">
                    <p class="text-xs text-textmuted mb-1">{{ __('Attendance %') }}</p>
                    <p class="text-2xl font-semibold tabular-nums text-sky-700 mb-0">{{ number_format((float) $summary['attendancePercent'], 1) }}%</p>
                </div>
            </div>

            <p class="text-sm text-textmuted mb-3">{{ $periodLabel }}</p>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="employee-attendance-box">
                        <div wire:key="employee-attendance-filters">
                            @include('filament.resources.hrms.attendances.partials.attendance-list-filters', [
                                'boxTitle' => __('Attendance records'),
                                'activeTab' => HrmsAttendanceTabs::MONTHLY,
                                'statusOptions' => $statusOptions,
                                'showReset' => $showFiltersReset,
                                'showExport' => false,
                                'showStatusFilter' => true,
                                'forceMonthlyPeriodFilters' => true,
                                'dateFromId' => 'employee-attendance-date-from',
                                'dateToId' => 'employee-attendance-date-to',
                            ])
                        </div>

                        <div class="box-body" wire:key="employee-attendance-table">
                            @include('filament.resources.hrms.attendances.partials.attendance-list-table', [
                                'records' => $this->getEmployeeAttendanceRecords(),
                                'showDate' => true,
                                'canEdit' => $canEditList,
                            ])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
    <x-hrms.list-filter-month-init />
</div>
