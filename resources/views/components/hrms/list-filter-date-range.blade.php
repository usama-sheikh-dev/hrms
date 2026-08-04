@props([
    'fromWire' => 'dateFrom',
    'toWire' => 'dateTo',
    'fromLabel' => 'From',
    'toLabel' => 'To',
    'fromMaxDate' => null,
    'toMaxDate' => null,
    'compact' => true,
])

@php
    $fromId = 'hrms-date-from-'.str_replace(['.', '[', ']'], '-', $fromWire);
    $toId = 'hrms-date-to-'.str_replace(['.', '[', ']'], '-', $toWire);
    $normalizeMax = static function (?string $value): ?string {
        if (! filled($value)) {
            return null;
        }
        if ($value === 'today' || $value === now()->format('Y-m-d')) {
            return 'today';
        }

        return $value;
    };
    $fromMax = $normalizeMax(is_string($fromMaxDate) ? $fromMaxDate : null);
    $toMax = $normalizeMax(is_string($toMaxDate) ? $toMaxDate : null);
@endphp

<div @class([
    'hrms-list-filter-date-range inline-flex items-center shrink-0 rounded-md border border-slate-200 bg-slate-50/80',
    $compact ? 'gap-1 px-1.5 py-0.5' : 'gap-2 px-2 py-1',
])>
    <div @class([
        'shrink-0 min-w-0',
        $compact ? 'w-[9.5rem] min-w-[9rem] max-w-[10rem]' : 'w-[10.5rem] min-w-[10rem]',
    ])>
        <label class="sr-only" for="{{ $fromId }}">{{ $fromLabel }}</label>
        <input
            type="text"
            id="{{ $fromId }}"
            wire:model.live="{{ $fromWire }}"
            class="form-control hrms-list-filter-control hrms-flatpickr-date-input w-full border-0 bg-transparent shadow-none"
            placeholder="dd-mm-yyyy"
            title="{{ $fromLabel }}"
            autocomplete="off"
            readonly
            @if(filled($fromMax)) data-max-date="{{ $fromMax }}" @endif
        >
    </div>
    <span class="text-slate-400 text-xs font-medium shrink-0 select-none" aria-hidden="true">–</span>
    <div @class([
        'shrink-0 min-w-0',
        $compact ? 'w-[9.5rem] min-w-[9rem] max-w-[10rem]' : 'w-[10.5rem] min-w-[10rem]',
    ])>
        <label class="sr-only" for="{{ $toId }}">{{ $toLabel }}</label>
        <input
            type="text"
            id="{{ $toId }}"
            wire:model.live="{{ $toWire }}"
            class="form-control hrms-list-filter-control hrms-flatpickr-date-input w-full border-0 bg-transparent shadow-none"
            placeholder="dd-mm-yyyy"
            title="{{ $toLabel }}"
            autocomplete="off"
            readonly
            @if(filled($toMax)) data-max-date="{{ $toMax }}" @endif
        >
    </div>
</div>
