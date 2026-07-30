{{-- Actionable HR queue — distinct from informational KPI sections (amber accent). --}}
@props([
    'items' => [],
])

@php
    $hasItems = collect($items)->contains(fn (array $item): bool => ($item['count'] ?? 0) > 0);
@endphp

<section {{ $attributes->class(['hrms-dashboard-pending col-span-12']) }} aria-labelledby="hrms-pending-actions-heading">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <h3 id="hrms-pending-actions-heading" class="dashboard-section-title font-semibold text-lg text-slate-800 mb-0 flex items-center gap-2">
            <i class="ri-alarm-warning-line text-amber-500"></i>
            {{ __('Pending actions') }}
        </h3>
    </div>

    <div class="hrms-dashboard-pending__panel rounded-xl border border-amber-200/80 bg-amber-50/40 overflow-hidden">
        @if($hasItems)
            <ul class="list-unstyled mb-0 divide-y divide-amber-100/80">
                @foreach($items as $item)
                    @if(($item['count'] ?? 0) > 0)
                        <li>
                            <div class="hrms-dashboard-pending__row flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span @class([
                                        'hrms-dashboard-pending__icon shrink-0 inline-flex h-10 w-10 items-center justify-center rounded-lg text-white',
                                        'bg-amber-500' => ($item['accent'] ?? 'amber') === 'amber',
                                        'bg-blue-500' => ($item['accent'] ?? '') === 'blue',
                                        'bg-indigo-500' => ($item['accent'] ?? '') === 'indigo',
                                    ])>
                                        <i @class([$item['icon'] ?? 'ri-file-list-line', 'text-lg'])></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center justify-center rounded-full bg-amber-600 px-2 py-0.5 text-xs font-semibold text-white tabular-nums">
                                                {{ number_format((int) $item['count']) }}
                                            </span>
                                            <span class="font-medium text-slate-800">{{ $item['label'] }}</span>
                                        </div>
                                        @if(filled($item['hint'] ?? null))
                                            <p class="text-sm text-slate-600 mb-0 mt-1">{{ $item['hint'] }}</p>
                                        @endif
                                    </div>
                                </div>
                                @if(filled($item['url'] ?? null))
                                    <a href="{{ $item['url'] }}" class="ti-btn ti-btn-sm ti-btn-primary btn-wave shrink-0 self-start sm:self-center">
                                        {{ $item['action'] ?? __('Review') }} →
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endif
                @endforeach
            </ul>
        @else
            <div class="hrms-dashboard-pending__empty px-4 py-5 text-sm text-slate-600">
                <i class="ri-checkbox-circle-line text-success me-1"></i>
                {{ __('No pending actions — all clear') }}
            </div>
        @endif
    </div>
</section>
