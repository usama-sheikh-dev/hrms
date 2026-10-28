@php
    use App\Support\HrmsAttendanceTabs;

    $employee = $attendanceEmployee ?? $this->getAttendanceEmployee();
    $employeeName = $employee->full_name ?: __('Employee');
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
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back') }}
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="employee-attendance-box">
                        <div wire:key="employee-attendance-filters">
                            @include('filament.resources.hrms.attendances.partials.attendance-list-filters', [
                                'boxTitle' => $listBoxTitle,
                                'activeTab' => HrmsAttendanceTabs::MONTHLY,
                                'statusOptions' => $statusOptions,
                                'showReset' => $showFiltersReset,
                                'showExport' => false,
                                'showStatusFilter' => true,
                                'searchPlaceholder' => __('Search designation, wing...'),
                                'dateFromId' => 'employee-attendance-date-from',
                                'dateToId' => 'employee-attendance-date-to',
                            ])
                        </div>

                        <div class="box-body" id="hrms-employee-attendance-list-box-body" wire:key="employee-attendance-table">
                            @include('filament.resources.hrms.attendances.partials.attendance-list-table', [
                                'records' => $this->getEmployeeAttendanceRecords(),
                                'showDate' => true,
                                'canEdit' => $canEditList,
                                'showActionsColumn' => ! empty($showActionsColumn),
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
