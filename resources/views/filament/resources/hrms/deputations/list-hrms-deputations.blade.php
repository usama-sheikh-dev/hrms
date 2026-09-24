@php
    use App\Filament\Resources\HrmsDeputations\Pages\ListHrmsDeputations;
    use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
    use App\Support\HrmsEmployeeEmploymentEnd;

    $deputationsPaginator = $this->getTableRecords();
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->designationFilter)
        || filled($this->sortColumn);
    $loadingTargets = 'listSearch,designationFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage';
    $designationOptions = $designationOptions ?? $this->designationFilterOptions();
@endphp

<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$designationOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="designationFilter"
                                        placeholder="{{ __('All Designations') }}"
                                        searchPlaceholder="{{ __('Search designations...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-[300px]">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="{{ __('Search name, designation, department...') }}"
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="{{ __('Reset all filters') }}"
                                    >
                                        <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="box-body" id="hrms-deputations-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('name')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Name') }}</span>
                                                    @if ($this->getSortDirection('name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('designation')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Designation') }}</span>
                                                    @if ($this->getSortDirection('designation') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('designation') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 whitespace-nowrap" wire:click="sortTableColumn('dateOfDeputation')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Date of deputation') }}</span>
                                                    @if ($this->getSortDirection('dateOfDeputation') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('dateOfDeputation') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 whitespace-nowrap" wire:click="sortTableColumn('dateOfExpiry')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Date of expiry') }}</span>
                                                    @if ($this->getSortDirection('dateOfExpiry') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('dateOfExpiry') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 whitespace-nowrap" wire:click="sortTableColumn('dateOfExtension')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Date of extension') }}</span>
                                                    @if ($this->getSortDirection('dateOfExtension') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('dateOfExtension') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Employment ends in') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('borrowingDepartment')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Borrowing department') }}</span>
                                                    @if ($this->getSortDirection('borrowingDepartment') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('borrowingDepartment') === 'desc')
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
                                        wire:key="hrms-deputations-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $loadingTargets }}"
                                    >
                                        @forelse ($deputationsPaginator as $row)
                                            @php
                                                $empName = $row->employee?->full_name ?? '';
                                                $expiryDate = $row->dateOfExpiryOfDeputation ?: $row->dateOfCompletionOfDeputation;
                                                $borrowing = filled($row->borrowingDepartment)
                                                    ? $row->borrowingDepartment
                                                    : ($row->parentOffice ?? '');
                                                $employee = $row->employee;
                                                $employmentEnd = HrmsEmployeeEmploymentEnd::summarizeUntil($expiryDate, 'months');
                                                $viewUrl = $employee
                                                    ? HrmsEmployeeResource::getUrl('view', ['record' => $employee])
                                                    : null;
                                            @endphp
                                            <tr
                                                wire:key="hrms-deputation-row-{{ $row->id }}"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                                            >
                                                <td class="font-medium align-middle">
                                                    <div>{{ $empName !== '' ? $empName : '—' }}</div>
                                                    @if (filled($row->employee?->employeeCode))
                                                        <div class="font-mono text-xs text-slate-500 mt-0.5">{{ $row->employee->employeeCode }}</div>
                                                    @endif
                                                </td>
                                                <td class="align-middle">{{ $row->employee?->designation?->name ?? '—' }}</td>
                                                <td class="align-middle whitespace-nowrap">{{ ListHrmsDeputations::formatListDate($row->dateOfJoiningInNavttc) }}</td>
                                                <td class="align-middle whitespace-nowrap">{{ ListHrmsDeputations::formatListDate($expiryDate) }}</td>
                                                <td class="align-middle whitespace-nowrap">{{ ListHrmsDeputations::formatListDate($row->extendedWithEffectFrom) }}</td>
                                                <td class="align-middle">
                                                    @if (filled($employmentEnd['badgeClasses']))
                                                        <span class="{{ $employmentEnd['badgeClasses'] }}">{{ $employmentEnd['label'] }}</span>
                                                    @else
                                                        {{ $employmentEnd['label'] }}
                                                    @endif
                                                </td>
                                                <td class="align-middle">{{ filled($borrowing) ? $borrowing : '—' }}</td>
                                                <td class="align-middle">
                                                    @if ($viewUrl)
                                                        <x-hrms.table-row-actions
                                                            :dropdown-id="'dropdownDepOut'.$row->id"
                                                            wire-key="deputation-out-dd-{{ $row->id }}"
                                                        >
                                                            <li>
                                                                <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                    <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                                </a>
                                                            </li>
                                                        </x-hrms.table-row-actions>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                                                    {{ __('No deputed employees found.') }}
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
                                class="hrms-ref-table-pagination px-4 py-3 border-t border-slate-100"
                                :paginator="$deputationsPaginator"
                                recordsPerPageModel="tableRecordsPerPage"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
