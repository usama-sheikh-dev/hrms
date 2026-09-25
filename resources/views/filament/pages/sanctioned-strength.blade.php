{{-- Sanctioned Strength — same list UI as employees / leave / org-units --}}
@php
    $rowsPaginator = $this->getTableRecords();
    $summary = $this->detailDataset['summary'] ?? [
        'sanctioned' => 0,
        'filled' => 0,
        'vacant' => 0,
        'fillRate' => 0.0,
    ];
    $filterWireTarget = 'searchInput,postFilter,bpsFilter,quotaFilter,occupancyFilter,officeTypeFilter,orgRegionalOfficeFilter,orgSubOfficeFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage';
    $hasActiveFilters = $this->hasActiveListFilters();
    $showRegionalOffice = $this->showRegionalOfficeFilter();
    $showSubOffice = $this->showSubOfficeFilter();
    $formatNum = static fn (mixed $v): string => ($v === null || $v === '')
        ? '—'
        : (is_numeric($v) ? number_format((int) $v) : (string) $v);

    $cols = [
        ['key' => 'postName', 'label' => __('Name'), 'align' => 'start'],
        ['key' => 'bps', 'label' => __('BPS'), 'align' => 'center'],
        ['key' => 'sanctioned', 'label' => __('Sanctioned'), 'align' => 'center'],
        ['key' => 'regular', 'label' => __('Regular'), 'align' => 'center'],
        ['key' => 'deputation', 'label' => __('Deputation'), 'align' => 'center'],
        ['key' => 'filled', 'label' => __('Filled'), 'align' => 'center'],
        ['key' => 'vacant', 'label' => __('Vacant'), 'align' => 'center'],
        ['key' => 'actualRegularStrength', 'label' => __('Actual Regular'), 'align' => 'center'],
    ];
@endphp

<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ $dashboardUrl }}">{{ __('Dashboard') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-2 sm:gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                <div class="w-[160px] min-w-[140px] max-w-[180px] shrink-0 relative" wire:ignore wire:key="ss-filter-office-type">
                                    <x-reusable-dropdown
                                        :options="$this->officeTypeOptions()"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="officeTypeFilter"
                                        placeholder="{{ __('All office types') }}"
                                        searchPlaceholder="{{ __('Search office types...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                @if($showRegionalOffice)
                                    <div class="w-[180px] min-w-[160px] max-w-[200px] shrink-0 relative" wire:ignore wire:key="ss-filter-regional-{{ $this->officeTypeFilter }}">
                                        <x-reusable-dropdown
                                            :options="$this->orgRegionalOfficeOptions()"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="orgRegionalOfficeFilter"
                                            placeholder="{{ __('All regional offices') }}"
                                            searchPlaceholder="{{ __('Search regional offices...') }}"
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                @endif
                                @if($showSubOffice)
                                    <div class="w-[180px] min-w-[160px] max-w-[200px] shrink-0 relative" wire:ignore wire:key="ss-filter-sub-{{ $this->orgRegionalOfficeFilter }}">
                                        <x-reusable-dropdown
                                            :options="$this->orgSubOfficeOptions()"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="orgSubOfficeFilter"
                                            placeholder="{{ __('All sub offices') }}"
                                            searchPlaceholder="{{ __('Search sub offices...') }}"
                                            :reactive="true"
                                            colSpan=""
                                        />
                                    </div>
                                @endif
                                <div class="w-[160px] min-w-[140px] max-w-[180px] shrink-0 relative" wire:ignore wire:key="ss-filter-post">
                                    <x-reusable-dropdown
                                        :options="$this->postOptions()"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="postFilter"
                                        placeholder="{{ __('All posts') }}"
                                        searchPlaceholder="{{ __('Search posts...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="w-[120px] min-w-[110px] max-w-[140px] shrink-0 relative" wire:ignore wire:key="ss-filter-bps">
                                    <x-reusable-dropdown
                                        :options="$this->bpsOptions()"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="bpsFilter"
                                        placeholder="{{ __('All BPS') }}"
                                        searchPlaceholder="{{ __('Search BPS...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="w-[150px] min-w-[140px] max-w-[170px] shrink-0 relative" wire:ignore wire:key="ss-filter-quota">
                                    <x-reusable-dropdown
                                        :options="$this->quotaOptions()"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="quotaFilter"
                                        placeholder="{{ __('All quotas') }}"
                                        searchPlaceholder="{{ __('Search...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="w-[150px] min-w-[140px] max-w-[170px] shrink-0 relative" wire:ignore wire:key="ss-filter-occupancy">
                                    <x-reusable-dropdown
                                        :options="$this->occupancyOptions()"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="occupancyFilter"
                                        placeholder="{{ __('All occupancy') }}"
                                        searchPlaceholder="{{ __('Search...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-full max-w-[260px] sm:w-[240px] shrink-0" wire:key="ss-filter-search">
                                    <input
                                        type="search"
                                        wire:model.live.debounce.300ms="searchInput"
                                        class="form-control pr-12 w-full"
                                        placeholder="{{ __('Search post, BPS…') }}"
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                @if ($hasActiveFilters)
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                                        title="{{ __('Reset all filters') }}"
                                    >
                                        <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="box-body" id="hrms-sanctioned-strength-list-box-body">
                            <div class="flex flex-wrap items-center gap-2 mb-4">
                                <span class="badge bg-secondary/10 text-secondary">
                                    {{ __('Sanctioned') }}: {{ number_format((int) ($summary['sanctioned'] ?? 0)) }}
                                </span>
                                <span class="badge bg-success/10 text-success">
                                    {{ __('Filled') }}: {{ number_format((int) ($summary['filled'] ?? 0)) }}
                                </span>
                                <span class="badge bg-warning/10 text-warning">
                                    {{ __('Vacant') }}: {{ number_format((int) ($summary['vacant'] ?? 0)) }}
                                </span>
                                <span class="badge bg-primary/10 text-primary">
                                    {{ __('Fill rate') }}: {{ number_format((float) ($summary['fillRate'] ?? 0), 1) }}%
                                </span>
                            </div>

                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            @foreach ($cols as $col)
                                                <th
                                                    @class([
                                                        'text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700',
                                                        $col['align'] === 'center' ? 'text-center' : 'text-start',
                                                    ])
                                                    wire:click="sortTableColumn('{{ $col['key'] }}')"
                                                >
                                                    <div @class([
                                                        'flex items-center gap-2',
                                                        $col['align'] === 'center' ? 'justify-center' : '',
                                                    ])>
                                                        <span>{{ $col['label'] }}</span>
                                                        @if ($this->getSortDirection($col['key']) === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection($col['key']) === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-sanctioned-strength-table-body"
                                        wire:loading.class="opacity-60"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($rowsPaginator as $row)
                                            @php
                                                $filledVal = $row['filled'] ?? null;
                                                $vacantVal = $row['vacant'] ?? null;
                                                $filledNum = is_numeric($filledVal) ? (int) $filledVal : null;
                                                $vacantNum = is_numeric($vacantVal) ? (int) $vacantVal : null;
                                            @endphp
                                            <tr
                                                wire:key="hrms-ss-row-{{ $row['postName'] ?? '' }}-{{ $row['bps'] ?? '' }}-{{ $loop->index }}"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                                            >
                                                <td class="text-start font-medium">
                                                    <div>{{ $row['postName'] ?? '—' }}</div>
                                                </td>
                                                <td class="text-center">
                                                    @if(filled($row['bps'] ?? null))
                                                        <span class="badge bg-secondary/10 text-secondary">{{ $row['bps'] }}</span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="text-center tabular-nums">{{ $formatNum($row['sanctioned'] ?? null) }}</td>
                                                <td class="text-center tabular-nums">{{ $formatNum($row['regular'] ?? null) }}</td>
                                                <td class="text-center tabular-nums">{{ $formatNum($row['deputation'] ?? null) }}</td>
                                                <td class="text-center">
                                                    @if($filledNum !== null)
                                                        <span class="badge bg-success/10 text-success">{{ number_format($filledNum) }}</span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($vacantNum !== null)
                                                        <span class="badge bg-warning/10 text-warning">{{ number_format($vacantNum) }}</span>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="text-center tabular-nums">{{ $formatNum($row['actualRegularStrength'] ?? null) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center py-4">
                                                    <p class="text-muted mb-0">{{ __('No posts match the selected filters.') }}</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="{{ $filterWireTarget }}"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                :paginator="$rowsPaginator"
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
