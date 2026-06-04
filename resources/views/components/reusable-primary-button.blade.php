@props([
    'text' => '',
    'icon' => 'ri-add-line',
])

<button
    type="button"
    {{ $attributes->class([
        'ti-btn ti-btn-primary !border-0 btn-wave hrms-page-create-btn',
    ]) }}
>
    @if(filled($icon))
        <i class="{{ $icon }} me-1"></i>
    @endif
    {{ $text }}
</button>
