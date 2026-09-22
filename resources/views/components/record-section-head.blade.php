@props([
    'icon' => 'ri-file-list-3-line',
    'title',
    'subtitle' => null,
])

<div {{ $attributes->class('ir-card-head') }}>
    <div class="icon">
        <i class="{{ $icon }} text-sm"></i>
    </div>
    <h2>{{ $title }}</h2>
    @if(filled($subtitle))
        <span class="ir-card-subtitle">{{ $subtitle }}</span>
    @endif
    <div class="rule"></div>
    @isset($actions)
        <div class="shrink-0 flex items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
