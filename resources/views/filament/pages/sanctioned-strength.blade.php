{{-- Sanctioned Strength — report-style list filters (Leave / registration report pattern) --}}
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
                        @include('filament.pages.hrms-reports.partials.sanctioned-strength-list-filters', [
                            'boxTitle' => $boxTitle,
                            'officeTypeOptions' => $this->officeTypeOptions(),
                            'regionalOfficeOptions' => $showRegionalOffice ? $this->orgRegionalOfficeOptions() : [],
                            'subOfficeOptions' => $showSubOffice ? $this->orgSubOfficeOptions() : [],
                            'postOptions' => $this->postOptions(),
                            'bpsOptions' => $this->bpsOptions(),
                            'quotaOptions' => $this->quotaOptions(),
                            'occupancyOptions' => $this->occupancyOptions(),
                            'showRegionalOffice' => $showRegionalOffice,
                            'showSubOffice' => $showSubOffice,
                            'showReset' => $hasActiveFilters,
                            'regionalWireKey' => $showRegionalOffice ? 'on' : 'off',
                            'subWireKey' => ($showSubOffice ? 'on' : 'off').'-'.($this->orgRegionalOfficeFilter ?: 'none'),
                            'isExporting' => (bool) ($this->isExporting ?? false),
                        ])

                        <div class="box-body" id="hrms-sanctioned-strength-list-box-body">
                            @php
                                $ssSummaryCards = [
                                    [
                                        'key' => 'sanctioned',
                                        'label' => __('Sanctioned'),
                                        'value' => number_format((int) ($summary['sanctioned'] ?? 0)),
                                        'icon' => 'ri-building-4-line',
                                        'tone' => 'slate',
                                        'hint' => __('Approved posts'),
                                    ],
                                    [
                                        'key' => 'filled',
                                        'label' => __('Filled'),
                                        'value' => number_format((int) ($summary['filled'] ?? 0)),
                                        'icon' => 'ri-user-follow-line',
                                        'tone' => 'success',
                                        'hint' => __('Posts occupied'),
                                    ],
                                    [
                                        'key' => 'vacant',
                                        'label' => __('Vacant'),
                                        'value' => number_format((int) ($summary['vacant'] ?? 0)),
                                        'icon' => 'ri-user-unfollow-line',
                                        'tone' => 'warning',
                                        'hint' => __('Posts available'),
                                    ],
                                    [
                                        'key' => 'fillRate',
                                        'label' => __('Fill rate'),
                                        'value' => number_format((float) ($summary['fillRate'] ?? 0), 1).'%',
                                        'icon' => 'ri-pie-chart-2-line',
                                        'tone' => 'primary',
                                        'hint' => __('Filled ÷ sanctioned'),
                                    ],
                                ];
                            @endphp
                            <div class="hrms-ss-summary-cards mb-5" role="group" aria-label="{{ __('Sanctioned strength summary') }}">
                                @foreach ($ssSummaryCards as $card)
                                    <div class="hrms-ss-summary-card hrms-ss-summary-card--{{ $card['tone'] }}">
                                        <div class="hrms-ss-summary-card__icon" aria-hidden="true">
                                            <i class="{{ $card['icon'] }}"></i>
                                        </div>
                                        <div class="hrms-ss-summary-card__body">
                                            <span class="hrms-ss-summary-card__label">{{ $card['label'] }}</span>
                                            <span class="hrms-ss-summary-card__value">{{ $card['value'] }}</span>
                                            <span class="hrms-ss-summary-card__hint">{{ $card['hint'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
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
