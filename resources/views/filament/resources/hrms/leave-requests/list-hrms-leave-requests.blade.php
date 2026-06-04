{{-- Leave requests: employee-scoped list; HR sees all + approve/reject modal --}}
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
                type="{{ $this->alertType ?? '' }}"
                message="{{ $this->alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6">
                @if(!empty($leaveKpis))
                    <x-hrms.metric-grid
                        :title="__('Leave summary')"
                        :subtitle="now()->format('l, M j, Y')"
                        class="col-span-12 mb-0"
                    >
                        <x-hrms.metric-card
                            :label="__('Recorded (30 days)')"
                            :value="$leaveKpis['recorded30']"
                            :subline="$leaveKpis['manual30'].' '.__('entered manually')"
                            icon="ri-calendar-check-line"
                            :palette="1"
                            col-class="col-span-12 sm:col-span-6 xl:col-span-3"
                        />
                        <x-hrms.metric-card
                            :label="__('Approved (30 days)')"
                            :value="$leaveKpis['approved30']"
                            icon="ri-checkbox-circle-line"
                            :palette="2"
                            col-class="col-span-12 sm:col-span-6 xl:col-span-3"
                        />
                        <x-hrms.metric-card
                            :label="__('On leave today')"
                            :value="$leaveKpis['onLeaveToday']"
                            icon="ri-suitcase-line"
                            :palette="3"
                            col-class="col-span-12 sm:col-span-6 xl:col-span-3"
                        />
                        <x-hrms.metric-card
                            :label="__('Employees')"
                            :value="$leaveKpis['headcount']"
                            icon="ri-team-line"
                            :palette="4"
                            col-class="col-span-12 sm:col-span-6 xl:col-span-3"
                        />
                    </x-hrms.metric-grid>
                @endif

                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        @php
                            $leaveStatusOptions = [
                                ['id' => '', 'name' => 'All statuses'],
                                ['id' => 'approved', 'name' => 'Approved'],
                                ['id' => 'cancelled', 'name' => 'Cancelled'],
                                ['id' => 'pending', 'name' => 'Pending'],
                                ['id' => 'rejected', 'name' => 'Rejected'],
                            ];
                            $leaveEmployeeOptions = [['id' => '', 'name' => 'All employees']];
                            if ($showEmployeeFilter ?? false) {
                                foreach ($employeeFilterOptions ?? collect() as $emp) {
                                    $leaveEmployeeOptions[] = [
                                        'id' => (string) $emp->id,
                                        'name' => ($emp->employeeCode ? $emp->employeeCode.' — ' : '').trim($emp->firstName.' '.$emp->lastName),
                                    ];
                                }
                            }
                            $leaveTypeOptions = [['id' => '', 'name' => 'All types']];
                            if ($showHrFilters ?? false) {
                                foreach ($leaveTypeFilterOptions ?? collect() as $lt) {
                                    $leaveTypeOptions[] = ['id' => (string) $lt->id, 'name' => $lt->name];
                                }
                            }
                        @endphp
                        <x-hrms.list-box-header :title="$boxTitle">
                            @if($showEmployeeFilter ?? false)
                                <x-hrms.list-filter-dropdown
                                    :options="$leaveEmployeeOptions"
                                    wireModel="employeeFilter"
                                    placeholder="All employees"
                                    searchPlaceholder="Search employees..."
                                />
                            @endif
                            <x-hrms.list-filter-dropdown
                                :options="$leaveStatusOptions"
                                wireModel="statusFilter"
                                placeholder="All statuses"
                                searchPlaceholder="Search statuses..."
                            />
                            @if($showHrFilters ?? false)
                                <x-hrms.list-filter-dropdown
                                    :options="$leaveTypeOptions"
                                    wireModel="leaveTypeFilter"
                                    placeholder="All types"
                                    searchPlaceholder="Search leave types..."
                                />
                            @endif
                            <x-hrms.list-filter-search placeholder="Search employee, type, reason..." />
                            <x-hrms.list-filter-reset :show="filled($this->listSearch) || filled($this->sortColumn) || filled($this->employeeFilter) || filled($this->statusFilter) || filled($this->leaveTypeFilter)" />
                        </x-hrms.list-box-header>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $leavePaginator = $this->getTableRecords();
                            @endphp
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('employee')">
                                                <div class="flex items-center gap-2">
                                                    <span>Employee</span>
                                                    @if($this->getSortDirection('employee') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('employee') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Type</th>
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('startDate')">
                                                <div class="flex items-center gap-2">
                                                    <span>From</span>
                                                    @if($this->getSortDirection('startDate') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('startDate') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('endDate')">
                                                <div class="flex items-center gap-2">
                                                    <span>To</span>
                                                    @if($this->getSortDirection('endDate') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('endDate') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('totalDays')">
                                                <div class="flex items-center justify-end gap-2">
                                                    <span>Days</span>
                                                    @if($this->getSortDirection('totalDays') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('totalDays') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Reason / details</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Attachment</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('createdAt')">
                                                <div class="flex items-center gap-2">
                                                    <span>Recorded</span>
                                                    @if($this->getSortDirection('createdAt') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('createdAt') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-leave-requests-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,employeeFilter,leaveTypeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,openCancelModal,closeCancelModal,confirmCancel,confirmReview,closeReview,openReview"
                                    >
                                        @forelse($leavePaginator as $row)
                                            @php
                                                $st = (string) ($row->status ?? '');
                                                $badgeClass = match ($st) {
                                                    'approved' => 'bg-success/10 text-success',
                                                    'pending' => 'bg-warning/10 text-warning',
                                                    'rejected' => 'bg-danger/10 text-danger',
                                                    'cancelled' => 'bg-slate-200 text-slate-700',
                                                    default => 'bg-secondary/10 text-secondary',
                                                };
                                            @endphp
                                            <tr wire:key="hrms-leave-row-{{ $row->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="font-medium align-middle">
                                                    @php
                                                        $lrEmpName = trim(($row->employee?->firstName ?? '').' '.($row->employee?->lastName ?? ''));
                                                    @endphp
                                                    <div>{{ $lrEmpName !== '' ? $lrEmpName : '—' }}</div>
                                                    @if(filled($row->employee?->employeeCode))
                                                        <div class="font-mono text-xs text-slate-500 mt-0.5">{{ $row->employee->employeeCode }}</div>
                                                    @endif
                                                </td>
                                                <td class="align-middle">{{ $row->leaveType?->name ?? '—' }}</td>
                                                <td class="align-middle whitespace-nowrap">
                                                    <span class="badge {{ $badgeClass }}">{{ ucfirst($st ?: '—') }}</span>
                                                </td>
                                                <td class="align-middle whitespace-nowrap">{{ $row->startDate?->format('M j, Y') ?? '—' }}</td>
                                                <td class="align-middle whitespace-nowrap">{{ $row->endDate?->format('M j, Y') ?? '—' }}</td>
                                                <td class="text-end align-middle tabular-nums">{{ $row->totalDays ?? '—' }}</td>
                                                <td class="text-sm align-middle max-w-[12rem] truncate" title="{{ $row->reason ?? '' }}">{{ $row->reason ?? '—' }}</td>
                                                <td class="text-sm">
                                                    @if(filled($row->attachmentFileName))
                                                        <i class="ri-attachment-2"></i> {{ $row->attachmentFileName }}
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="text-sm text-textmuted">
                                                    {{ $row->createdAt?->format('M j, Y') ?? '—' }}
                                                    @if(filled($row->recordedByName))
                                                        <div class="text-xs text-slate-500 mt-0.5">by {{ $row->recordedByName }}</div>
                                                    @endif
                                                </td>
                                                <td class="align-middle">
                                                    @php
                                                        $lrCanEdit = \App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::canEdit($row);
                                                        $lrCanApprove = \App\Support\Hrms::ability(auth()->user(), 'leave.approve') && $row->status === 'pending';
                                                        $lrIsOwnPending = $row->status === 'pending'
                                                            && ($authEmployeeId ?? null) !== null
                                                            && (int) $authEmployeeId === (int) $row->employeeId;
                                                        $lrCanSupportCancel = $row->status === 'pending'
                                                            && \App\Support\HrmsLeaveAccess::mayCancelAnyPendingLeave(auth()->user());
                                                        $lrCanHrCancel = $row->status === 'pending'
                                                            && \App\Support\HrmsLeaveAccess::mayHrManagerCancelPendingLeave(auth()->user());
                                                        $lrCanCancel = ($lrIsOwnPending && \App\Support\Hrms::can(auth()->user(), 'HRMS_LEAVE', 'update'))
                                                            || $lrCanSupportCancel
                                                            || $lrCanHrCancel;
                                                    @endphp
                                                    @if($lrCanEdit || $lrCanApprove || $lrCanCancel)
                                                        <x-hrms.table-row-actions :dropdown-id="'dropdownLeave'.$row->id">
                                                            @if($lrCanEdit)
                                                                <li>
                                                                    <a href="{{ \App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::getUrl('edit', ['record' => $row]) }}" class="ti-dropdown-item">
                                                                        <i class="ri-pencil-line me-2"></i>Edit
                                                                    </a>
                                                                </li>
                                                            @endif
                                                            @if($lrCanApprove)
                                                                <li>
                                                                    <a
                                                                        href="javascript:void(0);"
                                                                        role="button"
                                                                        class="ti-dropdown-item text-success"
                                                                        wire:click.stop="openReview({{ $row->id }}, 'approve')"
                                                                    >
                                                                        <i class="ri-checkbox-circle-line me-2"></i>Approve…
                                                                    </a>
                                                                </li>
                                                                <li>
                                                                    <a
                                                                        href="javascript:void(0);"
                                                                        role="button"
                                                                        class="ti-dropdown-item text-danger"
                                                                        wire:click.stop="openReview({{ $row->id }}, 'reject')"
                                                                    >
                                                                        <i class="ri-close-circle-line me-2"></i>Reject…
                                                                    </a>
                                                                </li>
                                                            @endif
                                                            @if($lrCanCancel)
                                                                <li>
                                                                    <a
                                                                        href="javascript:void(0);"
                                                                        role="button"
                                                                        class="ti-dropdown-item"
                                                                        wire:click.stop="openCancelModal({{ $row->id }})"
                                                                    >
                                                                        <i class="ri-prohibited-line me-2"></i>Cancel…
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        </x-hrms.table-row-actions>
                                                    @else
                                                        <span class="text-textmuted text-sm">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="10" class="text-center py-4">
                                                    <p class="text-muted mb-0">No leave requests found.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,statusFilter,employeeFilter,leaveTypeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,openCancelModal,closeCancelModal,confirmCancel,confirmReview,closeReview,openReview"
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
                                :paginator="$leavePaginator"
                                recordsPerPageModel="tableRecordsPerPage"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($this->reviewLeaveId)
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4" wire:keydown.escape.window="$wire.closeReview()">
            <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-5 shadow-xl" @click.stop>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">
                    {{ $this->reviewAction === 'approve' ? 'Approve leave' : 'Reject leave' }}
                </h3>
                <p class="text-sm text-slate-600 mb-4">
                    @if($this->reviewAction === 'approve')
                        Optional note for the employee record.
                    @else
                        Rejection reason (required).
                    @endif
                </p>
                <textarea
                    wire:model.live="reviewNote"
                    rows="3"
                    class="form-control mb-4"
                    placeholder="{{ $this->reviewAction === 'approve' ? 'Optional note' : 'Reason for rejection' }}"
                ></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeReview">Close</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="confirmReview">
                        Confirm
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if($this->cancelLeaveId)
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4" wire:keydown.escape.window="$wire.closeCancelModal()">
            <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-5 shadow-xl" @click.stop>
                <h3 class="text-lg font-semibold text-slate-900 mb-2">Cancel leave request</h3>
                <p class="text-sm text-slate-600 mb-4">
                    Only pending requests can be cancelled; the status becomes cancelled. You may add an optional note for the record (employees, HR managers, or support).
                </p>
                <textarea
                    wire:model.live="cancelNote"
                    rows="3"
                    class="form-control mb-4"
                    placeholder="Optional note (reason / reference)"
                ></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeCancelModal">Back</button>
                    <button type="button" class="ti-btn ti-btn-danger btn-wave" wire:click="confirmCancel">
                        Confirm cancel
                    </button>
                </div>
            </div>
        </div>
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
