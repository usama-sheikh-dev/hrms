@php $rows = $this->getEssDailyRows(); @endphp

<div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component mb-0 w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
                <th scope="col" class="text-start px-4 py-3">{{ __('Status') }}</th>
                <th scope="col" class="text-start px-4 py-3">{{ __('Check in') }}</th>
                <th scope="col" class="text-start px-4 py-3">{{ __('Check out') }}</th>
                <th scope="col" class="text-end px-4 py-3">{{ __('Hours') }}</th>
                <th scope="col" class="text-start px-4 py-3">{{ __('Source') }}</th>
                <th scope="col" class="text-start px-4 py-3">{{ __('Note') }}</th>
            </tr>
        </thead>
        <tbody wire:loading.class="opacity-50" wire:target="tableSearch,statusFilter,reportDay,resetFilters,setActiveTab">
            @forelse($rows as $row)
                <tr wire:key="ess-att-daily-{{ $row['date'] }}" class="border-t border-slate-100">
                    <td class="px-4 py-3">
                        <x-hrms.status-badge :status="$row['status']" :label="$row['statusLabel']" domain="attendance" />
                    </td>
                    <td class="px-4 py-3 tabular-nums">{{ $row['checkIn'] }}</td>
                    <td class="px-4 py-3 tabular-nums">{{ $row['checkOut'] }}</td>
                    <td class="px-4 py-3 text-end tabular-nums">{{ $row['hours'] }}</td>
                    <td class="px-4 py-3">{{ $row['source'] }}</td>
                    <td class="px-4 py-3 text-textmuted">{{ $row['note'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                        {{ __('No attendance records for the selected date.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
