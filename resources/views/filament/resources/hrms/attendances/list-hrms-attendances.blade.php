@php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;

    $isDaily = $this->attendanceViewTab === ListHrmsAttendances::TAB_DAILY;
    $listBoxTitle = $isDaily ? __('Daily Attendance') : __('Monthly Attendance');
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses()))>
    @include('filament.pages.hrms-reports.common-styles')

    <x-hrms.toast />

    <div
        wire:loading.flex
        wire:target="importFile"
        class="fixed inset-0 z-[12000] items-center justify-center bg-black/35 backdrop-blur-[2px]"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="flex flex-col items-center gap-3 rounded-xl bg-white px-8 py-6 shadow-2xl border border-slate-200">
            <span class="inline-block size-11 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin" role="status" aria-label="{{ __('Importing attendance') }}"></span>
            <p class="text-sm font-semibold text-slate-800 mb-0">{{ __('Importing attendance…') }}</p>
        </div>
    </div>

    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel">
                <x-slot name="actions">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        @if(filled($createUrl ?? null))
                            <x-reusable-primary-link :href="$createUrl" :text="$createLabel" icon="ri-add-line" />
                        @endif
                        @if(!empty($canImportAttendance))
                            <div
                                class="inline-flex"
                                x-data
                                @attendance-import-reset-file.window="if ($refs.attImportFile) { $refs.attImportFile.value = ''; }"
                            >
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
                                    wire:target="importFile"
                                    class="ti-btn ti-btn-primary !border-0 btn-wave shrink-0 gap-1.5 min-w-[7.5rem]"
                                >
                                    <span wire:loading.remove wire:target="importFile" class="inline-flex items-center gap-1">
                                        <i class="ri-upload-2-line"></i>{{ __('Import') }}
                                    </span>
                                    <span wire:loading wire:target="importFile" class="inline-flex items-center gap-1">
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

            {{-- Compact tab nav (matches registration_sys Applications) --}}
            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$this->attendanceViewTab"
                :tabs="[
                    ['id' => ListHrmsAttendances::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => ListHrmsAttendances::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ]"
                :ariaLabel="__('Attendance views')"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box" id="attendances-box">
                        <div class="box-body py-0 px-0">
                            <div class="relative" id="attendances-header-table-block">
                                @include('filament.pages.hrms-reports.partials.attendance-report-filters', [
                                    'boxTitle' => $listBoxTitle,
                                    'activeTab' => $this->attendanceViewTab,
                                    'statusOptions' => $statusOptions,
                                    'showReset' => $showFiltersReset,
                                    'showExport' => true,
                                ])

                                <div class="box-body" wire:key="attendance-view-{{ $this->attendanceViewTab }}">
                                    @if($isDaily)
                                        @include('filament.pages.hrms-reports.partials.attendance-tab-daily')
                                    @else
                                        @include('filament.pages.hrms-reports.partials.attendance-summary-table')
                                    @endif
                                </div>

                                {{-- Tab switch: covers box-header + table + pagination (not top tab bar) --}}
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
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
