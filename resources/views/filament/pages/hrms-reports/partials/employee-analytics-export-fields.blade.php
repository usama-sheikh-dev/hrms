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
@endphp

<div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-visible mb-6">
    <div class="box-header border-b border-slate-100 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h5 class="box-title mb-0 font-semibold">{{ __('Export fields') }}</h5>
        </div>
        <div class="flex flex-wrap items-center gap-2 ms-auto">
            <span class="text-[11px] text-slate-400">
                {{ __(':count selected', ['count' => count($this->selectedExportColumns)]) }}
            </span>
            <button type="button" class="ti-btn ti-btn-xs ti-btn-light" wire:click="selectAllExportColumns">{{ __('All') }}</button>
            <button type="button" class="ti-btn ti-btn-xs ti-btn-light" wire:click="resetExportColumns">{{ __('Clear') }}</button>
        </div>
    </div>

    <div class="box-body px-4 py-4">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Left 6: collapsible field sections --}}
            <div class="lg:col-span-6 space-y-2">
                @foreach($groupedColumns as $group => $columns)
                    @php
                        $groupKey = (string) $group;
                        $isOpen = $this->openExportSection === $groupKey;
                        $groupSelectedCount = collect($columns)
                            ->filter(fn (array $col): bool => in_array($col['key'], $this->selectedExportColumns, true))
                            ->count();
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden" wire:key="export-group-{{ md5($groupKey) }}">
                        <button
                            type="button"
                            wire:click="toggleExportSection({{ json_encode($groupKey) }})"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2.5 text-start hover:bg-slate-50 transition-colors"
                        >
                            <span class="text-sm font-semibold text-slate-800">{{ $group }}</span>
                            <span class="flex items-center gap-2 shrink-0">
                                @if($groupSelectedCount > 0)
                                    <span class="text-[11px] font-medium text-primary bg-primary/10 rounded-full px-1.5 py-0.5">
                                        {{ $groupSelectedCount }}
                                    </span>
                                @endif
                                <i @class([
                                    'ri-arrow-down-s-line text-slate-400 text-lg transition-transform',
                                    'rotate-180' => $isOpen,
                                ])></i>
                            </span>
                        </button>

                        @if($isOpen)
                            <div class="border-t border-slate-100 px-3 py-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach($columns as $column)
                                        @php
                                            $checked = in_array($column['key'], $this->selectedExportColumns, true);
                                        @endphp
                                        <label
                                            wire:key="export-col-{{ $column['key'] }}"
                                            @class([
                                                'flex items-center gap-2 rounded-lg border px-2.5 py-2 text-sm cursor-pointer transition-colors',
                                                'border-primary/40 bg-primary/5 text-slate-800' => $checked,
                                                'border-slate-200 bg-slate-50/80 text-slate-700 hover:border-slate-300' => ! $checked,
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
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Right 6: live selected fields --}}
            <div class="lg:col-span-6">
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 h-full min-h-[16rem] flex flex-col">
                    <div class="flex items-center justify-between gap-2 px-3 py-2.5 border-b border-slate-200 bg-white rounded-t-xl">
                        <h6 class="mb-0 text-sm font-semibold text-slate-800">{{ __('Selected fields') }}</h6>
                        <span class="text-[11px] text-slate-400">
                            {{ __(':count selected', ['count' => $selectedColumns->count()]) }}
                        </span>
                    </div>
                    <div class="flex-1 px-3 py-3 space-y-2 overflow-y-auto max-h-[28rem]">
                        @forelse($selectedColumns as $column)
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
                                    class="ti-btn ti-btn-xs ti-btn-light shrink-0"
                                    wire:click="toggleExportColumn({{ json_encode($column['key']) }})"
                                    title="{{ __('Remove') }}"
                                >
                                    <i class="ri-close-line"></i>
                                </button>
                            </div>
                        @empty
                            <div class="h-full flex items-center justify-center text-center text-sm text-slate-400 px-4 py-10">
                                {{ __('Select fields from the sections on the left.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
            <button
                type="button"
                wire:click="applyFilters"
                wire:loading.attr="disabled"
                wire:target="applyFilters"
                class="ti-btn ti-btn-sm ti-btn-primary btn-wave hrms-list-filter-action-btn"
            >
                <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="applyFilters"></i>
                <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="applyFilters"></i>
                {{ __('Create excel sheet') }}
            </button>
        </div>
    </div>
</div>
