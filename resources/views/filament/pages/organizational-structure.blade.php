{{-- Office Structure — Regional / Sub Office list --}}
@php
    use App\Filament\Pages\HrmsOrganizationalStructure;

    $filterWireTarget = 'listSearch,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,setActiveTab,deactivateRecord,activateRecord';
    $hasActiveFilters = $this->hasActiveListFilters();
    $paginator = $this->getTableRecords();
    $isRegional = $this->activeTab === HrmsOrganizationalStructure::TAB_REGIONAL;
    $entityLabel = $isRegional ? __('Regional Office') : __('Sub Office');
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-organizational-structure'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ $dashboardUrl }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
                @if (filled($createUrl ?? null))
                    <div class="btn-list">
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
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

            {{-- Compact tab nav (same pattern as registration_sys Visit Details) --}}
            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$this->activeTab"
                :ariaLabel="__('Office Structure sections')"
                :tabs="[
                    ['id' => HrmsOrganizationalStructure::TAB_REGIONAL, 'label' => __('Regional Office'), 'icon' => 'ti ti-building'],
                    ['id' => HrmsOrganizationalStructure::TAB_SUB, 'label' => __('Sub Office'), 'icon' => 'ti ti-building-community'],
                ]"
            />

            <div class="grid grid-cols-12 gap-x-6 mt-0">
                <div class="col-span-12">
                    <div class="box relative" id="org-structure-box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$statusFilterOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="statusFilter"
                                        placeholder="{{ __('All status') }}"
                                        searchPlaceholder="{{ __('Search status...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-[300px]">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="{{ __('Search name...') }}"
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="{{ __('Reset all filters') }}"
                                    >
                                        <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="box-body" wire:key="org-structure-{{ $this->activeTab }}">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start cursor-pointer select-none" wire:click="sortTableColumn('name')">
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
                                            @unless ($isRegional)
                                                <th class="text-start">{{ __('Regional Office') }}</th>
                                            @endunless
                                            <th class="text-start cursor-pointer select-none" wire:click="sortTableColumn('status')">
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
                                            @if (! empty($showActionsColumn))
                                                <th class="text-start">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($paginator as $row)
                                            <tr wire:key="org-row-{{ $this->activeTab }}-{{ $row->id }}">
                                                <td>
                                                    {{ $isRegional
                                                        ? \App\Support\HrmsOfficeScope::formatOfficeBranchLabel((string) $row->name, 'RO')
                                                        : \App\Support\HrmsOfficeScope::formatOfficeBranchLabel((string) $row->name, 'SO') }}
                                                </td>
                                                @unless ($isRegional)
                                                    <td>
                                                        {{ filled($row->regionalOffice?->name)
                                                            ? \App\Support\HrmsOfficeScope::formatOfficeBranchLabel((string) $row->regionalOffice->name, 'RO')
                                                            : '—' }}
                                                    </td>
                                                @endunless
                                                <td>
                                                    @if ($row->status === 'active')
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                @if (! empty($showActionsColumn))
                                                    <td onclick="event.stopPropagation()">
                                                    @php
                                                        $rowId = (int) $row->id;
                                                        $isActive = $row->status === 'active';
                                                        $hasActions = ($canUpdate ?? false);
                                                    @endphp
                                                    <div
                                                        class="hs-dropdown ti-dropdown relative inline-flex --prevent-on-load-init"
                                                        wire:key="org-structure-dd-{{ $this->activeTab }}-{{ $rowId }}"
                                                        data-table-actions-dropdown
                                                        data-hs-dropdown-strategy="fixed"
                                                    >
                                                        <button
                                                            type="button"
                                                            class="ti-btn ti-btn-sm {{ $hasActions ? 'ti-btn-secondary' : 'ti-btn-secondary bg-light text-textmuted' }} ti-dropdown-toggle hs-dropdown-toggle {{ ! $hasActions ? 'pointer-events-none opacity-60' : '' }}"
                                                            id="dropdownOrgStructure{{ $this->activeTab }}{{ $rowId }}"
                                                            aria-expanded="false"
                                                            @if (! $hasActions) disabled @endif
                                                        >
                                                            {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                        </button>
                                                        @if ($hasActions)
                                                            <ul
                                                                class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                                aria-labelledby="dropdownOrgStructure{{ $this->activeTab }}{{ $rowId }}"
                                                            >
                                                                <li>
                                                                    <a href="{{ $this->editUrl($rowId) }}" class="ti-dropdown-item">
                                                                        <i class="ri-pencil-line me-2"></i>{{ __('Edit') }}
                                                                    </a>
                                                                </li>
                                                                @if ($isActive)
                                                                    <li>
                                                                        <button
                                                                            type="button"
                                                                            class="ti-dropdown-item text-danger text-start w-full"
                                                                            x-data="{ confirmId: 'deactivate-org-{{ $this->activeTab }}-{{ $rowId }}', recordId: {{ $rowId }} }"
                                                                            x-on:click.prevent.stop="
                                                                                const rid = confirmId;
                                                                                const id = recordId;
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
                                                                                    if (e?.detail?.accepted) { $wire.deactivateRecord(id); }
                                                                                };
                                                                                window.addEventListener('confirmation-modal:result', handler);
                                                                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                    id: rid,
                                                                                    title: @js(__('Inactive')),
                                                                                    message: @js(__('Are you sure you want to mark this :entity as inactive? You can still see it when filtering by inactive or all.', ['entity' => strtolower($entityLabel)])),
                                                                                    acceptText: @js(__('Inactive')),
                                                                                    cancelText: @js(__('Cancel')),
                                                                                    acceptIcon: 'ri-forbid-line',
                                                                                    cancelIcon: 'ri-close-line',
                                                                                    variant: 'danger',
                                                                                }}));
                                                                            "
                                                                        >
                                                                            <i class="ri-forbid-line me-2"></i>{{ __('Inactive') }}
                                                                        </button>
                                                                    </li>
                                                                @else
                                                                    <li>
                                                                        <button
                                                                            type="button"
                                                                            class="ti-dropdown-item text-success text-start w-full"
                                                                            x-data="{ confirmId: 'activate-org-{{ $this->activeTab }}-{{ $rowId }}', recordId: {{ $rowId }} }"
                                                                            x-on:click.prevent.stop="
                                                                                const rid = confirmId;
                                                                                const id = recordId;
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
                                                                                    if (e?.detail?.accepted) { $wire.activateRecord(id); }
                                                                                };
                                                                                window.addEventListener('confirmation-modal:result', handler);
                                                                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                    id: rid,
                                                                                    title: @js(__('Active')),
                                                                                    message: @js(__('Are you sure you want to mark this :entity as active? It will be available again in selection lists.', ['entity' => strtolower($entityLabel)])),
                                                                                    acceptText: @js(__('Active')),
                                                                                    cancelText: @js(__('Cancel')),
                                                                                    acceptIcon: 'ri-checkbox-circle-line',
                                                                                    cancelIcon: 'ri-close-line',
                                                                                    variant: 'primary',
                                                                                }}));
                                                                            "
                                                                        >
                                                                            <i class="ri-checkbox-circle-line me-2"></i>{{ __('Active') }}
                                                                        </button>
                                                                    </li>
                                                                @endif
                                                            </ul>
                                                        @endif
                                                    </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ ($isRegional ? 2 : 3) + (! empty($showActionsColumn) ? 1 : 0) }}" class="text-center text-muted py-6">
                                                    {{ __('No records found.') }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            @if ($paginator->hasPages() || $paginator->total() > 0)
                                <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
                                    <div class="text-sm text-muted">
                                        {{ __('Showing :from–:to of :total', [
                                            'from' => $paginator->firstItem() ?? 0,
                                            'to' => $paginator->lastItem() ?? 0,
                                            'total' => $paginator->total(),
                                        ]) }}
                                    </div>
                                    <div>
                                        {{ $paginator->links() }}
                                    </div>
                                </div>
                            @endif
                        </div>

                        <x-hrms.list-tab-loading-overlay wireTarget="setActiveTab" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
