{{-- Sanctioned Strength — same list UI as deputy-directors / org-units --}}
@php
    $rowsPaginator = $this->getTableRecords();
    $summary = $this->detailDataset['summary'] ?? [];
    $summarySanctioned = (int) ($summary['sanctioned'] ?? 0);
    $summaryFilled = (int) ($summary['filled'] ?? 0);
    $summaryVacant = (int) ($summary['vacant'] ?? 0);
    $formatNum = static fn (mixed $v): string => ($v === null || $v === '')
        ? '—'
        : (is_numeric($v) ? number_format((int) $v) : (string) $v);
    $filterWireTarget = 'searchInput,postFilter,bpsFilter,quotaFilter,occupancyFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage';
    $hasActiveFilters = $this->hasActiveListFilters();

    $cols = [
        ['key' => 'postName', 'label' => __('Name of Post'), 'align' => 'start'],
        ['key' => 'bps', 'label' => __('BPS'), 'align' => 'center'],
        ['key' => 'sanctioned', 'label' => __('Sanctioned Post'), 'align' => 'center'],
        ['key' => 'regular', 'label' => __('Regular'), 'align' => 'center'],
        ['key' => 'deputation', 'label' => __('Deputation'), 'align' => 'center'],
        ['key' => 'filled', 'label' => __('Filled'), 'align' => 'center'],
        ['key' => 'vacant', 'label' => __('Vacant'), 'align' => 'center'],
        ['key' => 'actualRegularStrength', 'label' => __('Actual Regular Strength'), 'align' => 'center'],
    ];
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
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
            </div>

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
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
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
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
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$this->quotaOptions()"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="quotaFilter"
                                        placeholder="{{ __('Regular / Deputation') }}"
                                        searchPlaceholder="{{ __('Search...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <x-reusable-dropdown
                                        :options="$this->occupancyOptions()"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="occupancyFilter"
                                        placeholder="{{ __('Filled / Vacant') }}"
                                        searchPlaceholder="{{ __('Search...') }}"
                                        :reactive="true"
                                        colSpan=""
                                    />
                                </div>
                                <div class="relative w-full max-w-[300px] sm:w-[300px]">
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
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="{{ __('Reset all filters') }}"
                                    >
                                        <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="box-body" id="hrms-sanctioned-strength-list-box-body">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                                <div class="rounded-lg border border-defaultborder dark:border-defaultborder/20 bg-light dark:bg-bodybg px-4 py-3">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-defaulttextcolor/70 mb-1">{{ __('Total') }}</p>
                                    <p class="text-2xl font-bold text-defaulttextcolor mb-0">{{ number_format($summarySanctioned) }}</p>
                                </div>
                                <div class="rounded-lg border border-defaultborder dark:border-defaultborder/20 bg-light dark:bg-bodybg px-4 py-3">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-defaulttextcolor/70 mb-1">{{ __('Filled') }}</p>
                                    <p class="text-2xl font-bold text-primary mb-0">{{ number_format($summaryFilled) }}</p>
                                </div>
                                <div class="rounded-lg border border-defaultborder dark:border-defaultborder/20 bg-light dark:bg-bodybg px-4 py-3">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-defaulttextcolor/70 mb-1">{{ __('Vacant') }}</p>
                                    <p class="text-2xl font-bold text-warning mb-0">{{ number_format($summaryVacant) }}</p>
                                </div>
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
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($rowsPaginator as $row)
                                            <tr
                                                wire:key="hrms-ss-row-{{ $row['postName'] ?? '' }}-{{ $row['bps'] ?? '' }}-{{ $loop->index }}"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50"
                                            >
                                                <td class="text-start">
                                                    <div>{{ $row['postName'] ?? '—' }}</div>
                                                </td>
                                                <td class="text-center">{{ filled($row['bps'] ?? null) ? $row['bps'] : '—' }}</td>
                                                <td class="text-center">{{ $formatNum($row['sanctioned'] ?? null) }}</td>
                                                <td class="text-center">{{ $formatNum($row['regular'] ?? null) }}</td>
                                                <td class="text-center">{{ $formatNum($row['deputation'] ?? null) }}</td>
                                                <td class="text-center text-success">{{ $formatNum($row['filled'] ?? null) }}</td>
                                                <td class="text-center text-warning">{{ $formatNum($row['vacant'] ?? null) }}</td>
                                                <td class="text-center">{{ $formatNum($row['actualRegularStrength'] ?? null) }}</td>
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
