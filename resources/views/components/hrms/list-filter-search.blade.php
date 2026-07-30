@props([
    'placeholder' => 'Search...',
    'wireModel' => 'listSearch',
    'compact' => false,
    'live' => true,
])

<div @class([
    'hrms-list-filter-search relative shrink-0',
    $compact ? 'w-full min-w-[12rem] max-w-[20rem] sm:w-[20rem] shrink-0' : 'w-full max-w-[300px] sm:w-[300px]',
])>
    <input
        type="search"
        @if($live)
            wire:model.live.debounce.300ms="{{ $wireModel }}"
        @else
            wire:model="{{ $wireModel }}"
        @endif
        class="form-control hrms-list-filter-control pr-8 w-full"
        placeholder="{{ $placeholder }}"
    >
</div>
