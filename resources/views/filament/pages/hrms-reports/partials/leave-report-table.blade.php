@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $leavePaginator */
@endphp

<div class="data-table-wrapper hrms-leave-report-table-wrap table-bordered overflow-x-auto overflow-y-visible relative min-h-[120px]">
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
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Employment type') }}</th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Leave type') }}</th>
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
                        <span>{{ __('From') }}</span>
                        @if($this->getSortDirection('startDate') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('startDate') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('endDate')">
                    <div class="flex items-center gap-2">
                        <span>{{ __('To') }}</span>
                        @if($this->getSortDirection('endDate') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('endDate') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('totalDays')">
                    <div class="flex items-center justify-end gap-2">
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
            wire:loading.class="opacity-50"
            wire:target="tableSearch,statusFilter,leaveTypeFilter,employeeTypeFilter,dateFrom,dateTo,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,gotoPage,nextPage,previousPage"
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
                @endphp
                <tr wire:key="hrms-leave-report-row-{{ $row->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <td class="font-medium align-middle">
                        <div>{{ $empName !== '' ? $empName : '—' }}</div>
                        @if(filled($row->employee?->employeeCode))
                            <div class="font-mono text-xs text-slate-500 mt-0.5">{{ $row->employee->employeeCode }}</div>
                        @endif
                    </td>
                    <td class="align-middle">{{ $row->employee?->employeeType?->name ?? '—' }}</td>
                    <td class="align-middle">
                        <span class="badge {{ \App\Support\HrmsLeaveNature::typeBadgeClassForLeaveRequest($row) }}">
                            {{ \App\Support\HrmsLeaveNature::typeNameForLeaveRequest($row) }}
                        </span>
                    </td>
                    <td class="align-middle whitespace-nowrap">
                        <span class="badge {{ $badgeClass }}">{{ $st !== '' ? ucfirst($st) : '—' }}</span>
                    </td>
                    <td class="align-middle whitespace-nowrap">{{ $row->startDate?->format('M j, Y') ?? '—' }}</td>
                    <td class="align-middle whitespace-nowrap">{{ $row->endDate?->format('M j, Y') ?? '—' }}</td>
                    <td class="text-end align-middle tabular-nums">{{ $row->totalDays ?? '—' }}</td>
                    <td class="text-sm align-middle max-w-[14rem] truncate" title="{{ $row->reason ?? '' }}">{{ $row->reason ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                        {{ __('No leave records for the selected filters.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<x-table-pagination
    class="hrms-ref-table-pagination px-4 py-3 border-t border-slate-100"
    :paginator="$leavePaginator"
    recordsPerPageModel="tableRecordsPerPage"
/>
