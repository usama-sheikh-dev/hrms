@php
    $showDashboardFilter = auth()->check()
        && request()->routeIs('filament.admin.pages.dashboard')
        && ! request()->has('v1');
@endphp

@if ($showDashboardFilter)
    <button type="button"
        id="hrms-dashboard-filter-trigger"
        class="nvqf-header-dropdown-toggle hrms-dashboard-filter-trigger ti-btn ti-btn-sm ti-btn-outline-primary btn-wave waves-effect waves-light !my-0 whitespace-nowrap transition-colors bg-white dark:bg-bodybg inline-flex items-center gap-1 relative"
        aria-expanded="false"
        aria-controls="hrms-dashboard-filter-panel"
        aria-label="{{ __('Open dashboard filters') }}"
        onclick="event.preventDefault();event.stopPropagation();if(typeof window.toggleHrmsDashboardFilterPanel==='function'){window.toggleHrmsDashboardFilterPanel();}else if(typeof window.openHrmsDashboardFilterPanel==='function'){window.openHrmsDashboardFilterPanel();}return false;">
        <i class="ri-filter-3-line align-middle text-[0.9375rem] leading-none" aria-hidden="true"></i>
        <span class="hidden sm:inline">{{ __('Filter') }}</span>
        <span class="hrms-dashboard-filter-trigger__dot absolute -top-0.5 -right-0.5 h-2 w-2 rounded-full bg-primary hidden" aria-hidden="true"></span>
    </button>
@endif
