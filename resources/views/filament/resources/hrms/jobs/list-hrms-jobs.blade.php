{{-- Job postings list — status filter + links to pipeline --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if(filled($createUrl ?? null))
                        <a href="{{ $createUrl }}" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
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
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-3">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-2 flex-wrap justify-end">
                                <div class="shrink-0">
                                    <label class="sr-only" for="hrms-job-status-filter">Status</label>
                                    <select
                                        id="hrms-job-status-filter"
                                        wire:model.live="statusFilter"
                                        class="ti-form-select text-sm"
                                        style="min-width: 9rem; height: 2rem; padding: 0.25rem 2rem 0.25rem 0.5rem;"
                                    >
                                        <option value="">All statuses</option>
                                        @foreach(($jobStatuses ?? []) as $st)
                                            <option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-1/2 sm:min-w-[240px] shrink-0">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search title or description…"
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if(filled($this->listSearch) || filled($this->sortColumn) || filled($this->statusFilter))
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                                        title="Reset search, sort, and status filter"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset filters
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $jobsPaginator = $this->getTableRecords();
                            @endphp
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('title')">
                                                <div class="flex items-center gap-2">
                                                    <span>Title</span>
                                                    @if($this->getSortDirection('title') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('title') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start">Code</th>
                                            <th class="text-start">Department</th>
                                            <th class="text-start">Applicants</th>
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('positionsCount')">
                                                <div class="flex items-center gap-2">
                                                    <span>Openings</span>
                                                    @if($this->getSortDirection('positionsCount') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('positionsCount') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('updatedAt')">
                                                <div class="flex items-center gap-2">
                                                    <span>Updated</span>
                                                    @if($this->getSortDirection('updatedAt') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('updatedAt') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($jobsPaginator as $row)
                                            <tr wire:key="hrms-job-{{ $row->id }}">
                                                <td class="text-start font-medium text-slate-800">
                                                    <a href="{{ \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('view', ['record' => $row]) }}" class="text-primary hover:underline">{{ $row->title }}</a>
                                                </td>
                                                <td class="text-start"><code class="text-xs">{{ $row->jobCode ?? '—' }}</code></td>
                                                <td class="text-start">{{ $row->department?->name ?? '—' }}</td>
                                                <td class="text-start">
                                                    <a href="{{ \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('view', ['record' => $row]) }}">{{ $row->applications_count ?? 0 }}</a>
                                                </td>
                                                <td class="text-start">
                                                    <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ \App\Support\HrmsJobPosting::statusLabel($row->status) }}</span>
                                                </td>
                                                <td class="text-start">{{ $row->positionsCount }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $row->updatedAt?->format('Y-m-d H:i') }}</td>
                                                <td class="text-start">
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownJob'.$row->id">
                                                        <li>
                                                            <a href="{{ \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('view', ['record' => $row]) }}" class="ti-dropdown-item">
                                                                <i class="ri-eye-line me-2"></i>View
                                                            </a>
                                                        </li>
                                                        @if(\App\Filament\Resources\HrmsJobs\HrmsJobResource::canEdit($row))
                                                            <li>
                                                                <a href="{{ \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('edit', ['record' => $row]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>Edit
                                                                </a>
                                                            </li>
                                                        @endif
                                                        <li>
                                                            <a href="{{ $this->pipelineUrlForJob((int) $row->id) }}" class="ti-dropdown-item">
                                                                <i class="ri-kanban-view me-2"></i>Pipeline
                                                            </a>
                                                        </li>
                                                        @if(\App\Filament\Resources\HrmsJobs\HrmsJobResource::canDelete($row))
                                                            <li>
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    role="button"
                                                                    class="ti-dropdown-item text-danger"
                                                                    x-data="{ id: 'delete-job-{{ $row->id }}', jobId: {{ $row->id }} }"
                                                                    @click.prevent.stop="
                                                                        const rid = id;
                                                                        const jid = jobId;
                                                                        const handler = (e) => {
                                                                            if (e?.detail?.id !== rid) return;
                                                                            window.removeEventListener('confirmation-modal:result', handler);
                                                                            if (e?.detail?.accepted) { $wire.deleteJob(jid); }
                                                                        };
                                                                        window.addEventListener('confirmation-modal:result', handler);
                                                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                            id: rid,
                                                                            title: 'Delete job posting',
                                                                            message: 'This will permanently remove the job posting. It can only be deleted when it has no applications.',
                                                                            acceptText: 'Delete',
                                                                            cancelText: 'Cancel',
                                                                            variant: 'danger',
                                                                        }}));
                                                                    "
                                                                >
                                                                    <i class="ri-delete-bin-line me-2"></i>Delete
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center py-8 text-slate-500">No job postings found.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <x-table-pagination
                                class="hrms-ref-table-pagination"
                                :paginator="$jobsPaginator"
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
