@props([
    'wireModel' => 'reportDay',
    'label' => 'Date',
    'maxDate' => null,
])

<div class="hrms-list-filter-single-date shrink-0 w-[8.5rem] min-w-[8rem] max-w-[8.5rem]">
    <label class="sr-only" for="hrms-single-date-{{ $wireModel }}">{{ $label }}</label>
    <input
        type="date"
        id="hrms-single-date-{{ $wireModel }}"
        wire:model.live="{{ $wireModel }}"
        @if(filled($maxDate)) max="{{ $maxDate }}" @endif
        class="form-control hrms-list-filter-control w-full"
        title="{{ $label }}"
    >
</div>
