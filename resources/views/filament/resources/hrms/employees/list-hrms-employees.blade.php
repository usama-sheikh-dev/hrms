{{-- Employee list — same header/box pattern as registration_sys institutes + user-management --}}
@php
    use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
    use App\Support\HrmsEmployeeEmploymentEnd;
    use App\Support\HrmsNavttcRoleLevels;

    $employeesPaginator = $this->getTableRecords();
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->designationFilter)
        || filled($this->sortColumn)
        || filled($this->dateFrom)
        || filled($this->dateTo)
        || ($this->statusFilter ?? 'all') !== 'all';

    $statusOptions = [
        ['id' => 'all', 'name' => 'All Status'],
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];
    $designationOptions = $this->designationFilterOptions();
@endphp

{{-- Same DOM as registration_sys institutes / user-management (no fi-hrms-shell layout wrapper) --}}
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
                @if (filled($createUrl ?? null))
                    <div class="btn-list">
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
                    </div>
                @endif
            </div>

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box overflow-visible">
                        <x-hrms.list-box-header :title="$boxTitle" layout="stacked-toolbar" class="overflow-visible !z-[20] relative">
                            <x-hrms.list-filter-toolbar class="!overflow-visible">
                                <x-slot:fields>
                                    <x-hrms.list-filter-date-range
                                        fromWire="dateFrom"
                                        toWire="dateTo"
                                        fromLabel="{{ __('Joining from') }}"
                                        toLabel="{{ __('Joining to') }}"
                                        fromMaxDate="today"
                                        toMaxDate="today"
                                    />
                                    <div class="w-[11.5rem] min-w-[10.5rem] max-w-[12.5rem] relative shrink-0 overflow-visible z-[30]">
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
                                    <div class="w-[11.5rem] min-w-[10.5rem] max-w-[12.5rem] relative shrink-0 overflow-visible z-[30]">
                                        <x-reusable-dropdown
                                            :options="$designationOptions"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="designationFilter"
                                            placeholder="All designations"
                                            searchPlaceholder="Search designations..."
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                </x-slot:fields>
                                <x-slot:actions>
                                    <div class="relative w-[14rem] min-w-[12rem] max-w-[16rem] shrink-0">
                                        <input
                                            type="search"
                                            wire:model.live.debounce.300ms="listSearch"
                                            class="form-control pr-12 w-full"
                                            placeholder="Search employees..."
                                            style="padding: 0.6rem 0.75rem !important;"
                                        >
                                    </div>
                                    <x-hrms.list-filter-reset :show="$hasActiveFilters" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>

                        <div class="box-body overflow-visible" id="hrms-employees-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('fullName')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Employee') }}</span>
                                                    @if ($this->getSortDirection('fullName') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('fullName') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('empNumber')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('email')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Employment ends in') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-employees-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,designationFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,toggleEmployeeStatus,confirmMarkInactive,disableEmployee,openMoreActionsModal,selectEmployeeMoreAction,backToEmployeeMoreActionsPicker,closeEmployeeActionModal,saveDisciplinaryAction,saveTransferAction,saveDeputationAction,saveTrainingAction,saveEducationAction,saveHouseRequisitionAction,saveMedicalReimbursementAction,saveExtensionAction,saveEmploymentTypeChangeAction,saveDocumentsAction,deleteEmployeeDocument,saveServiceRecordsAction,saveDeathCaseAction,deleteDeathCaseAction"
                                    >
                                        @forelse ($employeesPaginator as $employee)
                                            @php
                                                $viewUrl = HrmsEmployeeResource::getUrl('view', ['record' => $employee]);
                                                $editUrl = HrmsEmployeeResource::canEdit($employee)
                                                    ? HrmsEmployeeResource::getUrl('edit', ['record' => $employee])
                                                    : null;
                                                $employmentEnd = HrmsEmployeeEmploymentEnd::summarize($employee);
                                            @endphp
                                            <tr
                                                wire:key="employee-row-{{ $employee->id }}"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer"
                                                onclick="if (event.target.closest('.hs-dropdown, .ti-dropdown')) return; window.location.href='{{ $viewUrl }}'"
                                            >
                                                <td class="text-start">
                                                    <div>{{ $employee->full_name }}</div>
                                                    <div class="text-xs text-defaulttextcolor/70 dark:text-defaulttextcolor/60 mt-0.5">
                                                        {{ $employee->employeeCode ? __('Code: :code', ['code' => $employee->employeeCode]) : __('Code: —') }}
                                                    </div>
                                                </td>
                                                <td>{{ filled($employee->empNumber) ? $employee->empNumber : '—' }}</td>
                                                <td>{{ $employee->email ?: '—' }}</td>
                                                <td>{{ $employee->designation ? HrmsNavttcRoleLevels::designationDisplayName($employee->designation, $employee) : '—' }}</td>
                                                <td>
                                                    @if ($employee->isCurrentlyActive())
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if (filled($employmentEnd['badgeClasses']))
                                                        <span class="{{ $employmentEnd['badgeClasses'] }}">{{ $employmentEnd['label'] }}</span>
                                                    @else
                                                        {{ $employmentEnd['label'] }}
                                                    @endif
                                                </td>
                                                <td onclick="event.stopPropagation()">
                                                    <x-hrms.table-row-actions
                                                        :dropdown-id="'dropdownEmp'.$employee->id"
                                                        wire-key="employee-dd-{{ $employee->id }}"
                                                    >
                                                        <li>
                                                            <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                            </a>
                                                        </li>
                                                        @if ($editUrl)
                                                            <li>
                                                                <a href="{{ $editUrl }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if (HrmsEmployeeResource::canEdit($employee))
                                                            <li><hr class="dropdown-divider my-1"></li>
                                                            <li>
                                                                <button
                                                                    type="button"
                                                                    class="ti-dropdown-item text-start w-full"
                                                                    wire:click.stop="openMoreActionsModal({{ $employee->id }})"
                                                                >
                                                                    <i class="ri-more-2-line me-2"></i>{{ __('More') }}
                                                                </button>
                                                            </li>
                                                        @endif
                                                        @if (HrmsEmployeeResource::canToggleStatus($employee))
                                                            @php
                                                                $employeeIsActive = $employee->isCurrentlyActive();
                                                                $statusActionLabel = $employeeIsActive ? __('Inactive') : __('Active');
                                                                $statusActionTitle = $employeeIsActive ? __('Inactive') : __('Active');
                                                                $statusActionMessage = $employeeIsActive
                                                                    ? __('The employee will be marked inactive. Their record stays visible in the list.')
                                                                    : __('The employee will be marked active again.');
                                                                $statusActionIcon = $employeeIsActive ? 'ri-user-unfollow-line' : 'ri-user-follow-line';
                                                                $statusActionClass = $employeeIsActive ? 'ti-dropdown-item text-danger text-start w-full' : 'ti-dropdown-item text-success text-start w-full';
                                                                $statusActionVariant = $employeeIsActive ? 'danger' : 'primary';
                                                            @endphp
                                                            <li>
                                                                @if ($employeeIsActive)
                                                                    <button
                                                                        type="button"
                                                                        class="{{ $statusActionClass }}"
                                                                        wire:click.stop="openInactiveModal({{ $employee->id }})"
                                                                    >
                                                                        <i class="{{ $statusActionIcon }} me-2"></i>{{ $statusActionLabel }}
                                                                    </button>
                                                                @else
                                                                    <button
                                                                        type="button"
                                                                        class="{{ $statusActionClass }}"
                                                                        x-data="{ id: 'toggle-status-emp-{{ $employee->id }}', empId: {{ $employee->id }} }"
                                                                        @click.prevent.stop="
                                                                            const rid = id;
                                                                            const eid = empId;
                                                                            const handler = (e) => {
                                                                                if (e?.detail?.id !== rid) return;
                                                                                window.removeEventListener('confirmation-modal:result', handler);
                                                                                if (e?.detail?.accepted) { $wire.toggleEmployeeStatus(eid); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: @js($statusActionTitle),
                                                                                message: @js($statusActionMessage),
                                                                                acceptText: @js($statusActionLabel),
                                                                                cancelText: 'Cancel',
                                                                                variant: @js($statusActionVariant),
                                                                            }}));
                                                                        "
                                                                    >
                                                                        <i class="{{ $statusActionIcon }} me-2"></i>{{ $statusActionLabel }}
                                                                    </button>
                                                                @endif
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No employees found.') }}</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,designationFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,toggleEmployeeStatus,confirmMarkInactive,disableEmployee"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                :paginator="$employeesPaginator"
                                recordsPerPageModel="tableRecordsPerPage"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.employees.partials.employee-action-modals')
    @include('filament.resources.hrms.employees.partials.inactive-employee-modal')
    <x-hrms.flatpickr-date-init />

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
