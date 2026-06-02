{{-- Organogram units list (Head, Wings, Sections, …): same HRMS shell as Departments --}}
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
                                    <label class="sr-only" for="hrms-org-status-filter">Status</label>
                                    <select
                                        id="hrms-org-status-filter"
                                        wire:model.live="statusFilter"
                                        class="ti-form-select text-sm"
                                        style="min-width: 8.5rem; height: 2rem; padding: 0.25rem 2rem 0.25rem 0.5rem;"
                                    >
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="all">All</option>
                                    </select>
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-1/2 sm:min-w-[240px] shrink-0">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search by name or code..."
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if(filled($this->listSearch) || filled($this->sortColumn) || ($this->statusFilter ?? 'active') !== 'active')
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
                                $unitsPaginator = $this->getTableRecords();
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('code')">
                                                <div class="flex items-center gap-2">
                                                    <span>Code</span>
                                                    @if($this->getSortDirection('code') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('code') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if($orgLevel === \App\Support\HrmsOrganogram::LEVEL_WING)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Head</th>
                                            @endif
                                            @if($orgLevel === \App\Support\HrmsOrganogram::LEVEL_SECTION)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Wing</th>
                                            @endif
                                            @if($orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Section</th>
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Wing</th>
                                            @endif
                                            @if($orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Section 1 (DD)</th>
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Section</th>
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Wing</th>
                                            @endif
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Staff</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-org-units-table-body-{{ $orgLevel }}"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteOrgUnit"
                                    >
                                        @forelse($unitsPaginator as $unit)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="font-medium">{{ $unit->name }}</td>
                                                <td>{{ $unit->code }}</td>
                                                @if($orgLevel === \App\Support\HrmsOrganogram::LEVEL_WING)
                                                    <td>{{ $unit->parent?->name ?? '—' }}</td>
                                                @endif
                                                @if($orgLevel === \App\Support\HrmsOrganogram::LEVEL_SECTION)
                                                    <td>{{ $unit->parent?->name ?? '—' }}</td>
                                                @endif
                                                @if($orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)
                                                    <td>{{ $unit->parent?->name ?? '—' }}</td>
                                                    <td>{{ $unit->parent?->parent?->name ?? '—' }}</td>
                                                @endif
                                                @if($orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)
                                                    <td>{{ $unit->parent?->name ?? '—' }}</td>
                                                    <td>{{ $unit->parent?->parent?->name ?? '—' }}</td>
                                                    <td>{{ $unit->parent?->parent?->parent?->name ?? '—' }}</td>
                                                @endif
                                                <td>
                                                    @if($unit->status === 'active')
                                                        <span class="badge bg-success/10 text-success">Active</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">Inactive</span>
                                                    @endif
                                                </td>
                                                <td class="text-sm text-textmuted">{{ $unit->employeePlacementCount() }}</td>
                                                <td>
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownOrg'.$unit->id">
                                                        @if(\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::canEdit($unit))
                                                            <li>
                                                                <a href="{{ \App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::getUrl('edit', ['record' => $unit]) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>Edit
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if(\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::canDelete($unit))
                                                            <li>
                                                                <a
                                                                    href="javascript:void(0);"
                                                                    role="button"
                                                                    class="ti-dropdown-item text-danger"
                                                                    x-data="{ id: 'delete-org-{{ $unit->id }}', unitId: {{ $unit->id }} }"
                                                                    @click.prevent.stop="
                                                                        const rid = id;
                                                                        const uid = unitId;
                                                                        const handler = (e) => {
                                                                            if (e?.detail?.id !== rid) return;
                                                                            window.removeEventListener('confirmation-modal:result', handler);
                                                                            if (e?.detail?.accepted) { $wire.deleteOrgUnit(uid); }
                                                                        };
                                                                        window.addEventListener('confirmation-modal:result', handler);
                                                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                            id: rid,
                                                                            title: 'Remove organogram unit',
                                                                            message: 'This will mark the unit as inactive.',
                                                                            acceptText: 'Remove',
                                                                            cancelText: 'Cancel',
                                                                            variant: 'danger',
                                                                        }}));
                                                                    "
                                                                >
                                                                    <i class="ri-delete-bin-line me-2"></i>Remove
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $tableColspan }}" class="text-center py-4">
                                                    <p class="text-muted mb-0">No units found at this level.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteOrgUnit"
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
                                :paginator="$unitsPaginator"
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
