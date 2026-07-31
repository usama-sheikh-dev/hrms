@php
    $headerBadgeLogo = file_exists(public_path('images/navttclogo.png'))
        ? asset('images/navttclogo.png')
        : asset('build/assets/images/brand-logos/desktop-logo.png');
    $welcomeTitle = config(
        'app.dashboard_welcome',
        'Welcome to NAVTTC Online Human Resource Management System'
    );
    $isDashboardPage = request()->routeIs('filament.admin.pages.dashboard');
@endphp

<header class="app-header sticky" id="header">

<!-- Start::main-header-container -->
<div class="main-header-container container-fluid">

    <!-- Start::header-content-left -->
    <div class="header-content-left">

        <!-- Start::header-element -->
        <div class="header-element">
            <div class="horizontal-logo flex items-center gap-3 flex-row">
                <img src="{{ $headerBadgeLogo }}" alt="{{ __('NAVTTC Logo') }}" class="h-8 w-auto object-contain header-logo-img flex-shrink-0">
                <h1 class="text-xl font-semibold mb-0 text-defaulttextcolor dark:text-white header-logo-text whitespace-nowrap">{{ config('app.name', 'HRMS') }}</h1>
            </div>
        </div>
        <!-- End::header-element -->

        <!-- Hide header logo text on mobile/tablet screens -->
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

        <!-- Menu toggle: visible on &lt;lg only; desktop uses sidebar bottom bar (.nvqf-sidebar-collapse-btn) -->
        <div class="header-element header-menu-toggle-wrap nvqf-header-sidemenu-toggle mx-lg-0">
            <a aria-label="{{ __('Toggle navigation menu') }}"
                class="sidemenu-toggle header-link horizontal-navtoggle flex items-center justify-center"
                data-bs-toggle="sidebar"
                href="javascript:void(0);"
                style="width: 2.5rem; height: 2.5rem; border-radius: 0.375rem;">
                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    style="width: 1.35rem; height: 1.35rem; color: #64748b;"
                    aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </a>
        </div>
        <!-- End::header-element -->

        @auth
            @if ($isDashboardPage)
                <div class="header-element nvqf-header-overview min-w-0 flex-1 items-center" aria-label="{{ $welcomeTitle }}">
                    <div class="nvqf-header-overview__inner flex min-w-0 flex-col justify-center gap-0 ps-0 lg:ps-2">
                        <div class="topbar-title">{{ $welcomeTitle }}</div>
                        <div class="topbar-sub" role="status">
                            <span class="topbar-sub__dot" aria-hidden="true"></span>
                            <span class="topbar-sub__text">{{ __('Live') }}</span>
                            <span class="topbar-sub__sep" aria-hidden="true">·</span>
                            <span class="topbar-sub__text">{{ __('Updated just now') }}</span>
                            <span class="topbar-sub__sep" aria-hidden="true">·</span>
                            <time class="topbar-sub__text whitespace-nowrap" datetime="{{ now()->format('Y-m') }}">{{ now()->format('F Y') }}</time>
                        </div>
                    </div>
                </div>
            @endif
        @endauth

    </div>
    <!-- End::header-content-left -->

    <!-- Start::header-content-right -->
    @include('layouts.components.nvqf-header-dropdown-styles')
    <ul class="header-content-right">

        @auth
            <li class="header-element nvqf-header-actions !flex items-center overflow-visible px-2 md:!px-[0.5rem]">
                <x-hrms-dashboard-filter-trigger />
                <x-nvqf-system-switcher />
                @if ($isDashboardPage)
                    @include('layouts.components.nvqf-text-size-control')
                @endif
            </li>
        @endauth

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

    </ul>
    <!-- End::header-content-right -->

</div>
<!-- End::main-header-container -->

</header>

@auth
    @if ($isDashboardPage && ! request()->has('v1'))
        @include('filament.resources.dashboard.partials.hrms-dashboard-filter-panel')
    @endif
@endauth
