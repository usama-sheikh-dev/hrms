@php
    use App\Support\HrmsEmployeeReportFilterCatalog;

    $records = $this->getEmployeeListRecords();
    $catalogByKey = collect(HrmsEmployeeReportFilterCatalog::exportColumnCatalog())->keyBy('key');
    $visibleColumns = collect($this->selectedExportColumns)
        ->map(fn (string $key) => $catalogByKey->get($key))
        ->filter(fn ($col) => is_array($col))
        ->values();
    $colspan = max($visibleColumns->count(), 1);
    $loadingTargets = 'searchInput,applyFilters,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,selectedExportColumns';
    // Max-width caps for long text; all cells already wrap via .hrms-report-page CSS.
    $wrapWideKeys = [
        'fullName', 'address', 'permanentAddress', 'email', 'officialEmail',
        'spouseDepartment', 'previousDepartmentName', 'previousDesignationWithBps',
        'bankBranchName', 'chronicDisease', 'posting.remarks',
    ];
    $wrapKeys = [
        'fullName', 'fatherName', 'spouseName', 'email', 'officialEmail', 'address', 'permanentAddress',
        'spouseDepartment', 'emergencyContactName', 'designationId', 'employeeTypeId', 'projectId',
        'orgWingId', 'directorId', 'deputyDirectorId', 'assistantDirectorId', 'orgRegionalOfficeId',
        'orgSubOfficeId', 'previousDepartmentName', 'previousDesignationWithBps', 'officeScope',
        'placeOfBirth', 'bankBranchName', 'accountTitle', 'chronicDisease',
        'posting.designationId', 'posting.remarks', 'posting.orgWingId', 'posting.officeScope',
        'service.sanctionedDesignation', 'service.workingAsDesignation',
    ];
@endphp

<div class="col-span-12">
    <div class="box overflow-visible">
        <x-hrms.list-box-header
            :title="__('Employee report')"
            layout="stacked-toolbar"
            class="overflow-visible hrms-employee-report-toolbar"
        >
            <div class="hrms-employee-report-toolbar__controls w-full min-w-0">
                <div class="hrms-employee-report-toolbar__meta">
                    <span class="text-xs text-slate-500">
                        {{ __(':count matching', ['count' => number_format($records->total())]) }}
                    </span>
                </div>

                <div class="hrms-employee-report-toolbar__tools min-w-0">
                    <div class="hrms-employee-report-toolbar__search min-w-0">
                        <x-hrms.list-filter-search
                            class="!w-full !max-w-none"
                            :placeholder="__('Search employee name, code, email...')"
                            wireModel="searchInput"
                            :compact="true"
                            :live="true"
                        />
                    </div>

                    {{-- Same export control group as Attendance — always one row --}}
                    <div class="hrms-ss-report-filters__exports hrms-employee-report-toolbar__exports flex flex-nowrap justify-end items-center gap-2 shrink-0">
                        <button
                            type="button"
                            wire:click="exportPdf"
                            wire:loading.delay.none.attr="disabled"
                            wire:target="exportPdf"
                            class="ti-btn ti-btn-sm ti-btn-danger btn-wave shrink-0"
                            @if($this->isExporting) disabled @endif
                        >
                            <i class="fe fe-file-text me-1" wire:loading.delay.none.remove wire:target="exportPdf"></i>
                            <i class="ti ti-loader-2 animate-spin me-1" wire:loading.delay.none wire:target="exportPdf"></i>
                            <span wire:loading.delay.none.remove wire:target="exportPdf">{{ __('PDF') }}</span>
                            <span wire:loading.delay.none wire:target="exportPdf">{{ __('Generating...') }}</span>
                        </button>
                        <button
                            type="button"
                            wire:click="exportCsv"
                            wire:loading.delay.none.attr="disabled"
                            wire:target="exportCsv"
                            class="ti-btn ti-btn-sm ti-btn-success btn-wave shrink-0"
                            @if($this->isExporting) disabled @endif
                        >
                            <i class="fe fe-file-text me-1" wire:loading.delay.none.remove wire:target="exportCsv"></i>
                            <i class="ti ti-loader-2 animate-spin me-1" wire:loading.delay.none wire:target="exportCsv"></i>
                            <span wire:loading.delay.none.remove wire:target="exportCsv">{{ __('Excel') }}</span>
                            <span wire:loading.delay.none wire:target="exportCsv">{{ __('Generating...') }}</span>
                        </button>
                        <button
                            type="button"
                            wire:click="printReport"
                            wire:loading.delay.none.attr="disabled"
                            wire:target="printReport"
                            class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave shrink-0"
                            @if($this->isExporting) disabled @endif
                        >
                            <i class="ri-printer-line me-1" wire:loading.delay.none.remove wire:target="printReport"></i>
                            <i class="ti ti-loader-2 animate-spin me-1" wire:loading.delay.none wire:target="printReport"></i>
                            <span wire:loading.delay.none.remove wire:target="printReport">{{ __('Print') }}</span>
                            <span wire:loading.delay.none wire:target="printReport">{{ __('Opening…') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </x-hrms.list-box-header>

        <div class="box-body overflow-visible">
            <div class="table-bordered overflow-auto relative min-h-[120px]">
                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                        <tr>
                            @foreach($visibleColumns as $column)
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">
                                    {{ $column['label'] }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody
                        wire:key="hrms-employee-analytics-table-body"
                        wire:loading.class="opacity-50"
                        wire:target="{{ $loadingTargets }}"
                    >
                        @forelse($records as $employee)
                            @php
                                $rowNumber = (int) ($records->firstItem() ?? 1) + $loop->iteration - 1;
                            @endphp
                            <tr
                                wire:key="emp-analytics-{{ $employee->id }}"
                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                            >
                                @foreach($visibleColumns as $column)
                                    @php
                                        $key = $column['key'];
                                        $value = HrmsEmployeeReportFilterCatalog::exportCellValue(
                                            $employee,
                                            $key,
                                            $rowNumber,
                                        );
                                    @endphp
                                    <td @class([
                                        'text-start align-middle',
                                        'hrms-report-cell-wrap--wide' => in_array($key, $wrapWideKeys, true),
                                        'hrms-report-cell-wrap' => in_array($key, $wrapKeys, true) && ! in_array($key, $wrapWideKeys, true),
                                    ])>
                                        @if($key === 'status')
                                            @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $employee->status])
                                        @elseif($key === 'fullName')
                                            <span class="font-medium">{{ $value !== '' ? $value : '—' }}</span>
                                        @else
                                            <span class="block" @if($value !== '') title="{{ $value }}" @endif>{{ $value !== '' ? $value : '—' }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $colspan }}" class="text-center py-4">
                                    <p class="text-muted mb-0">{{ __('No employees match the selected filters.') }}</p>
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

            <x-table-pagination
                :paginator="$records"
                recordsPerPageModel="tableRecordsPerPage"
            />
        </div>
    </div>
</div>
