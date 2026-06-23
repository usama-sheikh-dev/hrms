@props([
    'records',
    'showDate' => true,
])

<div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component mb-0">
        <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
                @foreach([
                    ['key' => 'employee', 'label' => 'Name'],
                    ['key' => 'title', 'label' => 'Title'],
                    ['key' => 'wing', 'label' => 'Wing'],
                    ...($showDate ? [['key' => 'attendanceDate', 'label' => 'Date']] : []),
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'checkInTime', 'label' => 'In'],
                    ['key' => 'checkOutTime', 'label' => 'Out'],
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
        <tbody wire:loading.class="opacity-50" wire:target="tableSearch,statusFilter,reportDay,calendarMonth,dateFrom,dateTo,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,setActiveTab,gotoPage,nextPage,previousPage">
            @forelse($records as $row)
                @php
                    $displayName = $row->employeeName ?: trim(($row->employee?->firstName ?? '').' '.($row->employee?->lastName ?? ''));
                    $formatTime = static function (?string $time): string {
                        if (! $time) {
                            return '—';
                        }
                        try {
                            return \Carbon\Carbon::parse($time)->format('g:i:s A');
                        } catch (\Throwable) {
                            return substr($time, 0, 8);
                        }
                    };
                    $formatDate = static function ($date): string {
                        if (! $date) {
                            return '—';
                        }
                        try {
                            return $date instanceof \Carbon\Carbon
                                ? $date->format('d/m/Y')
                                : \Carbon\Carbon::parse((string) $date)->format('d/m/Y');
                        } catch (\Throwable) {
                            return (string) $date;
                        }
                    };
                @endphp
                <tr wire:key="att-sheet-{{ $row->id }}" class="border-t border-slate-100">
                    <td class="px-4 py-3">
                        <span class="font-medium">{{ $displayName ?: '—' }}</span>
                    </td>
                    <td class="px-4 py-3">{{ $row->employeeTitle ?: '—' }}</td>
                    <td class="px-4 py-3">{{ $row->wing ?: '—' }}</td>
                    @if($showDate)
                        <td class="px-4 py-3 tabular-nums">{{ $formatDate($row->attendanceDate) }}</td>
                    @endif
                    <td class="px-4 py-3">@include('filament.pages.hrms-reports.partials.status-badge', ['status' => $row->status])</td>
                    <td class="px-4 py-3 tabular-nums">{{ $formatTime($row->checkInTime ? (string) $row->checkInTime : null) }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $formatTime($row->checkOutTime ? (string) $row->checkOutTime : null) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $showDate ? 7 : 6 }}" class="px-4 py-10 text-center text-slate-500">
                        {{ __('No attendance records for the selected filters.') }}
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
