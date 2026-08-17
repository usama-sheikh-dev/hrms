@php
    $showDashboardFilter = auth()->check()
        && request()->routeIs('filament.admin.pages.dashboard')
        && ! request()->has('v1');
@endphp

@if ($showDashboardFilter)
    <button type="button"
        id="hrms-dashboard-filter-trigger"
        class="hrms-dashboard-filter-trigger ti-btn ti-btn-sm ti-btn-outline-primary !my-0 whitespace-nowrap inline-flex items-center gap-1 relative"
        aria-expanded="false"
        aria-controls="hrms-dashboard-filter-panel"
        aria-label="{{ __('Open dashboard filters') }}">
        <i class="ri-filter-3-line align-middle text-[0.9375rem] leading-none" aria-hidden="true"></i>
        <span class="hidden sm:inline">{{ __('Filter') }}</span>
    </button>
@endif
