{{-- Job postings list — status filter + links to pipeline --}}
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
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        @php
                            $jobStatusOptions = [['id' => '', 'name' => 'All statuses']];
                            foreach ($jobStatuses ?? [] as $st) {
                                $jobStatusOptions[] = [
                                    'id' => $st,
                                    'name' => ucfirst(str_replace('_', ' ', (string) $st)),
                                ];
                            }
                        @endphp
                        <x-hrms.list-box-header :title="$boxTitle">
                            <x-hrms.list-filter-dropdown
                                :options="$jobStatusOptions"
                                wireModel="statusFilter"
                                placeholder="All statuses"
                                searchPlaceholder="Search statuses..."
                            />
                            <x-hrms.list-filter-search placeholder="Search title or description…" />
                            <x-hrms.list-filter-reset :show="filled($this->listSearch) || filled($this->sortColumn) || filled($this->statusFilter)" />
                        </x-hrms.list-box-header>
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
                                    <tbody
                                        wire:key="hrms-jobs-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteJob"
                                    >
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

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteJob"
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
