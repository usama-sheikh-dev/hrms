@props([
    'current',
    'sectionLabel' => null,
    'sectionUrl' => null,
    'dashboardHref' => null,
])

@php
    $dashboardHref ??= route('filament.admin.pages.dashboard');
@endphp

<div {{ $attributes->class('flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mt-3 mb-2 min-w-0') }}>
    <div class="min-w-0">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ $dashboardHref }}">Dashboard</a>
                </li>
                @if(filled($sectionLabel) && filled($sectionUrl))
                    <li class="breadcrumb-item">
                        <a href="{{ $sectionUrl }}">{{ $sectionLabel }}</a>
                    </li>
                @endif
                <li class="breadcrumb-item active" aria-current="page">{{ $current }}</li>
            </ol>
        </nav>
    </div>
    @isset($actions)
        @php($__breadcrumbActions = trim((string) $actions))
        @if($__breadcrumbActions !== '')
            <div class="btn-list shrink-0">
                {{ $actions }}
            </div>
        @endif
    @endisset
</div>
