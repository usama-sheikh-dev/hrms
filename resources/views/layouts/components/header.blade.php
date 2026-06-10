
@php
    $headerUser = auth()->user();
    $onDashboard = request()->routeIs('filament.admin.pages.dashboard');
    $isInstituteDashboardUser = $headerUser
        && $onDashboard
        && $headerUser->hasAnyRole(\App\Filament\Resources\Dashboard\Pages\Dashboard::instituteRegistrationDashboardRoleCodes());
    $isHrmsDashboardPage = $headerUser
        && $onDashboard
        && \App\Support\Hrms::can($headerUser)
        && ! $isInstituteDashboardUser;
@endphp

<header @class([
    'app-header sticky',
    'hrms-dashboard-app-header' => $isHrmsDashboardPage,
]) id="header">

<!-- Start::main-header-container -->
<div class="main-header-container container-fluid">

    @if ($isHrmsDashboardPage)
        <!-- HRMS dashboard: mobile-only chrome — welcome bar lives in dashboard content (registration-style) -->
        <div class="header-content-left">
            <div class="header-element header-menu-toggle-wrap nvqf-header-sidemenu-toggle mx-lg-0">
                <a aria-label="Toggle navigation menu"
                    class="sidemenu-toggle header-link animated-arrow hor-toggle horizontal-navtoggle"
                    data-bs-toggle="sidebar" href="javascript:void(0);"><span></span></a>
            </div>
        </div>
        <ul class="header-content-right"></ul>
    @else
        <!-- Start::header-content-left -->
        <div class="header-content-left">

            <!-- Start::header-element -->
            <div class="header-element">
                <div class="horizontal-logo flex items-center gap-3 flex-row">
                    <img src="{{ asset('images/navttclogo.png') }}" alt="{{ config('app.name', 'HRMS') }}" class="h-8 w-auto object-contain header-logo-img flex-shrink-0">
                    <h1 class="text-xl font-semibold mb-0 text-defaulttextcolor dark:text-white header-logo-text whitespace-nowrap">{{ config('app.name', 'HRMS') }}</h1>
                </div>
            </div>
            <!-- End::header-element -->

            <!-- Hide header logo on mobile/tablet screens -->
            <style>
                .horizontal-logo {
                    display: flex !important;
                    flex-direction: row !important;
                    align-items: center !important;
                    gap: 0.75rem !important;
                }
                @media (max-width: 1024px) {
                    .header-logo-text {
                        display: none !important;
                    }
                    .header-logo-img {
                        display: block !important;
                    }
                }
            </style>

            <!-- Menu toggle: visible on <lg only; desktop uses sidebar bottom bar (.nvqf-sidebar-collapse-btn) -->
            <div class="header-element header-menu-toggle-wrap nvqf-header-sidemenu-toggle mx-lg-0">
                <a aria-label="Toggle navigation menu"
                    class="sidemenu-toggle header-link animated-arrow hor-toggle horizontal-navtoggle"
                    data-bs-toggle="sidebar" href="javascript:void(0);"><span></span></a>
            </div>
            <!-- End::header-element -->

        </div>
        <!-- End::header-content-left -->

        <!-- Start::header-content-right -->
        <ul class="header-content-right">

            <!-- Start::header-element -->
            <!-- light and dark theme -->
            <li class="header-element header-theme-mode hidden !items-center sm:block md:!px-[0.5rem] px-2">
                <a aria-label="anchor"
                    class="hs-dark-mode-active:flex hidden hs-dark-mode group flex-shrink-0 justify-center items-center gap-2  rounded-full font-medium text-defaulttextcolor  transition-all text-xs dark:bg-bodybg dark:bg-bgdark dark:hover:bg-black/20  dark:hover:text-white dark:focus:ring-white/10 dark:focus:ring-offset-white/10"
                    href="javascript:void(0);" data-hs-theme-click-value="light">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 header-link-icon" fill="none"
                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                    </svg>
                </a>
            </li>
            <!-- End light and dark theme -->
            @auth
                @if ($isInstituteDashboardUser)
                    @include('layouts.components.institute-certificate-header-icon')
                    <li class="header-element !flex items-center overflow-visible md:!px-[0.5rem] px-2">
                        @include('layouts.components.nvqf-text-size-control')
                    </li>
                @endif
            @endauth

        </ul>
        <!-- End::header-content-right -->
    @endif

</div>
<!-- End::main-header-container -->

</header>
