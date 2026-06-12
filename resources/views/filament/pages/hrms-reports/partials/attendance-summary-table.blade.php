@php
    $records = $this->getAttendanceSummaryRecords();
    $workingDays = (int) ($reportPeriod['workingDays'] ?? 0);
@endphp

<div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component mb-0">
        <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
                @foreach([
                    ['key' => 'employee', 'label' => __('Employee Name'), 'align' => 'start'],
                    ['key' => null, 'label' => __('Total Working Days'), 'align' => 'end'],
                    ['key' => 'presentDays', 'label' => __('Present Days'), 'align' => 'end'],
                    ['key' => 'absentDays', 'label' => __('Absent Days'), 'align' => 'end'],
                    ['key' => null, 'label' => __('Actions'), 'align' => 'end'],
                ] as $col)
                    <th
                        scope="col"
                        @class([
                            'px-4 py-3',
                            'text-start' => $col['align'] === 'start',
                            'text-end' => $col['align'] === 'end',
                            'cursor-pointer select-none' => filled($col['key']),
                        ])
                        @if(filled($col['key'])) wire:click="sortTableColumn('{{ $col['key'] }}')" @endif
                    >
                        <div @class(['flex items-center gap-2', 'justify-end' => $col['align'] === 'end'])>
                            <span>{{ $col['label'] }}</span>
                            @if(filled($col['key']))
                                @if($this->getSortDirection($col['key']) === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection($col['key']) === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            @endif
                        </div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody wire:loading.class="opacity-50" wire:target="tableSearch,calendarMonth,dateFrom,dateTo,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,setActiveTab,gotoPage,nextPage,previousPage">
            @forelse($records as $employee)
                @php($stats = $this->summarizeEmployeeAttendance($employee, $workingDays))
                <tr wire:key="att-summary-{{ $employee->id }}" class="border-t border-slate-100">
                    <td class="px-4 py-3">
                        <span class="font-medium">{{ trim($employee->firstName.' '.$employee->lastName) }}</span>
                        <div class="text-xs text-textmuted">{{ $employee->employeeCode }}</div>
                    </td>
                    <td class="px-4 py-3 text-end tabular-nums">{{ $stats['workingDays'] }}</td>
                    <td class="px-4 py-3 text-end tabular-nums">{{ $stats['presentDays'] }}</td>
                    <td class="px-4 py-3 text-end tabular-nums">{{ $stats['absentDays'] }}</td>
                    <td class="px-4 py-3 text-end">
                        <x-hrms.table-row-actions
                            :dropdownId="'att-actions-'.$employee->id"
                            wireKey="att-actions-{{ $employee->id }}"
                        >
                            <li>
                                <button
                                    type="button"
                                    class="ti-dropdown-item w-full text-start"
                                    wire:click="openEmployeeDetail({{ $employee->id }})"
                                >
                                    <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                </button>
                            </li>
                        </x-hrms.table-row-actions>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                        {{ __('No employees match the selected filters.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
<x-table-pagination
    class="hrms-ref-table-pagination px-4 py-3 border-t border-slate-100"
    :paginator="$records"
    recordsPerPageModel="tableRecordsPerPage"
/>
