<!DOCTYPE html>
<html lang="en" dir="ltr" data-nav-layout="vertical" data-vertical-style="default" data-nav-style="icon-click" class="light fi nvqf-filament-theme-blend{{ request()->routeIs('filament.admin.pages.dashboard') ? ' nvqf-is-dashboard-page' : '' }}" data-header-styles="light" data-menu-styles="color" data-width="fullwidth">

    <head>

        <!-- META DATA -->
        <meta charset="UTF-8">
        {{-- Default light NVQF shell (switcher / Filament must not leave html.dark from a prior session) --}}
        <script>
            (function () {
                try {
                    var r = document.documentElement;
                    r.classList.remove('dark');
                    if (!r.classList.contains('light')) r.classList.add('light');
                    r.style.setProperty('--body-bg', '240 244 252');
                    r.style.setProperty('--default-body-bg-color', '240 244 252');
                    localStorage.setItem('theme', 'light');
                    // Theme kit may re-apply html.dark from this key and wipe Filament classes,
                    // leaving white table shells with white text (empty-looking Name columns).
                    localStorage.removeItem('xintradarktheme');
                } catch (e) {}
            })();
        </script>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="Description" content="{{ config('app.name', 'HRMS') }} — {{ config('app.tagline', 'Human Resources Management System') }}">
        <meta name="Author" content="Spruko Technologies Private Limited">
        <meta name="keywords" content="template admin, dashboard, laravel template, admin panel laravel, admin dashboard template, template dashboard, laravel, laravel vite, admin, laravel framework, tailwind css, laravel dashboard, dashboard admin template, laravel tailwind, tailwind admin template, dashboard tailwind, tailwind dashboard, tailwind dashboard template">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <!-- TITLE -->
        <title> {{ config('app.name', 'HRMS') }} </title>

        <!-- FAVICON -->
        <link rel="icon" href="{{asset('images/navttcfavicon.png')}}" type="image/png">

        <!-- Critical CSS to prevent FOUC -->
        <style>
            /* Hide content until Alpine.js and Livewire are ready */
            [x-cloak] { display: none !important; }
            
            /* Prevent FOUC by hiding body until fully loaded */
            body:not(.loaded) .page { 
                opacity: 0; 
                transition: opacity 0.3s ease-in-out;
            }
            body.loaded .page { 
                opacity: 1; 
            }
            
            /* Keep loader visible but never block clicks (Filament shell / sidebar must stay usable) */
            #loader {
                position: fixed;
                inset: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                background: white;
                z-index: 99999;
                pointer-events: none;
                transition: opacity 0.3s ease-in-out;
            }
            body.loaded #loader {
                opacity: 0;
                pointer-events: none;
            }

            /* Theme switcher offcanvas — must stay hidden until opened (Tailwind .hidden) */
            #hs-overlay-switcher.hidden,
            #hs-overlay-switcher.hs-overlay.hidden {
                display: none !important;
                visibility: hidden !important;
                pointer-events: none !important;
            }

            @if (request()->routeIs('filament.admin.pages.dashboard') && ! request()->has('v1'))
            /* Dashboard Filters drawer — inline so clicks work before Vite CSS rebuild */
            .hrms-dashboard-filter-panel {
                width: min(350px, 100vw) !important;
                max-width: 100vw;
                flex-direction: column !important;
                height: 100% !important;
                max-height: 100vh !important;
                overflow: hidden !important;
                z-index: 10280 !important;
                position: fixed !important;
                top: 0 !important;
                right: 0 !important;
                inset-inline-end: 0 !important;
                background: #fff !important;
                box-shadow: -4px 0 24px rgba(15, 23, 42, 0.12) !important;
                pointer-events: auto !important;
                transition: none !important;
                transform: none !important;
            }
            .hrms-dashboard-filter-panel.open,
            .hrms-dashboard-filter-panel.opened {
                display: flex !important;
                transform: none !important;
                overflow: visible !important;
                pointer-events: auto !important;
            }
            .hrms-dashboard-filter-panel.open *,
            .hrms-dashboard-filter-panel.opened * {
                pointer-events: auto !important;
            }
            .hrms-dashboard-filter-panel:not(.open):not(.opened) {
                display: none !important;
                pointer-events: none !important;
            }
            #hrms-dashboard-filter-panel-backdrop {
                position: fixed !important;
                inset: 0 !important;
                top: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                left: 0 !important;
                inset-inline-start: 0 !important;
                z-index: 10270 !important;
                pointer-events: auto !important;
                transition: none !important;
                opacity: 1 !important;
                background-color: rgba(17, 24, 39, 0.5) !important;
                backdrop-filter: blur(4px) !important;
                -webkit-backdrop-filter: blur(4px) !important;
            }
            body.hrms-dashboard-filter-open .app-sidebar.nvqf-sidebar,
            body.hrms-dashboard-filter-open .nvqf-ref-kpi-link,
            body.hrms-dashboard-filter-open .app-header {
                pointer-events: none !important;
            }
            body.hrms-dashboard-filter-open .hrms-dashboard-filter-trigger,
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-trigger {
                pointer-events: auto !important;
            }
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-panel,
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-panel-backdrop,
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-loading-overlay,
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-quick-range-menu,
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-reset-btn,
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-apply-btn,
            body.hrms-dashboard-filter-open .hrms-dashboard-filter-trigger,
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-trigger,
            body.hrms-dashboard-filter-open .flatpickr-calendar.hrms-flatpickr-calendar,
            body.hrms-dashboard-filter-open .flatpickr-calendar.open {
                pointer-events: auto !important;
            }
            #hrms-dashboard-filter-quick-range-menu {
                z-index: 99999 !important;
                pointer-events: auto !important;
            }
            body.hrms-dashboard-filter-open .hrms-dashboard-filter-content,
            body.hrms-dashboard-filter-open #hrms-dashboard-filter-quick-range-dropdown {
                overflow: visible !important;
            }
            body.hrms-dashboard-filter-open .flatpickr-calendar.hrms-flatpickr-calendar:not(.open) {
                display: none !important;
            }
            #hrms-dashboard-filter-loading-overlay {
                top: 0 !important;
                inset-inline-start: 0 !important;
                z-index: 10290 !important;
            }
            #hrms-dashboard-filter-loading-overlay:not(.is-visible) {
                display: none !important;
                visibility: hidden !important;
                pointer-events: none !important;
            }
            #hrms-dashboard-filter-loading-overlay.is-visible {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                pointer-events: auto !important;
            }
            body:has(#hrms-dashboard-filter-trigger):not(.hrms-dashboard-filter-open) .flatpickr-calendar.hrms-flatpickr-calendar {
                display: none !important;
                pointer-events: none !important;
            }
            body:not(.hrms-dashboard-filter-open) #hrms-dashboard-filter-panel-backdrop {
                display: none !important;
                pointer-events: none !important;
            }
            #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger,
            #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger.active,
            #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger[aria-expanded="true"],
            #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:focus,
            #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:active {
                background-color: #ffffff !important;
                color: #4B62BE !important;
                border: 1px solid #4B62BE !important;
                box-shadow: none !important;
                outline: none !important;
            }
            #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:hover {
                background-color: #4B62BE !important;
                color: #ffffff !important;
            }
            @keyframes hrms-filter-overlay-spin {
                to { transform: rotate(360deg); }
            }
            @endif

            /* Collapsed sidebar applied only when data-toggled indicates closed state
               so the footer toggle button cycles between collapsed/expanded correctly. */
            @media (min-width: 992px) {
                html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar {
                    position: fixed !important;
                    top: 0 !important;
                    inset-inline-start: 0 !important;
                    height: 100vh !important;
                    max-height: 100vh !important;
                    z-index: 160 !important;
                }
                html[data-nav-layout="vertical"] .page .app-header,
                html[data-nav-layout="vertical"] header.app-header {
                    z-index: 100 !important;
                }
                html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar,
                html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .main-sidebar-header.sidebar-brand-header {
                    transition: width 0.28s cubic-bezier(0.4, 0, 0.2, 1),
                                max-width 0.28s cubic-bezier(0.4, 0, 0.2, 1);
                }

                html[data-nav-layout="vertical"] .page .main-content,
                html[data-nav-layout="vertical"] .page .app-content,
                html[data-nav-layout="vertical"] .page footer,
                html[data-nav-layout="vertical"] .page .app-header {
                    transition: margin-inline-start 0.28s cubic-bezier(0.4, 0, 0.2, 1),
                                padding-inline-start 0.28s cubic-bezier(0.4, 0, 0.2, 1);
                }

                html.nvqf-sidebar-transitioning[data-nav-layout="vertical"][data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .nvqf-sidebar-footer-row {
                    flex-direction: row !important;
                }

                html.nvqf-sidebar-transitioning[data-nav-layout="vertical"][data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .nvqf-sidebar-footer-collapse {
                    border-inline-start: 1px solid #e2e8f5 !important;
                    border-top: none !important;
                }

                html[data-toggled="icon-click-closed"] .app-sidebar.nvqf-sidebar,
                html[data-toggled="icon-hover-closed"] .app-sidebar.nvqf-sidebar,
                html[data-toggled="menu-click-closed"] .app-sidebar.nvqf-sidebar,
                html[data-toggled="menu-hover-closed"] .app-sidebar.nvqf-sidebar {
                    width: 5rem !important;
                    max-width: 5rem !important;
                    /* Override _icon_click.scss position:absolute which causes the sidebar to scroll */
                    position: fixed !important;
                    top: 0 !important;
                    inset-inline-start: 0 !important;
                    height: 100vh !important;
                    max-height: 100vh !important;
                    overflow: hidden !important;
                    z-index: 103 !important;
                }

                html[data-toggled="icon-click-closed"] .app-sidebar.nvqf-sidebar .main-sidebar-header.sidebar-brand-header,
                html[data-toggled="icon-hover-closed"] .app-sidebar.nvqf-sidebar .main-sidebar-header.sidebar-brand-header,
                html[data-toggled="menu-click-closed"] .app-sidebar.nvqf-sidebar .main-sidebar-header.sidebar-brand-header,
                html[data-toggled="menu-hover-closed"] .app-sidebar.nvqf-sidebar .main-sidebar-header.sidebar-brand-header {
                    width: 5rem !important;
                    max-width: 5rem !important;
                    height: 4.25rem !important;
                    min-height: 4.25rem !important;
                    max-height: 4.25rem !important;
                    flex-shrink: 0 !important;
                }

                /* Logo area with gradient background in collapsed mode */
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .main-sidebar-header.sidebar-brand-header .logo-area {
                    height: 4.25rem !important;
                    min-height: 4.25rem !important;
                    max-height: 4.25rem !important;
                    padding: 0 0.35rem !important;
                    display: flex !important;
                    flex-direction: column !important;
                    align-items: center !important;
                    justify-content: center !important;
                    box-sizing: border-box !important;
                    background: linear-gradient(135deg, #4b62be 0%, #2f4798 100%) !important;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
                }

                /* Logo badge visible and styled in collapsed mode */
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .logo-badge {
                    display: flex !important;
                    margin-bottom: 0 !important;
                    width: 2.25rem !important;
                    height: 2.25rem !important;
                    border-color: rgba(255, 255, 255, 0.35) !important;
                    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06) !important;
                }

                /* Adjust main sidebar body height */
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .main-sidebar.nvqf-sidebar__body {
                    padding-top: 0 !important;
                    height: calc(100vh - 4.25rem) !important;
                    max-height: calc(100vh - 4.25rem) !important;
                }

                /* Hide text labels in collapsed mode (tooltip on hover) */
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .logo-name,
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .logo-sub,
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .user-chip-text,
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .nav-count,
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .side-menu__label,
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .category-name,
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .side-menu__angle {
                    display: none !important;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .side-menu__icon {
                    margin-inline-end: 0 !important;
                    display: block !important;
                    opacity: 1 !important;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .side-menu__item {
                    justify-content: center !important;
                    padding: 10px 8px !important;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .side-menu__item:hover,
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .side-menu__item:focus-visible {
                    background-color: rgba(75, 98, 190, 0.1) !important;
                }

                /* Collapsed rail: hover label tooltip (also styled in filament.custom-styles) */
                .nvqf-sidebar-menu-tooltip {
                    position: fixed;
                    z-index: 10450;
                    padding: 0.5rem 0.875rem;
                    font-size: 0.875rem;
                    font-weight: 500;
                    line-height: 1.25;
                    color: #0f1729;
                    background: #fff;
                    border: 1px solid #e2e8f5;
                    border-radius: 0.375rem;
                    box-shadow: 0 4px 18px rgba(15, 23, 41, 0.12);
                    pointer-events: none;
                    white-space: nowrap;
                    max-width: 18rem;
                    opacity: 0;
                    visibility: hidden;
                    transform: translateY(-50%);
                }

                .nvqf-sidebar-menu-tooltip.is-visible {
                    opacity: 1;
                    visibility: visible;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 {
                    inset-inline-start: 5rem !important;
                }

                /* Profile section - vertical layout in collapsed mode */
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .nvqf-sidebar-footer-row {
                    flex-direction: column !important;
                    align-items: stretch !important;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .nvqf-sidebar-profile-toggle {
                    padding: 8px 4px !important;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .user-chip {
                    justify-content: center !important;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .nvqf-sidebar-footer-collapse {
                    border-inline-start: none !important;
                    border-top: 1px solid #e2e8f5 !important;
                    justify-content: center !important;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .nvqf-sidebar-collapse-btn {
                    width: 100% !important;
                    padding: 0.35rem 0.25rem !important;
                }

                /* Category labels - show dots in collapsed mode */
                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .slide__category {
                    position: relative !important;
                    padding: 10px 6px !important;
                    min-height: 2.25rem !important;
                }

                html[data-toggled$="-closed"] .app-sidebar.nvqf-sidebar .slide__category::before {
                    content: "" !important;
                    position: absolute !important;
                    width: 0.375rem !important;
                    height: 0.375rem !important;
                    border-radius: 50% !important;
                    left: 50% !important;
                    top: 50% !important;
                    transform: translate(-50%, -50%) !important;
                    background: currentColor !important;
                    opacity: 0.6 !important;
                }

                /*
                 | Avoid .page:has(.app-sidebar) here — toggling data-toggled would force Chrome to
                 | repeatedly re-evaluate :has() over the whole .page subtree and can freeze the tab
                 | on large Filament/Livewire trees. This layout always uses vertical nav + NVQF rail.
                 */
                html[data-nav-layout="vertical"][data-toggled$="-closed"] .app-header {
                    padding-inline-start: 5rem !important;
                }

                html[data-nav-layout="vertical"][data-toggled$="-closed"] .main-content,
                html[data-nav-layout="vertical"][data-toggled$="-closed"] .app-content {
                    margin-inline-start: 5rem !important;
                }

                /* Hide header hamburger menu on desktop - sidebar footer has collapse button */
                .main-header-container .nvqf-header-sidemenu-toggle {
                    display: none !important;
                }
            }
        </style>

        <!-- Apply persisted sidebar rail preference before paint to avoid FOUC -->
        <script>
            (function() {
                try {
                    var html = document.documentElement;
                    /* Default nav style: icon-click */
                    if (!localStorage.getItem('xintranavstyles')) {
                        localStorage.setItem('xintranavstyles', 'icon-click');
                    }
                    var navStyle = localStorage.getItem('xintranavstyles') || 'icon-click';
                    html.setAttribute('data-nav-style', navStyle);

                    /* Default sidebar rail: expanded (collapsed only when user toggles or nvqf.sidebar.railCollapsed === '1') */
                    var RAIL_KEY = 'nvqf.sidebar.railCollapsed';

                    /* Apply persisted rail-collapsed state before paint (default: expanded when unset). */
                    if (window.innerWidth >= 992 && localStorage.getItem(RAIL_KEY) === '1') {
                        var map = {
                            'icon-click': 'icon-click-closed',
                            'menu-click': 'menu-click-closed',
                            'icon-hover': 'icon-hover-closed',
                            'menu-hover': 'menu-hover-closed',
                        };
                        var attr = map[navStyle];
                        if (attr) {
                            html.setAttribute('data-toggled', attr);
                        }
                    }
                } catch (e) { /* private mode */ }
            })();
        </script>

        <!-- ICONS CSS -->
        <link href="{{asset('build/assets/icon-fonts/icons.css')}}" rel="stylesheet">

        {{-- Theme CSS — same load pattern as registration_sys --}}
        <link
            rel="stylesheet"
            href="{{ Vite::asset('resources/sass/app.scss') }}"
            data-navigate-track="reload"
        />
        <link
            rel="stylesheet"
            href="{{ Vite::asset('resources/css/app.css') }}"
            data-navigate-track="reload"
        />

        @include('layouts.components.styles')
        
        <!-- MAIN JS -->
        <script src="{{ asset('build/assets/main.js') }}" data-navigate-track="reload"></script>

        @stack('styles')

        @include('partials.table-hs-dropdown-styles')
        
        @filamentStyles

        {{-- Same as filament-panels layout base: theme tokens + fonts so Filament Tailwind components resolve variables --}}
        {{ filament()->getTheme()->getHtml() }}
        {{ filament()->getFontHtml() }}
        {{ filament()->getMonoFontHtml() }}
        {{ filament()->getSerifFontHtml() }}

        <style>
            :root {
                --font-family: 'Poppins', sans-serif;
                --mono-font-family: '{!! filament()->getMonoFontFamily() !!}';
                --serif-font-family: '{!! filament()->getSerifFontFamily() !!}';
                --sidebar-width: {{ filament()->getSidebarWidth() }};
                --collapsed-sidebar-width: {{ filament()->getCollapsedSidebarWidth() }};
                --default-theme-mode: {{ filament()->getDefaultThemeMode()->value }};
            }
        </style>

        {{-- Filament panel hooks (AdminPanelProvider STYLES_AFTER) --}}
        {!! \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::STYLES_AFTER) !!}

        @livewireStyles

        {{--
          LAST stylesheet in <head>: must beat @filamentStyles, Filament theme HTML, and Livewire.
          registration_sys intended the same “after Filament” win for layout chrome.
        --}}
        <link
            rel="stylesheet"
            href="{{ Vite::asset('resources/css/filament-hrms.css') }}"
            data-navigate-track="reload"
        />

        {{-- Final has-sub submenu chrome — exact registration_sys Settings dropdown rules --}}
        <style>
            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub > .side-menu__item .side-menu__angle,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub > .side-menu__item .side-menu__angle,
            html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub > .side-menu__item .side-menu__angle,
            html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub > .side-menu__item.active .side-menu__angle,
            html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub.active > .side-menu__item .side-menu__angle {
                position: relative !important;
                inset: auto !important;
                margin-inline-start: auto !important;
                flex-shrink: 0 !important;
                align-self: center !important;
                display: inline-block !important;
                visibility: visible !important;
                opacity: 1 !important;
                color: inherit !important;
                -webkit-text-fill-color: currentColor !important;
                font-size: 0.875rem !important;
                line-height: 1 !important;
                z-index: 1 !important;
            }

            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub.open > .side-menu__item .side-menu__angle,
            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub.open > .side-menu__item .fe-chevron-right,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub.open > .side-menu__item .side-menu__angle,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub.open > .side-menu__item .fe-chevron-right {
                transform: rotate(90deg) !important;
            }

            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 {
                transform: translate(0, 0) !important;
                position: relative !important;
                left: 0 !important;
                top: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                border: 0 !important;
                border-inline-start: none !important;
                list-style: none !important;
                inset: auto !important;
            }

            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 > .slide,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 > .slide {
                padding-inline-start: 1.125rem !important;
                margin: 0 !important;
            }

            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 > .slide > .side-menu__item,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 > .slide > .side-menu__item,
            html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 > .slide > .side-menu__item {
                padding: 8px 14px 8px 1.5rem !important;
                border-radius: 10px !important;
                border: 1px solid transparent !important;
                font-size: 13px !important;
                font-weight: 500 !important;
                line-height: 1.35 !important;
                color: #526080 !important;
                background: transparent !important;
            }

            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide:not(.has-sub) > .side-menu__item,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide:not(.has-sub) > .side-menu__item {
                position: relative !important;
            }

            /* registration_sys: en-dash via ::before (overrides theme remix bullet) */
            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide:not(.has-sub) > .side-menu__item::before,
            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide:not(.has-sub) > .side-menu__item:before,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide:not(.has-sub) > .side-menu__item::before,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide:not(.has-sub) > .side-menu__item:before,
            html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide:not(.has-sub) > .side-menu__item::before,
            html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide:not(.has-sub) > .side-menu__item:before {
                display: block !important;
                content: "\2013" !important;
                font-family: inherit !important;
                position: absolute !important;
                opacity: 0.6 !important;
                font-size: 0.9rem !important;
                font-weight: 400 !important;
                line-height: 1 !important;
                inset-inline-start: 0.5rem !important;
                left: 0.5rem !important;
                right: auto !important;
                top: 50% !important;
                bottom: auto !important;
                transform: translateY(calc(-50% + 0.11em)) !important;
                color: inherit !important;
                -webkit-text-fill-color: currentColor !important;
                border: 0 !important;
                width: auto !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: none !important;
            }

            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .side-menu__item:hover,
            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .side-menu__item:focus-visible,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .side-menu__item:hover,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .side-menu__item:focus-visible {
                background-color: #f7f9fe !important;
                color: #0f1729 !important;
            }

            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .side-menu__item.active,
            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide.active > .side-menu__item,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .side-menu__item.active,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide-menu.child1 .slide.active > .side-menu__item {
                background-color: rgba(75, 98, 190, 0.08) !important;
                color: #4b62be !important;
                border-color: rgba(75, 98, 190, 0.18) !important;
            }

            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub.active .slide-menu .slide:not(.active) > .side-menu__item,
            html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu .side-menu__item:not(.active),
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub.active .slide-menu .slide:not(.active) > .side-menu__item,
            html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu .side-menu__item:not(.active) {
                background-color: transparent !important;
                color: #526080 !important;
                border-color: transparent !important;
            }

            /*
             | Header inset — must clear the fixed NVQF sidebar (230px / 5rem collapsed).
             | Inline + last in <head> so it wins over stale Vite builds of filament-hrms.css.
             | Same approach as registration_sys _header.scss (.app-header { @apply ps-60 }).
             */
            @media (min-width: 992px) {
                html[data-nav-layout="vertical"] .page .app-header,
                html .page .app-header,
                .page .app-header,
                header.app-header {
                    padding-inline-start: 230px !important;
                    padding-left: 230px !important;
                }

                html[data-nav-layout="vertical"][data-toggled$="-closed"] .page .app-header,
                html[data-toggled$="-closed"] .page .app-header,
                html[data-toggled$="-closed"] header.app-header {
                    padding-inline-start: 5rem !important;
                    padding-left: 5rem !important;
                }
            }
        </style>

    </head>

    <body @class([
        'fi-body',
        'fi-panel-' . filament()->getCurrentOrDefaultPanel()->getId(),
    ])>

        <!-- SWITCHER -->
        @include('layouts.components.switcher')

        <!-- END SWITCHER -->

        <!-- LOADER -->
        <div id="loader" >
            <img src="{{asset('build/assets/images/media/loader.svg')}}" alt="">
        </div>
        <!-- LOADER -->

        @livewire('notifications')
        <x-reusable-confirmation-modal />
        <x-reusable-loading-modal />

        <div class="page">
            
            <!-- HEADER -->
            @include('layouts.components.header')

            <!-- END HEADER -->

            <!-- SIDEBAR -->
            @include('layouts.components.sidebar')

            <!-- END SIDEBAR -->

            {{-- MAIN-CONTENT: keep slot flush (no leading/trailing text nodes) — .page is flex and whitespace becomes a ~19.5px strut --}}
            @hasSection('content')@yield('content')@else{{ $slot ?? '' }}@endif

            <!-- FOOTER -->
            @include('layouts.components.footer')

            <!-- END FOOTER -->

        </div>

        <x-media-preview-modal />

        <!-- SCRIPTS -->
        @include('layouts.components.scripts')

        @stack('scripts')
        
        {{-- Filament withCore already loads Livewire — do not also @livewireScripts (double init breaks morph / stuck loaders / odd 403s). --}}
        @filamentScripts(withCore: true)

        @include('partials.livewire-table-hs-dropdowns')

        {!! \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SCRIPTS_AFTER) !!}

        <!-- STICKY JS -->
        <script src="{{ asset('build/assets/sticky.js') }}" data-navigate-track="reload"></script>

        <!-- APP JS + CUSTOM-SWITCHER (match registration: navigate-track prevents listener stacking) -->
        <script type="module" src="{{ Vite::asset('resources/js/app.js') }}" data-navigate-track="reload"></script>
        <script type="module" src="{{ Vite::asset('resources/assets/js/custom-switcher.js') }}" data-navigate-track="reload"></script>

        @auth
            <script type="module" src="{{ Vite::asset('resources/assets/js/nvqf-text-size-control.js') }}" data-navigate-track="reload"></script>
            @if (request()->routeIs('filament.admin.pages.dashboard') && ! request()->has('v1'))
                @php
                    try {
                        $hrmsFilterUrl = Vite::asset('resources/assets/js/hrms-dashboard-filter.js');
                    } catch (\Throwable $e) {
                        $hrmsFilterUrl = null;
                    }
                @endphp
                @if ($hrmsFilterUrl)
                    <script type="module" src="{{ $hrmsFilterUrl }}" data-navigate-track="reload"></script>
                @endif
            @endif
        @endauth
        
        <!-- Hide loader and show content when everything is ready -->
        <script>
            function hrmsMarkPageLoaded() {
                document.body.classList.add('loaded');
                var loader = document.getElementById('loader');
                if (loader) {
                    loader.classList.add('loader-disable');
                }
            }

            // Mark body as loaded when DOM and Alpine are ready
            document.addEventListener('DOMContentLoaded', function() {
                var checkReady = setInterval(function() {
                    if (typeof Alpine !== 'undefined' && typeof Livewire !== 'undefined') {
                        clearInterval(checkReady);
                        checkReady = null;
                        requestAnimationFrame(function() {
                            requestAnimationFrame(hrmsMarkPageLoaded);
                        });
                    }
                }, 120);
                setTimeout(function() {
                    if (checkReady != null) {
                        clearInterval(checkReady);
                    }
                    hrmsMarkPageLoaded();
                }, 1000);
            });

            // Livewire SPA navigate does not re-fire DOMContentLoaded — hide loader again.
            document.addEventListener('livewire:navigated', function() {
                requestAnimationFrame(hrmsMarkPageLoaded);
                setTimeout(hrmsMarkPageLoaded, 50);
                setTimeout(hrmsMarkPageLoaded, 300);
            });
        </script>
        <!-- END SCRIPTS -->
    </body>

</html>

