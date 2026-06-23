@props([
    'title' => null,
])

@php
    $welcomeTitle = $title ?? config(
        'app.dashboard_welcome',
        'Welcome to NAVTTC Online Human Resource Management System'
    );
    $monthYear = now()->format('F Y');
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
        <div class="hrms-dashboard-page-header__actions flex-shrink-0">
            @include('layouts.components.nvqf-text-size-control')
        </div>
    </div>
</div>
