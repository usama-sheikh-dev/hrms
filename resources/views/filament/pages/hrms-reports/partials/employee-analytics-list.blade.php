{{-- Employee analytics table — same design as attendance list / reports --}}
@php
    $records = $this->getEmployeeListRecords();
    $loadingTargets = 'tableSearch,postNameFilter,bpsBandFilter,appointmentModeFilter,centreFilter,genderFilter,qualificationFilter,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,gotoPage,nextPage,previousPage,openEmployeeDetail,closeEmployeeDetail';
@endphp

<div class="table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
            <tr>
                <th
                    class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700"
                    wire:click="sortTableColumn('employee')"
                >
                    <div class="flex items-center gap-2">
                        <span>{{ __('Employee') }}</span>
                        @if($this->getSortDirection('employee') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('employee') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th
                    class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700"
                    wire:click="sortTableColumn('designation')"
                >
                    <div class="flex items-center gap-2">
                        <span>{{ __('Designation') }}</span>
                        @if($this->getSortDirection('designation') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('designation') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
                <th
                    class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700"
                    wire:click="sortTableColumn('status')"
                >
                    <div class="flex items-center gap-2">
                        <span>{{ __('Status') }}</span>
                        @if($this->getSortDirection('status') === 'asc')
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        @elseif($this->getSortDirection('status') === 'desc')
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        @else
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        @endif
                    </div>
                </th>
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
                    class="hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer"
                    wire:click="openEmployeeDetail({{ $employee->id }})"
                    style="cursor: pointer;"
                >
                    <td class="text-start">
                        <div>{{ $employee->full_name }}</div>
                        @if(filled($employee->employeeCode))
                            <div class="text-xs text-defaulttextcolor/70 dark:text-defaulttextcolor/60 mt-0.5">
                                {{ $employee->employeeCode }}
                            </div>
                        @endif
                    </td>
                    <td>{{ $employee->designation?->name ?? '—' }}</td>
                    <td>
                        @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $employee->status])
                    </td>
                    <td wire:click.stop>
                        <div
                            class="hs-dropdown ti-dropdown"
                            wire:key="emp-analytics-dd-{{ $employee->id }}"
                            data-hs-dropdown-strategy="fixed"
                        >
                            <button
                                type="button"
                                class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                id="dropdownEmpAnalytics{{ $employee->id }}"
                                aria-expanded="false"
                            >
                                {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                            </button>
                            <ul
                                class="hs-dropdown-menu ti-dropdown-menu hidden"
                                aria-labelledby="dropdownEmpAnalytics{{ $employee->id }}"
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
                            </ul>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center py-4">
                        <p class="text-muted mb-0">{{ __('No employee matches the selected filters.') }}</p>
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

@include('filament.pages.hrms-reports.partials.employee-analytics-detail-modal')
