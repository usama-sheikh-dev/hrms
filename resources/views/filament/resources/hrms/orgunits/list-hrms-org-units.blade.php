{{-- Organogram units list (Head, Wings, Directors, …) — same UI as registration_sys institutes / HRMS employees --}}
@php
    $unitsPaginator = $this->getTableRecords();
    $listResourceLevel = $unitViewResourceLevel ?? $orgLevel;
    $resourceClass = \App\Support\HrmsOrganogram::resourceClassForLevel($listResourceLevel);
    $readOnlyList = (bool) ($readOnlyList ?? false);
    $showActions = ! empty($showActionsColumn) && ! $readOnlyList;
    $defaultSortColumn = 'id';
    $defaultSortDirection = 'desc';
    $hasActiveFilters = filled($this->listSearch)
        || (($this->sortColumn ?? $defaultSortColumn) !== $defaultSortColumn
            || ($this->sortDirection ?? $defaultSortDirection) !== $defaultSortDirection)
        || ($this->statusFilter ?? 'all') !== 'all'
        || ($this->officeScopeFilter ?? 'all') !== 'all';

    $statusOptions = [
        ['id' => 'all', 'name' => 'All Status'],
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];

    $unitViewUrl = static function (\Illuminate\Database\Eloquent\Model $row) use ($resourceClass, $readOnlyList): ?string {
        if ($readOnlyList) {
            return null;
        }

        return $resourceClass::getUrl(
            'view',
            array_merge(['record' => $row], \App\Support\HrmsOrganogram::routeParametersForRecord($row))
        );
    };
@endphp

<div data-hrms-org-units-wire="{{ $this->getId() }}">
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
                @elseif (! empty($headSeatsAtCapacity))
                    <div class="btn-list">
                        <span
                            class="ti-btn ti-btn-primary btn-wave opacity-60 pointer-events-none inline-flex items-center"
                            title="{{ __('Seats full') }}"
                        >
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </span>
                    </div>
                @endif
            </div>

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            @if(! empty($organizationTabs) && ! empty($organizationTabLevels))
                {{-- Compact tab nav (Visit Details pattern in registration_sys) --}}
                <div class="grid grid-cols-12 gap-2 mb-1">
                    <div class="col-span-12">
                        <div class="box mb-3">
                            <div class="box-body py-2">
                                <nav
                                    aria-label="{{ __('Organization levels') }}"
                                    class="flex flex-wrap items-center gap-x-2 gap-y-2 sm:gap-x-6 rtl:space-x-reverse"
                                    role="tablist"
                                    id="hrms-organization-tabs"
                                >
                                    @foreach($organizationTabLevels as $orgTab)
                                        @php
                                            $isActiveTab = ($activeOrganizationTabSlug ?? null) === ($orgTab['slug'] ?? null)
                                                || ($orgLevel ?? null) === ($orgTab['level'] ?? null);
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="setActiveOrgLevel(@js($orgTab['slug']))"
                                            wire:loading.attr="disabled"
                                            wire:target="setActiveOrgLevel"
                                            class="py-2 px-1 inline-flex items-center gap-1 text-sm whitespace-nowrap border-b-[3px] transition-colors {{ $isActiveTab ? 'border-primary text-primary font-semibold' : 'border-transparent text-defaulttextcolor dark:text-[#8c9097] dark:text-white/50 hover:text-primary' }}"
                                            role="tab"
                                            aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                                        >
                                            @if(filled($orgTab['icon'] ?? null))
                                                <i class="{{ $orgTab['icon'] }} me-1" aria-hidden="true"></i>
                                            @endif
                                            {{ $orgTab['label'] }}
                                        </button>
                                    @endforeach
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-12 gap-x-6 {{ ! empty($organizationTabs) ? 'mt-0 -mt-2' : 'gap-6 -mt-0' }}">
                <div class="col-span-12">
                    <div class="box {{ ! empty($organizationTabs) ? 'relative' : '' }}">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                @if (! empty($showOfficeTypeColumn))
                                    <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                        <x-reusable-dropdown
                                            :options="$officeScopeFilterOptions"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="officeScopeFilter"
                                            placeholder="{{ __('Office type') }}"
                                            searchPlaceholder="{{ __('Search office type...') }}"
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                @endif
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$statusOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="statusFilter"
                                        placeholder="All Status"
                                        searchPlaceholder="Search status..."
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-[300px]">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="{{ ! empty($showHeadListingColumns) ? __('Search designation or department...') : __('Search by name...') }}"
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

                        <div class="box-body" id="hrms-org-units-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            @if (! empty($showHeadListingColumns))
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('designation')">
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ __('Designation') }}</span>
                                                        @if ($this->getSortDirection('designation') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('designation') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('department')">
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ __('Section/Portfolio') }}</span>
                                                        @if ($this->getSortDirection('department') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('department') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                                @if (! empty($showOfficeTypeColumn))
                                                    <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('officeType')">
                                                        <div class="flex items-center gap-2">
                                                            <span>{{ __('Office type') }}</span>
                                                            @if ($this->getSortDirection('officeType') === 'asc')
                                                                <i class="ri-arrow-up-s-line text-primary"></i>
                                                            @elseif ($this->getSortDirection('officeType') === 'desc')
                                                                <i class="ri-arrow-down-s-line text-primary"></i>
                                                            @else
                                                                <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                            @endif
                                                        </div>
                                                    </th>
                                                @endif
                                            @else
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('name')">
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ __('Name') }}</span>
                                                        @if ($this->getSortDirection('name') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('name') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                                @if (filled($parentColumnLabel ?? null))
                                                    <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('parentName')">
                                                        <div class="flex items-center gap-2">
                                                            <span>{{ $parentColumnLabel }}</span>
                                                            @if ($this->getSortDirection('parentName') === 'asc')
                                                                <i class="ri-arrow-up-s-line text-primary"></i>
                                                            @elseif ($this->getSortDirection('parentName') === 'desc')
                                                                <i class="ri-arrow-down-s-line text-primary"></i>
                                                            @else
                                                                <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                            @endif
                                                        </div>
                                                    </th>
                                                @endif
                                                @if (! empty($showOfficeTypeColumn))
                                                    <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('officeType')">
                                                        <div class="flex items-center gap-2">
                                                            <span>{{ __('Office type') }}</span>
                                                            @if ($this->getSortDirection('officeType') === 'asc')
                                                                <i class="ri-arrow-up-s-line text-primary"></i>
                                                            @elseif ($this->getSortDirection('officeType') === 'desc')
                                                                <i class="ri-arrow-down-s-line text-primary"></i>
                                                            @else
                                                                <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                            @endif
                                                        </div>
                                                    </th>
                                                @endif
                                            @endif
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Status') }}</span>
                                                    @if ($this->getSortDirection('status') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('status') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if ($showActions)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-org-units-table-body-{{ $orgLevel }}"
                                        wire:loading.class="opacity-50"
                                                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,officeScopeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteOrgUnit,activateOrgUnit"
                                    >
                                        @forelse ($unitsPaginator as $unit)
                                            @php
                                                $viewUrl = $unitViewUrl($unit);
                                                $editUrl = (! $readOnlyList && \App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::canEdit($unit))
                                                    ? $resourceClass::getUrl(
                                                        'edit',
                                                        array_merge(['record' => $unit], \App\Support\HrmsOrganogram::routeParametersForRecord($unit))
                                                    )
                                                    : null;
                                                $canDelete = (! $readOnlyList) && \App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::canDelete($unit);
                                                $canEnable = (! $readOnlyList) && \App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::canEnable($unit);
                                            @endphp
                                            <tr
                                                wire:key="hrms-org-unit-row-{{ $unit->id }}"
                                                @class([
                                                    'hover:bg-gray-50 dark:hover:bg-gray-800/50',
                                                    'cursor-pointer' => filled($viewUrl),
                                                ])
                                                @if (filled($viewUrl))
                                                    role="link"
                                                    tabindex="0"
                                                    onclick="window.location.href = @js($viewUrl)"
                                                    onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location.href = @js($viewUrl); }"
                                                @endif
                                            >
                                                <td class="text-start">
                                                    @if (! empty($showHeadListingColumns))
                                                        <div>{{ $unit->listDesignationName ?: '—' }}</div>
                                                    @else
                                                        <div>{{ $unit->name }}</div>
                                                    @endif
                                                </td>
                                                @if (! empty($showHeadListingColumns))
                                                    <td class="text-start">
                                                        <div>{{ $unit->listDepartmentName ?: '—' }}</div>
                                                    </td>
                                                @endif
                                                @if (empty($showHeadListingColumns) && filled($parentColumnLabel ?? null))
                                                    <td>
                                                        @if ($unit->parent)
                                                            <div>{{ $unit->parent->name }}</div>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                @endif
                                                @if (! empty($showOfficeTypeColumn) && (empty($showHeadListingColumns) || in_array($orgLevel, [
                                                    \App\Support\HrmsOrganogram::LEVEL_WING,
                                                    \App\Support\HrmsOrganogram::LEVEL_SECTION,
                                                    \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1,
                                                    \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2,
                                                ], true)))
                                                    <td>
                                                        <span class="{{ \App\Support\HrmsOfficeScope::badgeClasses($unit->officeScope) }}">
                                                            {{ \App\Support\HrmsOfficeScope::label($unit->officeScope) }}
                                                        </span>
                                                    </td>
                                                @endif
                                                <td>
                                                    @if ($unit->status === 'active')
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                @if ($showActions)
                                                    <td @if (filled($viewUrl)) onclick="event.stopPropagation()" @endif>
                                                        <div
                                                            class="hs-dropdown ti-dropdown relative inline-flex --prevent-on-load-init"
                                                            wire:key="hrms-org-unit-dd-{{ $unit->id }}"
                                                            data-table-actions-dropdown
                                                            data-hs-dropdown-strategy="fixed"
                                                        >
                                                            <button
                                                                type="button"
                                                                class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                                                id="dropdownOrg{{ $unit->id }}"
                                                                aria-expanded="false"
                                                            >
                                                                {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                            </button>
                                                            <ul
                                                                class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                                aria-labelledby="dropdownOrg{{ $unit->id }}"
                                                            >
                                                                @if ($viewUrl)
                                                                    <li>
                                                                        <a href="{{ $viewUrl }}" class="ti-dropdown-item">
                                                                            <i class="ri-eye-line me-2"></i>{{ __('View') }}
                                                                        </a>
                                                                    </li>
                                                                @endif
                                                                @if ($editUrl)
                                                                    <li>
                                                                        <a href="{{ $editUrl }}" class="ti-dropdown-item">
                                                                            <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
                                                                        </a>
                                                                    </li>
                                                                @endif
                                                                @if ($canDelete)
                                                                    @php
                                                                        $deleteSingular = \App\Support\HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->level]
                                                                            ?? __('unit');
                                                                    @endphp
                                                                    <li>
                                                                        <button
                                                                            type="button"
                                                                            class="ti-dropdown-item text-danger text-start w-full"
                                                                            x-data="{ confirmId: 'delete-org-{{ $unit->id }}', unitId: {{ $unit->id }} }"
                                                                            x-on:click.prevent.stop="
                                                                                const rid = confirmId;
                                                                                const uid = unitId;
                                                                                const wireId = document.querySelector('[data-hrms-org-units-wire]')?.getAttribute('data-hrms-org-units-wire');
                                                                                const dd = $el.closest('.hs-dropdown');
                                                                                if (dd && window.HSDropdown) {
                                                                                    try {
                                                                                        const inst = window.HSDropdown.getInstance(dd, true);
                                                                                        if (inst && typeof inst.close === 'function') inst.close();
                                                                                    } catch (_) {}
                                                                                }
                                                                                const handler = (e) => {
                                                                                    if (e?.detail?.id !== rid) return;
                                                                                    window.removeEventListener('confirmation-modal:result', handler);
                                                                                    if (!e?.detail?.accepted) return;
                                                                                    const component = (wireId && window.Livewire) ? window.Livewire.find(wireId) : null;
                                                                                    if (component && typeof component.deleteOrgUnit === 'function') {
                                                                                        component.deleteOrgUnit(uid);
                                                                                        return;
                                                                                    }
                                                                                    window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                                                                };
                                                                                window.addEventListener('confirmation-modal:result', handler);
                                                                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                    id: rid,
                                                                                    title: 'Inactive',
                                                                                    message: @js('Are you sure you want to mark this '.strtolower($deleteSingular).' as inactive? You can still see it when filtering by inactive or all.'),
                                                                                    acceptText: 'Inactive',
                                                                                    cancelText: 'Cancel',
                                                                                    variant: 'danger',
                                                                                }}));
                                                                            "
                                                                        >
                                                                            <i class="ri-forbid-line me-2"></i>{{ __('Inactive') }}
                                                                        </button>
                                                                    </li>
                                                                @endif
                                                                @if ($canEnable)
                                                                    @php
                                                                        $activateSingular = \App\Support\HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->level]
                                                                            ?? __('unit');
                                                                    @endphp
                                                                    <li>
                                                                        <button
                                                                            type="button"
                                                                            class="ti-dropdown-item text-success text-start w-full"
                                                                            x-data="{ confirmId: 'activate-org-{{ $unit->id }}', unitId: {{ $unit->id }} }"
                                                                            x-on:click.prevent.stop="
                                                                                const rid = confirmId;
                                                                                const uid = unitId;
                                                                                const wireId = document.querySelector('[data-hrms-org-units-wire]')?.getAttribute('data-hrms-org-units-wire');
                                                                                const dd = $el.closest('.hs-dropdown');
                                                                                if (dd && window.HSDropdown) {
                                                                                    try {
                                                                                        const inst = window.HSDropdown.getInstance(dd, true);
                                                                                        if (inst && typeof inst.close === 'function') inst.close();
                                                                                    } catch (_) {}
                                                                                }
                                                                                const handler = (e) => {
                                                                                    if (e?.detail?.id !== rid) return;
                                                                                    window.removeEventListener('confirmation-modal:result', handler);
                                                                                    if (!e?.detail?.accepted) return;
                                                                                    const component = (wireId && window.Livewire) ? window.Livewire.find(wireId) : null;
                                                                                    if (component && typeof component.activateOrgUnit === 'function') {
                                                                                        component.activateOrgUnit(uid);
                                                                                        return;
                                                                                    }
                                                                                    window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                                                                };
                                                                                window.addEventListener('confirmation-modal:result', handler);
                                                                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                    id: rid,
                                                                                    title: 'Active',
                                                                                    message: @js('Are you sure you want to mark this '.strtolower($activateSingular).' as active? It will be available again in selection lists.'),
                                                                                    acceptText: 'Active',
                                                                                    cancelText: 'Cancel',
                                                                                    variant: 'primary',
                                                                                }}));
                                                                            "
                                                                        >
                                                                            <i class="ri-checkbox-circle-line me-2"></i>{{ __('Active') }}
                                                                        </button>
                                                                    </li>
                                                                @endif
                                                            </ul>
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $tableColspan }}" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No units found at this level.') }}</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,statusFilter,officeScopeFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,deleteOrgUnit,activateOrgUnit"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                :paginator="$unitsPaginator"
                                recordsPerPageModel="tableRecordsPerPage"
                            />
                        </div>

                        @if(! empty($organizationTabs))
                            {{-- Tab switch: covers box-header + table + pagination (Visit Details pattern) --}}
                            <div
                                wire:loading.flex
                                wire:target="setActiveOrgLevel"
                                class="absolute inset-0 flex items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-[1105] pointer-events-auto rounded-sm"
                                aria-live="polite"
                                aria-busy="true"
                            >
                                <div class="flex flex-col items-center gap-2 rounded-md bg-white dark:bg-bodybg px-5 py-3 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                    <span
                                        class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
                                        role="status"
                                        aria-label="{{ __('Loading organization list') }}"
                                    ></span>
                                    <span class="text-sm font-semibold">{{ __('Loading list…') }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
