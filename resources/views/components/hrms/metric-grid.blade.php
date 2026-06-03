@props([
    'title' => 'Key metrics',
    'subtitle' => null,
    'showIcon' => true,
])

<div {{ $attributes->class(['col-span-12']) }}>
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2 mb-4">
        <h3 class="dashboard-section-title font-semibold text-lg text-slate-800 mb-0 flex items-center gap-2">
            @if($showIcon)
                <i class="ri-dashboard-3-line text-primary"></i>
            @endif
            {{ $title }}
        </h3>
        @if(filled($subtitle))
            <p class="text-xs text-textmuted mb-0 sm:text-end">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="hrms-metric-grid__cards grid grid-cols-12 gap-x-6 gap-y-4 items-stretch">
        {{ $slot }}
    </div>
</div>
