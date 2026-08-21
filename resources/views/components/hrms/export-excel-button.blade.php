@props([
    'show' => true,
    'target' => 'exportCsv',
    'label' => null,
    'loadingLabel' => null,
    'icon' => 'ri-file-excel-2-line',
])

@php
    $label = $label ?? __('Export Excel');
    $loadingLabel = $loadingLabel ?? __('Exporting…');
@endphp

@if($show)
    <button
        type="button"
        wire:click="{{ $target }}"
        wire:loading.attr="disabled"
        wire:target="{{ $target }}"
        {{ $attributes->class([
            'ti-btn ti-btn-outline-primary btn-wave shrink-0 whitespace-nowrap inline-flex items-center justify-center',
        ]) }}
    >
        <i class="{{ $icon }} me-1" wire:loading.remove wire:target="{{ $target }}"></i>
        <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="{{ $target }}"></i>
        <span wire:loading.remove wire:target="{{ $target }}">{{ $label }}</span>
        <span wire:loading wire:target="{{ $target }}">{{ $loadingLabel }}</span>
    </button>
@endif
