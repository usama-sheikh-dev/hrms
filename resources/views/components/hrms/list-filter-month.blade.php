@props([
    'wireModel' => 'calendarMonth',
    'label' => 'Month',
    'maxMonth' => null,
])

<div class="hrms-list-filter-month shrink-0 w-[10.5rem] min-w-[10rem] max-w-[11rem]">
    <label class="sr-only" for="hrms-month-{{ $wireModel }}">{{ $label }}</label>
    <input
        type="month"
        id="hrms-month-{{ $wireModel }}"
        wire:model.live="{{ $wireModel }}"
        @if(filled($maxMonth)) max="{{ $maxMonth }}" @endif
        class="form-control hrms-list-filter-control w-full"
        title="{{ $label }}"
    >
</div>
