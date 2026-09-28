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

<div class="hrms-ui-ref">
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
                        <div class="hrms-workforce-analytics-filters">
                            <x-hrms.list-box-header
                                :title="$boxTitle"
                                layout="stacked-toolbar"
                                class="overflow-visible border-b border-slate-200 pb-0"
                            />

                            <div class="hrms-employee-advanced-search bg-slate-50/70">
                                <div class="hrms-employee-advanced-search__body px-4 py-4 md:px-5 md:py-5 space-y-4">
                                    <div class="hrms-employee-advanced-search__grid">
                                        <x-hrms.list-filter-dropdown
                                            :options="$this->officeTypeOptions()"
                                            wireModel="officeTypeFilter"
                                            :placeholder="__('All office types')"
                                            :searchPlaceholder="__('Search office types...')"
                                            :label="__('Office type')"
                                            :fullWidth="true"
                                        />

                                        <div wire:key="ss-filter-regional-{{ $showRegionalOffice ? 'on' : 'off' }}">
                                            <x-hrms.list-filter-dropdown
                                                :options="$showRegionalOffice ? $this->orgRegionalOfficeOptions() : []"
                                                wireModel="orgRegionalOfficeFilter"
                                                :placeholder="__('All regional offices')"
                                                :searchPlaceholder="__('Search regional offices...')"
                                                :label="__('Regional office')"
                                                :fullWidth="true"
                                                :disabled="! $showRegionalOffice"
                                            />
                                        </div>

                                        <div wire:key="ss-filter-sub-{{ $showSubOffice ? 'on' : 'off' }}-{{ $this->orgRegionalOfficeFilter }}">
                                            <x-hrms.list-filter-dropdown
                                                :options="$showSubOffice ? $this->orgSubOfficeOptions() : []"
                                                wireModel="orgSubOfficeFilter"
                                                :placeholder="__('All sub offices')"
                                                :searchPlaceholder="__('Search sub offices...')"
                                                :label="__('Sub office')"
                                                :fullWidth="true"
                                                :disabled="! $showSubOffice"
                                            />
                                        </div>

                                        <x-hrms.list-filter-dropdown
                                            :options="$this->postOptions()"
                                            wireModel="postFilter"
                                            :placeholder="__('All posts')"
                                            :searchPlaceholder="__('Search posts...')"
                                            :label="__('Post')"
                                            :fullWidth="true"
                                        />

                                        <x-hrms.list-filter-dropdown
                                            :options="$this->bpsOptions()"
                                            wireModel="bpsFilter"
                                            :placeholder="__('All BPS')"
                                            :searchPlaceholder="__('Search BPS...')"
                                            :label="__('BPS')"
                                            :fullWidth="true"
                                        />

                                        <x-hrms.list-filter-dropdown
                                            :options="$this->quotaOptions()"
                                            wireModel="quotaFilter"
                                            :placeholder="__('All quotas')"
                                            :searchPlaceholder="__('Search...')"
                                            :label="__('Quota')"
                                            :fullWidth="true"
                                        />

                                        <x-hrms.list-filter-dropdown
                                            :options="$this->occupancyOptions()"
                                            wireModel="occupancyFilter"
                                            :placeholder="__('All occupancy')"
                                            :searchPlaceholder="__('Search...')"
                                            :label="__('Occupancy')"
                                            :fullWidth="true"
                                        />

                                        <div class="hrms-list-filter-multiselect hrms-list-filter-select w-full min-w-0 max-w-none" wire:key="ss-filter-search">
                                            <label class="ti-form-label">{{ __('Search') }}</label>
                                            <input
                                                type="search"
                                                wire:model.live.debounce.300ms="searchInput"
                                                class="ti-form-input form-control w-full"
                                                placeholder="{{ __('Search post, BPS…') }}"
                                            >
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-start gap-2 pt-1">
                                        <x-hrms.list-filter-reset :show="$hasActiveFilters" />
                                    </div>
                                </div>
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
