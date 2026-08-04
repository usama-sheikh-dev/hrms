@props([
    'title' => null,
])

@php
    $welcomeTitle = $title ?? config(
        'app.dashboard_welcome',
        'Welcome to NAVTTC Online Human Resource Management System'
    );
    $monthYear = now()->format('F Y');
    $showDashboardFilterUi = request()->routeIs('filament.admin.pages.dashboard') && ! request()->has('v1');
@endphp

<div class="hrms-dashboard-page-header">
    <div class="hrms-dashboard-page-header__inner flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <div class="hrms-dashboard-page-header__intro min-w-0">
            <h1 class="hrms-dashboard-page-header__title mb-0">{{ $welcomeTitle }}</h1>
            <p class="hrms-dashboard-page-header__status mb-0" role="status" aria-live="polite">
                <span class="hrms-dashboard-page-header__live-group">
                    <span class="hrms-dashboard-page-header__live-dot" aria-hidden="true"></span>
                    <span class="hrms-dashboard-page-header__live-label">{{ __('Live') }}</span>
                </span>
                <span class="hrms-dashboard-page-header__sep" aria-hidden="true">·</span>
                <span>{{ __('Updated just now') }}</span>
                <span class="hrms-dashboard-page-header__sep" aria-hidden="true">·</span>
                <span>{{ $monthYear }}</span>
            </p>
        </div>
        <div class="hrms-dashboard-page-header__actions flex-shrink-0 flex items-center gap-2">
            @if ($showDashboardFilterUi)
                <button type="button"
                    id="hrms-dashboard-filter-trigger"
                    class="hrms-dashboard-filter-trigger ti-btn ti-btn-sm ti-btn-outline-primary btn-wave waves-effect waves-light !my-0 whitespace-nowrap transition-colors bg-white dark:bg-bodybg inline-flex items-center gap-1 relative"
                    data-hs-overlay="#hrms-dashboard-filter-panel"
                    aria-expanded="false"
                    aria-controls="hrms-dashboard-filter-panel"
                    aria-label="{{ __('Open dashboard filters') }}">
                    <i class="ri-filter-3-line align-middle text-[0.9375rem] leading-none" aria-hidden="true"></i>
                    <span>{{ __('Filter') }}</span>
                    <span class="hrms-dashboard-filter-trigger__dot" aria-hidden="true"></span>
                </button>
            @endif
            @include('layouts.components.nvqf-text-size-control')
        </div>
    </div>
</div>

@if ($showDashboardFilterUi)
    @include('filament.resources.dashboard.partials.hrms-dashboard-filter-panel')
@endif
