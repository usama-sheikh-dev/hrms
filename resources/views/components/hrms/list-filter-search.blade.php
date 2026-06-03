@props([
    'placeholder' => 'Search...',
    'wireModel' => 'listSearch',
])

<div class="relative w-full max-w-[300px] sm:w-[300px] shrink-0">
    <input
        type="search"
        wire:model.live.debounce.300ms="{{ $wireModel }}"
        class="form-control pr-12 w-full"
        placeholder="{{ $placeholder }}"
        style="padding: 0.6rem 0.75rem !important;"
    >
</div>
