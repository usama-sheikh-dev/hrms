
<header class="app-header sticky" id="header">

<!-- Start::main-header-container -->
<div class="main-header-container container-fluid">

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

        @auth
            @if (request()->routeIs('filament.admin.pages.dashboard'))
                <div class="header-element nvqf-header-overview min-w-0 flex-1 items-center" aria-label="{{ __('Welcome to Institute Management, Registration and Affiliation System') }}">
                    <div class="nvqf-header-overview__inner flex min-w-0 flex-col justify-center gap-0 ps-0 lg:ps-2">
                        <div class="topbar-title">{{ __('Welcome to Institute Management, Registration and Affiliation System') }}</div>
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
    <ul class="header-content-right">

        <!-- Start::header-element -->
        <!-- light and dark theme -->
        <li class="header-element header-theme-mode hidden !items-center sm:block md:!px-[0.5rem] px-2">
            <!-- <a aria-label="anchor"
                class="hs-dark-mode-active:hidden flex hs-dark-mode group flex-shrink-0 justify-center items-center gap-2  rounded-full font-medium transition-all text-xs dark:bg-bgdark dark:hover:bg-black/20 text-textmuted dark:text-textmuted/50 dark:hover:text-white dark:focus:ring-white/10 dark:focus:ring-offset-white/10"
                href="javascript:void(0);" data-hs-theme-click-value="dark">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 header-link-icon" fill="none"
                    viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                </svg>
            </a> -->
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
            @if (request()->routeIs('filament.admin.pages.dashboard'))
                @include('layouts.components.institute-certificate-header-icon')
                <li class="header-element !flex items-center overflow-visible md:!px-[0.5rem] px-2">
                    @include('layouts.components.nvqf-text-size-control')
                </li>
            @endif
        @endauth

       

    </ul>
    <!-- End::header-content-right -->

</div>
<!-- End::main-header-container -->

</header>
