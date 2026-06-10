@php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        @if(filled($createUrl ?? null))
                            <x-reusable-primary-link :href="$createUrl" :text="$createLabel" icon="ri-add-line" />
                        @endif
                        @if(!empty($canImportAttendance))
                            <div class="inline-flex" x-data>
                                <input
                                    type="file"
                                    wire:model="importFile"
                                    x-ref="attImportFile"
                                    accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                    class="sr-only"
                                    tabindex="-1"
                                >
                                <button
                                    type="button"
                                    @click.prevent="$refs.attImportFile.click()"
                                    wire:loading.attr="disabled"
                                    wire:target="importAttendance,importFile"
                                    class="ti-btn ti-btn-primary !border-0 btn-wave shrink-0 gap-1.5"
                                >
                                    <span wire:loading.remove wire:target="importAttendance" class="inline-flex items-center gap-1">
                                        <i class="ri-upload-2-line"></i>{{ __('Import') }}
                                    </span>
                                    <span wire:loading wire:target="importAttendance" class="inline-flex items-center gap-1">
                                        <i class="ri-loader-4-line animate-spin"></i>{{ __('Importing…') }}
                                    </span>
                                </button>
                            </div>
                        @endif
                    </div>
                </x-slot>
            </x-reusable-page-breadcrumb>

            @error('importFile')
                <div class="mb-3 rounded-lg border border-danger/20 bg-danger/5 px-4 py-2 text-danger text-sm" role="alert">{{ $message }}</div>
            @enderror

            <x-alert
                type="{{ $this->alertType ?? '' }}"
                message="{{ $this->alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$this->attendanceViewTab"
                :tabs="[
                    ['id' => ListHrmsAttendances::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => ListHrmsAttendances::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ]"
                :ariaLabel="__('Attendance views')"
            />

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                @include('filament.pages.hrms-reports.partials.attendance-report-filters', [
                    'boxTitle' => $boxTitle,
                    'activeTab' => $this->attendanceViewTab,
                    'statusOptions' => $statusOptions,
                    'showReset' => $showFiltersReset,
                    'showExport' => true,
                ])

                <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white border-t border-slate-100" wire:key="attendance-view-{{ $this->attendanceViewTab }}">
                    @if($this->attendanceViewTab === ListHrmsAttendances::TAB_DAILY)
                        @include('filament.pages.hrms-reports.partials.attendance-tab-daily')
                    @else
                        @include('filament.pages.hrms-reports.partials.attendance-summary-table', [
                            'reportPeriod' => $reportPeriod,
                        ])
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($this->attendanceViewTab === ListHrmsAttendances::TAB_MONTHLY)
        @include('filament.pages.hrms-reports.partials.attendance-detail-modal')
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
