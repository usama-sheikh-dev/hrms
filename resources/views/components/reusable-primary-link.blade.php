@props([
    'href',
    'text' => '',
    'icon' => null,
])

<a
    href="{{ $href }}"
    {{ $attributes->class([
        'ti-btn ti-btn-primary btn-wave',
    ]) }}
>
    @if(filled($icon))
        <i class="{{ $icon }} me-1"></i>
    @endif
    {{ $text }}
</a>
