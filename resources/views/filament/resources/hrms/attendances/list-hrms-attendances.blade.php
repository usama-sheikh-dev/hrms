{{-- Attendance list: same shell + custom table + x-table-pagination as Departments / Designations --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        @if(filled($createUrl ?? null))
                            <a href="{{ $createUrl }}" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                                <i class="ri-add-line me-1"></i>{{ $createLabel }}
                            </a>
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
                                    class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm inline-flex items-center gap-1.5 shrink-0"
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
                @php
                    $hasTodayKpi = ! empty($attendanceSummary) && is_array($attendanceSummary) && array_key_exists('present', $attendanceSummary);
                    $kpiCards = [
                        ['key' => 'present', 'label' => 'Present', 'icon' => 'ri-user-follow-line', 'bar' => 'border-l-emerald-500'],
                        ['key' => 'late', 'label' => 'Late', 'icon' => 'ri-time-line', 'bar' => 'border-l-amber-500'],
                        ['key' => 'absent', 'label' => 'Absent', 'icon' => 'ri-user-unfollow-line', 'bar' => 'border-l-red-500'],
                        ['key' => 'half_day', 'label' => 'Half day', 'icon' => 'ri-calendar-todo-line', 'bar' => 'border-l-slate-400'],
                        ['key' => 'on_leave', 'label' => 'On leave', 'icon' => 'ri-suitcase-line', 'bar' => 'border-l-sky-500'],
                        ['key' => 'missing_check_out', 'label' => 'Missing check-out', 'icon' => 'ri-logout-box-r-line', 'bar' => 'border-l-orange-500'],
                    ];
                @endphp
                @if($hasTodayKpi)
                    <div class="col-span-12">
                        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2 mb-3">
                            <div>
                                <h2 class="text-sm font-semibold uppercase tracking-wide text-textmuted mb-0.5">Today</h2>
                                <p class="text-base font-semibold text-slate-800 mb-0">Attendance summary</p>
                            </div>
                            <p class="text-xs text-textmuted mb-0 sm:text-end">{{ now()->format('l, M j, Y') }}</p>
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
                            @foreach($kpiCards as $card)
                                <div class="rounded-xl border border-slate-200/90 bg-white shadow-sm px-4 py-3 border-l-4 {{ $card['bar'] }} flex flex-col gap-1 min-w-0">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <i class="{{ $card['icon'] }} text-lg shrink-0 text-slate-600"></i>
                                        <span class="text-xs font-medium text-textmuted uppercase tracking-wide truncate">{{ $card['label'] }}</span>
                                    </div>
                                    <p class="text-2xl font-bold text-slate-800 tabular-nums leading-tight mb-0">{{ (int) ($attendanceSummary[$card['key']] ?? 0) }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-3">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-2 flex-wrap justify-end">
                                <div class="shrink-0">
                                    <label class="sr-only" for="hrms-att-month">Month</label>
                                    <select
                                        id="hrms-att-month"
                                        wire:model.live="calendarMonth"
                                        class="ti-form-select text-sm"
                                        style="min-width: 9rem; height: 2rem; padding: 0.25rem 2rem 0.25rem 0.5rem;"
                                    >
                                        <option value="">All months</option>
                                        @foreach($calendarMonthOptions ?? [] as $ym => $label)
                                            <option value="{{ $ym }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="shrink-0">
                                    <label class="sr-only" for="hrms-att-employee">Employee</label>
                                    <select
                                        id="hrms-att-employee"
                                        wire:model.live="employeeFilter"
                                        class="ti-form-select text-sm"
                                        style="min-width: 12rem; height: 2rem; padding: 0.25rem 2rem 0.25rem 0.5rem;"
                                    >
                                        <option value="">All employees</option>
                                        @foreach($employeeFilterOptions ?? [] as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->employeeCode }} — {{ trim($emp->firstName.' '.$emp->lastName) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="shrink-0">
                                    <label class="sr-only" for="hrms-att-status">Status</label>
                                    <select
                                        id="hrms-att-status"
                                        wire:model.live="statusFilter"
                                        class="ti-form-select text-sm"
                                        style="min-width: 9.5rem; height: 2rem; padding: 0.25rem 2rem 0.25rem 0.5rem;"
                                    >
                                        <option value="">All statuses</option>
                                        <option value="present">Present</option>
                                        <option value="absent">Absent</option>
                                        <option value="late">Late</option>
                                        <option value="half_day">Half day</option>
                                        <option value="on_leave">On leave</option>
                                    </select>
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-1/2 sm:min-w-[240px] shrink-0">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search employee name, code, email..."
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if(filled($this->listSearch) || filled($this->sortColumn) || filled($this->employeeFilter) || filled($this->statusFilter) || filled($this->calendarMonth))
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                                        title="Reset search, sort, and filters"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset filters
                                    </button>
                                @endif
                            </div>
                        </div>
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('department')">
                                                <div class="flex items-center gap-2">
                                                    <span>Department</span>
                                                    @if($this->getSortDirection('department') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('department') === 'desc')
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
                                        wire:target="listSearch,tableRecordsPerPage,employeeFilter,statusFilter,calendarMonth,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,checkInRow,checkOutRow,importAttendance,importFile"
                                    >
                                        @forelse($rows as $row)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="text-sm">{{ $row->attendanceDate?->format('M j, Y') ?? '—' }}</td>
                                                <td class="font-medium">{{ $row->employee?->full_name ?? '—' }}</td>
                                                <td class="font-mono text-sm">{{ $row->employee?->employeeCode ?? '—' }}</td>
                                                <td>{{ $row->employee?->department?->name ?? '—' }}</td>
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
                                                        @if(\App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource::canEdit($row))
                                                            <li>
                                                                <a href="{{ \App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource::getUrl('edit', ['record' => $row]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>Edit
                                                                </a>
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
                                    wire:target="listSearch,tableRecordsPerPage,employeeFilter,statusFilter,calendarMonth,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,checkInRow,checkOutRow,importAttendance,importFile"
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

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
