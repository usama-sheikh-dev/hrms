@php
    $rows = $this->getEssDailyRows();
    $loadingTargets = 'tableSearch,statusFilter,designationFilter,wingFilter,dateFrom,dateTo,resetFilters,setActiveTab';
@endphp

{{-- Same columns as admin attendance list (Name, Designation, Wing, Date, Status, In, Out, Actions). --}}
<div class="table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
            <tr>
                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Name') }}</th>
                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Designation') }}</th>
                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Wing') }}</th>
                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Date') }}</th>
                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Status') }}</th>
                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('In') }}</th>
                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Out') }}</th>
                <th scope="col" class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody wire:loading.class="opacity-50" wire:target="{{ $loadingTargets }}">
            @forelse($rows as $index => $row)
                <tr wire:key="ess-att-daily-{{ $row['date'] }}-{{ $index }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <td class="text-start">{{ $row['name'] }}</td>
                    <td>{{ $row['designation'] }}</td>
                    <td>{{ $row['wing'] }}</td>
                    <td class="tabular-nums">{{ $row['date'] }}</td>
                    <td>
                        @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $row['statusLabel']])
                    </td>
                    <td class="tabular-nums">{{ $row['checkIn'] }}</td>
                    <td class="tabular-nums">{{ $row['checkOut'] }}</td>
                    <td><span class="text-textmuted text-sm">—</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-10 text-textmuted">
                        {{ __('No attendance records for the selected filters.') }}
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
