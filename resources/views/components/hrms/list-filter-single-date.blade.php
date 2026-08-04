@props([
    'wireModel' => 'reportDay',
    'label' => 'Date',
    'maxDate' => null,
])

@php
    $inputId = 'hrms-single-date-'.str_replace(['.', '[', ']'], '-', $wireModel);
    $maxAttr = null;
    if (filled($maxDate)) {
        $maxAttr = $maxDate === 'today' || $maxDate === now()->format('Y-m-d')
            ? 'today'
            : $maxDate;
    }
@endphp

<div class="hrms-list-filter-single-date shrink-0 w-[9.5rem] min-w-[9rem] max-w-[10rem]">
    <label class="sr-only" for="{{ $inputId }}">{{ $label }}</label>
    <input
        type="text"
        id="{{ $inputId }}"
        wire:model.live="{{ $wireModel }}"
        class="form-control hrms-list-filter-control hrms-flatpickr-date-input w-full"
        placeholder="dd-mm-yyyy"
        title="{{ $label }}"
        autocomplete="off"
        readonly
        @if(filled($maxAttr)) data-max-date="{{ $maxAttr }}" @endif
    >
</div>
