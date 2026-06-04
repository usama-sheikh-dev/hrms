@props([
    'placeholder' => 'Search...',
    'wireModel' => 'listSearch',
    'compact' => false,
])

<div @class([
    'relative shrink-0',
    $compact ? 'w-[14rem] min-w-[12rem] max-w-[14rem]' : 'w-full max-w-[300px] sm:w-[300px]',
])>
    <input
        type="search"
        wire:model.live.debounce.300ms="{{ $wireModel }}"
        class="form-control pr-12 w-full"
        placeholder="{{ $placeholder }}"
        style="padding: 0.6rem 0.75rem !important;"
    >
</div>
