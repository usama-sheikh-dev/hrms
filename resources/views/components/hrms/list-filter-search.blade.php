@props([
    'placeholder' => 'Search...',
    'wireModel' => 'listSearch',
    /** Kept for BC; institutes-style search width is always used. */
    'compact' => false,
    'live' => true,
])

{{-- Match registration_sys institutes search: max-w-[300px] sm:w-[300px] --}}
<div {{ $attributes->class(['hrms-list-filter-search relative shrink-0 w-[min(100%,300px)] sm:w-[300px]']) }}>
    <input
        type="search"
        @if($live)
            wire:model.live.debounce.300ms="{{ $wireModel }}"
        @else
            wire:model="{{ $wireModel }}"
        @endif
        class="form-control hrms-list-filter-control pr-12 w-full"
        placeholder="{{ $placeholder }}"
        style="padding: 0.6rem 0.75rem !important;"
    >
</div>
