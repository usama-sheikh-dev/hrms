{{-- Leave requests list — same header/box pattern as HRMS employees / org units --}}
@php
    $leavePaginator = $this->getTableRecords();
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->sortColumn)
        || filled($this->leaveTypeFilter)
        || filled($this->statusFilter);

    $leaveTypeOptions = [['id' => '', 'name' => 'All types']];
    if ($showHrFilters ?? false) {
        foreach ($leaveTypeFilterOptions ?? collect() as $lt) {
            $leaveTypeOptions[] = ['id' => (string) $lt->id, 'name' => $lt->name];
        }
    }

    $statusOptions = $statusFilterOptions ?? [
        ['id' => '', 'name' => __('All statuses')],
        ['id' => 'pending', 'name' => __('Pending')],
        ['id' => 'approved', 'name' => __('Approved')],
        ['id' => 'rejected', 'name' => __('Rejected')],
        ['id' => 'cancelled', 'name' => __('Cancelled')],
    ];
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
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                @if ($showHrFilters ?? false)
                                    <div class="w-[200px] min-w-[180px] max-w-[240px] relative">
                                        <x-reusable-dropdown
                                            :options="$statusOptions"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="statusFilter"
                                            name="statusFilter"
                                            placeholder="All statuses"
                                            searchPlaceholder="Search statuses..."
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                    <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                        <x-reusable-dropdown
                                            :options="$leaveTypeOptions"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="leaveTypeFilter"
                                            name="leaveTypeFilter"
                                            placeholder="All types"
                                            searchPlaceholder="Search leave types..."
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                @endif
                                <div class="relative w-full max-w-[300px] sm:w-[300px]">
                                    <input
                                        type="search"
                                        id="hrms-leave-list-search"
                                        name="leave_list_search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search employee, type, reason..."
                                        autocomplete="off"
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="Reset all filters"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset Filters
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px] hrms-leave-table-wrap">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full hrms-leave-requests-table">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 hrms-leave-col-name" wire:click="sortTableColumn('employee')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Name') }}</span>
                                                    @if($this->getSortDirection('employee') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('employee') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 hrms-leave-cell-wrap hrms-leave-col-type">Type</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 hrms-leave-col-date" wire:click="sortTableColumn('startDate')">
                                                <div class="flex items-center gap-2">
                                                    <span>Date</span>
                                                    @if($this->getSortDirection('startDate') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('startDate') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-center text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 hrms-leave-col-days" wire:click="sortTableColumn('totalDays')">
                                                <div class="flex items-center justify-center gap-2">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 hrms-leave-cell-wrap hrms-leave-col-reason">Reason / details</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 hrms-leave-col-recorded" wire:click="sortTableColumn('createdAt')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 hrms-leave-col-status" wire:click="sortTableColumn('status')">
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 hrms-leave-col-actions">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-leave-requests-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,leaveTypeFilter,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,openCancelModal,closeCancelModal,confirmCancel,confirmReview,closeReview,openReview"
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
                                                $lrCanView = \App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::canView($row);
                                                $viewUrl = $lrCanView
                                                    ? \App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::getUrl('view', ['record' => $row])
                                                    : null;
                                            @endphp
                                            <tr
                                                wire:key="hrms-leave-row-{{ $row->id }}"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                                            >
                                                <td class="font-medium align-middle hrms-leave-col-name">
                                                    @php
                                                        $lrEmpName = $row->employee?->full_name ?? '';
                                                    @endphp
                                                    <div>{{ $lrEmpName !== '' ? $lrEmpName : '—' }}</div>
                                                    @if(filled($row->employee?->employeeCode))
                                                        <div class="font-mono text-xs text-slate-500 mt-0.5">{{ $row->employee->employeeCode }}</div>
                                                    @endif
                                                </td>
                                                <td class="align-middle hrms-leave-cell-wrap hrms-leave-col-type !whitespace-normal break-words">
                                                    @php
                                                        $typeLabel = \App\Support\HrmsLeaveNature::typeNameForLeaveRequest($row);
                                                        $typeBadgeClass = \App\Support\HrmsLeaveNature::typeBadgeClassForLeaveRequest($row);
                                                    @endphp
                                                    <span class="badge {{ $typeBadgeClass }}">{{ $typeLabel }}</span>
                                                </td>
                                                <td class="align-middle whitespace-nowrap hrms-leave-col-date">
                                                    {{ $row->displayDateRange() }}
                                                </td>
                                                <td class="text-center align-middle tabular-nums hrms-leave-col-days">{{ $row->totalDays ?? '—' }}</td>
                                                <td class="text-sm align-middle hrms-leave-cell-wrap hrms-leave-col-reason !whitespace-normal break-words">
                                                    @php $reasonText = $row->displayReason(); @endphp
                                                    {{ $reasonText !== '' ? $reasonText : '—' }}
                                                </td>
                                                <td class="align-middle hrms-leave-col-recorded">
                                                    @php
                                                        $recordedAt = $row->createdAt;
                                                        $recordedBy = $row->displayRecordedByName();
                                                    @endphp
                                                    <div class="hrms-leave-recorded-date whitespace-nowrap">
                                                        {{ $recordedAt ? $recordedAt->format('M j, Y') : '—' }}
                                                    </div>
                                                    @if($recordedBy !== '')
                                                        <div class="text-xs text-slate-500 mt-0.5 hrms-leave-recorded-by break-words !whitespace-normal" title="{{ $recordedBy }}">
                                                            by {{ $recordedBy }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="align-middle whitespace-nowrap hrms-leave-col-status">
                                                    <span class="badge {{ $badgeClass }}">{{ ucfirst($st ?: '—') }}</span>
                                                </td>
                                                <td class="align-middle hrms-leave-col-actions" @if(filled($viewUrl)) onclick="event.stopPropagation()" @endif>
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
                                                    @if($lrCanView || $lrCanEdit || $lrCanApprove || $lrCanCancel)
                                                        <x-hrms.table-row-actions :dropdown-id="'dropdownLeave'.$row->id">
                                                            @if($lrCanView)
                                                                <li>
                                                                    <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                        <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                                    </a>
                                                                </li>
                                                            @endif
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
                                                <td colspan="8" class="text-center py-4">
                                                    <p class="text-muted mb-0">No leave requests found.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,leaveTypeFilter,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,openCancelModal,closeCancelModal,confirmCancel,confirmReview,closeReview,openReview"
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
                    wire:model.defer="reviewNote"
                    rows="3"
                    class="form-control mb-4"
                    placeholder="{{ $this->reviewAction === 'approve' ? 'Optional note' : 'Reason for rejection' }}"
                ></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-outline-primary btn-wave" wire:click="closeReview">Close</button>
                    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="confirmReview">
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
                    Only pending requests can be cancelled; the status becomes cancelled. You may add an optional note for the record (employee, HR managers, or support).
                </p>
                <textarea
                    wire:model.defer="cancelNote"
                    rows="3"
                    class="form-control mb-4"
                    placeholder="Optional note (reason / reference)"
                ></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-outline-primary btn-wave" wire:click="closeCancelModal">Back</button>
                    <button type="button" class="ti-btn ti-btn-danger btn-wave" wire:click="confirmCancel">
                        Confirm cancel
                    </button>
                </div>
            </div>
        </div>
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
