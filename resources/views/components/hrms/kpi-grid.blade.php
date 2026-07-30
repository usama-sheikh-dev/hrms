@props([
    'eyebrow' => null,
    'title' => null,
    'subtitle' => null,
])

<div {{ $attributes->class(['col-span-12']) }}>
    @if(filled($eyebrow) || filled($title) || filled($subtitle))
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2 mb-3">
            <div>
                @if(filled($eyebrow))
                    <p class="text-xs font-semibold uppercase tracking-wide text-textmuted mb-0.5">{{ $eyebrow }}</p>
                @endif
                @if(filled($title))
                    <h2 class="text-base font-semibold text-slate-800 mb-0">{{ $title }}</h2>
                @endif
            </div>
            @if(filled($subtitle))
                <p class="text-xs text-textmuted mb-0 sm:text-end">{{ $subtitle }}</p>
            @endif
        </div>
    @endif

    <div class="hrms-kpi-grid__cards grid grid-cols-12 gap-x-6 gap-y-4 items-stretch">
        {{ $slot }}
    </div>
</div>
