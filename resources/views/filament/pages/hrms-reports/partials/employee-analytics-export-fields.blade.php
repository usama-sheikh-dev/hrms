@props([
    'exportColumnCatalog' => [],
])

@php
    $groupedColumns = collect($exportColumnCatalog)->groupBy('group');
    $catalogByKey = collect($exportColumnCatalog)->keyBy('key');
    $selectedColumns = collect($this->selectedExportColumns)
        ->map(fn (string $key) => $catalogByKey->get($key))
        ->filter(fn ($col) => is_array($col))
        ->values();

    // Same icon language as employee profile accordion (ad-accordion-step).
    $exportGroupIcons = [
        __('Personal Information') => 'ri-user-line',
        __('Employment Detail') => 'ri-briefcase-4-line',
        __('Family members') => 'ri-group-line',
        __('Posting/Transfer Details') => 'ri-exchange-line',
        __('Service Records') => 'ri-file-list-3-line',
        __('Extension') => 'ri-calendar-schedule-line',
        __('Death Case') => 'ri-error-warning-line',
        __('Disciplinary Proceedings') => 'ri-scales-3-line',
        __('Deputation Out') => 'ri-share-forward-line',
        __('Education') => 'ri-graduation-cap-line',
        __('Training') => 'ri-presentation-line',
        __('Documents') => 'ri-folder-2-line',
        __('House Requisition') => 'ri-home-4-line',
        __('Medical Reimbursement') => 'ri-heart-pulse-line',
        __('Inactive') => 'ri-user-unfollow-line',
        __('Resource Person / Short Term') => 'ri-user-star-line',
    ];

    $initialOpenKey = (string) ($this->openExportSection ?? '');
    if ($initialOpenKey !== '') {
        $initialOpenKey = 'ea-export-'.md5($initialOpenKey);
    }
@endphp

@include('partials.ad-accordion-styles')

<div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-visible mb-6">
    <div class="box-header border-b border-slate-100 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h5 class="box-title mb-0 font-semibold">{{ __('Export fields') }}</h5>
            <p class="mb-0 mt-0.5 text-xs text-slate-500">
                {{ __('Choose columns to include in the generated sheet.') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 ms-auto">
            <span
                class="inline-flex items-center rounded-full border border-primary/20 bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary whitespace-nowrap"
            >
                {{ __(':count selected', ['count' => count($this->selectedExportColumns)]) }}
            </span>
            <button
                type="button"
                class="ti-btn ti-btn-sm ti-btn-primary btn-wave inline-flex items-center"
                wire:click="selectAllExportColumns"
                wire:loading.delay.none.attr="disabled"
                wire:target="selectAllExportColumns"
            >
                <i class="ri-checkbox-multiple-line me-1" wire:loading.delay.none.remove wire:target="selectAllExportColumns" aria-hidden="true"></i>
                <i class="ri-loader-4-line animate-spin me-1" wire:loading.delay.none wire:target="selectAllExportColumns" aria-hidden="true"></i>
                <span wire:loading.delay.none.remove wire:target="selectAllExportColumns">{{ __('Select all') }}</span>
                <span wire:loading.delay.none wire:target="selectAllExportColumns">{{ __('Selecting…') }}</span>
            </button>
            @if (count($this->selectedExportColumns) > 0)
                <button
                    type="button"
                    class="ti-btn ti-btn-sm ti-btn-outline-secondary btn-wave inline-flex items-center"
                    wire:click="resetExportColumns"
                    wire:loading.delay.none.attr="disabled"
                    wire:target="resetExportColumns"
                >
                    <i class="ri-close-circle-line me-1" wire:loading.delay.none.remove wire:target="resetExportColumns" aria-hidden="true"></i>
                    <i class="ri-loader-4-line animate-spin me-1" wire:loading.delay.none wire:target="resetExportColumns" aria-hidden="true"></i>
                    <span wire:loading.delay.none.remove wire:target="resetExportColumns">{{ __('Clear') }}</span>
                    <span wire:loading.delay.none wire:target="resetExportColumns">{{ __('Clearing…') }}</span>
                </button>
            @endif
        </div>
    </div>

    <div class="box-body ad-page px-4 py-4">
        {{--
          CSS height lock: left accordion defines the row height.
          Right uses lg:h-0 lg:min-h-full so it fills that row without growing it;
          selected list scrolls inside. Works when Livewire morphs this panel in.
        --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:items-stretch">
            {{--
              Lightweight ad-accordion (same look as employee profile).
              Avoid x-hrms.ad-accordion-step here: that component’s @once script often
              does not execute when this panel is Livewire-morphed in after “Show fields”,
              which leaves Alpine broken and x-cloak hiding all panel bodies.
            --}}
            <div class="lg:col-span-6">
                <div
                    class="ad-accordion"
                    wire:ignore.self
                    x-data="{ openKey: @js($initialOpenKey) }"
                >
                    @foreach ($groupedColumns as $group => $columns)
                        @php
                            $groupKey = (string) $group;
                            $stepKey = 'ea-export-'.md5($groupKey);
                            $groupIcon = $exportGroupIcons[$groupKey] ?? 'ri-folder-line';
                            $groupTotal = $columns->count();
                            $groupSelectedCount = collect($columns)
                                ->filter(fn (array $col): bool => in_array($col['key'], $this->selectedExportColumns, true))
                                ->count();
                            $groupSubtitle = $groupSelectedCount > 0
                                ? __(':selected of :total selected', [
                                    'selected' => $groupSelectedCount,
                                    'total' => $groupTotal,
                                ])
                                : __(':total fields · Expand to choose', ['total' => $groupTotal]);
                        @endphp

                        @php
                            $groupFullySelected = $groupTotal > 0 && $groupSelectedCount >= $groupTotal;
                            $groupPartiallySelected = $groupSelectedCount > 0 && $groupSelectedCount < $groupTotal;
                            $toggleGroupTarget = 'toggleExportColumnGroup('.json_encode($groupKey, JSON_UNESCAPED_UNICODE).')';
                        @endphp

                        <div
                            class="ad-step hover:shadow-md transition-shadow duration-200"
                            wire:key="ea-export-step-{{ $stepKey }}"
                            :class="{ 'is-open': openKey === @js($stepKey) }"
                        >
                            <button
                                type="button"
                                class="ad-step-head hover:bg-defaultbackground/60 dark:hover:bg-bodybg transition-colors duration-150"
                                x-on:click="openKey = openKey === @js($stepKey) ? '' : @js($stepKey)"
                                :aria-expanded="(openKey === @js($stepKey)).toString()"
                            >
                                <div class="ad-step-num" aria-hidden="true">
                                    <i class="{{ $groupIcon }} text-sm leading-none"></i>
                                </div>
                                <div class="ad-step-title-wrap">
                                    <div class="ad-step-title">{{ $group }}</div>
                                    <div class="ad-step-sub">
                                        <span>{{ $groupSubtitle }}</span>
                                    </div>
                                </div>
                                <svg class="ad-chevron" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>

                            <div
                                class="ad-step-panel"
                                x-show="openKey === @js($stepKey)"
                                x-cloak
                            >
                                <div class="ad-step-body-inner">
                                    <label
                                        class="mb-3 inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm text-slate-700 cursor-pointer select-none hover:border-slate-300"
                                        wire:key="ea-group-all-{{ $stepKey }}-{{ $groupSelectedCount }}-{{ $groupTotal }}"
                                        wire:loading.class="opacity-60 pointer-events-none"
                                        wire:target="{{ $toggleGroupTarget }}"
                                    >
                                        <input
                                            type="checkbox"
                                            class="rounded border-slate-300 text-primary focus:ring-primary"
                                            @checked($groupFullySelected)
                                            x-data
                                            x-init="$el.indeterminate = @js($groupPartiallySelected)"
                                            wire:click.prevent="toggleExportColumnGroup({{ json_encode($groupKey) }})"
                                            wire:loading.delay.none.attr="disabled"
                                            wire:target="{{ $toggleGroupTarget }}"
                                        >
                                        <span class="leading-snug font-medium">{{ __('Select all') }}</span>
                                        <span
                                            class="text-xs text-slate-400"
                                            wire:loading.delay.none
                                            wire:target="{{ $toggleGroupTarget }}"
                                        >{{ __('Updating…') }}</span>
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach ($columns as $column)
                                            @php
                                                $checked = in_array($column['key'], $this->selectedExportColumns, true);
                                            @endphp
                                            <label
                                                wire:key="export-col-{{ $column['key'] }}"
                                                @class([
                                                    'flex items-center gap-2 rounded-lg border px-2.5 py-2 text-sm cursor-pointer transition-colors',
                                                    'border-primary/40 bg-primary/5 text-slate-800' => $checked,
                                                    'border-slate-200 bg-white text-slate-700 hover:border-slate-300' => ! $checked,
                                                ])
                                            >
                                                <input
                                                    type="checkbox"
                                                    value="{{ $column['key'] }}"
                                                    wire:model.live="selectedExportColumns"
                                                    class="rounded border-slate-300 text-primary focus:ring-primary"
                                                >
                                                <span class="leading-snug">{{ $column['label'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Right 6: same height as accordion row; empty keeps size; overflow scrolls. --}}
            <div class="lg:col-span-6 w-full min-w-0 min-h-[24rem] lg:h-0 lg:min-h-full flex flex-col">
                <div
                    class="rounded-xl border border-slate-200 bg-slate-50/60 flex flex-col relative overflow-hidden w-full flex-1 min-h-0 h-full"
                >
                    <div class="flex items-center justify-between gap-2 px-3 py-2.5 border-b border-slate-200 bg-white rounded-t-xl shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span
                                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                aria-hidden="true"
                            >
                                <i class="ri-checkbox-multiple-line text-sm leading-none"></i>
                            </span>
                            <h6 class="mb-0 text-sm font-semibold text-slate-800 truncate">{{ __('Selected Fields') }}</h6>
                        </div>
                        <span
                            class="inline-flex items-center rounded-full border border-primary/20 bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary whitespace-nowrap"
                        >
                            {{ __(':count selected', ['count' => $selectedColumns->count()]) }}
                        </span>
                    </div>
                    <div class="relative flex-1 min-h-0 overflow-hidden">
                        <div class="absolute inset-0 px-3 py-3 space-y-2 overflow-y-auto overscroll-contain">
                            @forelse ($selectedColumns as $column)
                                <div
                                    wire:key="export-selected-{{ $column['key'] }}"
                                    class="flex items-center justify-between gap-2 rounded-lg border border-primary/30 bg-white px-2.5 py-2 text-sm text-slate-800"
                                >
                                    <div class="min-w-0">
                                        <span class="font-medium">{{ $column['label'] }}</span>
                                        <div class="text-[11px] text-slate-400 truncate">{{ $column['group'] }}</div>
                                    </div>
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-xs ti-btn-light shrink-0 inline-flex items-center justify-center"
                                        wire:click="toggleExportColumn({{ json_encode($column['key']) }})"
                                        title="{{ __('Remove') }}"
                                        aria-label="{{ __('Remove') }}"
                                    >
                                        <i class="ri-delete-bin-line text-base text-danger" aria-hidden="true"></i>
                                    </button>
                                </div>
                            @empty
                                <div class="h-full flex items-center justify-center text-center text-sm text-slate-400 px-4 py-10">
                                    {{ __('Select fields from the sections on the left.') }}
                                </div>
                            @endforelse
                        </div>

                        <x-hrms.list-tab-loading-overlay
                            wireTarget="selectedExportColumns,toggleExportColumn,selectAllExportColumns,toggleExportColumnGroup,resetExportColumns"
                            :message="__('Updating selected fields…')"
                            :aria-label="__('Updating selected fields')"
                            class="rounded-b-xl"
                        />
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
            <button
                type="button"
                wire:click="applyFilters"
                wire:loading.delay.none.attr="disabled"
                wire:target="applyFilters"
                class="ti-btn ti-btn-sm ti-btn-primary btn-wave inline-flex items-center gap-1.5"
                @disabled(count($this->selectedExportColumns) === 0)
            >
                <i class="ri-file-excel-2-line me-0" wire:loading.delay.none.remove wire:target="applyFilters" aria-hidden="true"></i>
                <i class="ri-loader-4-line animate-spin me-0" wire:loading.delay.none wire:target="applyFilters" aria-hidden="true"></i>
                <span wire:loading.delay.none.remove wire:target="applyFilters">{{ __('Generate Sheet') }}</span>
                <span wire:loading.delay.none wire:target="applyFilters">{{ __('Generating…') }}</span>
            </button>
        </div>
    </div>
</div>
