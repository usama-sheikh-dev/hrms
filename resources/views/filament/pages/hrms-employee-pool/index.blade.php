@php
    use App\Filament\Resources\Dashboard\Pages\Dashboard;
    use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
    use App\Support\HrmsEmployeePoolCriteria;
    use App\Support\HrmsEmployeeTypeCatalog;
    use App\Support\HrmsNavttcRoleLevels;

    $paginator = $this->getTableRecords();
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->designationFilter)
        || filled($this->employmentTypeFilter)
        || filled($this->sortColumn)
        || ($this->statusFilter ?? 'all') !== 'all';

    $statusOptions = [
        ['id' => 'all', 'name' => __('All Status')],
        ['id' => 'active', 'name' => __('Active')],
        ['id' => 'inactive', 'name' => __('Inactive')],
    ];
    $designationOptions = $this->designationFilterOptions();
    $employmentTypeOptions = $this->employmentTypeFilterOptions();
    $boxTitle = $boxTitle ?? __('Employee Pool');
    $breadcrumbLabel = $breadcrumbLabel ?? __('Employee Pool');
    $filterWireTarget = 'listSearch,employmentTypeFilter,designationFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage';
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item">
                                <a href="{{ Dashboard::getUrl() }}">{{ __('Dashboard') }}</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header !flex-nowrap flex items-start justify-between gap-3">
                            <h5 class="box-title mb-0 shrink-0 whitespace-nowrap leading-[40px]">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-2 sm:gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                <div class="w-[200px] min-w-[180px] max-w-[220px] relative">
                                    <x-reusable-dropdown
                                        :options="$employmentTypeOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="employmentTypeFilter"
                                        placeholder="Employment Types"
                                        searchPlaceholder="Search employment types..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="w-[200px] min-w-[180px] max-w-[220px] relative">
                                    <x-reusable-dropdown
                                        :options="$designationOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="designationFilter"
                                        placeholder="All Designations"
                                        searchPlaceholder="Search designations..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="w-[160px] min-w-[140px] max-w-[180px] relative">
                                    <x-reusable-dropdown
                                        :options="$statusOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="statusFilter"
                                        placeholder="All Status"
                                        searchPlaceholder="Search status..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-[200px] min-w-[180px] max-w-[240px] shrink">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search name, file no, email..."
                                        title="{{ __('Search by name, file number, email, phone, CNIC, designation, or employment type') }}"
                                        style="padding: 0.6rem 0.75rem !important; height: 40px; box-sizing: border-box;"
                                    >
                                </div>
                                <x-hrms.list-filter-reset :show="$hasActiveFilters" />
                            </div>
                        </div>

                        <div class="box-body overflow-visible" id="hrms-employee-pool-list-box-body">
                            <div
                                class="table-bordered overflow-auto relative min-h-[120px]"
                                x-data="{
                                    resetLoader: false,
                                    init() {
                                        Livewire.hook('commit', ({ component, succeed, fail }) => {
                                            if (component.id !== $wire.__instance.id) {
                                                return;
                                            }
                                            const done = () => { this.resetLoader = false; };
                                            succeed(done);
                                            fail(done);
                                        });
                                    },
                                }"
                                x-on:hrms-list-filter-reset-start.window="resetLoader = true"
                                x-on:filters-reset.window="if ($event.detail?.immediate) { resetLoader = true }"
                            >
                                <div
                                    x-show="resetLoader"
                                    x-cloak
                                    class="absolute inset-0 z-10 flex items-center justify-center bg-white/70 dark:bg-bodybg/70"
                                >
                                    <i class="ri-loader-4-line animate-spin text-2xl text-primary"></i>
                                </div>

                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-employees-table">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start !whitespace-nowrap cursor-pointer select-none" wire:click="sortTableColumn('fullName')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Name') }}</span>
                                                    @if ($this->getSortDirection('fullName') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('fullName') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start !whitespace-nowrap cursor-pointer select-none" wire:click="sortTableColumn('empNumber')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('File Number') }}</span>
                                                    @if ($this->getSortDirection('empNumber') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('empNumber') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start !whitespace-nowrap cursor-pointer select-none" wire:click="sortTableColumn('bioEmpId')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Employ ID (Bio)') }}</span>
                                                    @if ($this->getSortDirection('bioEmpId') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('bioEmpId') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start !whitespace-nowrap cursor-pointer select-none" wire:click="sortTableColumn('email')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Email') }}</span>
                                                    @if ($this->getSortDirection('email') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('email') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start !whitespace-nowrap cursor-pointer select-none" wire:click="sortTableColumn('designation')">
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
                                            <th class="text-start !whitespace-nowrap cursor-pointer select-none" wire:click="sortTableColumn('employeeType')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Employment Type') }}</span>
                                                    @if ($this->getSortDirection('employeeType') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('employeeType') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start !whitespace-nowrap cursor-pointer select-none" wire:click="sortTableColumn('poolReason')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Pool reason') }}</span>
                                                    @if ($this->getSortDirection('poolReason') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('poolReason') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start !whitespace-nowrap cursor-pointer select-none" wire:click="sortTableColumn('status')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Status') }}</span>
                                                    @if ($this->getSortDirection('status') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('status') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start !whitespace-nowrap">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-employee-pool-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($paginator as $employee)
                                            @php
                                                $viewUrl = HrmsEmployeeResource::canView($employee)
                                                    ? HrmsEmployeeResource::getUrl('view', ['record' => $employee])
                                                    : null;
                                                $postingUrl = $this->postingUrlForEmployee($employee);
                                                $openUrl = $postingUrl ?: $viewUrl;
                                                $reasonLabel = HrmsEmployeePoolCriteria::reasonLabel($employee);
                                                $reasonBadge = HrmsEmployeePoolCriteria::reasonBadgeClass($employee);
                                            @endphp
                                            <tr
                                                wire:key="employee-pool-row-{{ $employee->id }}"
                                                @class([
                                                    'hover:bg-gray-50 dark:hover:bg-gray-800/50',
                                                    'cursor-pointer' => filled($openUrl),
                                                ])
                                                @if (filled($openUrl))
                                                    role="link"
                                                    tabindex="0"
                                                    onclick="window.location.href = @js($openUrl)"
                                                    onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href = @js($openUrl); }"
                                                @endif
                                            >
                                                <td class="text-start">
                                                    <div>{{ $employee->full_name }}</div>
                                                </td>
                                                <td class="text-start font-mono text-sm">
                                                    {{ filled($employee->empNumber) ? $employee->empNumber : '—' }}
                                                </td>
                                                <td class="text-start font-mono text-sm">
                                                    {{ filled($employee->bioEmpId) ? $employee->bioEmpId : '—' }}
                                                </td>
                                                <td class="text-start !whitespace-normal break-words">
                                                    {{ $employee->email ?: '—' }}
                                                </td>
                                                <td class="text-start !whitespace-normal break-words">
                                                    {{ $employee->designation ? HrmsNavttcRoleLevels::designationDisplayName($employee->designation, $employee) : '—' }}
                                                </td>
                                                <td class="text-start">
                                                    @if (filled($employee->employeeType?->name))
                                                        <span class="badge {{ HrmsEmployeeTypeCatalog::badgeClassForCode($employee->employeeType?->code) }}">
                                                            {{ $employee->employeeType->name }}
                                                        </span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="text-start">
                                                    <span class="badge {{ $reasonBadge }}">{{ $reasonLabel }}</span>
                                                </td>
                                                <td class="text-start">
                                                    @if ($employee->isCurrentlyActive())
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td @if (filled($openUrl)) onclick="event.stopPropagation()" @endif>
                                                    <x-hrms.table-row-actions
                                                        :dropdown-id="'dropdownEmpPool'.$employee->id"
                                                        wire-key="employee-pool-dd-{{ $employee->id }}"
                                                        :label="__('Actions')"
                                                    >
                                                        @if ($viewUrl)
                                                            <li>
                                                                <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                    <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if ($postingUrl)
                                                            <li>
                                                                <a href="{{ $postingUrl }}" class="ti-dropdown-item">
                                                                    <i class="ri-map-pin-user-line me-2"></i>{{ __('Posting') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center py-10 text-defaulttextcolor/70">
                                                    <div class="flex flex-col items-center gap-2">
                                                        <i class="ri-team-line text-3xl opacity-40"></i>
                                                        <div class="font-medium text-defaulttextcolor">{{ __('No employees in the pool') }}</div>
                                                        <div class="text-sm">{{ __('Everyone currently has an active posting.') }}</div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <x-table-pagination
                                :paginator="$paginator"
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
