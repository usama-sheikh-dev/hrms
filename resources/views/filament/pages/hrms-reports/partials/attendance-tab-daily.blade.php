@php $records = $this->getDailyRecords(); @endphp

<div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component mb-0">
        <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
                @foreach([
                    ['key' => 'employee', 'label' => 'Employee'],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'checkInTime', 'label' => 'Check in'],
                    ['key' => 'checkOutTime', 'label' => 'Check out'],
                ] as $col)
                    <th scope="col" class="text-start px-4 py-3 cursor-pointer select-none" wire:click="sortTableColumn('{{ $col['key'] }}')">
                        <div class="flex items-center gap-2">
                            <span>{{ __($col['label']) }}</span>
                            @if($this->getSortDirection($col['key']) === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                            @elseif($this->getSortDirection($col['key']) === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                            @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                        </div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody wire:loading.class="opacity-50" wire:target="tableSearch,statusFilter,reportDay,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,setActiveTab,gotoPage,nextPage,previousPage">
            @forelse($records as $row)
                <tr wire:key="att-daily-{{ $row->id }}" class="border-t border-slate-100">
                    <td class="px-4 py-3">
                        <span class="font-medium">{{ trim($row->employee?->firstName.' '.$row->employee?->lastName) }}</span>
                        <div class="text-xs text-textmuted">{{ $row->employee?->employeeCode }}</div>
                    </td>
                    <td class="px-4 py-3">@include('filament.pages.hrms-reports.partials.status-badge', ['status' => $row->status])</td>
                    <td class="px-4 py-3 tabular-nums">{{ $row->checkInTime ? substr((string) $row->checkInTime, 0, 5) : '—' }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $row->checkOutTime ? substr((string) $row->checkOutTime, 0, 5) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">{{ __('No attendance records for the selected filters.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<x-table-pagination
    class="hrms-ref-table-pagination px-4 py-3 border-t border-slate-100"
    :paginator="$records"
    recordsPerPageModel="tableRecordsPerPage"
/>
