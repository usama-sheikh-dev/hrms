{{-- Organogram units list (Head, Wings, Sections, …) — immediate parent only; full hierarchy on View --}}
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
                        <x-hrms.list-box-header :title="$boxTitle" layout="toolbar" class="overflow-visible">
                            <x-hrms.list-filter-toolbar>
                                <x-slot:fields>
                                    <x-hrms.list-filter-dropdown
                                        :options="[
                                            ['id' => 'all', 'name' => 'All'],
                                            ['id' => 'active', 'name' => 'Active'],
                                            ['id' => 'inactive', 'name' => 'Inactive'],
                                        ]"
                                        wireModel="statusFilter"
                                        placeholder="All"
                                        searchPlaceholder="Search status..."
                                        :compact="true"
                                    />
                                    @if(! empty($showOfficeTypeColumn))
                                        <x-hrms.list-filter-dropdown
                                            :options="$officeScopeFilterOptions"
                                            wireModel="officeScopeFilter"
                                            placeholder="{{ __('Office type') }}"
                                            searchPlaceholder="{{ __('Search office type...') }}"
                                            :compact="true"
                                        />
                                    @endif
                                </x-slot:fields>
                                <x-slot:actions>
                                    <x-hrms.list-filter-search placeholder="Search by name or code..." :compact="true" />
                                    <x-hrms.list-filter-reset :show="filled($this->listSearch) || filled($this->sortColumn) || ($this->statusFilter ?? 'all') !== 'all' || ($this->officeScopeFilter ?? 'all') !== 'all'" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $unitsPaginator = $this->getTableRecords();
                                $listResourceLevel = $unitViewResourceLevel ?? $orgLevel;
                                $resourceClass = \App\Support\HrmsOrganogram::resourceClassForLevel($listResourceLevel);
                                $readOnlyList = (bool) ($readOnlyList ?? false);
                                $unitViewUrl = static function (\App\Models\HrmsOrgUnit $row) use ($resourceClass, $readOnlyList): ?string {
                                    if ($readOnlyList) {
                                        return null;
                                    }

                                    return $resourceClass::getUrl(
                                        'view',
                                        array_merge(['record' => $row], \App\Support\HrmsOrganogram::routeParametersForRecord($row))
                                    );
                                };
                            @endphp
                            <div class="data-table-wrapper hrms-org-units-table-wrap table-bordered overflow-x-auto overflow-y-visible relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-org-units-table w-full">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 min-w-[12rem]" wire:click="sortTableColumn('name')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Name') }}</span>
                                                    @if($this->getSortDirection('name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if(filled($parentColumnLabel ?? null))
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 min-w-[10rem]">{{ $parentColumnLabel }}</th>
                                            @endif
                                            @if(! empty($showOfficeTypeColumn))
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 min-w-[9rem]">{{ __('Office type') }}</th>
                                            @endif
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700 w-[7rem]" wire:click="sortTableColumn('status')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Status') }}</span>
                                                    @if($this->getSortDirection('status') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif($this->getSortDirection('status') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 w-[7.5rem]">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-org-units-table-body-{{ $orgLevel }}"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,officeScopeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteOrgUnit"
                                    >
                                        @forelse($unitsPaginator as $unit)
                                            <tr wire:key="hrms-org-unit-row-{{ $unit->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="align-middle">
                                                    @if($viewUrl = $unitViewUrl($unit))
                                                        <a href="{{ $viewUrl }}" class="block min-w-0 text-inherit no-underline hover:text-primary group">
                                                            <div class="font-medium text-slate-800 group-hover:text-primary truncate">{{ $unit->name }}</div>
                                                            @if(filled($unit->code))
                                                                <div class="text-xs text-textmuted mt-0.5 truncate">{{ $unit->code }}</div>
                                                            @endif
                                                        </a>
                                                    @else
                                                        <div class="min-w-0">
                                                            <div class="font-medium text-slate-800 truncate">{{ $unit->name }}</div>
                                                            @if(filled($unit->code))
                                                                <div class="text-xs text-textmuted mt-0.5 truncate">{{ $unit->code }}</div>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </td>
                                                @if(filled($parentColumnLabel ?? null))
                                                    <td class="align-middle text-sm">
                                                        @if($unit->parent)
                                                            <div class="min-w-0">
                                                                <div class="text-slate-800 truncate">{{ $unit->parent->name }}</div>
                                                                @if(filled($unit->parent->code))
                                                                    <div class="text-xs text-textmuted mt-0.5 truncate">{{ $unit->parent->code }}</div>
                                                                @endif
                                                            </div>
                                                        @else
                                                            <span class="text-textmuted">—</span>
                                                        @endif
                                                    </td>
                                                @endif
                                                @if(! empty($showOfficeTypeColumn))
                                                    <td class="align-middle text-sm">
                                                        <span class="badge bg-primary/10 text-primary">
                                                            {{ \App\Support\HrmsOfficeScope::label($unit->officeScope) }}
                                                        </span>
                                                    </td>
                                                @endif
                                                <td class="align-middle">
                                                    @if($unit->status === 'active')
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td class="align-middle">
                                                    @if($readOnlyList)
                                                        <span class="text-textmuted text-sm">—</span>
                                                    @else
                                                    <x-hrms.table-row-actions :dropdown-id="'dropdownOrg'.$unit->id">
                                                        @if($viewUrl = $unitViewUrl($unit))
                                                        <li>
                                                            <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                            </a>
                                                        </li>
                                                        @endif
                                                        @if(\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::canEdit($unit))
                                                            <li>
                                                                <a href="{{ $resourceClass::getUrl('edit', array_merge(['record' => $unit], \App\Support\HrmsOrganogram::routeParametersForRecord($unit))) }}" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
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
                                                                    <i class="ri-delete-bin-line me-2"></i>{{ __('Remove') }}
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </x-hrms.table-row-actions>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $tableColspan }}" class="text-center py-8">
                                                    <p class="text-muted mb-0">{{ __('No units found at this level.') }}</p>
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
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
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
