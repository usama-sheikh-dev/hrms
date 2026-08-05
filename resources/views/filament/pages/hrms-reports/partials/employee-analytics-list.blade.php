@php
    use App\Support\HrmsEmployeeReportFilterCatalog;

    $records = $this->getEmployeeListRecords();
    $catalogByKey = collect(HrmsEmployeeReportFilterCatalog::exportColumnCatalog())->keyBy('key');
    $visibleColumns = collect($this->selectedExportColumns)
        ->map(fn (string $key) => $catalogByKey->get($key))
        ->filter(fn ($col) => is_array($col))
        ->values();
    $colspan = max($visibleColumns->count() + 1, 1); // + Actions
    $loadingTargets = 'searchInput,applyFilters,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,gotoPage,nextPage,previousPage,openEmployeeDetail,closeEmployeeDetail,selectedExportColumns';
@endphp

<div class="col-span-12">
    <div class="box overflow-visible">
        <x-hrms.list-box-header
            :title="__('Employee report')"
            layout="toolbar"
            class="overflow-visible"
        >
            <div class="flex items-center justify-end gap-2 flex-wrap ms-auto">
                <span class="text-xs text-slate-500 me-1 hidden sm:inline">
                    {{ __(':count matching', ['count' => number_format($records->total())]) }}
                </span>
                <x-hrms.list-filter-search
                    :placeholder="__('Search employee name, code, email...')"
                    wireModel="searchInput"
                    :compact="true"
                    :live="true"
                />
                <x-hrms.export-excel-button />
            </div>
        </x-hrms.list-box-header>

        <div class="box-body overflow-visible">
            <div class="table-bordered overflow-auto relative min-h-[120px]">
                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                        <tr>
                            @foreach($visibleColumns as $column)
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 whitespace-nowrap">
                                    {{ $column['label'] }}
                                </th>
                            @endforeach
                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody
                        wire:key="hrms-employee-analytics-table-body"
                        wire:loading.class="opacity-50"
                        wire:target="{{ $loadingTargets }}"
                    >
                        @forelse($records as $employee)
                            <tr
                                wire:key="emp-analytics-{{ $employee->id }}"
                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                            >
                                @foreach($visibleColumns as $column)
                                    @php
                                        $key = $column['key'];
                                        $value = HrmsEmployeeReportFilterCatalog::exportCellValue($employee, $key);
                                    @endphp
                                    <td @class([
                                        'text-start align-middle',
                                        'max-w-[16rem]' => in_array($key, ['fullName', 'address', 'permanentAddress'], true),
                                    ])>
                                        @if($key === 'status')
                                            @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $employee->status])
                                        @elseif($key === 'fullName')
                                            <span class="font-medium whitespace-nowrap">{{ $value !== '' ? $value : '—' }}</span>
                                        @else
                                            <span class="block truncate whitespace-nowrap" title="{{ $value }}">{{ $value !== '' ? $value : '—' }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="align-middle" onclick="event.stopPropagation()">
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

    @include('filament.pages.hrms-reports.partials.employee-analytics-detail-modal')
</div>
