{{-- Organogram units list (Head, Wings, Sections, …): same HRMS shell as Departments --}}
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
                        <x-hrms.list-box-header :title="$boxTitle">
                            <x-hrms.list-filter-dropdown
                                :options="[
                                    ['id' => 'active', 'name' => 'Active'],
                                    ['id' => 'inactive', 'name' => 'Inactive'],
                                    ['id' => 'all', 'name' => 'All'],
                                ]"
                                wireModel="statusFilter"
                                placeholder="Active"
                                searchPlaceholder="Search status..."
                            />
                            <x-hrms.list-filter-search placeholder="Search by name or code..." />
                            <x-hrms.list-filter-reset :show="filled($this->listSearch) || filled($this->sortColumn) || ($this->statusFilter ?? 'active') !== 'active'" />
                        </x-hrms.list-box-header>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $unitsPaginator = $this->getTableRecords();
                                $inlineCodeInName = true;
                                $isWingLevel = $orgLevel === \App\Support\HrmsOrganogram::LEVEL_WING;
                                $isHeadLevel = $orgLevel === \App\Support\HrmsOrganogram::LEVEL_HEAD;
                                $isSectionLevel = $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SECTION;
                                $isSubSection1Level = $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1;
                                $isSubSection2Level = $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2;
                                $hideStaffColumn = $isWingLevel
                                    || $isHeadLevel
                                    || $isSectionLevel
                                    || $isSubSection1Level
                                    || $isSubSection2Level;
                                $canViewUnit = $hideStaffColumn;
                                $showPlacementColumns = ! $canViewUnit;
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
                                            @unless($inlineCodeInName)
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
                                            @endunless
                                            @if($showPlacementColumns && $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SECTION)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Wing</th>
                                            @endif
                                            @if($showPlacementColumns && $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Section</th>
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Wing</th>
                                            @endif
                                            @if($showPlacementColumns && $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)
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
                                            @unless($hideStaffColumn)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Staff</th>
                                            @endunless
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
                                                <td class="font-medium">
                                                    @if($inlineCodeInName)
                                                        {{ $unit->name }}@if(filled($unit->code)) ({{ __('Code') }}: {{ $unit->code }})@endif
                                                    @else
                                                        {{ $unit->name }}
                                                    @endif
                                                </td>
                                                @unless($inlineCodeInName)
                                                    <td>{{ $unit->code }}</td>
                                                @endunless
                                                @if($showPlacementColumns && $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SECTION)
                                                    <td>{{ $unit->parent?->name ?? '—' }}</td>
                                                @endif
                                                @if($showPlacementColumns && $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)
                                                    <td>{{ $unit->parent?->name ?? '—' }}</td>
                                                    <td>{{ $unit->parent?->parent?->name ?? '—' }}</td>
                                                @endif
                                                @if($showPlacementColumns && $orgLevel === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)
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
                                                @unless($hideStaffColumn)
                                                    <td class="text-sm text-textmuted">{{ $unit->employeePlacementCount() }}</td>
                                                @endunless
                                                <td>
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownOrg'.$unit->id">
                                                        @if($canViewUnit)
                                                            <li>
                                                                <a
                                                                    href="{{ \App\Support\HrmsOrganogram::resourceClassForLevel($orgLevel)::getUrl('view', array_merge(['record' => $unit], \App\Support\HrmsOrganogram::routeParametersForRecord($unit))) }}"
                                                                    class="ti-dropdown-item"
                                                                >
                                                                    <i class="ri-eye-line me-2"></i>View
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if(\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::canEdit($unit))
                                                            <li>
                                                                <a href="{{ \App\Support\HrmsOrganogram::resourceClassForLevel($orgLevel)::getUrl('edit', array_merge(['record' => $unit], \App\Support\HrmsOrganogram::routeParametersForRecord($unit))) }}" class="ti-dropdown-item">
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
