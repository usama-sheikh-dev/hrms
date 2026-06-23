@php
    use App\Support\HrmsEmployeeReportFilterCatalog;

    $records = $this->getEmployeeListRecords();
@endphp

<div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden col-span-12">
    <div class="box-header border-b border-slate-100 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <h5 class="box-title mb-0 font-semibold">{{ __('Employee') }}</h5>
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
                <span wire:loading.remove wire:target="exportCsv">{{ __('Excel') }}</span>
                <span wire:loading wire:target="exportCsv">{{ __('Exporting…') }}</span>
            </button>
        </div>
    </div>
    <div class="box-body p-0">
        <div class="data-table-wrapper relative min-h-[120px]">
            <table class="ti-custom-table ti-striped-table data-table-component mb-0 w-full table-fixed">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="w-[38%] px-4 py-3 text-start cursor-pointer" wire:click="sortTableColumn('employee')">
                            <div class="flex items-center gap-2">{{ __('Employee') }}
                                @if($this->getSortDirection('employee') === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection('employee') === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            </div>
                        </th>
                        <th class="w-[32%] px-4 py-3 text-start cursor-pointer" wire:click="sortTableColumn('designation')">
                            <div class="flex items-center gap-2">{{ __('Designation') }}
                                @if($this->getSortDirection('designation') === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection('designation') === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            </div>
                        </th>
                        <th class="w-[18%] px-4 py-3 text-start cursor-pointer" wire:click="sortTableColumn('status')">
                            <div class="flex items-center gap-2">{{ __('Status') }}
                                @if($this->getSortDirection('status') === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection('status') === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            </div>
                        </th>
                        <th class="w-[12%] px-4 py-3 text-start">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody wire:loading.class="opacity-50" wire:target="searchInput,applyFilters,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,gotoPage,nextPage,previousPage,openEmployeeDetail,closeEmployeeDetail">
                    @forelse($records as $employee)
                        <tr wire:key="emp-analytics-{{ $employee->id }}" class="border-t border-slate-100">
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-800">{{ trim($employee->firstName.' '.$employee->lastName) }}</span>
                                <div class="text-xs text-textmuted truncate">{{ $employee->employeeCode }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="block truncate" title="{{ $employee->designation?->name }}">{{ $employee->designation?->name ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $employee->status])
                            </td>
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
                            <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                                {{ __('No employee matches the selected filters.') }}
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
