@props([
    'href',
    'text' => 'Cancel',
    'icon' => 'ri-close-line',
])

<a
    href="{{ $href }}"
    {{ $attributes->class([
        'ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm shrink-0',
    ]) }}
>
    <i class="{{ $icon }} me-1"></i>{{ $text }}
</a>
