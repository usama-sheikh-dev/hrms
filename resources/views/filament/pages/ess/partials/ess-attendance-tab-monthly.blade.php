@php
    $summary = $this->getEssMonthlySummary();
    $rows = $this->getEssMonthlyLogRows();
@endphp

<div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
    <div class="rounded-lg border border-slate-200 bg-slate-50/60 px-4 py-3">
        <p class="text-xs text-textmuted mb-1">{{ __('Total working days') }}</p>
        <p class="text-2xl font-semibold tabular-nums mb-0">{{ $summary['workingDays'] }}</p>
    </div>
    <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 px-4 py-3">
        <p class="text-xs text-textmuted mb-1">{{ __('Present days') }}</p>
        <p class="text-2xl font-semibold tabular-nums text-emerald-700 mb-0">{{ $summary['presentDays'] }}</p>
    </div>
    <div class="rounded-lg border border-rose-200 bg-rose-50/50 px-4 py-3">
        <p class="text-xs text-textmuted mb-1">{{ __('Absent days') }}</p>
        <p class="text-2xl font-semibold tabular-nums text-rose-700 mb-0">{{ $summary['absentDays'] }}</p>
    </div>
</div>

<p class="text-sm text-textmuted mb-4">{{ $this->monthlyReportPeriodLabel() }}</p>

<div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component mb-0 w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
                <th scope="col" class="text-start px-4 py-3">{{ __('Date') }}</th>
                <th scope="col" class="text-start px-4 py-3">{{ __('Check in') }}</th>
                <th scope="col" class="text-start px-4 py-3">{{ __('Check out') }}</th>
                <th scope="col" class="text-end px-4 py-3">{{ __('Hours') }}</th>
                <th scope="col" class="text-start px-4 py-3">{{ __('Status') }}</th>
                <th scope="col" class="text-start px-4 py-3">{{ __('Note') }}</th>
            </tr>
        </thead>
        <tbody wire:loading.class="opacity-50" wire:target="tableSearch,statusFilter,calendarMonth,dateFrom,dateTo,resetFilters,setActiveTab">
            @forelse($rows as $row)
                <tr wire:key="ess-att-monthly-{{ $row['date'] }}" class="border-t border-slate-100">
                    <td class="px-4 py-3 tabular-nums">{{ $row['date'] }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $row['checkIn'] }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $row['checkOut'] }}</td>
                    <td class="px-4 py-3 text-end tabular-nums">{{ $row['hours'] }}</td>
                    <td class="px-4 py-3">
                        <x-hrms.status-badge :status="$row['status']" :label="$row['statusLabel']" domain="attendance" />
                    </td>
                    <td class="px-4 py-3 text-textmuted">{{ $row['note'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                        {{ __('No attendance records for this period.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
