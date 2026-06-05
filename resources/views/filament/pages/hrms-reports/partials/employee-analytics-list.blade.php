@php
    $records = $this->getEmployeeListRecords();
@endphp

<div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden col-span-12">
    <div class="box-header border-b border-slate-100 px-4 py-3">
        <h5 class="box-title mb-0 font-semibold">{{ __('Employees') }}</h5>
        <p class="text-xs text-textmuted mb-0 mt-1">{{ __('Individual records matching your filters.') }}</p>
    </div>
    <div class="box-body p-0">
        <div class="data-table-wrapper overflow-auto relative min-h-[120px]">
            <table class="ti-custom-table ti-striped-table data-table-component mb-0 w-full">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3 text-start cursor-pointer" wire:click="sortTableColumn('employee')">
                            <div class="flex items-center gap-2">{{ __('Employee') }}
                                @if($this->getSortDirection('employee') === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection('employee') === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            </div>
                        </th>
                        <th class="px-4 py-3 text-start cursor-pointer" wire:click="sortTableColumn('employmentType')">
                            <div class="flex items-center gap-2">{{ __('Employment type') }}
                                @if($this->getSortDirection('employmentType') === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection('employmentType') === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            </div>
                        </th>
                        <th class="px-4 py-3 text-start cursor-pointer" wire:click="sortTableColumn('designation')">
                            <div class="flex items-center gap-2">{{ __('Designation') }}
                                @if($this->getSortDirection('designation') === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection('designation') === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            </div>
                        </th>
                        <th class="px-4 py-3 text-start cursor-pointer" wire:click="sortTableColumn('manager')">
                            <div class="flex items-center gap-2">{{ __('Reporting manager') }}
                                @if($this->getSortDirection('manager') === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection('manager') === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            </div>
                        </th>
                        <th class="px-4 py-3 text-start cursor-pointer" wire:click="sortTableColumn('status')">
                            <div class="flex items-center gap-2">{{ __('Status') }}
                                @if($this->getSortDirection('status') === 'asc')<i class="ri-arrow-up-s-line text-primary"></i>
                                @elseif($this->getSortDirection('status') === 'desc')<i class="ri-arrow-down-s-line text-primary"></i>
                                @else<i class="ri-arrow-up-down-line text-gray-400"></i>@endif
                            </div>
                        </th>
                        <th class="px-4 py-3 text-start">{{ __('Email') }}</th>
                    </tr>
                </thead>
                <tbody wire:loading.class="opacity-50" wire:target="tableSearch,designationFilter,managerFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,gotoPage,nextPage,previousPage">
                    @forelse($records as $employee)
                        <tr wire:key="emp-analytics-{{ $employee->id }}" class="border-t border-slate-100">
                            <td class="px-4 py-3">
                                <a
                                    href="{{ \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('view', ['record' => $employee]) }}"
                                    class="font-medium text-primary hover:underline"
                                >
                                    {{ trim($employee->firstName.' '.$employee->lastName) }}
                                </a>
                                <div class="text-xs text-textmuted">{{ $employee->employeeCode }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $employee->employeeType?->name ?? __('Unassigned') }}</td>
                            <td class="px-4 py-3">{{ $employee->designation?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if($employee->manager)
                                    <span class="text-sm">{{ trim($employee->manager->firstName.' '.$employee->manager->lastName) }}</span>
                                    <div class="text-xs text-textmuted">{{ $employee->manager->employeeCode }}</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $employee->status])
                            </td>
                            <td class="px-4 py-3 text-sm text-slate-600">{{ $employee->email ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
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
</div>
