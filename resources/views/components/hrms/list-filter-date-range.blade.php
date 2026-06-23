@props([
    'fromWire' => 'dateFrom',
    'toWire' => 'dateTo',
    'fromLabel' => 'From',
    'toLabel' => 'To',
    'fromMaxDate' => null,
    'toMaxDate' => null,
    'compact' => true,
])

<div @class([
    'hrms-list-filter-date-range inline-flex items-center shrink-0 rounded-md border border-slate-200 bg-slate-50/80',
    $compact ? 'gap-1 px-1.5 py-0.5' : 'gap-2 px-2 py-1',
])>
    <div @class([
        'shrink-0',
        $compact ? 'w-[8.5rem] min-w-[8rem] max-w-[8.5rem]' : 'w-[10.5rem] min-w-[10rem]',
    ])>
        <label class="sr-only" for="hrms-date-from-{{ $fromWire }}">{{ $fromLabel }}</label>
        <input
            type="date"
            id="hrms-date-from-{{ $fromWire }}"
            wire:model.live="{{ $fromWire }}"
            @if(filled($fromMaxDate)) max="{{ $fromMaxDate }}" @endif
            class="form-control hrms-list-filter-control w-full border-0 bg-transparent shadow-none"
            title="{{ $fromLabel }}"
        >
    </div>
    <span class="text-slate-400 text-xs font-medium shrink-0 select-none" aria-hidden="true">–</span>
    <div @class([
        'shrink-0',
        $compact ? 'w-[8.5rem] min-w-[8rem] max-w-[8.5rem]' : 'w-[10.5rem] min-w-[10rem]',
    ])>
        <label class="sr-only" for="hrms-date-to-{{ $toWire }}">{{ $toLabel }}</label>
        <input
            type="date"
            id="hrms-date-to-{{ $toWire }}"
            wire:model.live="{{ $toWire }}"
            @if(filled($toMaxDate)) max="{{ $toMaxDate }}" @endif
            class="form-control hrms-list-filter-control w-full border-0 bg-transparent shadow-none"
            title="{{ $toLabel }}"
        >
    </div>
</div>
