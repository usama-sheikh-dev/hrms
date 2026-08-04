@php
    use App\Support\HrmsEmployeeReportFilterCatalog;

    $records = $this->getEmployeeListRecords();
    $catalogByKey = collect(HrmsEmployeeReportFilterCatalog::exportColumnCatalog())->keyBy('key');
    $visibleColumns = collect($this->selectedExportColumns)
        ->map(fn (string $key) => $catalogByKey->get($key))
        ->filter(fn ($col) => is_array($col))
        ->values();
    $colspan = $visibleColumns->count() + 1; // + Actions
@endphp

<div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-visible col-span-12">
    <div class="box-header border-b border-slate-100 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h5 class="box-title mb-0 font-semibold">{{ __('Employee report') }}</h5>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                {{ __(':count matching employees', ['count' => number_format($records->total())]) }}
            </p>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2 ms-auto">
            <x-hrms.list-filter-search
                :placeholder="__('Search employee name, code, email...')"
                wireModel="searchInput"
                :compact="true"
                :live="true"
            />
            <button
                wire:click="exportCsv"
                wire:loading.attr="disabled"
                type="button"
                class="ti-btn ti-btn-sm ti-btn-success btn-wave hrms-list-filter-action-btn shrink-0"
            >
                <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="exportCsv"></i>
                <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="exportCsv"></i>
                <span wire:loading.remove wire:target="exportCsv">{{ __('Download Excel Report') }}</span>
                <span wire:loading wire:target="exportCsv">{{ __('Exporting…') }}</span>
            </button>
        </div>
    </div>
    <div class="box-body p-0">
        <div class="data-table-wrapper relative min-h-[120px] overflow-x-auto">
            <table class="ti-custom-table ti-striped-table data-table-component mb-0 w-full">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        @foreach($visibleColumns as $column)
                            <th class="px-4 py-3 text-start whitespace-nowrap">{{ $column['label'] }}</th>
                        @endforeach
                        <th class="px-4 py-3 text-start whitespace-nowrap">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody wire:loading.class="opacity-50" wire:target="searchInput,applyFilters,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,gotoPage,nextPage,previousPage,openEmployeeDetail,closeEmployeeDetail,selectedExportColumns">
                    @forelse($records as $employee)
                        <tr wire:key="emp-analytics-{{ $employee->id }}" class="border-t border-slate-100">
                            @foreach($visibleColumns as $column)
                                @php
                                    $key = $column['key'];
                                    $value = HrmsEmployeeReportFilterCatalog::exportCellValue($employee, $key);
                                @endphp
                                <td class="px-4 py-3 {{ in_array($key, ['fullName', 'address', 'permanentAddress'], true) ? 'max-w-[16rem]' : '' }}">
                                    @if($key === 'status')
                                        @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $employee->status])
                                    @elseif($key === 'fullName')
                                        <span class="font-medium text-slate-800 whitespace-nowrap">{{ $value !== '' ? $value : '—' }}</span>
                                    @else
                                        <span class="block truncate whitespace-nowrap" title="{{ $value }}">{{ $value !== '' ? $value : '—' }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-3">
                                <x-hrms.table-row-actions
                                    :dropdown-id="'emp-analytics-actions-'.$employee->id"
                                    wire-key="emp-analytics-actions-{{ $employee->id }}"
                                >
                                    <li>
                                        <button
                                            type="button"
                                            class="ti-dropdown-item w-full text-start"
                                            wire:click="openEmployeeDetail({{ $employee->id }})"
                                        >
                                            <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                        </button>
                                    </li>
                                </x-hrms.table-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ max($colspan, 1) }}" class="px-4 py-10 text-center text-slate-500">
                                {{ __('No employees match the selected filters.') }}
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
    </div>

    @include('filament.pages.hrms-reports.partials.employee-analytics-detail-modal')
</div>
