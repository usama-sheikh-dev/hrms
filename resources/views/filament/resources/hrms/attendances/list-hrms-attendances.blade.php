{{-- Attendance list: same shell + custom table + x-table-pagination as Designations / Employees --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        @if(filled($createUrl ?? null))
                            <x-reusable-primary-link :href="$createUrl" :text="$createLabel" icon="ri-add-line" />
                        @endif
                        @if(!empty($canImportAttendance))
                            <div class="inline-flex" x-data>
                                <input
                                    type="file"
                                    wire:model="importFile"
                                    x-ref="attImportFile"
                                    accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                    class="sr-only"
                                    tabindex="-1"
                                >
                                <button
                                    type="button"
                                    @click.prevent="$refs.attImportFile.click()"
                                    wire:loading.attr="disabled"
                                    wire:target="importAttendance,importFile"
                                    class="ti-btn ti-btn-primary !border-0 btn-wave shrink-0 gap-1.5"
                                >
                                    <span wire:loading.remove wire:target="importAttendance" class="inline-flex items-center gap-1">
                                        <i class="ri-upload-2-line"></i>Import
                                    </span>
                                    <span wire:loading wire:target="importAttendance" class="inline-flex items-center gap-1">
                                        <i class="ri-loader-4-line animate-spin"></i>Importing…
                                    </span>
                                </button>
                            </div>
                        @endif
                    </div>
                </x-slot>
            </x-reusable-page-breadcrumb>

            @error('importFile')
                <div class="mb-3 rounded-lg border border-danger/20 bg-danger/5 px-4 py-2 text-danger text-sm" role="alert">{{ $message }}</div>
            @enderror

            <x-alert
                type="{{ $this->alertType ?? '' }}"
                message="{{ $this->alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        @php
                            $attEmployeeOptions = [['id' => '', 'name' => 'All employees']];
                            foreach ($employeeFilterOptions ?? [] as $emp) {
                                $attEmployeeOptions[] = [
                                    'id' => (string) $emp->id,
                                    'name' => $emp->employeeCode.' — '.trim($emp->firstName.' '.$emp->lastName),
                                ];
                            }
                            $attStatusOptions = [
                                ['id' => '', 'name' => 'All statuses'],
                                ['id' => 'present', 'name' => 'Present'],
                                ['id' => 'late', 'name' => 'Late'],
                                ['id' => 'absent', 'name' => 'Absent'],
                                ['id' => 'half_day', 'name' => 'Half day'],
                                ['id' => 'on_leave', 'name' => 'On leave'],
                                ['id' => 'missing_check_out', 'name' => 'Missing check-out'],
                            ];
                        @endphp
                        <x-hrms.list-box-header :title="$boxTitle" layout="toolbar">
                            <x-hrms.list-filter-toolbar>
                                <x-slot:fields>
                            <x-hrms.list-filter-date-range />
                            <x-hrms.list-filter-dropdown
                                :options="$attEmployeeOptions"
                                wireModel="employeeFilter"
                                placeholder="All employees"
                                searchPlaceholder="Search employees..."
                                :compact="true"
                            />
                            <x-hrms.list-filter-dropdown
                                :options="$attStatusOptions"
                                wireModel="statusFilter"
                                placeholder="All statuses"
                                searchPlaceholder="Search statuses..."
                                :compact="true"
                            />
                            <x-hrms.list-filter-search placeholder="Search employee name, code, email..." :compact="true" />
                                </x-slot:fields>
                                <x-slot:actions>
                            <x-hrms.list-filter-reset :show="filled($this->listSearch) || filled($this->sortColumn) || filled($this->employeeFilter) || filled($this->statusFilter) || filled($this->dateFrom) || filled($this->dateTo)" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $rows = $this->getTableRecords();
                                $statusLabel = static fn (?string $state): string => match ($state) {
                                    'present' => 'Present',
                                    'absent' => 'Absent',
                                    'late' => 'Late',
                                    'half_day' => 'Half day',
                                    'on_leave' => 'On leave',
                                    default => '—',
                                };
                                $fmtTime = static fn ($t): string => $t ? substr((string) $t, 0, 5) : '—';
                            @endphp
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('attendanceDate')">
                                                <div class="flex items-center gap-2">
                                                    <span>Date</span>
                                                    @if($this->getSortDirection('attendanceDate') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('attendanceDate') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Code</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('wing')">
                                                <div class="flex items-center gap-2">
                                                    <span>Wing</span>
                                                    @if($this->getSortDirection('wing') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('wing') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Check-in</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Check-out</th>
                                            <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('totalHours')">
                                                <div class="flex items-center justify-end gap-2">
                                                    <span>Hours</span>
                                                    @if($this->getSortDirection('totalHours') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('totalHours') === 'desc')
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-attendance-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,employeeFilter,statusFilter,dateFrom,dateTo,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,checkInRow,checkOutRow,importAttendance,importFile,openEmployeeDetail,closeEmployeeDetail"
                                    >
                                        @forelse($rows as $row)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="text-sm">{{ $row->attendanceDate?->format('M j, Y') ?? '—' }}</td>
                                                <td class="font-medium">{{ $row->employee?->full_name ?? '—' }}</td>
                                                <td class="font-mono text-sm">{{ $row->employee?->employeeCode ?? '—' }}</td>
                                                <td>{{ $row->employee?->orgWing?->name ?? '—' }}</td>
                                                <td class="text-sm">{{ $fmtTime($row->checkInTime) }}</td>
                                                <td class="text-sm">{{ $fmtTime($row->checkOutTime) }}</td>
                                                <td class="text-end text-sm">{{ $row->totalHours !== null ? number_format((float) $row->totalHours, 2) : '—' }}</td>
                                                <td>
                                                    <span class="badge bg-primary/10 text-primary">{{ $statusLabel($row->status) }}</span>
                                                </td>
                                                <td>
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownAtt'.$row->id">
                                                        @if($this->canRowCheckIn($row))
                                                            <li>
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    role="button"
                                                                    class="ti-dropdown-item text-success"
                                                                    x-data="{ id: 'checkin-att-{{ $row->id }}', attId: {{ $row->id }} }"
                                                                    @click.prevent.stop="
                                                                        const rid = id;
                                                                        const aid = attId;
                                                                        const handler = (e) => {
                                                                            if (e?.detail?.id !== rid) return;
                                                                            window.removeEventListener('confirmation-modal:result', handler);
                                                                            if (e?.detail?.accepted) { $wire.checkInRow(aid); }
                                                                        };
                                                                        window.addEventListener('confirmation-modal:result', handler);
                                                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                            id: rid,
                                                                            title: 'Check in',
                                                                            message: 'Record check-in for this employee for today?',
                                                                            acceptText: 'Check in',
                                                                            cancelText: 'Cancel',
                                                                            variant: 'success',
                                                                        }}));
                                                                    "
                                                                >
                                                                    <i class="ri-login-box-line me-2"></i>Check in
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if($this->canRowCheckOut($row))
                                                            <li>
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    role="button"
                                                                    class="ti-dropdown-item text-warning"
                                                                    x-data="{ id: 'checkout-att-{{ $row->id }}', attId: {{ $row->id }} }"
                                                                    @click.prevent.stop="
                                                                        const rid = id;
                                                                        const aid = attId;
                                                                        const handler = (e) => {
                                                                            if (e?.detail?.id !== rid) return;
                                                                            window.removeEventListener('confirmation-modal:result', handler);
                                                                            if (e?.detail?.accepted) { $wire.checkOutRow(aid); }
                                                                        };
                                                                        window.addEventListener('confirmation-modal:result', handler);
                                                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                            id: rid,
                                                                            title: 'Check out',
                                                                            message: 'Record check-out for this employee for today?',
                                                                            acceptText: 'Check out',
                                                                            cancelText: 'Cancel',
                                                                            variant: 'warning',
                                                                        }}));
                                                                    "
                                                                >
                                                                    <i class="ri-logout-box-line me-2"></i>Check out
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if($row->employeeId && \App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource::canViewAny())
                                                            <li>
                                                                <button
                                                                    type="button"
                                                                    class="ti-dropdown-item w-full text-start"
                                                                    wire:click.stop="openEmployeeDetail({{ $row->employeeId }})"
                                                                >
                                                                    <i class="ri-eye-line me-2"></i>View
                                                                </button>
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center py-4">
                                                    <p class="text-muted mb-0">No attendance records found.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,employeeFilter,statusFilter,dateFrom,dateTo,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,checkInRow,checkOutRow,importAttendance,importFile,openEmployeeDetail,closeEmployeeDetail"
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
                                :paginator="$rows"
                                recordsPerPageModel="tableRecordsPerPage"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($this->detailEmployeeId)
        <x-hrms.attendance-detail-modal
            :employee="$this->getDetailEmployee()"
            :records="$this->getEmployeeDetailRecords()"
            :period-subtitle="$this->detailPeriodSubtitle()"
        />
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
