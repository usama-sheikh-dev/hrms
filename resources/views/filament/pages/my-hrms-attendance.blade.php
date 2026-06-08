<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="__('My attendance')" class="mb-4 pt-1" />

            <p class="text-sm text-slate-600 mb-4">
                {{ __('Your check-in history.') }}
                <a href="{{ route('filament.admin.pages.dashboard') }}" class="text-primary hover:underline">{{ __('View summary on Dashboard') }}</a>
                <span class="block text-xs text-textmuted mt-1">
                    <i class="ri-time-line me-1"></i>{{ __('Standard day 8h (09:00–17:00)') }}
                </span>
            </p>

            <div class="grid grid-cols-12 gap-6">
                @php
                    $attStatusOptions = [
                        ['id' => '', 'name' => __('All')],
                        ['id' => 'present', 'name' => __('Present')],
                        ['id' => 'late', 'name' => __('Late')],
                        ['id' => 'half_day', 'name' => __('Half day')],
                        ['id' => 'absent', 'name' => __('Absent')],
                        ['id' => 'on_leave', 'name' => __('On leave')],
                    ];
                @endphp

                <x-hrms.list-data-panel :title="__('Attendance log')" class="col-span-12">
                    <x-slot name="filters">
                        <x-hrms.ess-list-date-filter />
                        <x-hrms.list-filter-dropdown
                            :options="$attStatusOptions"
                            wireModel="statusFilter"
                            :placeholder="__('All')"
                            :searchPlaceholder="__('Search statuses...')"
                            :compact="true"
                        />
                        <x-hrms.list-filter-search
                            wireModel="tableSearch"
                            :placeholder="__('Search status or notes...')"
                            :compact="true"
                        />
                        <x-hrms.list-filter-reset :show="filled($dateFrom) || filled($dateTo) || filled($statusFilter) || filled($tableSearch)" />
                    </x-slot>
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                            <tr>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Date') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('In') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Out') }}</th>
                                <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Hours') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Status') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Source') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Note') }}</th>
                            </tr>
                        </thead>
                        <tbody wire:loading.class="opacity-50" wire:target="dateFrom,dateTo,statusFilter,tableSearch,resetFilters">
                            @forelse($logRows as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="text-sm">{{ $row['date'] }}</td>
                                    <td class="text-sm">{{ $row['checkIn'] }}</td>
                                    <td class="text-sm">{{ $row['checkOut'] }}</td>
                                    <td class="text-end text-sm tabular-nums">{{ $row['hours'] }}</td>
                                    <td>
                                        <x-hrms.status-badge :status="$row['status']" :label="$row['statusLabel']" domain="attendance" />
                                    </td>
                                    <td class="text-sm">{{ $row['source'] }}</td>
                                    <td class="text-sm text-textmuted">{{ $row['note'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <p class="text-muted mb-0">{{ __('No attendance records yet.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-hrms.list-data-panel>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
