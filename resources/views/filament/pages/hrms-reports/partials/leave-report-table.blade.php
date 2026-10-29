@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $leavePaginator */
    $loadingTargets = 'tableSearch,statusFilter,leaveTypeFilter,employeeTypeFilter,dateFrom,dateTo,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage';
@endphp

{{-- Override theme .ti-custom-table td { whitespace-nowrap } so Reason wraps (inline = no Vite rebuild needed). --}}
<style>
    .hrms-leave-report-table td.hrms-leave-report-col-reason {
        white-space: normal !important;
        overflow-wrap: anywhere;
        word-break: break-word;
        vertical-align: top;
        min-width: 12rem;
        max-width: 20rem;
        width: 20rem;
    }
</style>

<div class="table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-leave-report-table">
        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
            <tr>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('employee')">
                    <div class="flex items-center gap-2">
                        <span>{{ __('Name') }}</span>
                        @if($this->getSortDirection('employee') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('employee') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('employmentType')">
                    <div class="flex items-center gap-2">
                        <span>{{ __('Employment type') }}</span>
                        @if($this->getSortDirection('employmentType') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('employmentType') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('leaveType')">
                    <div class="flex items-center gap-2">
                        <span>{{ __('Leave type') }}</span>
                        @if($this->getSortDirection('leaveType') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('leaveType') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
                    <div class="flex items-center gap-2">
                        <span>{{ __('Status') }}</span>
                        @if($this->getSortDirection('status') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('status') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('startDate')">
                    <div class="flex items-center gap-2">
                        <span>{{ __('Date') }}</span>
                        @if($this->getSortDirection('startDate') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('startDate') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th class="text-center text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('totalDays')">
                    <div class="flex items-center justify-center gap-2">
                        <span>{{ __('Days') }}</span>
                        @if($this->getSortDirection('totalDays') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('totalDays') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Reason') }}</th>
            </tr>
        </thead>
        <tbody
            wire:key="hrms-leave-report-table-body"
            wire:loading.class="opacity-50"
            wire:target="{{ $loadingTargets }}"
        >
            @forelse($leavePaginator as $row)
                @php
                    $st = (string) ($row->status ?? '');
                    $badgeClass = match ($st) {
                        'approved' => 'bg-success/10 text-success',
                        'pending' => 'bg-warning/10 text-warning',
                        'rejected' => 'bg-danger/10 text-danger',
                        'cancelled' => 'bg-slate-200 text-slate-700',
                        default => 'bg-secondary/10 text-secondary',
                    };
                    $empName = $row->employee?->full_name ?? '';
                    $empTypeName = (string) ($row->employee?->employeeType?->name ?? '');
                    $empTypeBadgeClass = \App\Support\HrmsEmployeeTypeCatalog::badgeClassForCode(
                        $row->employee?->employeeType?->code
                    );
                @endphp
                <tr wire:key="hrms-leave-report-row-{{ $row->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <td class="font-medium align-middle">
                        <div>{{ $empName !== '' ? $empName : '—' }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-normal">
                            {{ __('Emp ID') }}: {{ filled($row->employee?->bioEmpId) ? $row->employee->bioEmpId : '—' }}
                        </div>
                    </td>
                    <td class="align-middle whitespace-nowrap">
                        @if($empTypeName !== '')
                            <span class="badge {{ $empTypeBadgeClass }}">{{ $empTypeName }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="align-middle">
                        <span class="badge {{ \App\Support\HrmsLeaveNature::typeBadgeClassForLeaveRequest($row) }}">
                            {{ \App\Support\HrmsLeaveNature::typeNameForLeaveRequest($row) }}
                        </span>
                    </td>
                    <td class="align-middle whitespace-nowrap">
                        <span class="badge {{ $badgeClass }}">{{ $st !== '' ? ucfirst($st) : '—' }}</span>
                    </td>
                    <td class="align-middle whitespace-nowrap">{{ $row->displayDateRange() }}</td>
                    <td class="text-center align-middle tabular-nums">{{ $row->totalDays ?? '—' }}</td>
                    @php $reasonText = $row->displayReason(); @endphp
                    <td class="text-sm align-middle hrms-leave-report-col-reason">{{ $reasonText !== '' ? $reasonText : '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center py-4">
                        <p class="text-muted mb-0">{{ __('No leave records for the selected filters.') }}</p>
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
    :paginator="$leavePaginator"
    recordsPerPageModel="tableRecordsPerPage"
/>
