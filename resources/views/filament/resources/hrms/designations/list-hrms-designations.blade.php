{{-- Designations list: same shell + custom table + x-table-pagination as Departments --}}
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
                                    <label class="sr-only" for="hrms-desig-status-filter">Status</label>
                                    <select
                                        id="hrms-desig-status-filter"
                                        wire:model.live="statusFilter"
                                        class="ti-form-select text-sm"
                                        style="min-width: 8.5rem; height: 2rem; padding: 0.25rem 2rem 0.25rem 0.5rem;"
                                    >
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="all">All</option>
                                    </select>
                                </div>
                                <div class="shrink-0">
                                    <label class="sr-only" for="hrms-desig-dept-filter">Department</label>
                                    <select
                                        id="hrms-desig-dept-filter"
                                        wire:model.live="departmentFilter"
                                        class="ti-form-select text-sm"
                                        style="min-width: 11rem; height: 2rem; padding: 0.25rem 2rem 0.25rem 0.5rem;"
                                    >
                                        <option value="">All departments</option>
                                        @foreach($departmentOptions ?? [] as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-1/2 sm:min-w-[240px] shrink-0">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search name, level, or department..."
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if(filled($this->listSearch) || filled($this->sortColumn) || ($this->statusFilter ?? 'active') !== 'active' || filled($this->departmentFilter))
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
                                $designationsPaginator = $this->getTableRecords();
                            @endphp
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('name')">
                                                <div class="flex items-center gap-2">
                                                    <span>Name</span>
                                                    @if($this->getSortDirection('name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('level')">
                                                <div class="flex items-center gap-2">
                                                    <span>Level</span>
                                                    @if($this->getSortDirection('level') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('level') === 'desc')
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('createdAt')">
                                                <div class="flex items-center gap-2">
                                                    <span>Created</span>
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
                                        wire:key="hrms-designations-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,departmentFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteDesignation"
                                    >
                                        @forelse($designationsPaginator as $designation)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="font-medium">{{ $designation->name }}</td>
                                                <td>{{ $designation->department?->name ?? '—' }}</td>
                                                <td>{{ $designation->level ?: '—' }}</td>
                                                <td>
                                                    @if($designation->status === 'active')
                                                        <span class="badge bg-success/10 text-success">Active</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">Inactive</span>
                                                    @endif
                                                </td>
                                                <td class="text-sm text-textmuted">{{ $designation->createdAt?->format('M j, Y g:i A') ?? '—' }}</td>
                                                <td>
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownDesig'.$designation->id">
                                                        @if(\App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::canEdit($designation))
                                                            <li>
                                                                <a href="{{ \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('edit', ['record' => $designation]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>Edit
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if(\App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::canDelete($designation))
                                                            <li>
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    role="button"
                                                                    class="ti-dropdown-item text-danger"
                                                                    x-data="{ id: 'delete-desig-{{ $designation->id }}', desigId: {{ $designation->id }} }"
                                                                    @click.prevent.stop="
                                                                        const rid = id;
                                                                        const did = desigId;
                                                                        const handler = (e) => {
                                                                            if (e?.detail?.id !== rid) return;
                                                                            window.removeEventListener('confirmation-modal:result', handler);
                                                                            if (e?.detail?.accepted) { $wire.deleteDesignation(did); }
                                                                        };
                                                                        window.addEventListener('confirmation-modal:result', handler);
                                                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                            id: rid,
                                                                            title: 'Delete designation',
                                                                            message: 'This will mark the designation as inactive. You can still see it when filtering by inactive or all.',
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
                                                <td colspan="6" class="text-center py-4">
                                                    <p class="text-muted mb-0">No designations found.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,statusFilter,departmentFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteDesignation"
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
                                :paginator="$designationsPaginator"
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
