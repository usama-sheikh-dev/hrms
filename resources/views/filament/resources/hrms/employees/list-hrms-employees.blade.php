{{-- Employee list — same header/box pattern as registration_sys institutes + user-management --}}
@php
    use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
    use App\Support\HrmsEmployeeEmploymentEnd;
    use App\Support\HrmsEmployeeTypeCatalog;
    use App\Support\HrmsNavttcRoleLevels;

    $employeesPaginator = $this->getTableRecords();
    $showProjectColumn = (bool) ($showProjectColumn ?? $this->usesProjectEmploymentType());
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->designationFilter)
        || filled($this->projectFilter)
        || filled($this->employmentTypeFilter)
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
    $employmentTypeOptions = $this->employmentTypeFilterOptions();
    $projectFilterOptions = $showProjectColumn ? $this->projectFilterOptions() : [];
    $filterWireTarget = 'listSearch,employmentTypeFilter,designationFilter,projectFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,toggleEmployeeStatus,confirmMarkInactive,disableEmployee';
@endphp

{{-- Same DOM as registration_sys institutes / user-management (no fi-hrms-shell layout wrapper) --}}
{{-- Download Profile / Inactive: open modal shell + loader immediately, then swap when Livewire is ready. --}}
{{-- More: navigates to full-page card hub (/employee/{id}/more). --}}
<div
    x-data="{
        pendingDownloadProfileOpen: false,
        showProfileDownloadModal: @entangle('showProfileDownloadModal').live,
        pendingInactiveModalOpen: false,
        showInactiveModal: @entangle('showInactiveModal').live,
    }"
    x-effect="
        if (showProfileDownloadModal) { pendingDownloadProfileOpen = false }
        if (showInactiveModal) { pendingInactiveModalOpen = false }
    "
    @hrms-download-profile-open-failed.window="pendingDownloadProfileOpen = false"
    @hrms-download-profile-modal-closing.window="pendingDownloadProfileOpen = false"
    @hrms-inactive-modal-open-failed.window="pendingInactiveModalOpen = false"
    @hrms-inactive-modal-closing.window="pendingInactiveModalOpen = false"
>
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
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary btn-wave">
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
                                @if ($showProjectColumn)
                                    <div class="w-[220px] min-w-[200px] max-w-[260px] relative" wire:key="emp-filter-project-{{ $this->employmentTypeFilter }}">
                                        <x-reusable-dropdown
                                            :options="$projectFilterOptions"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="projectFilter"
                                            :initialValue="$this->projectFilter"
                                            placeholder="All projects"
                                            searchPlaceholder="Search project..."
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                @endif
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

                        <div class="box-body overflow-visible" id="hrms-employees-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-employees-table">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('fullName')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 hrms-employees-cell-wrap hrms-employees-col-email" wire:click="sortTableColumn('email')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 hrms-employees-cell-wrap hrms-employees-col-designation" wire:click="sortTableColumn('designation')">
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
                                            @if ($showProjectColumn)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('project')">
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ __('Project') }}</span>
                                                        @if ($this->getSortDirection('project') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('project') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                            @endif
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('employeeType')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Employment Ends In') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-employees-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($employeesPaginator as $employee)
                                            @php
                                                $viewUrl = HrmsEmployeeResource::canView($employee)
                                                    ? HrmsEmployeeResource::getUrl('view', ['record' => $employee])
                                                    : null;
                                                $editUrl = HrmsEmployeeResource::canEdit($employee)
                                                    ? HrmsEmployeeResource::getUrl('edit', ['record' => $employee])
                                                    : null;
                                                $employmentEnd = HrmsEmployeeEmploymentEnd::summarize($employee);
                                            @endphp
                                            <tr
                                                wire:key="employee-row-{{ $employee->id }}"
                                                @class([
                                                    'hover:bg-gray-50 dark:hover:bg-gray-800/50',
                                                    'cursor-pointer' => filled($viewUrl),
                                                ])
                                                @if (filled($viewUrl))
                                                    role="link"
                                                    tabindex="0"
                                                    onclick="window.location.href = @js($viewUrl)"
                                                    onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href = @js($viewUrl); }"
                                                @endif
                                            >
                                                <td class="text-start">
                                                    <div>{{ $employee->full_name }}</div>
                                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                                        {{ __('Emp ID') }}: {{ filled($employee->bioEmpId) ? $employee->bioEmpId : '—' }}
                                                    </div>
                                                </td>
                                                <td class="text-start font-mono text-sm">{{ filled($employee->empNumber) ? $employee->empNumber : '—' }}</td>
                                                <td class="hrms-employees-cell-wrap hrms-employees-col-email !whitespace-normal break-words">{{ $employee->email ?: '—' }}</td>
                                                <td class="hrms-employees-cell-wrap hrms-employees-col-designation !whitespace-normal break-words">{{ $employee->designation ? HrmsNavttcRoleLevels::designationDisplayName($employee->designation, $employee) : '—' }}</td>
                                                @if ($showProjectColumn)
                                                    <td class="text-start">{{ $employee->resolvedProject()?->name ?: '—' }}</td>
                                                @endif
                                                <td>
                                                    @if (filled($employee->employeeType?->name))
                                                        <span class="badge {{ HrmsEmployeeTypeCatalog::badgeClassForCode($employee->employeeType?->code) }}">
                                                            {{ $employee->employeeType->name }}
                                                        </span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($employee->isCurrentlyActive())
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if (filled($employmentEnd['badgeClasses']))
                                                        <span class="{{ $employmentEnd['badgeClasses'] }}">{{ $employmentEnd['label'] }}</span>
                                                    @else
                                                        {{ $employmentEnd['label'] }}
                                                    @endif
                                                </td>
                                                <td @if (filled($viewUrl)) onclick="event.stopPropagation()" @endif>
                                                    <x-hrms.table-row-actions
                                                        :dropdown-id="'dropdownEmp'.$employee->id"
                                                        wire-key="employee-dd-{{ $employee->id }}-{{ $employee->isCurrentlyActive() ? '1' : '0' }}"
                                                        :label="__('Actions')"
                                                    >
                                                        @if ($viewUrl)
                                                            <li>
                                                                <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                    <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if ($editUrl)
                                                            <li>
                                                                <a href="{{ $editUrl }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
                                                                </a>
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
                                                                        x-on:click="pendingInactiveModalOpen = true"
                                                                        wire:click.stop="openInactiveModal({{ $employee->id }})"
                                                                        wire:loading.attr="disabled"
                                                                        wire:target="openInactiveModal({{ $employee->id }})"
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
                                                        @if (HrmsEmployeeResource::canEdit($employee))
                                                            <li><hr class="dropdown-divider my-1"></li>
                                                            <li>
                                                                <a
                                                                    href="{{ HrmsEmployeeResource::getUrl('more', ['record' => $employee]) }}"
                                                                    class="ti-dropdown-item"
                                                                >
                                                                    <i class="ri-more-2-line me-2"></i>{{ __('More Actions') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if (HrmsEmployeeResource::canView($employee) && \App\Support\Hrms::canDownloadGeneratedExports())
                                                            <li>
                                                                <button
                                                                    type="button"
                                                                    class="ti-dropdown-item text-start w-full"
                                                                    x-on:click="pendingDownloadProfileOpen = true"
                                                                    wire:click.stop="openProfileDownloadModal({{ $employee->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="openProfileDownloadModal({{ $employee->id }})"
                                                                >
                                                                    <i class="ri-file-user-line me-2"></i>{{ __('Download Profile') }}
                                                                </button>
                                                            </li>
                                                        @endif
                                                        @if (
                                                            \App\Support\HrmsEmployeeModuleCatalog::isAvailable('hospital_registration', $employee)
                                                            && (HrmsEmployeeResource::canView($employee) || HrmsEmployeeResource::canEdit($employee))
                                                        )
                                                            <li>
                                                                {{-- Full page load (not Livewire SPA) so the hospital form opens as its own page. --}}
                                                                <a
                                                                    href="{{ HrmsEmployeeResource::getUrl('module', ['record' => $employee, 'module' => 'hospital_registration']) }}"
                                                                    class="ti-dropdown-item text-start w-full"
                                                                >
                                                                    <i class="ri-hospital-line me-2"></i>{{ __('Hospital Registration') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $showProjectColumn ? 9 : 8 }}" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No employees found.') }}</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="{{ $filterWireTarget }}"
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

    {{-- Pending Download Profile shell — loader, then Livewire modal. --}}
    <div
        x-show="pendingDownloadProfileOpen && !showProfileDownloadModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[200] overflow-y-auto overscroll-contain bg-black/60"
        data-employee-action-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="hrms-download-profile-pending-title"
    >
        <div class="flex min-h-full items-start justify-center p-3 sm:items-center sm:p-4">
            <div
                class="relative z-10 my-3 sm:my-0 w-full max-w-2xl box flex flex-col overflow-hidden !bg-white dark:!bg-bodybg shadow-lg border border-defaultborder dark:border-defaultborder/20 max-h-[min(90dvh,720px)]"
            >
                <div class="box-header border-b border-defaultborder dark:border-defaultborder/10 shrink-0">
                    <h5 class="box-title mb-0" id="hrms-download-profile-pending-title">{{ __('Download Profile') }}</h5>
                </div>
                <div class="box-body flex flex-col items-center justify-center py-16 overflow-y-auto overscroll-contain">
                    <i class="ri-loader-4-line animate-spin text-2xl text-primary"></i>
                    <span class="mt-3 text-sm font-semibold text-defaulttextcolor">{{ __('Loading profile options…') }}</span>
                </div>
                <div class="box-footer flex justify-end gap-2 border-t border-defaultborder dark:border-defaultborder/10 shrink-0 bg-white dark:bg-bodybg">
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                        x-on:click="pendingDownloadProfileOpen = false"
                    >
                        <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Pending Inactive shell — opens immediately; Livewire form replaces it when ready. --}}
    <div
        x-show="pendingInactiveModalOpen && !showInactiveModal"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[200] overflow-y-auto overscroll-contain bg-black/60"
        data-employee-action-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="hrms-inactive-modal-pending-title"
    >
        <div class="flex min-h-full items-start justify-center p-3 sm:items-center sm:p-4">
            <div
                class="relative z-10 my-3 sm:my-0 w-full max-w-lg box flex flex-col overflow-hidden !bg-white dark:!bg-bodybg shadow-lg border border-defaultborder dark:border-defaultborder/20 max-h-[min(90dvh,720px)]"
            >
                <div class="box-header border-b border-defaultborder dark:border-defaultborder/10 shrink-0">
                    <h5 class="box-title mb-0 inline-flex items-center gap-2" id="hrms-inactive-modal-pending-title">
                        <i class="ri-user-unfollow-line text-danger"></i>
                        {{ __('Mark employee inactive') }}
                    </h5>
                </div>
                <div class="box-body flex flex-col items-center justify-center py-16 overflow-y-auto overscroll-contain">
                    <i class="ri-loader-4-line animate-spin text-2xl text-primary"></i>
                    <span class="mt-3 text-sm font-semibold text-defaulttextcolor">{{ __('Loading form…') }}</span>
                </div>
                <div class="box-footer flex justify-end gap-2 border-t border-defaultborder dark:border-defaultborder/10 shrink-0 bg-white dark:bg-bodybg">
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                        x-on:click="pendingInactiveModalOpen = false"
                    >
                        <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.employees.partials.download-profile-modal')
    @include('filament.resources.hrms.employees.partials.inactive-employee-modal')
    <x-hrms.flatpickr-date-init />

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
