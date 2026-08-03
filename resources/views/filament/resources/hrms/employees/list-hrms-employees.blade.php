{{-- Employee list: standard shell + custom table + x-table-pagination --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if(filled($createUrl ?? null))
                        <x-reusable-primary-link :href="$createUrl" :text="$createLabel" icon="ri-add-line" />
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible min-w-0 max-w-full">
                        <x-hrms.list-box-header :title="$boxTitle" layout="toolbar" class="overflow-visible">
                            <x-hrms.list-filter-toolbar>
                                <x-slot:fields>
                                    <x-hrms.list-filter-dropdown
                                        :options="[
                                            ['id' => 'all', 'name' => __('All')],
                                            ['id' => 'active', 'name' => __('Active')],
                                            ['id' => 'inactive', 'name' => __('Inactive')],
                                        ]"
                                        wireModel="statusFilter"
                                        placeholder="{{ __('All') }}"
                                        searchPlaceholder="{{ __('Search status...') }}"
                                        :compact="true"
                                    />
                                    <x-hrms.list-filter-dropdown
                                        :options="$this->designationFilterOptions()"
                                        wireModel="designationFilter"
                                        placeholder="{{ __('All designations') }}"
                                        searchPlaceholder="{{ __('Search designations...') }}"
                                        :compact="true"
                                    />
                                </x-slot:fields>
                                <x-slot:actions>
                                    <x-hrms.list-filter-search placeholder="Search name, email, code..." :compact="true" />
                                    <x-hrms.list-filter-reset :show="filled($this->listSearch) || filled($this->designationFilter) || filled($this->sortColumn) || ($this->statusFilter ?? 'all') !== 'all'" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white min-w-0 max-w-full">
                            @php
                                $employeesPaginator = $this->getTableRecords();
                            @endphp
                            <div class="data-table-wrapper hrms-employees-table-wrap table-bordered overflow-x-auto overflow-y-visible relative min-h-[120px] w-full max-w-full min-w-0">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-employees-table w-full">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('fullName')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Employee Name') }}</span>
                                                    @if($this->getSortDirection('fullName') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('fullName') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('email')">
                                                <div class="flex items-center gap-2">
                                                    <span>Email</span>
                                                    @if($this->getSortDirection('email') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('email') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('designation')">
                                                <div class="flex items-center gap-2">
                                                    <span>Designation</span>
                                                    @if($this->getSortDirection('designation') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('designation') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
                                                <div class="flex items-center gap-2">
                                                    <span>Status</span>
                                                    @if($this->getSortDirection('status') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('status') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Employment ends in') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-employees-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,designationFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,toggleEmployeeStatus,confirmMarkInactive,disableEmployee,openMoreActionsModal,selectEmployeeMoreAction,backToEmployeeMoreActionsPicker,closeEmployeeActionModal,saveDisciplinaryAction,saveTransferAction,saveDeputationAction,saveTrainingAction,saveEducationAction,saveHouseRequisitionAction,saveMedicalReimbursementAction,saveExtensionAction,saveEmploymentTypeChangeAction,saveDocumentsAction,deleteEmployeeDocument,saveServiceRecordsAction,saveDeathCaseAction,deleteDeathCaseAction"
                                    >
                                        @forelse($employeesPaginator as $employee)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="font-medium">
                                                    <div>{{ $employee->full_name }}</div>
                                                    <div class="font-mono text-xs text-slate-500 mt-0.5">
                                                        {{ filled($employee->empNumber) ? $employee->empNumber : '—' }}
                                                    </div>
                                                    <div class="font-mono text-xs text-slate-400 mt-0.5">
                                                        {{ $employee->employeeCode ? 'Code: '.$employee->employeeCode : 'Code: —' }}
                                                    </div>
                                                </td>
                                                <td class="text-sm">{{ $employee->email }}</td>
                                                <td>{{ $employee->designation ? \App\Support\HrmsNavttcRoleLevels::designationDisplayName($employee->designation, $employee) : '—' }}</td>
                                                <td>
                                                    @if($employee->isCurrentlyActive())
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @php
                                                        $employmentEnd = \App\Support\HrmsEmployeeEmploymentEnd::summarize($employee);
                                                    @endphp
                                                    @if(filled($employmentEnd['badgeClasses']))
                                                        <span class="{{ $employmentEnd['badgeClasses'] }}">{{ $employmentEnd['label'] }}</span>
                                                    @else
                                                        <span class="text-sm text-slate-700">{{ $employmentEnd['label'] }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownEmp'.$employee->id">
                                                        <li>
                                                            <a href="{{ \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('view', ['record' => $employee]) }}" class="ti-dropdown-item">
                                                                <i class="ri-eye-line me-2"></i>View
                                                            </a>
                                                        </li>
                                                        @if(\App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::canEdit($employee))
                                                            <li>
                                                                <a href="{{ \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('edit', ['record' => $employee]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>Edit
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if(\App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::canEdit($employee))
                                                            <li><hr class="dropdown-divider my-1"></li>
                                                            <li>
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    role="button"
                                                                    class="ti-dropdown-item"
                                                                    wire:click.stop="openMoreActionsModal({{ $employee->id }})"
                                                                >
                                                                    <i class="ri-more-2-line me-2"></i>{{ __('More') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if(\App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::canToggleStatus($employee))
                                                            @php
                                                                $employeeIsActive = $employee->isCurrentlyActive();
                                                                $statusActionLabel = $employeeIsActive ? __('Inactive') : __('Active');
                                                                $statusActionTitle = $employeeIsActive ? __('Inactive') : __('Active');
                                                                $statusActionMessage = $employeeIsActive
                                                                    ? __('The employee will be marked inactive. Their record stays visible in the list.')
                                                                    : __('The employee will be marked active again.');
                                                                $statusActionIcon = $employeeIsActive ? 'ri-user-unfollow-line' : 'ri-user-follow-line';
                                                                $statusActionClass = $employeeIsActive ? 'ti-dropdown-item text-danger' : 'ti-dropdown-item text-success';
                                                                $statusActionVariant = $employeeIsActive ? 'danger' : 'primary';
                                                            @endphp
                                                            <li>
                                                                @if($employeeIsActive)
                                                                    <a
                                                                        href="javascript:void(0);"
                                                                        role="button"
                                                                        class="{{ $statusActionClass }}"
                                                                        wire:click.stop="openInactiveModal({{ $employee->id }})"
                                                                    >
                                                                        <i class="{{ $statusActionIcon }} me-2"></i>{{ $statusActionLabel }}
                                                                    </a>
                                                                @else
                                                                    <a
                                                                        href="javascript:void(0);"
                                                                        role="button"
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
                                                                    </a>
                                                                @endif
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <p class="text-muted mb-0">No employee found.</p>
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
                                        <span class="text-sm font-semibold">Loading table...</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                class="hrms-ref-table-pagination"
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
