{{-- Attendance report table — same design as /admin/attendances list (read-only, no Actions) --}}
@props([
    'records',
    'showDate' => true,
])

@php
    $colspan = $showDate ? 7 : 6;
    $loadingTargets = 'tableSearch,statusFilter,employeeFilter,designationFilter,wingFilter,reportDay,calendarMonth,dateFrom,dateTo,tableRecordsPerPage,sortTableColumn,resetFilters,setActiveTab,gotoPage,nextPage,previousPage';
@endphp

<div class="table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
            <tr>
                @foreach([
                    ['key' => 'employee', 'label' => 'Name'],
                    ['key' => 'title', 'label' => 'Designation'],
                    ['key' => 'wing', 'label' => 'Wing'],
                    ...($showDate ? [['key' => 'attendanceDate', 'label' => 'Date']] : []),
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'checkInTime', 'label' => 'In'],
                    ['key' => 'checkOutTime', 'label' => 'Out'],
                ] as $col)
                    <th
                        scope="col"
                        class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700"
                        wire:click="sortTableColumn('{{ $col['key'] }}')"
                    >
                        <div class="flex items-center gap-2">
                            <span>{{ __($col['label']) }}</span>
                            @if($this->getSortDirection($col['key']) === 'asc')
                                <i class="ri-arrow-up-s-line text-primary"></i>
                            @elseif($this->getSortDirection($col['key']) === 'desc')
                                <i class="ri-arrow-down-s-line text-primary"></i>
                            @else
                                <i class="ri-arrow-up-down-line text-gray-400"></i>
                            @endif
                        </div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody
            wire:key="hrms-attendance-report-table-body-{{ $showDate ? 'monthly' : 'daily' }}"
            wire:loading.class="opacity-50"
            wire:target="{{ $loadingTargets }}"
        >
            @forelse($records as $row)
                @php
                    $displayName = $row->employeeName ?: ($row->employee?->full_name ?? '');
                    $formatTime = static function (?string $time): string {
                        if (! $time) {
                            return '—';
                        }
                        try {
                            return \Carbon\Carbon::parse($time)->format('g:i A');
                        } catch (\Throwable) {
                            return substr($time, 0, 5);
                        }
                    };
                    $formatDate = static function ($date): string {
                        if (! $date) {
                            return '—';
                        }
                        try {
                            return $date instanceof \Carbon\Carbon
                                ? $date->format('d-m-Y')
                                : \Carbon\Carbon::parse((string) $date)->format('d-m-Y');
                        } catch (\Throwable) {
                            return (string) $date;
                        }
                    };
                @endphp
                <tr
                    wire:key="hrms-att-report-row-{{ $row->id }}"
                    class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                >
                    <td class="text-start hrms-report-cell-wrap">
                        <div>{{ $displayName ?: '—' }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ __('Emp ID') }}: {{ filled($row->employee?->bioEmpId) ? $row->employee->bioEmpId : '—' }}
                        </div>
                    </td>
                    <td class="hrms-report-cell-wrap">{{ $row->displayDesignation() ?: '—' }}</td>
                    <td class="hrms-report-cell-wrap">{{ $row->displayWing() ?: '—' }}</td>
                    @if($showDate)
                        <td class="tabular-nums">{{ $formatDate($row->attendanceDate) }}</td>
                    @endif
                    <td>
                        @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $row->statusLabel()])
                    </td>
                    <td class="tabular-nums">{{ $formatTime($row->checkInTime ? (string) $row->checkInTime : null) }}</td>
                    <td class="tabular-nums">{{ $formatTime($row->checkOutTime ? (string) $row->checkOutTime : null) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $colspan }}" class="text-center py-4">
                        <p class="text-muted mb-0">{{ __('No attendance records for the selected filters.') }}</p>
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
