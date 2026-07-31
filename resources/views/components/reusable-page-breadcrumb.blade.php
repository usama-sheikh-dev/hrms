@props([
    'current',
    'sectionLabel' => null,
    'sectionUrl' => null,
    'dashboardHref' => null,
])

@php
    $dashboardHref ??= route('filament.admin.pages.dashboard');
@endphp

{{-- Match registration_sys list pages: page-header-breadcrumb + mb-2 (no extra mt) --}}
<div {{ $attributes->class('flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2') }}>
    <div>
        <nav>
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
            <div class="btn-list">
                {{ $actions }}
            </div>
        @endif
    @endisset
</div>
