{{-- Sanctioned Strength: master-sheet columns (CRUD list layout) --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :dashboard-href="$dashboardUrl"
                class="mb-4 pt-1"
            />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <x-hrms.list-box-header :title="$boxTitle" layout="toolbar" class="overflow-visible">
                            <x-hrms.list-filter-toolbar>
                                <x-slot:fields>
                                    <x-hrms.list-filter-dropdown
                                        :options="$this->occupancyOptions()"
                                        wireModel="occupancyFilter"
                                        placeholder="{{ __('All posts') }}"
                                        searchPlaceholder="{{ __('Search occupancy...') }}"
                                        :compact="true"
                                    />
                                </x-slot:fields>
                                <x-slot:actions>
                                    <x-hrms.list-filter-search
                                        placeholder="{{ __('Search post, BPS…') }}"
                                        wireModel="searchInput"
                                        :compact="true"
                                    />
                                    <x-hrms.list-filter-reset :show="$this->hasActiveListFilters()" />
                                </x-slot:actions>
                            </x-hrms.list-filter-toolbar>
                        </x-hrms.list-box-header>

                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @php
                                $rowsPaginator = $this->getTableRecords();
                                $asOf = $this->detailDataset['asOf'] ?? null;
                                $formatNum = static fn (mixed $v): string => ($v === null || $v === '')
                                    ? '—'
                                    : (is_numeric($v) ? number_format((int) $v) : (string) $v);
                            @endphp

                            @if(filled($asOf))
                                <p class="text-xs text-slate-500 mb-3">
                                    {{ __('As of :date', ['date' => \Illuminate\Support\Carbon::parse($asOf)->format('d M Y')]) }}
                                </p>
                            @endif

                            <div
                                class="data-table-wrapper table-bordered overflow-x-auto relative min-h-[120px]"
                                wire:loading.class="opacity-50"
                                wire:target="searchInput,occupancyFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage"
                            >
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            @php
                                                $cols = [
                                                    ['key' => 'serial', 'label' => __('S.#'), 'align' => 'start'],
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
                                            @foreach($cols as $col)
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
                                                        @if($this->getSortDirection($col['key']) === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif($this->getSortDirection($col['key']) === 'desc')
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
                                        wire:loading.class="opacity-50"
                                        wire:target="searchInput,occupancyFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage"
                                    >
                                        @forelse($rowsPaginator as $row)
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td>{{ $row['serial'] ?? '—' }}</td>
                                                <td class="font-medium">{{ $row['postName'] ?? '—' }}</td>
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
                                                <td colspan="9" class="text-center text-textmuted dark:text-textmuted/50 py-8">
                                                    {{ __('No posts match the selected filters.') }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="searchInput,occupancyFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage"
                                    class="absolute inset-0 hidden items-center justify-center bg-white/60 dark:bg-bodybg/60 z-10"
                                >
                                    <div class="flex flex-col items-center gap-2">
                                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
                                        <span class="text-sm text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Loading...') }}</span>
                                    </div>
                                </div>
                            </div>

                            <x-table-pagination
                                class="hrms-ref-table-pagination"
                                :paginator="$rowsPaginator"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
