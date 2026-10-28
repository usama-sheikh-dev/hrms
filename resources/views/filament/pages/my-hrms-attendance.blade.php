@php
    use App\Filament\Pages\MyHrmsAttendance;

    $isDaily = $this->attendanceViewTab === MyHrmsAttendance::TAB_DAILY;
    $listBoxTitle = $isDaily ? __('Daily Attendance') : __('Monthly Attendance');
@endphp

{{-- ESS attendance — same tab + filter shell as admin /admin/attendances --}}
<div class="fi-hrms-shell hrms-ui-ref hrms-report-page">
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">{{ __('Dashboard') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ __('My attendance') }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$this->attendanceViewTab"
                :tabs="[
                    ['id' => MyHrmsAttendance::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => MyHrmsAttendance::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ]"
                :ariaLabel="__('Attendance views')"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="ess-attendances-box">
                        <div wire:key="ess-attendance-filters-{{ $this->attendanceViewTab }}-{{ $filtersUiKey ?? 0 }}">
                            @include('filament.pages.ess.partials.ess-attendance-report-filters', [
                                'boxTitle' => $listBoxTitle,
                                'activeTab' => $this->attendanceViewTab,
                                'filtersUiKey' => $filtersUiKey ?? 0,
                                'statusOptions' => $statusOptions ?? [],
                                'employeeOptions' => $employeeOptions ?? [],
                                'designationOptions' => $designationOptions ?? [],
                                'wingOptions' => $wingOptions ?? [],
                                'showReset' => $showFiltersReset,
                            ])
                        </div>

                        <div
                            class="box-body border-t border-defaultborder/60"
                            id="hrms-ess-attendances-list-box-body"
                            wire:key="ess-attendance-view-{{ $this->attendanceViewTab }}"
                        >
                            @if($isDaily)
                                @include('filament.pages.ess.partials.ess-attendance-tab-daily')
                            @else
                                @include('filament.pages.ess.partials.ess-attendance-tab-monthly')
                            @endif
                        </div>

                        <div
                            wire:loading.flex
                            wire:target="setActiveTab"
                            class="absolute inset-0 z-[1105] flex items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md pointer-events-auto rounded-sm"
                            aria-live="polite"
                            aria-busy="true"
                        >
                            <div class="flex flex-col items-center gap-2 rounded-md bg-white dark:bg-bodybg px-5 py-3 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                <span
                                    class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
                                    role="status"
                                    aria-label="{{ __('Loading list') }}"
                                ></span>
                                <span class="text-sm font-semibold">{{ __('Loading list…') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
</div>
