<!DOCTYPE html>
<html lang="en" dir="ltr" data-nav-layout="vertical" data-nav-style="icon-click" class="light fi nvqf-filament-theme-blend" data-header-styles="light" data-menu-styles="color" data-width="fullwidth">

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
                    r.style.setProperty('--body-bg', '249 250 252');
                    r.style.setProperty('--default-body-bg-color', '249 250 252');
                    localStorage.setItem('theme', 'light');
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

            /* Collapsed sidebar applied only when data-toggled indicates closed state
               so the footer toggle button cycles between collapsed/expanded correctly. */
            @media (min-width: 992px) {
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

                /*
                 * Keep Organization submenu open on organogram pages.
                 * Boot JS (toggleSidemenu) forces display:none; !important beats that
                 * while the rail is expanded.
                 */
                html[data-nav-layout="vertical"]:not([data-toggled$="-closed"]):not([data-toggled="close"])
                    .app-sidebar.nvqf-sidebar
                    .slide.has-sub[data-nvqf-keep-open="1"] > .slide-menu.child1 {
                    display: block !important;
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
        
        {{-- Theme CSS via Vite (same entries as layouts/master.blade.php) --}}
        @vite(['resources/sass/app.scss', 'resources/css/app.css'])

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
                --font-family: '{!! filament()->getFontFamily() !!}';
                --mono-font-family: '{!! filament()->getMonoFontFamily() !!}';
                --serif-font-family: '{!! filament()->getSerifFontFamily() !!}';
                --sidebar-width: {{ filament()->getSidebarWidth() }};
                --collapsed-sidebar-width: {{ filament()->getCollapsedSidebarWidth() }};
                --default-theme-mode: {{ filament()->getDefaultThemeMode()->value }};
            }
        </style>

        {{-- Filament panel hooks (AdminPanelProvider STYLES_AFTER: filament.custom-styles, etc.) — required when not using filament-panels layout base --}}
        {!! \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::STYLES_AFTER) !!}

        @livewireStyles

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

            {{-- Keep Organization open after boot JS collapses submenus (no Vite dependency) --}}
            <script>
                (function () {
                    function restoreOrgMenu() {
                        var html = document.documentElement;
                        var t = html.getAttribute('data-toggled') || '';
                        if (t === 'icon-click-closed' || t === 'menu-click-closed' || t === 'icon-hover-closed' || t === 'menu-hover-closed' || t === 'close') {
                            return;
                        }
                        var slide = document.querySelector('.app-sidebar .slide.has-sub[data-nvqf-org-menu="1"][data-nvqf-keep-open="1"]');
                        if (!slide) {
                            slide = document.querySelector('.app-sidebar .slide.has-sub[data-nvqf-org-menu="1"] .slide.active, .app-sidebar .slide.has-sub[data-nvqf-org-menu="1"] .side-menu__item.active');
                            if (slide) {
                                slide = slide.closest('.slide.has-sub[data-nvqf-org-menu="1"]');
                            }
                        }
                        if (!slide) return;
                        slide.classList.add('open', 'active');
                        var trigger = slide.querySelector(':scope > .side-menu__item');
                        if (trigger) {
                            trigger.classList.add('active');
                            trigger.setAttribute('aria-expanded', 'true');
                        }
                        var menu = slide.querySelector(':scope > .slide-menu');
                        if (menu) {
                            menu.style.setProperty('display', 'block', 'important');
                        }
                    }
                    restoreOrgMenu();
                    document.addEventListener('DOMContentLoaded', restoreOrgMenu);
                    window.addEventListener('load', restoreOrgMenu);
                    document.addEventListener('livewire:navigated', function () {
                        setTimeout(restoreOrgMenu, 0);
                        setTimeout(restoreOrgMenu, 100);
                    });
                    setTimeout(restoreOrgMenu, 0);
                    setTimeout(restoreOrgMenu, 100);
                    setTimeout(restoreOrgMenu, 400);
                })();
            </script>

            {{-- Collapsed sidebar tooltips: inline so they work even if Vite bundle is cached/missing --}}
            <script>
                (function () {
                    var tipEl = null;

                    function railCollapsed() {
                        if (window.innerWidth < 992) return false;
                        var t = document.documentElement.getAttribute('data-toggled') || '';
                        if (t === 'icon-click-closed' || t === 'menu-click-closed' || t === 'icon-hover-closed' || t === 'menu-hover-closed') {
                            return true;
                        }
                        var rail = document.querySelector('.app-sidebar.nvqf-sidebar');
                        if (!rail) return false;
                        var w = rail.getBoundingClientRect().width;
                        return w > 0 && w <= 96;
                    }

                    function hideTip() {
                        if (!tipEl) return;
                        tipEl.classList.remove('is-visible');
                        tipEl.setAttribute('aria-hidden', 'true');
                    }

                    function showTip(item, label) {
                        if (!tipEl) {
                            tipEl = document.createElement('div');
                            tipEl.className = 'nvqf-sidebar-menu-tooltip';
                            tipEl.setAttribute('role', 'tooltip');
                            document.body.appendChild(tipEl);
                        }
                        tipEl.textContent = label;
                        tipEl.classList.add('is-visible');
                        tipEl.setAttribute('aria-hidden', 'false');
                        var rect = item.getBoundingClientRect();
                        tipEl.style.top = Math.max(8, rect.top + rect.height / 2) + 'px';
                        tipEl.style.left = (rect.right + 10) + 'px';
                        tipEl.style.transform = 'translateY(-50%)';
                    }

                    function bind() {
                        var sidebar = document.getElementById('sidebar');
                        if (!sidebar || sidebar.dataset.nvqfTooltipBound === '1') return;
                        sidebar.dataset.nvqfTooltipBound = '1';

                        sidebar.querySelectorAll('.main-menu .side-menu__item').forEach(function (item) {
                            var labelEl = item.querySelector('.side-menu__label');
                            if (labelEl) {
                                var label = labelEl.textContent.trim();
                                if (label) item.setAttribute('data-nav-label', label);
                            }
                        });

                        sidebar.addEventListener('mouseover', function (e) {
                            var item = e.target.closest('.main-menu .side-menu__item');
                            if (!item || !sidebar.contains(item)) return;
                            if (!railCollapsed()) { hideTip(); return; }
                            var label = item.getAttribute('data-nav-label') || (item.querySelector('.side-menu__label') && item.querySelector('.side-menu__label').textContent.trim());
                            if (label) showTip(item, label);
                        });

                        sidebar.addEventListener('mouseleave', function (e) {
                            if (!e.relatedTarget || !sidebar.contains(e.relatedTarget)) hideTip();
                        });

                        var scrollEl = sidebar.querySelector('#sidebar-scroll');
                        if (scrollEl) scrollEl.addEventListener('scroll', hideTip, { passive: true });
                    }

                    function init() { bind(); if (!railCollapsed()) hideTip(); }
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', init);
                    } else {
                        init();
                    }
                    document.addEventListener('livewire:navigated', init);
                })();
            </script>

            {{-- MAIN-CONTENT: @extends + @section('content'), or layout component $slot --}}
            @php
                $hrmsShellUser = auth()->user();
                $isHrmsShellPage = \App\Support\HrmsRouting::isFilamentHrmsShellRequest($hrmsShellUser);
            @endphp
            @hasSection('content')
                @yield('content')
            @elseif ($isHrmsShellPage)
                <div id="hrms-app-shell" class="hrms-app-shell hrms-ui-ref">
                    <script>
                        (function () {
                            var el = document.getElementById('hrms-app-shell');
                            if (!el) return;
                            var s = localStorage.getItem('nvqf-dashboard-text-scale') || '100';
                            if (['90', '100', '112', '125'].indexOf(s) < 0) s = '100';
                            ['nvqf-text-scale-90', 'nvqf-text-scale-100', 'nvqf-text-scale-112', 'nvqf-text-scale-125'].forEach(function (c) {
                                el.classList.remove(c);
                            });
                            el.classList.add('nvqf-text-scale-' + s);
                        })();
                    </script>
                    <div class="main-content app-content hrms-ref-canvas hrms-shell-welcome-band">
                        <x-hrms.dashboard-page-header />
                    </div>
                    <div class="hrms-app-shell__body">
                        {{ $slot ?? '' }}
                    </div>
                </div>
            @else
                {{ $slot ?? '' }}
            @endif
            <!-- MAIN-CONTENT -->

            <!-- FOOTER -->
            @include('layouts.components.footer')

            <!-- END FOOTER -->

        </div>

        <x-media-preview-modal />

        <!-- SCRIPTS -->
        @include('layouts.components.scripts')

        @stack('scripts')
        
        @livewireScripts

        @include('partials.livewire-table-hs-dropdowns')

        @filamentScripts(withCore: true)

        {!! \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SCRIPTS_AFTER) !!}

        <!-- STICKY JS -->
        <script src="{{ asset('build/assets/sticky.js') }}" data-navigate-track="reload"></script>

        @vite(['resources/js/app.js', 'resources/assets/js/custom-switcher.js'])

        @auth
            @if (\App\Support\HrmsRouting::isFilamentHrmsShellRequest())
                @php
                    $viteManifestPath = public_path('build/manifest.json');
                    $hasNvqfTextSizeEntry = is_file($viteManifestPath)
                        && str_contains(file_get_contents($viteManifestPath), '"resources/assets/js/nvqf-text-size-control.js"');
                @endphp
                @if ($hasNvqfTextSizeEntry)
                    <script type="module" src="{{ Vite::asset('resources/assets/js/nvqf-text-size-control.js') }}" data-navigate-track="reload"></script>
                @endif
            @endif
        @endauth
        
        <!-- Hide loader and show content when everything is ready -->
        <script>
            // Mark body as loaded when DOM and Alpine are ready
            document.addEventListener('DOMContentLoaded', function() {
                var checkReady = setInterval(function() {
                    if (typeof Alpine !== 'undefined' && typeof Livewire !== 'undefined') {
                        clearInterval(checkReady);
                        checkReady = null;
                        requestAnimationFrame(function() {
                            requestAnimationFrame(function() {
                                document.body.classList.add('loaded');
                            });
                        });
                    }
                }, 120);
                setTimeout(function() {
                    if (checkReady != null) {
                        clearInterval(checkReady);
                    }
                    document.body.classList.add('loaded');
                }, 1000);
            });
        </script>
        <!-- END SCRIPTS -->
    </body>

</html>

