@props([
    'fromWire' => 'dateFrom',
    'toWire' => 'dateTo',
    'fromLabel' => 'From',
    'toLabel' => 'To',
])

<div class="flex items-center gap-2 shrink-0">
    <div class="w-[10.5rem] min-w-[10rem]">
        <input
            type="date"
            wire:model.live="{{ $fromWire }}"
            class="form-control w-full text-sm"
            placeholder="{{ $fromLabel }}"
            aria-label="{{ $fromLabel }}"
            style="padding: 0.6rem 0.75rem !important;"
        >
    </div>
    <span class="text-textmuted text-xs shrink-0" aria-hidden="true">—</span>
    <div class="w-[10.5rem] min-w-[10rem]">
        <input
            type="date"
            wire:model.live="{{ $toWire }}"
            class="form-control w-full text-sm"
            placeholder="{{ $toLabel }}"
            aria-label="{{ $toLabel }}"
            style="padding: 0.6rem 0.75rem !important;"
        >
    </div>
</div>
