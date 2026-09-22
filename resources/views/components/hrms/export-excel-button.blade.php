@props([
    'show' => true,
    'target' => 'exportCsv',
    'label' => null,
    'loadingLabel' => null,
    'icon' => 'ri-file-excel-2-line',
    'busy' => false,
])

@php
    $label = $label ?? __('Export Excel');
    $loadingLabel = $loadingLabel ?? __('Exporting…');
    $isBusy = (bool) $busy;
@endphp

@if($show)
    <button
        type="button"
        wire:click="{{ $target }}"
        @if($isBusy) disabled @endif
        wire:loading.delay.none.attr="disabled"
        wire:target="{{ $target }}"
        {{ $attributes->class([
            'ti-btn ti-btn-outline-primary btn-wave shrink-0 whitespace-nowrap inline-flex items-center justify-center',
        ]) }}
    >
        @if($isBusy)
            <i class="ri-loader-4-line animate-spin me-1" aria-hidden="true"></i>
            <span>{{ $loadingLabel }}</span>
        @else
            <i class="{{ $icon }} me-1" wire:loading.delay.none.remove wire:target="{{ $target }}"></i>
            <i class="ri-loader-4-line animate-spin me-1" wire:loading.delay.none wire:target="{{ $target }}"></i>
            <span wire:loading.delay.none.remove wire:target="{{ $target }}">{{ $label }}</span>
            <span wire:loading.delay.none wire:target="{{ $target }}">{{ $loadingLabel }}</span>
        @endif
    </button>
@endif
