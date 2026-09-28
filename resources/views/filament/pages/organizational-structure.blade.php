{{-- Organizational Structure — Regional / Sub Office list --}}
@php
    use App\Filament\Pages\HrmsOrganizationalStructure;

    $filterWireTarget = 'listSearch,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,setActiveTab,deleteRecord';
    $hasActiveFilters = $this->hasActiveListFilters();
    $paginator = $this->getTableRecords();
    $isRegional = $this->activeTab === HrmsOrganizationalStructure::TAB_REGIONAL;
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

            <x-hrms.module-tabs
                :active="$this->activeTab"
                aria-label="{{ __('Organizational Structure sections') }}"
                :tabs="[
                    ['id' => HrmsOrganizationalStructure::TAB_REGIONAL, 'label' => __('Regional Office')],
                    ['id' => HrmsOrganizationalStructure::TAB_SUB, 'label' => __('Sub Office')],
                ]"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box">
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
                                            <th class="text-start">{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($paginator as $row)
                                            <tr wire:key="org-row-{{ $this->activeTab }}-{{ $row->id }}">
                                                <td>{{ $row->name }}</td>
                                                @unless ($isRegional)
                                                    <td>{{ $row->regionalOffice?->name ?? '—' }}</td>
                                                @endunless
                                                <td>
                                                    @if ($row->status === 'active')
                                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge bg-danger/10 text-danger">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="flex items-center gap-2">
                                                        @if ($canUpdate ?? false)
                                                            <a href="{{ $this->editUrl((int) $row->id) }}" class="ti-btn ti-btn-sm ti-btn-soft-primary" title="{{ __('Edit') }}">
                                                                <i class="ri-pencil-line"></i>
                                                            </a>
                                                        @endif
                                                        @if ($canDelete ?? false)
                                                            <button
                                                                type="button"
                                                                class="ti-btn ti-btn-sm ti-btn-soft-danger"
                                                                title="{{ __('Delete') }}"
                                                                wire:click="deleteRecord({{ (int) $row->id }})"
                                                                wire:confirm="{{ __('Are you sure you want to delete this record?') }}"
                                                            >
                                                                <i class="ri-delete-bin-line"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $isRegional ? 3 : 4 }}" class="text-center text-muted py-6">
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
