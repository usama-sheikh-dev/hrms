@props([
    'title' => 'Key metrics',
    'subtitle' => null,
    'showIcon' => true,
    'actionUrl' => null,
    'actionLabel' => null,
    /** ref: registration-style section header + card row (admin dashboard) */
    'variant' => 'default',
])

@if($variant === 'ref')
    <section {{ $attributes->class(['hrms-metric-grid-section', 'hrms-metric-grid-section--ref', 'dashboard-section', 'nvqf-ref-section', 'mb-6']) }}>
        <div class="dashboard-section-header mb-3">
            <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                {{ $title }}
            </h3>
        </div>
        <div class="hrms-metric-grid__cards grid grid-cols-12 gap-x-6 gap-y-4 items-start">
            {{ $slot }}
        </div>
    </section>
@else
    <div {{ $attributes->class(['col-span-12', 'hrms-dashboard-section']) }}>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <h3 class="dashboard-section-title font-semibold text-lg text-slate-800 mb-0 flex items-center gap-2">
                @if($showIcon)
                    <i class="ri-dashboard-3-line text-primary"></i>
                @endif
                {{ $title }}
            </h3>
            <div class="flex items-center gap-3 sm:justify-end">
                @if(filled($subtitle))
                    <p class="text-xs text-textmuted mb-0">{{ $subtitle }}</p>
                @endif
                @if(filled($actionUrl))
                    <a href="{{ $actionUrl }}" class="hrms-dashboard-section__action text-sm font-medium text-primary hover:text-primary/80 whitespace-nowrap">
                        {{ $actionLabel ?? __('View all') }} →
                    </a>
                @endif
            </div>
        </div>

        <div class="hrms-metric-grid__cards grid grid-cols-12 gap-x-6 gap-y-4 items-start">
            {{ $slot }}
        </div>
    </div>
@endif
