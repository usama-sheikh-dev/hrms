{{-- Attendance list filters — same inline toolbar pattern as deputy-directors / org-units --}}
@php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
    use App\Support\HrmsAttendanceTabs;

    $activeTab = $activeTab ?? $this->attendanceViewTab;
    $isDaily = $activeTab === ListHrmsAttendances::TAB_DAILY || $activeTab === HrmsAttendanceTabs::DAILY;
    $isMonthly = $activeTab === ListHrmsAttendances::TAB_MONTHLY || $activeTab === HrmsAttendanceTabs::MONTHLY;
    $boxTitle = $boxTitle ?? ($isDaily ? __('Daily Attendance') : __('Monthly Attendance'));
    $statusOptions = $statusOptions ?? [];
    $showReset = (bool) ($showReset ?? false);
    $showExport = (bool) ($showExport ?? true);
@endphp

<div class="box-header flex items-center justify-between flex-wrap gap-3">
    <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
    <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
        @if($isDaily)
            <x-hrms.list-filter-single-date
                wireModel="reportDay"
                :label="__('Date')"
                maxDate="today"
            />
        @elseif($isMonthly)
            <x-hrms.list-filter-single-date
                wireModel="dateFrom"
                :label="__('From')"
                maxDate="today"
                placeholder="From date"
            />
            <x-hrms.list-filter-single-date
                wireModel="dateTo"
                :label="__('To')"
                maxDate="today"
                placeholder="To date"
            />
            <div class="hrms-list-filter-month shrink-0 w-[220px] min-w-[200px] max-w-[260px]">
                <label class="sr-only" for="hrms-attendance-month">{{ __('Month') }}</label>
                <input
                    type="month"
                    id="hrms-attendance-month"
                    wire:model.live="calendarMonth"
                    max="{{ now()->format('Y-m') }}"
                    class="form-control w-full hrms-list-filter-control"
                    title="{{ __('Month') }}"
                    style="height: 38px; min-height: 38px; max-height: 38px; box-sizing: border-box; padding: 0 0.75rem !important; line-height: 36px;"
                >
            </div>
        @endif

        <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
            <x-reusable-dropdown
                :options="$statusOptions"
                valueField="id"
                displayField="name"
                wireModel="statusFilter"
                placeholder="{{ __('All Status') }}"
                searchPlaceholder="{{ __('Search status...') }}"
                :reactive="true"
                colSpan=""
            />
        </div>

        <div class="relative w-full max-w-[300px] sm:w-[300px]">
            <input
                type="search"
                wire:model.live.debounce.300ms="tableSearch"
                class="form-control pr-12 w-full"
                placeholder="{{ __('Search name, title, wing...') }}"
                style="padding: 0.6rem 0.75rem !important;"
            >
        </div>

        @if($showReset)
            <button
                type="button"
                wire:click="resetFilters"
                class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                title="{{ __('Reset all filters') }}"
            >
                <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
            </button>
        @endif

        @if($showExport)
            <button
                wire:click="exportCsv"
                wire:loading.attr="disabled"
                type="button"
                class="ti-btn ti-btn-outline-primary btn-wave"
            >
                <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="exportCsv"></i>
                <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="exportCsv"></i>
                <span wire:loading.remove wire:target="exportCsv">{{ __('Export Excel') }}</span>
                <span wire:loading wire:target="exportCsv">{{ __('Exporting…') }}</span>
            </button>
        @endif
    </div>
</div>
