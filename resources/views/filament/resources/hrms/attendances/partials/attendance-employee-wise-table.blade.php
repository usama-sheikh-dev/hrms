@props([
    'records',
    'workingDays' => 0,
    'fromReports' => false,
])

@php
    use App\Filament\Pages\Reports\HrmsReportEmployeeAttendance;
    use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;

    $colspan = 7;
    $fromReports = (bool) $fromReports;
    $loadingTargets = 'tableSearch,tableRecordsPerPage,sortTableColumn,resetFilters,setActiveTab,gotoPage,nextPage,previousPage,calendarMonth,dateFrom,dateTo,statusFilter,employeeFilter,designationFilter,wingFilter';
@endphp

<div class="table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
            <tr>
                @foreach([
                    ['key' => 'employee', 'label' => 'Employee'],
                    ['key' => 'title', 'label' => 'Designation'],
                    ['key' => 'wing', 'label' => 'Wing'],
                    ['key' => 'workingDays', 'label' => 'Total Days'],
                    ['key' => 'presentDays', 'label' => 'Present'],
                    ['key' => 'absentDays', 'label' => 'Absent'],
                    ['key' => 'attendancePercent', 'label' => '%'],
                ] as $col)
                    @php
                        $sortable = in_array($col['key'], ['employee', 'presentDays', 'absentDays', 'attendancePercent'], true);
                    @endphp
                    <th
                        scope="col"
                        @class([
                            'text-start text-defaulttextcolor dark:text-defaulttextcolor/80',
                            'cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700' => $sortable,
                        ])
                        @if($sortable)
                            wire:click="sortTableColumn('{{ $col['key'] }}')"
                        @endif
                    >
                        <div class="flex items-center gap-2">
                            <span>{{ __($col['label']) }}</span>
                            @if($sortable)
                                @if($this->getSortDirection($col['key']) === 'asc')
                                    <i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection($col['key']) === 'desc')
                                    <i class="ri-arrow-down-s-line text-primary"></i>
                                @else
                                    <i class="ri-arrow-up-down-line text-gray-400"></i>
                                @endif
                            @endif
                        </div>
                    </th>
                @endforeach
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody
            wire:key="hrms-attendance-employee-wise-body"
            wire:loading.class="opacity-50"
            wire:target="{{ $loadingTargets }}"
        >
            @forelse($records as $employee)
                @php
                    /** @var array{workingDays: int, presentDays: int, absentDays: int, attendancePercent: float} $summary */
                    $summary = $employee->attendanceSummary ?? [
                        'workingDays' => (int) $workingDays,
                        'presentDays' => 0,
                        'absentDays' => (int) $workingDays,
                        'attendancePercent' => 0.0,
                    ];
                    $viewUrl = $fromReports
                        ? HrmsReportEmployeeAttendance::getUrl(['employee' => $employee])
                        : HrmsAttendanceResource::getUrl('employee', ['employee' => $employee]);
                @endphp
                <tr
                    wire:key="hrms-att-emp-wise-{{ $employee->id }}"
                    class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                >
                    <td @class(['text-start', 'hrms-report-cell-wrap' => $fromReports])>
                        <div>{{ $employee->full_name ?: '—' }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ __('Emp ID') }}: {{ filled($employee->bioEmpId) ? $employee->bioEmpId : '—' }}
                        </div>
                    </td>
                    <td @class(['hrms-report-cell-wrap' => $fromReports])>{{ $employee->designation?->name ?: '—' }}</td>
                    <td @class(['hrms-report-cell-wrap' => $fromReports])>{{ $employee->orgWing?->name ?: '—' }}</td>
                    <td class="tabular-nums">{{ $summary['workingDays'] }}</td>
                    <td class="tabular-nums text-emerald-700">{{ $summary['presentDays'] }}</td>
                    <td class="tabular-nums text-rose-700">{{ $summary['absentDays'] }}</td>
                    <td class="tabular-nums">{{ number_format((float) $summary['attendancePercent'], 1) }}%</td>
                    <td onclick="event.stopPropagation()">
                        <div
                            class="hs-dropdown ti-dropdown relative inline-flex --prevent-on-load-init"
                            wire:key="hrms-att-emp-wise-dd-{{ $employee->id }}"
                            data-table-actions-dropdown
                            data-hs-dropdown-strategy="fixed"
                        >
                            <button
                                type="button"
                                class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                id="dropdownAttEmpWise{{ $employee->id }}"
                                aria-expanded="false"
                            >
                                {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                            </button>
                            <ul
                                class="hs-dropdown-menu ti-dropdown-menu hidden"
                                aria-labelledby="dropdownAttEmpWise{{ $employee->id }}"
                            >
                                <li>
                                    <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                        <i class="ri-eye-line me-2"></i>{{ __('View Attendance') }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $colspan + 1 }}" class="text-center py-4">
                        <p class="text-muted mb-0">{{ __('No employees found.') }}</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div
        wire:loading.flex
        wire:target="{{ $loadingTargets }}"
        class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
    >
        <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
            <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
            <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
        </div>
    </div>
</div>

<x-table-pagination
    :paginator="$records"
    recordsPerPageModel="tableRecordsPerPage"
/>
