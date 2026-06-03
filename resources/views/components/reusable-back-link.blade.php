@props([
    'href',
    'text' => 'Back',
    'icon' => 'ri-arrow-left-line',
])

<a
    href="{{ $href }}"
    {{ $attributes->class([
        'ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center justify-center shrink-0',
    ]) }}
>
    <i class="{{ $icon }} me-1"></i>{{ $text }}
</a>
