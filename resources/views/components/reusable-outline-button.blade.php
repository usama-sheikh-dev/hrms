@props([
    'type' => 'button',
    'text' => '',
    'icon' => null,
])

<button
    type="{{ $type }}"
    {{ $attributes->class([
        'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center shrink-0',
    ]) }}
>
    @if(filled($icon))
        <i class="{{ $icon }} me-1"></i>
    @endif
    {{ $text }}
</button>
