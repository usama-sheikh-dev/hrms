{{-- STYLES_AFTER: CSS overrides only. Full theme + Vite app.scss load from filament-master (no duplicate links). --}}
<style>
    /* Hide Filament header on hybrid layout (layouts.filament-master sets html.nvqf-filament-theme-blend). */
    html.nvqf-filament-theme-blend .page .fi-header-heading,
    html.nvqf-filament-theme-blend .page .fi-header {
        display: none !important;
    }
    
    /* Full-width Filament layout only inside theme-wrapped dashboard pages */
    html.nvqf-filament-theme-blend .page .fi-main {
        max-width: 100% !important;
        width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    html.nvqf-filament-theme-blend .page .fi-main-ctn {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    html.nvqf-filament-theme-blend .page .fi-page-content {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    html.nvqf-filament-theme-blend .page .fi-page-main {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    
    /*
     | main-content uses theme sidebar margin-inline-start; width:100% is laid out as 100% of the
     | parent PLUS margin → horizontal overflow → .fi-body overflow-x:hidden clips the right edge.
     */
    .main-content.app-content {
        width: auto !important;
        max-width: 100% !important;
        min-width: 0 !important;
        box-sizing: border-box !important;
    }

    .main-content .container-fluid {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        padding-left: 1rem !important;
        padding-right: 1rem !important;
        box-sizing: border-box !important;
    }
    
    html.nvqf-filament-theme-blend .page .fi-page {
        padding: 0 !important;
        min-height: calc(100vh - 200px) !important;
    }

    html.nvqf-filament-theme-blend .page .fi-layout {
        width: 100% !important;
    }

    html.nvqf-filament-theme-blend .page .fi-page-main {
        padding-bottom: 4rem !important;
        margin-bottom: 0 !important;
        min-height: calc(100vh - 250px) !important;
    }
    
    /* Proper spacing for main content */
    .main-content.app-content {
        min-height: auto !important;
        padding-bottom: 6rem !important;
        margin-bottom: 0 !important;
        position: relative !important;
    }
    
    /* Ensure container has proper spacing */
    .main-content .container-fluid {
        padding-bottom: 4rem !important;
        margin-bottom: 3rem !important;
        position: relative !important;
    }

    /*
     | HRMS dashboard v2 (#nvqf-dashboard-root): the padding/margin above creates a tall empty
     | bluish band between the last cards and the footer. Keep only a modest 1rem under cards.
     */
    .page:has(#nvqf-dashboard-root) {
        justify-content: flex-start !important;
    }
    .page:has(#nvqf-dashboard-root) .main-content.app-content,
    .main-content.app-content:has(#nvqf-dashboard-root) {
        padding-bottom: 0 !important;
        margin-bottom: 0 !important;
        min-height: 0 !important;
        height: auto !important;
        flex: 0 0 auto !important;
    }
    .main-content .container-fluid#nvqf-dashboard-root,
    #nvqf-dashboard-root.container-fluid {
        padding-bottom: 1rem !important;
        margin-bottom: 0 !important;
        min-height: 0 !important;
        height: auto !important;
    }
    .page:has(#nvqf-dashboard-root) > footer,
    .page:has(#nvqf-dashboard-root) > footer.mt-auto {
        margin-top: 1.25rem !important;
    }
    
    /* Ensure page wrapper has proper spacing */
    .page {
        min-height: 100vh !important;
        display: flex !important;
        flex-direction: column !important;
    }
    
    /* Main content area should take available space */
    .main-content {
        flex: 1 !important;
        padding-bottom: 6rem !important;
    }
    
    html.nvqf-filament-theme-blend .page .fi-page-content {
        padding-bottom: 4rem !important;
        min-height: calc(100vh - 300px) !important;
    }

    html.nvqf-filament-theme-blend .page .fi-main {
        padding-bottom: 4rem !important;
        min-height: calc(100vh - 200px) !important;
    }

    html.nvqf-filament-theme-blend .page .fi-main-ctn {
        padding-bottom: 4rem !important;
    }
    
    /* Prevent content overflow */
    .fi-body {
        overflow-x: hidden !important;
    }

    /*
     | Filament toast stack (.fi-no): above chrome (z), sit just under fixed app header (~4.25rem), not flush to viewport top.
     */
    html.fi .fi-no {
        z-index: 10100 !important;
        gap: 0.5rem !important;
    }

    html.fi .fi-no.fi-vertical-align-start {
        top: 5.75rem !important;
        bottom: auto !important;
        padding-top: 0.35rem !important;
    }

    html.fi .fi-no .fi-no-notification {
        pointer-events: auto !important;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.14) !important;
        padding: 0.75rem 0.875rem 0.75rem 0.75rem !important;
        gap: 0.625rem !important;
        min-height: 2.75rem !important;
        align-items: center !important;
    }

    html.fi .fi-no .fi-no-notification-icon,
    html.fi .fi-no .fi-no-notification-icon svg {
        width: 1.25rem !important;
        height: 1.25rem !important;
        flex-shrink: 0 !important;
    }

    html.fi .fi-no .fi-no-notification-main {
        gap: 0 !important;
        min-height: 0 !important;
        padding: 0 !important;
    }

    html.fi .fi-no .fi-no-notification-text {
        gap: 0 !important;
    }

    html.fi .fi-no .fi-no-notification-close-btn,
    html.fi .fi-no .fi-no-notification-close-btn.fi-icon-btn {
        width: 1.625rem !important;
        height: 1.625rem !important;
        min-height: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        flex-shrink: 0 !important;
    }

    html.fi .fi-no .fi-no-notification-close-btn svg {
        width: 1rem !important;
        height: 1rem !important;
    }

    html.fi .fi-no .fi-no-notification-actions {
        margin-top: 0.25rem !important;
        gap: 0.25rem !important;
    }

    /*
     | Toast copy: Filament uses h3 for titles; theme heading styles inflate size — keep normal body text.
     */
    html.fi .fi-no .fi-no-notification {
        font-size: 0.9375rem !important;
        line-height: 1.45 !important;
    }

    html.fi .fi-no .fi-no-notification-title,
    html.fi .fi-no h3.fi-no-notification-title {
        font-size: 0.9375rem !important;
        font-weight: 400 !important;
        line-height: 1.45 !important;
        margin: 0 !important;
        letter-spacing: normal !important;
    }

    html.fi .fi-no .fi-no-notification-body {
        font-size: 0.875rem !important;
        font-weight: 400 !important;
        line-height: 1.45 !important;
        margin-top: 0.25rem !important;
        color: rgb(71 85 105) !important;
    }

    html.fi.dark .fi-no .fi-no-notification-body {
        color: rgb(148 163 184) !important;
    }

    html.fi .fi-no .fi-no-notification-date {
        font-size: 0.75rem !important;
        line-height: 1.35 !important;
        font-weight: 400 !important;
    }

    html.fi .fi-no .fi-no-notification-text {
        font-size: 0.9375rem !important;
        font-weight: 400 !important;
        line-height: 1.45 !important;
    }

    /* Theme h3 / Filament font-medium — normalize all toast copy to regular body size */
    html.fi .fi-no .fi-no-notification-main :where(
        h1, h2, h3, h4, h5, h6,
        p, span, time, div,
        strong, b
    ) {
        font-size: inherit !important;
        font-weight: 400 !important;
        line-height: inherit !important;
    }

    /* Inline page alerts (x-alert) — match toast body size */
    html.fi .alert.custom-alert-icon {
        font-size: 0.9375rem !important;
        line-height: 1.45 !important;
        padding: 0.625rem 0.875rem !important;
        margin-bottom: 0.75rem !important;
    }

    html.fi .alert.custom-alert-icon > div:last-of-type {
        font-size: inherit !important;
        font-weight: 400 !important;
    }

    /*
     | Fixed NVQF sidebar must stay above Filament’s main shell so anchor clicks hit the rail,
     | not an invisible layer from .fi-page / Livewire roots (same .page sibling, later in DOM).
     */
    @media (min-width: 992px) {
        html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar {
            z-index: 160 !important;
            pointer-events: auto !important;
        }

        html[data-nav-layout="vertical"] .page .main-content.app-content,
        html[data-nav-layout="vertical"] .page .app-content,
        html[data-nav-layout="vertical"] .page footer,
        html[data-nav-layout="vertical"] .page .app-header {
            transition: margin-inline-start 0.28s cubic-bezier(0.4, 0, 0.2, 1),
                        padding-inline-start 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        }

        html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .side-menu__item {
            pointer-events: auto !important;
            position: relative;
            z-index: 1;
        }
    }

    /* Collapsed sidebar: hover tooltip (icon rail) */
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

    /*
     | NVQF sidebar typography — match Institute Registration System (Filament / theme can drift).
     */
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide__category,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide__category {
        font-size: 12px !important;
        font-weight: 800 !important;
        letter-spacing: 0.1em !important;
        text-transform: uppercase !important;
        color: #9aabbf !important;
        opacity: 1 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide__category .category-name,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide__category .category-name {
        font-size: inherit !important;
        font-weight: 800 !important;
        letter-spacing: inherit !important;
        text-transform: inherit !important;
        opacity: 1 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide__category--accent-overview .category-name,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide__category--accent-overview .category-name,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide__category--ess .category-name,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide__category--ess .category-name {
        color: #10b981 !important;
        font-weight: 800 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide__category--accent-administration .category-name,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide__category--accent-administration .category-name {
        color: #2f4798 !important;
        font-weight: 800 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .side-menu__item,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .side-menu__item {
        font-size: 13px !important;
        font-weight: 500 !important;
        line-height: 1.3 !important;
        color: #526080 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .side-menu__item .side-menu__label,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .side-menu__item .side-menu__label {
        font-size: inherit !important;
        font-weight: inherit !important;
        color: inherit !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .side-menu__angle,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .side-menu__angle {
        margin-inline-start: auto;
        flex-shrink: 0;
        font-size: 1.125rem;
        line-height: 1;
        opacity: 0.55;
        transition: transform 0.2s ease;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub.open > .side-menu__item .side-menu__angle,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub.open > .side-menu__item .side-menu__angle {
        transform: rotate(90deg);
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub.open > .slide-menu.child1,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub.open > .slide-menu.child1 {
        display: block !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 {
        padding: 0.25rem 0 0.5rem 0.375rem !important;
        margin: 0 0 0 0.25rem !important;
        border-inline-start: 2px solid #e8edf5 !important;
        list-style: none !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 > .slide,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 li,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 > .slide,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 li {
        margin: 2px 8px 2px 4px !important;
        padding: 0 !important;
        padding-inline-start: 0 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item {
        padding: 8px 12px !important;
        font-size: 12.5px !important;
        color: #526080 !important;
        background: transparent !important;
        border: 1px solid transparent !important;
        opacity: 1 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item::before,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:before,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item::before,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:before {
        display: none !important;
        content: none !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item .side-menu__label,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item .side-menu__icon,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item .side-menu__label,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item .side-menu__icon,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item .side-menu__label,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item .side-menu__icon {
        color: #526080 !important;
        opacity: 1 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:focus-visible,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:focus-visible,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:focus-visible {
        background-color: #f7f9fe !important;
        color: #0f1729 !important;
        border-color: transparent !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover .side-menu__label,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover .side-menu__icon,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:focus-visible .side-menu__label,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:focus-visible .side-menu__icon,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover .side-menu__label,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover .side-menu__icon,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover .side-menu__label,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item:hover .side-menu__icon {
        color: #0f1729 !important;
        opacity: 1 !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item.active,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item.active,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item.active {
        background-color: rgba(75, 98, 190, 0.08) !important;
        color: #4b62be !important;
        border-color: rgba(75, 98, 190, 0.18) !important;
    }

    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item .side-menu__label,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item .side-menu__icon,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item.active .side-menu__label,
    html.nvqf-filament-theme-blend .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .side-menu__item.active .side-menu__icon,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item .side-menu__label,
    html[data-nav-layout="vertical"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item .side-menu__icon,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item .side-menu__label,
    html[data-menu-styles="color"] .page .app-sidebar.nvqf-sidebar .slide.has-sub .slide-menu.child1 .slide.active > .side-menu__item .side-menu__icon {
        color: #4b62be !important;
        opacity: 1 !important;
    }

    @media (min-width: 992px) {
        /*
         | Filament’s .fi-layout / main.fi-main are full viewport width (fixed rail is out of flow).
         | The shell paints after the sidebar and can win hit-testing over the rail — sidebar links
         | feel “dead”. Pass events through the shell; restore them only on real panel content.
         */
        html[data-nav-layout="vertical"] .page .fi-layout,
        html[data-nav-layout="vertical"] .page .fi-layout .fi-main-ctn,
        html[data-nav-layout="vertical"] .page .fi-layout main.fi-main {
            pointer-events: none !important;
        }

        html[data-nav-layout="vertical"] .page .fi-layout .fi-main-ctn > *,
        html[data-nav-layout="vertical"] .page .fi-layout main.fi-main > * {
            pointer-events: auto !important;
        }

        /*
         | Filament searchable selects / table filters render .fi-dropdown-panel (Alpine float)
         | as a sibling of the Livewire root or outside the direct-child chain above. Those nodes
         | still sit under fi-main/fi-layout pointer-events:none and cannot receive clicks until
         | explicitly re-enabled (same pattern as .fi-modal z-index fix).
         */
        html[data-nav-layout="vertical"] .fi-dropdown-panel {
            pointer-events: auto !important;
            z-index: 10200 !important;
        }
    }

    /* Theme mobile overlay must never block the desktop rail if JS leaves .active on */
    @media (min-width: 992px) {
        #responsive-overlay {
            pointer-events: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
        }
    }

    /* Boot spinner: keep visible but never steal clicks (sidebar/buttons work immediately) */
    #loader {
        pointer-events: none !important;
    }
    
    /* Hide Filament navigation tabs */
    .fi-topbar,
    .fi-topbar-nav,
    .fi-navigation,
    .fi-sidebar,
    .fi-sidebar-nav,
    nav[aria-label="Main navigation"],
    .fi-topbar-item,
    .fi-navigation-item {
        display: none !important;
    }
    
    /* Hide Filament top navigation bar */
    .fi-topbar-container,
    .fi-topbar-content {
        display: none !important;
    }
    
    /* Fix header position - always stay at top - CRITICAL */
    .app-header {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        z-index: 100 !important;
        transform: translateZ(0) !important;
        will-change: auto !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /*
     | Filament modals must stack above .app-header (z-index: 100) and sidebar rail (~160).
     | Theme / Tailwind defaults can leave .fi-modal below the fixed chrome.
     */
    html.fi .fi-modal {
        z-index: 10300 !important;
    }

    /*
     | Long modal forms: scroll the body only. Do not restyle .fi-modal-window / .fi-modal-window-ctn
     | (flex, max-height, overflow on those nodes breaks Filament + Alpine transitions and can hide
     | the entire dialog while the backdrop still shows).
     */
    html.fi .fi-modal:not(.fi-modal-slide-over):not(.fi-width-screen) .fi-modal-window-has-content .fi-modal-content {
        max-height: min(75vh, calc(100vh - 10rem));
        max-height: min(75vh, calc(100dvh - 10rem));
        overflow-y: auto;
        overflow-x: hidden;
        -webkit-overflow-scrolling: touch;
    }

    /*
     | Document upload / form modals: keep Cancel + Save in one row (same issue as delete dialogs).
     */
    html.fi .fi-modal-footer:has(.ti-btn-primary),
    html.fi .fi-modal-footer:has(.ti-btn-outline-primary),
    html.fi .fi-modal-footer:has(.hrms-form-primary-action),
    html.fi .fi-modal-footer:has(.hrms-form-outline-action) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 0.75rem !important;
    }

    html.fi .fi-modal-footer-actions:has(.ti-btn-primary),
    html.fi .fi-modal-footer-actions:has(.ti-btn-outline-primary),
    html.fi .fi-modal-footer-actions:has(.hrms-form-primary-action),
    html.fi .fi-modal-footer-actions:has(.hrms-form-outline-action) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        gap: 0.5rem !important;
        align-items: center !important;
        justify-content: flex-end !important;
        width: auto !important;
        max-width: 100% !important;
    }

    html.fi .fi-modal-footer-actions:has(.hrms-form-primary-action) > *,
    html.fi .fi-modal-footer-actions:has(.hrms-form-outline-action) > * {
        flex: 0 0 auto !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
    }

    html.fi .fi-modal-footer-actions:has(.hrms-form-primary-action) .fi-ac,
    html.fi .fi-modal-footer-actions:has(.hrms-form-outline-action) .fi-ac {
        display: inline-flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        width: auto !important;
        align-items: center !important;
    }

    /*
     | Modal copy: global theme styles often inflate heading/description — keep dialogs readable.
     */
    html.fi .fi-modal-heading {
        font-size: 1.125rem !important;
        font-weight: 600 !important;
        line-height: 1.35 !important;
        letter-spacing: -0.015em;
        margin: 0 !important;
    }

    html.fi .fi-modal-description {
        font-size: 0.875rem !important;
        font-weight: 400 !important;
        line-height: 1.5 !important;
        color: rgb(71 85 105) !important;
        margin: 0.5rem 0 0 !important;
    }

    html.fi.dark .fi-modal-description {
        color: rgb(148 163 184) !important;
    }

    /*
     | Confirmation modals (HrmsDeleteAction / HrmsDeleteBulkAction): polished Cancel + Delete.
     | Footer must stay row: theme / Filament can make children width:100%, which stacks buttons.
     */
    html.fi .fi-modal-footer:has(.hrms-modal-btn) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 0.75rem !important;
    }

    html.fi .fi-modal-footer-actions:has(.hrms-modal-btn) {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
        gap: 0.75rem !important;
        align-items: center !important;
        justify-content: center !important;
        padding-top: 0.25rem !important;
        width: auto !important;
        max-width: 100% !important;
    }

    html.fi .fi-modal-footer-actions:has(.hrms-modal-btn) > * {
        flex: 0 0 auto !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: none !important;
    }

    html.fi .fi-modal-footer-actions:has(.hrms-modal-btn) .fi-ac {
        display: inline-flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        width: auto !important;
        align-items: center !important;
    }

    html.fi .fi-modal-footer-actions:has(.hrms-modal-btn) .fi-btn {
        width: auto !important;
        max-width: none !important;
    }

    html.fi .fi-modal-footer-actions .hrms-modal-btn {
        min-height: 2.5rem !important;
        padding-inline: 1.35rem !important;
        border-radius: 0.5rem !important;
        font-weight: 600 !important;
        font-size: 0.875rem !important;
        letter-spacing: 0.01em !important;
        transition: transform 0.12s ease, box-shadow 0.15s ease, filter 0.12s ease, background-color 0.12s ease, border-color 0.12s ease !important;
    }

    html.fi .fi-modal-footer-actions .hrms-modal-btn:hover:not(:disabled) {
        transform: translateY(-1px);
    }

    html.fi .fi-modal-footer-actions .hrms-modal-btn:focus-visible {
        outline: 2px solid rgb(59 130 246 / 0.55);
        outline-offset: 2px;
    }

    html.fi .fi-modal-footer-actions .hrms-modal-btn-cancel {
        background: #ffffff !important;
        color: #334155 !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06) !important;
    }

    html.fi .fi-modal-footer-actions .hrms-modal-btn-cancel:hover:not(:disabled) {
        background: #f8fafc !important;
        border-color: #cbd5e1 !important;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08) !important;
    }

    html.fi.dark .fi-modal-footer-actions .hrms-modal-btn-cancel {
        background: rgb(30 41 59 / 0.85) !important;
        color: rgb(241 245 249) !important;
        border-color: rgb(51 65 85 / 0.9) !important;
    }

    html.fi.dark .fi-modal-footer-actions .hrms-modal-btn-cancel:hover:not(:disabled) {
        background: rgb(51 65 85 / 0.95) !important;
        border-color: rgb(71 85 105) !important;
    }

    html.fi .fi-modal-footer-actions .hrms-modal-btn-danger {
        background: linear-gradient(180deg, #f87171 0%, #dc2626 55%, #b91c1c 100%) !important;
        color: #ffffff !important;
        border: 0 !important;
        box-shadow: 0 2px 12px rgba(220, 38, 38, 0.4) !important;
    }

    html.fi .fi-modal-footer-actions .hrms-modal-btn-danger:hover:not(:disabled) {
        filter: brightness(1.06);
        box-shadow: 0 4px 18px rgba(185, 28, 28, 0.45) !important;
    }
    
    /* Prevent sticky.js from moving header */
    .app-header.sticky,
    .app-header.sticky-pin,
    .app-header[class*="sticky"] {
        position: fixed !important;
        top: 0 !important;
        transform: translateZ(0) !important;
        margin-top: 0 !important;
    }
    
    /*
     | Livewire containment for dashboard Livewire islands — must NOT apply to Filament
     | resource pages: their root [wire:id] is div.fi-page, and `contain` breaks layout
     | for Filament/Heroicons (search field, actions), producing enormous SVGs.
     |
     | Do not use `paint`: it clips all descendant painting to this box, so Filament modals
     | (fixed, centered on the viewport) render invisible while only the backdrop overlap
     | inside nested Livewire roots (e.g. relation managers on employee edit) is seen.
     |
     | `layout` + `style` alone can still break action modals that live under `height:0`
     | `wire:partial="action-modals"` inside Filament tables — disable containment on those roots.
     */
    html.nvqf-filament-theme-blend .page [wire\:id]:not(.fi-page) {
        contain: layout style !important;
    }

    html.nvqf-filament-theme-blend .page [wire\:id]:not(.fi-page).fi-resource-relation-manager,
    html.nvqf-filament-theme-blend .page [wire\:id]:not(.fi-page):has(.fi-resource-relation-manager),
    html.nvqf-filament-theme-blend .page [wire\:id]:not(.fi-page):has(.fi-ta),
    html.nvqf-filament-theme-blend .page [wire\:id]:not(.fi-page):has([wire\:partial^='action-modals']),
    html.nvqf-filament-theme-blend .page [wire\:id]:not(.fi-page).fi-hrms-shell,
    html.nvqf-filament-theme-blend .page [wire\:id]:not(.fi-page):has(.fi-hrms-shell) {
        contain: none !important;
    }

    html.fi [wire\:partial^='action-modals'] {
        overflow: visible !important;
    }

    /* Ensure main content has proper spacing below fixed header */
    .main-content.app-content {
        margin-top: 4.25rem !important;
        padding-top: 0 !important;
    }
    
    /* Prevent page wrapper from affecting header */
    .page {
        padding-top: 0 !important;
        margin-top: 0 !important;
    }
    
    /* Ensure body doesn't cause shifts */
    body {
        padding-top: 0 !important;
        margin-top: 0 !important;
    }

    /*
     |----------------------------------------------------------------------
     | Filament CRUD without theme wrapper (e.g. HRMS resources)
     |----------------------------------------------------------------------
     | Dashboard / Applications use Blade that includes .main-content.app-content,
     | which receives sidebar margin from _nvqf-sidebar.scss. Default Filament
     | resource pages render .fi-page only — they need the same horizontal offset
     | and must NOT use the global "hide .fi-header" / zero-padding rules meant
     | for the full-width dashboard.
     */
    @media (min-width: 992px) {
        /*
         | Hybrid shell (html.nvqf-filament-theme-blend) always ships .main-content — skip :has on .page.
         | These rules apply only when the panel uses the NVQF html attrs without the hybrid class.
         */
        html:not(.nvqf-filament-theme-blend) [data-nav-layout="vertical"] .page:not(:has(.main-content.app-content)):has(.fi-page) .fi-page {
            margin-inline-start: 230px !important;
            margin-top: 4.25rem !important;
            box-sizing: border-box !important;
            padding-inline: 1rem !important;
            max-width: none !important;
            width: auto !important;
        }

        html:not(.nvqf-filament-theme-blend)[data-toggled="icon-click-closed"] [data-nav-layout="vertical"] .page:not(:has(.main-content.app-content)):has(.fi-page) .fi-page,
        html:not(.nvqf-filament-theme-blend)[data-toggled="icon-hover-closed"] [data-nav-layout="vertical"] .page:not(:has(.main-content.app-content)):has(.fi-page) .fi-page,
        html:not(.nvqf-filament-theme-blend)[data-toggled="menu-click-closed"] [data-nav-layout="vertical"] .page:not(:has(.main-content.app-content)):has(.fi-page) .fi-page,
        html:not(.nvqf-filament-theme-blend)[data-toggled="menu-hover-closed"] [data-nav-layout="vertical"] .page:not(:has(.main-content.app-content)):has(.fi-page) .fi-page {
            margin-inline-start: 5rem !important;
        }
    }

    html:not(.nvqf-filament-theme-blend) .page:not(:has(.main-content.app-content)) .fi-page-content {
        padding-left: unset !important;
        padding-right: unset !important;
        width: unset !important;
        max-width: unset !important;
    }

    html:not(.nvqf-filament-theme-blend) .page:not(:has(.main-content.app-content)) .fi-page-main {
        padding-left: unset !important;
        padding-right: unset !important;
        width: unset !important;
        max-width: unset !important;
    }

    html:not(.nvqf-filament-theme-blend) .page:not(:has(.main-content.app-content)) .fi-main {
        padding-left: unset !important;
        padding-right: unset !important;
        max-width: unset !important;
        width: unset !important;
    }

    html:not(.nvqf-filament-theme-blend) .page:not(:has(.main-content.app-content)) .fi-main-ctn {
        padding-left: unset !important;
        padding-right: unset !important;
        max-width: unset !important;
        width: unset !important;
    }

    /* Undo global .fi-page shrink rules for standalone Filament pages */
    html:not(.nvqf-filament-theme-blend) .page:not(:has(.main-content.app-content)) .fi-page {
        padding: unset !important;
        min-height: unset !important;
    }

    /*
     | Filament v4 icons are svg.fi-icon.fi-size-* — if theme CSS order/containment strips
     | utilities, SVGs render at intrinsic size (huge). Scope to .fi-page OR .fi-hrms-shell
     | (HRMS uses User Management–style shell without x-filament-panels::page).
     */
    .page .fi-page svg.fi-icon,
    .page .fi-hrms-shell svg.fi-icon,
    .page .main-content.app-content svg.fi-icon {
        flex-shrink: 0 !important;
        max-width: 2rem !important;
        max-height: 2rem !important;
    }

    .page .fi-page svg.fi-icon.fi-size-xs,
    .page .fi-hrms-shell svg.fi-icon.fi-size-xs,
    .page .main-content.app-content svg.fi-icon.fi-size-xs {
        width: 0.75rem !important;
        height: 0.75rem !important;
    }

    .page .fi-page svg.fi-icon.fi-size-sm,
    .page .fi-hrms-shell svg.fi-icon.fi-size-sm,
    .page .main-content.app-content svg.fi-icon.fi-size-sm {
        width: 1rem !important;
        height: 1rem !important;
    }

    .page .fi-page svg.fi-icon.fi-size-md,
    .page .fi-hrms-shell svg.fi-icon.fi-size-md,
    .page .main-content.app-content svg.fi-icon.fi-size-md {
        width: 1.25rem !important;
        height: 1.25rem !important;
    }

    .page .fi-page svg.fi-icon.fi-size-lg,
    .page .fi-hrms-shell svg.fi-icon.fi-size-lg,
    .page .main-content.app-content svg.fi-icon.fi-size-lg {
        width: 1.5rem !important;
        height: 1.5rem !important;
    }

    .page .fi-page svg.fi-icon.fi-size-xl,
    .page .fi-hrms-shell svg.fi-icon.fi-size-xl,
    .page .main-content.app-content svg.fi-icon.fi-size-xl {
        width: 1.75rem !important;
        height: 1.75rem !important;
    }

    .page .fi-page svg.fi-icon.fi-size-2xl,
    .page .fi-hrms-shell svg.fi-icon.fi-size-2xl,
    .page .main-content.app-content svg.fi-icon.fi-size-2xl {
        width: 2rem !important;
        height: 2rem !important;
    }

    /* Backup if classes are missing from SVG (prefix icons, empty-state): cap any svg in Filament table/input chrome */
    .page .fi-hrms-shell .fi-ta svg,
    .page .fi-hrms-shell .fi-input-wrp svg,
    .page .fi-hrms-shell .fi-ta-search-field svg,
    .page .main-content.app-content .fi-ta svg,
    .page .main-content.app-content .fi-input-wrp svg {
        max-width: 2rem !important;
        max-height: 2rem !important;
        width: 1.25rem !important;
        height: 1.25rem !important;
        flex-shrink: 0 !important;
    }

    .page .fi-hrms-shell .fi-ta-empty-state svg,
    .page .main-content.app-content .fi-ta-empty-state svg {
        width: 3.5rem !important;
        height: 3.5rem !important;
        max-width: 4rem !important;
        max-height: 4rem !important;
    }

    /*
     | HRMS / User Management–style shell: .page in app SCSS uses flex + justify-center,
     | which breaks admin list/forms. :has(> .fi-hrms-shell) only checks direct children (cheap).
     */
    html.nvqf-filament-theme-blend .page:has(> .fi-hrms-shell) {
        justify-content: flex-start !important;
    }

    /*
     | HRMS create/edit: Filament column uses huge min-height → actions sit at bottom of viewport.
     | Scope :has to .fi-page-main / .fi-page-content (small) — not .page (sidebar + whole dashboard).
     */
    html.nvqf-filament-theme-blend .fi-page-main:has(.fi-hrms-shell) {
        min-height: auto !important;
        padding-bottom: 1rem !important;
    }

    html.nvqf-filament-theme-blend .fi-page-content:has(.fi-hrms-shell) {
        min-height: auto !important;
        padding-bottom: 1rem !important;
    }

    html.nvqf-filament-theme-blend .fi-main:has(.fi-hrms-shell),
    html.nvqf-filament-theme-blend .fi-main-ctn:has(.fi-hrms-shell) {
        min-height: auto !important;
        padding-bottom: 0 !important;
    }

    html.nvqf-filament-theme-blend .fi-hrms-shell .main-content.app-content {
        padding-bottom: 1rem !important;
    }

    html.nvqf-filament-theme-blend .fi-hrms-shell .main-content .container-fluid {
        padding-bottom: 0 !important;
        margin-bottom: 0 !important;
    }

    /* Breadcrumb row: keep header actions visible next to long crumbs */
    html.nvqf-filament-theme-blend .fi-hrms-shell .page-header-breadcrumb {
        align-items: flex-start !important;
    }

    html.nvqf-filament-theme-blend .fi-hrms-shell .page-header-breadcrumb > div:first-child {
        min-width: 0 !important;
        flex: 1 1 auto !important;
    }

    html.nvqf-filament-theme-blend .fi-hrms-shell .page-header-breadcrumb .btn-list {
        flex-shrink: 0 !important;
    }

    /*
     | Breadcrumbs — match registration_sys-1 (page-header-breadcrumb + Tabler chevron)
     */
    html.fi .page-header-breadcrumb,
    .hrms-ui-ref .page-header-breadcrumb,
    .fi-hrms-shell .page-header-breadcrumb {
        margin-top: 0.85rem !important;
    }

    html.fi .page-header-breadcrumb .breadcrumb {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        margin-bottom: 0 !important;
        padding: 0 !important;
        list-style: none !important;
    }

    html.fi .page-header-breadcrumb .breadcrumb-item {
        display: flex !important;
        align-items: center !important;
        font-size: 0.875rem !important;
    }

    html.fi .page-header-breadcrumb .breadcrumb-item a {
        color: #4b62be !important;
        font-weight: 500 !important;
        text-decoration: none !important;
    }

    html.fi .page-header-breadcrumb .breadcrumb-item a:hover {
        color: #2f4798 !important;
        text-decoration: underline !important;
    }

    html.fi .page-header-breadcrumb .breadcrumb-item.active {
        color: #213345 !important;
        font-weight: 500 !important;
    }

    html.fi .page-header-breadcrumb .breadcrumb-item + .breadcrumb-item {
        padding-inline-start: 0.5rem !important;
    }

    html.fi .page-header-breadcrumb .breadcrumb-item + .breadcrumb-item::before {
        content: "\ea1c" !important;
        font-family: tabler-icons !important;
        speak: never;
        font-style: normal;
        font-weight: normal;
        font-variant: normal;
        text-transform: none;
        line-height: 1;
        -webkit-font-smoothing: antialiased;
        color: #94a3b8 !important;
        margin-inline-end: 0.5rem !important;
        float: none !important;
        padding-right: 0 !important;
    }

    /*
     | Table pagination — match registration_sys-1 (compact select + navy primary buttons)
     */
    html.fi .table-pagination .table-pagination-controls .ti-btn.ti-btn-sm {
        margin: 0 !important;
        min-width: 2rem !important;
        min-height: 2rem !important;
        padding: 0.26rem 0.5rem !important;
        border-radius: 0.25rem !important;
        font-size: 0.75rem !important;
        line-height: 1 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    html.fi .table-pagination .table-pagination-controls .ti-btn.ti-btn-sm.bg-light:not(:disabled) {
        background: #f3f4f6 !important;
        color: #334155 !important;
        border: 1px solid #e5e7eb !important;
    }

    html.fi .table-pagination .table-pagination-controls .ti-btn.ti-btn-sm.bg-light:not(:disabled):hover {
        background: #e5e7eb !important;
        color: #1e293b !important;
    }

    html.fi .table-pagination .table-pagination-controls .ti-btn.ti-btn-sm.ti-btn-primary:not(:disabled),
    html.fi .table-pagination .table-pagination-controls .ti-btn.ti-btn-sm.ti-btn-primary:disabled {
        background: linear-gradient(135deg, #4b62be 0%, #2f4798 100%) !important;
        color: #fff !important;
        border: 0 !important;
        opacity: 1 !important;
    }

    html.fi .table-pagination select.ti-form-select--table-page-size {
        min-width: 3.5rem !important;
        width: auto !important;
        max-width: 8rem !important;
        min-height: 2rem !important;
        height: 2rem !important;
        padding: 0.25rem 2.75rem 0.25rem 0.625rem !important;
        font-size: 0.875rem !important;
        line-height: 1.25rem !important;
        border: 1px solid #e5e7eb !important;
        border-radius: 0.375rem !important;
        background-color: #fff !important;
        color: #1e293b !important;
        box-shadow: none !important;
        appearance: none !important;
        -webkit-appearance: none !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 0.625rem center !important;
        background-size: 1rem 1rem !important;
    }

    /*
     | Organogram list tables — laptop-friendly layout + horizontal scroll on tablet/mobile.
     */
    .hrms-ui-ref .hrms-org-units-table-wrap.data-table-wrapper {
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: rgba(148, 163, 184, 0.55) transparent;
    }

    .hrms-ui-ref .hrms-org-units-table-wrap.data-table-wrapper::-webkit-scrollbar {
        height: 8px;
    }

    .hrms-ui-ref .hrms-org-units-table-wrap.data-table-wrapper::-webkit-scrollbar-thumb {
        background-color: rgba(148, 163, 184, 0.55);
        border-radius: 4px;
    }

    .hrms-ui-ref .hrms-org-units-table {
        table-layout: auto;
    }

    .hrms-ui-ref .hrms-org-units-table td,
    .hrms-ui-ref .hrms-org-units-table th {
        padding-top: 0.65rem !important;
        padding-bottom: 0.65rem !important;
        vertical-align: middle;
    }

    .hrms-ui-ref .hrms-org-units-table-wrap .hs-dropdown-menu {
        z-index: 1050;
    }

    .hrms-ui-ref .hrms-leave-table-wrap.data-table-wrapper {
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: rgba(148, 163, 184, 0.55) transparent;
    }

    .hrms-ui-ref .hrms-leave-table-wrap.data-table-wrapper::-webkit-scrollbar {
        height: 8px;
    }

    .hrms-ui-ref .hrms-leave-table-wrap.data-table-wrapper::-webkit-scrollbar-thumb {
        background-color: rgba(148, 163, 184, 0.55);
        border-radius: 4px;
    }

    @media (max-width: 1279px) {
        .hrms-ui-ref .hrms-leave-table {
            min-width: 72rem;
        }
    }

    @media (max-width: 1279px) {
        .hrms-ui-ref .hrms-org-units-table {
            min-width: 36rem;
        }
    }

    @media (max-width: 767px) {
        .hrms-ui-ref .hrms-org-units-table {
            min-width: 32rem;
        }
    }

    /*
     |----------------------------------------------------------------------
     | HRMS (Designations / Employee / Wings) — reference light UI
     | Light gray canvas, white card, table header row, primary blue actions
     |----------------------------------------------------------------------
     */
    .hrms-ui-ref .hrms-ref-canvas.main-content {
        background-color: #f0f2f5 !important;
    }

    .hrms-ui-ref .hrms-ref-bc-link {
        color: #2f4f8a !important;
        font-weight: 500;
    }

    .hrms-ui-ref .hrms-ref-bc-link:hover {
        color: #1e3a6e !important;
        text-decoration: underline;
    }

    .hrms-ui-ref .ti-btn-primary {
        background: linear-gradient(135deg, #4b62be 0%, #2f4798 100%) !important;
        color: #fff !important;
        border-radius: 0.5rem !important;
        font-weight: 600;
    }

    .hrms-ui-ref .ti-btn-primary:hover {
        filter: brightness(1.05);
    }

    /* Convert-to-employee: native date inputs ignore select padding — match select row height */
    .hrms-ui-ref .hrms-convert-employee-form select.ti-form-select,
    .hrms-ui-ref .hrms-convert-employee-form input[type="date"].ti-form-select {
        box-sizing: border-box !important;
        min-height: 3rem !important;
        height: 3rem !important;
        line-height: 1.5rem !important;
        padding-top: 0.5rem !important;
        padding-bottom: 0.5rem !important;
        padding-inline-start: 1rem !important;
        padding-inline-end: 2.25rem !important;
    }

    .hrms-ui-ref .hrms-convert-employee-form input[type="date"].ti-form-select::-webkit-calendar-picker-indicator {
        margin-inline-end: 0.15rem;
    }

    .hrms-ui-ref .hrms-ref-panel {
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08) !important;
    }

    /* KPI cards — match registration_sys-1 nvqf-ref-main-kpi pattern */
    .hrms-ui-ref {
        --hrms-kpi-text: #0f172a;
        --hrms-kpi-text2: #64748b;
        --hrms-kpi-border: #e8ecf4;
        --hrms-kpi-surface: #fff;
        --hrms-kpi-shadow: 0 1px 4px rgba(15, 23, 41, 0.06);
        --hrms-kpi-palette-1: #2f4798;
        --hrms-kpi-palette-2: #4b62be;
        --hrms-kpi-palette-3: #6366f1;
        --hrms-kpi-palette-4: #0ca3e7;
    }

    .hrms-ui-ref .hrms-kpi-grid__cards > .flex,
    .hrms-ui-ref .hrms-metric-grid__cards > .flex {
        min-height: 0;
        height: auto;
    }

    .hrms-ui-ref .hrms-metric-grid__cards > .flex > .hrms-ref-kpi-strip {
        height: auto !important;
    }

    /* Metric cards — registration KEY METRICS (white main-content-card) */
    .hrms-ui-ref .hrms-metric-card {
        border-radius: 12px !important;
        border: 1px solid var(--hrms-kpi-border) !important;
        background: #fff !important;
        box-shadow: var(--hrms-kpi-shadow) !important;
    }

    .hrms-ui-ref .hrms-metric-card .box-body {
        padding: 1rem 1.125rem;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    }

    .hrms-ui-ref .hrms-metric-card .hrms-metric-card__label {
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        line-height: 1.35;
        color: var(--hrms-kpi-text2) !important;
    }

    .hrms-ui-ref .hrms-metric-card .hrms-metric-card__value {
        font-family: 'Outfit', system-ui, sans-serif !important;
        font-weight: 800 !important;
        font-size: 1.625rem !important;
        line-height: 1 !important;
        letter-spacing: -0.02em;
        color: var(--hrms-kpi-text) !important;
        margin-top: 0.25rem !important;
    }

    .hrms-ui-ref .hrms-metric-card .hrms-metric-card__subline {
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        color: var(--hrms-kpi-text2) !important;
    }

    .hrms-ui-ref .hrms-metric-card .hrms-metric-card__footer {
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        line-height: 1.45;
        color: var(--hrms-kpi-text2) !important;
    }

    /* HR dashboards (admin + employee) — registration-style KPI cards (solid white, no blur) */
    .hrms-ui-ref.hrms-admin-dashboard .hrms-ref-canvas,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-ref-canvas {
        background-color: #f3f4f9 !important;
    }

    /*
     | HRMS shell — hide fixed app header on desktop; welcome bar sits in main content
     | (same pattern as Institute Registration dashboard — aligned with content, not under sidebar).
     */
    @media (min-width: 992px) {
        .app-header.hrms-shell-app-header {
            display: none !important;
        }

        .page:has(#hrms-app-shell) .main-content.app-content,
        .page:has(#hrms-app-shell) .fi-page {
            margin-top: 0 !important;
        }
    }

    #hrms-app-shell .hrms-shell-welcome-band {
        padding-bottom: 0 !important;
    }

    /*
     | HRMS shell layout: apply sidebar offset ONCE on #hrms-app-shell.
     | Nested .main-content inside list/create pages previously also got the sidebar
     | margin, so collapsing/expanding the rail caused double-offset + broken table scroll.
     */
    @media (min-width: 992px) {
        html[data-nav-layout="vertical"] .page #hrms-app-shell {
            margin-inline-start: 230px !important;
            width: auto !important;
            max-width: 100% !important;
            min-width: 0 !important;
            box-sizing: border-box !important;
            transition: margin-inline-start 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        }

        html[data-nav-layout="vertical"][data-toggled$="-closed"] .page #hrms-app-shell {
            margin-inline-start: 5rem !important;
        }

        html[data-nav-layout="vertical"] .page #hrms-app-shell .main-content.app-content,
        html[data-nav-layout="vertical"] .page #hrms-app-shell .app-content {
            margin-inline-start: 0 !important;
        }
    }

    #hrms-app-shell .hrms-app-shell__body {
        min-width: 0;
        max-width: 100%;
        width: 100%;
        box-sizing: border-box;
    }

    /*
     | Employee (and other HRMS) list tables — keep horizontal scroll inside the wrapper
     | when the sidebar width changes (CSS grid defaults to min-width:auto otherwise).
     */
    .fi-hrms-shell.hrms-ui-ref,
    .fi-hrms-shell.hrms-ui-ref .main-content.app-content,
    .fi-hrms-shell.hrms-ui-ref .container-fluid,
    .fi-hrms-shell.hrms-ui-ref .grid,
    .fi-hrms-shell.hrms-ui-ref .col-span-12,
    .fi-hrms-shell.hrms-ui-ref .hrms-ref-panel,
    .fi-hrms-shell.hrms-ui-ref .hrms-ref-panel-body {
        min-width: 0 !important;
        max-width: 100%;
    }

    .hrms-ui-ref .hrms-employees-table-wrap.data-table-wrapper {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: rgba(148, 163, 184, 0.55) transparent;
    }

    .hrms-ui-ref .hrms-employees-table-wrap.data-table-wrapper::-webkit-scrollbar {
        height: 8px;
    }

    .hrms-ui-ref .hrms-employees-table-wrap.data-table-wrapper::-webkit-scrollbar-thumb {
        background-color: rgba(148, 163, 184, 0.55);
        border-radius: 4px;
    }

    .hrms-ui-ref .hrms-employees-table {
        width: 100%;
        table-layout: auto;
    }

    .hrms-ui-ref .hrms-employees-table-wrap .hs-dropdown-menu {
        z-index: 1050;
    }

    @media (max-width: 1279px) {
        .hrms-ui-ref .hrms-employees-table {
            min-width: 56rem;
        }
    }

    #hrms-app-shell .hrms-dashboard-page-header {
        background: #ffffff !important;
        border-bottom: 1px solid #e2e8f5 !important;
        padding: 0.875rem 1rem 1rem !important;
    }

    @media (min-width: 768px) {
        #hrms-app-shell .hrms-dashboard-page-header {
            padding-inline: 1.25rem !important;
        }
    }

    #hrms-app-shell .hrms-dashboard-page-header__inner {
        width: 100%;
    }

    #hrms-app-shell .hrms-dashboard-page-header__intro {
        min-width: 0;
        flex: 1 1 auto;
    }

    #hrms-app-shell .hrms-dashboard-page-header__title {
        font-family: 'Outfit', system-ui, sans-serif !important;
        font-size: 1.125rem !important;
        font-weight: 700 !important;
        line-height: 1.35 !important;
        color: #0f1729 !important;
        letter-spacing: -0.01em;
    }

    #hrms-app-shell .hrms-dashboard-page-header__status {
        display: flex !important;
        align-items: center !important;
        flex-wrap: wrap;
        gap: 0.125rem;
        margin-top: 0.35rem !important;
        font-size: 0.6875rem !important;
        line-height: 1.35 !important;
        color: #9aaabf !important;
    }

    #hrms-app-shell .hrms-dashboard-page-header__live-group {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
    }

    #hrms-app-shell .hrms-dashboard-page-header__live-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #10b981;
        display: inline-block;
        flex-shrink: 0;
        animation: hrms-dashboard-live-pulse 2s infinite;
    }

    #hrms-app-shell .hrms-dashboard-page-header__live-label {
        font-weight: 600 !important;
        color: #10b981 !important;
    }

    #hrms-app-shell .hrms-dashboard-page-header__sep {
        color: #cbd5e1 !important;
        margin-inline: 0.25rem;
    }

    #hrms-app-shell .hrms-dashboard-page-header__actions {
        align-self: center;
    }

    #hrms-app-shell .hrms-dashboard-page-header .nvqf-text-size-control .ti-btn {
        white-space: nowrap;
    }

    /* Dashboard Filters drawer — must sit ABOVE HRMS sidebar (z-index: 160) so the dim covers nav like registration_sys */
    .hrms-dashboard-filter-panel {
        width: min(350px, 100vw) !important;
        max-width: 100vw;
        flex-direction: column !important;
        height: 100% !important;
        max-height: 100vh !important;
        overflow: hidden !important;
        z-index: 10160 !important;
        position: fixed !important;
        top: 0 !important;
        right: 0 !important;
        inset-inline-end: 0 !important;
        background: #fff !important;
        box-shadow: -4px 0 24px rgba(15, 23, 42, 0.12) !important;
    }

    .hrms-dashboard-filter-panel.open,
    .hrms-dashboard-filter-panel.opened {
        display: flex !important;
        transform: translateX(0) !important;
    }

    .hrms-dashboard-filter-panel:not(.open):not(.opened) {
        display: none !important;
    }

    #hrms-dashboard-filter-panel-backdrop {
        z-index: 10150 !important;
        position: fixed !important;
        inset: 0 !important;
        background: rgba(17, 24, 39, 0.5) !important;
    }

    body.hs-overlay-open .app-sidebar.nvqf-sidebar,
    body.overlay-open .app-sidebar.nvqf-sidebar {
        /* Keep rail under the filter dim while the drawer is open */
        z-index: 100 !important;
    }

    .hrms-dashboard-filter-panel .ti-offcanvas-body {
        height: auto !important;
        overflow: visible !important;
        padding: 0 !important;
    }

    .hrms-dashboard-filter-content {
        padding-bottom: 5.5rem;
    }

    .hrms-dashboard-filter-criteria__label {
        font-size: 0.6875rem;
        font-weight: 600;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #5b6cb2;
    }

    .hrms-dashboard-filter-criteria__value {
        font-size: 0.875rem;
        font-weight: 500;
        color: #4b62be;
    }

    .hrms-dashboard-filter-select,
    .hrms-dashboard-filter-date-input,
    .hrms-dashboard-filter-month-input {
        height: 42px !important;
        min-height: 42px !important;
        cursor: pointer !important;
        background-color: #fff !important;
    }

    /* Native date/month pickers must stay clickable above the filter dim */
    #hrms-dashboard-filter-panel input[type="date"],
    #hrms-dashboard-filter-panel input[type="month"] {
        pointer-events: auto !important;
        position: relative;
        z-index: 2;
    }

    .hrms-dashboard-filter-month-input {
        padding-right: 2.5rem !important;
    }

    .hrms-dashboard-filter-input-icon {
        position: absolute;
        right: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        pointer-events: none;
    }

    .hrms-dashboard-filter-footer .ti-btn {
        justify-content: center;
    }

    #hrms-app-shell .hrms-dashboard-filter-trigger {
        border-color: #2f4798 !important;
        color: #2f4798 !important;
    }

    #hrms-dashboard-filter-loading-overlay .nvqf-overlay-spin,
    .hrms-dashboard-filter-panel .nvqf-overlay-spin {
        animation: hrms-filter-spin 0.7s linear infinite;
    }
    @keyframes hrms-filter-spin {
        to { transform: rotate(360deg); }
    }

    #hrms-app-shell .hrms-dashboard-filter-trigger.is-filter-active::after,
    #hrms-app-shell .hrms-dashboard-filter-trigger.is-filter-active .hrms-dashboard-filter-trigger__dot {
        content: '';
        position: absolute;
        top: 0.2rem;
        right: 0.2rem;
        width: 0.45rem;
        height: 0.45rem;
        border-radius: 999px;
        background: var(--primary-color, #4f46e5);
        display: inline-block;
    }

    #hrms-app-shell .hrms-dashboard-filter-trigger .hrms-dashboard-filter-trigger__dot {
        display: none;
    }

    #hrms-app-shell .hrms-dashboard-filter-trigger:hover {
        background-color: rgba(47, 71, 152, 0.06) !important;
    }

    @keyframes hrms-dashboard-live-pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.35; }
    }

    /* Text size — zoom on the shared HRMS shell (all Filament HRMS pages) */
    #hrms-app-shell.nvqf-text-scale-90 { zoom: 0.9; }
    #hrms-app-shell.nvqf-text-scale-100 { zoom: 1; }
    #hrms-app-shell.nvqf-text-scale-112 { zoom: 1.125; }
    #hrms-app-shell.nvqf-text-scale-125 { zoom: 1.25; }

    /* Standalone NVQF / registration dashboards without #hrms-app-shell */
    #nvqf-dashboard-root.nvqf-text-scale-90 { zoom: 0.9; }
    #nvqf-dashboard-root.nvqf-text-scale-100 { zoom: 1; }
    #nvqf-dashboard-root.nvqf-text-scale-112 { zoom: 1.125; }
    #nvqf-dashboard-root.nvqf-text-scale-125 { zoom: 1.25; }

    /*
     | Admin dashboard typography — match registration dashboard contrast
     | (dark body #0f1729, secondary #526080, muted #74767c)
     */
    .hrms-ui-ref.hrms-admin-dashboard #nvqf-dashboard-root.nvqf-ref-ui {
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif !important;
        color: #0f1729 !important;
        -webkit-font-smoothing: auto;
        -moz-osx-font-smoothing: auto;
        text-rendering: optimizeLegibility;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-grid-section--ref .dashboard-section-title,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-grid-section--ref .dashboard-section-title,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .dashboard-section-title,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-sanctioned-strength .dashboard-section-title,
    .hrms-ui-ref.hrms-admin-dashboard .strength-panel-header__title {
        font-family: 'Outfit', system-ui, sans-serif !important;
        font-size: 0.75rem !important;
        font-weight: 700 !important;
        line-height: 1.4 !important;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #526080 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-grid-section--ref .dashboard-section-title::after,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-grid-section--ref .dashboard-section-title::after,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .dashboard-section-title::after,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-sanctioned-strength .dashboard-section-title::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e5e7eb;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card::before,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card::before,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card::after,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card::after {
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        filter: none !important;
        mix-blend-mode: normal !important;
        opacity: 1 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card.nvqf-ref-main-kpi,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card.nvqf-ref-main-kpi {
        background: #ffffff !important;
        border: 1px solid #e8ecf4 !important;
        border-radius: 16px !important;
        box-shadow: 0 1px 4px rgba(15, 23, 41, 0.06) !important;
        transition: box-shadow 0.15s ease !important;
        transform: none !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card.nvqf-ref-main-kpi:hover,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card.nvqf-ref-main-kpi:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
        transform: none !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card .box-body,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card .box-body {
        padding: 1.125rem 1.25rem !important;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        background: #ffffff !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card .hrms-metric-card__label,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card .hrms-metric-card__label {
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        line-height: 1.35;
        color: #526080 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card .hrms-metric-card__value,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card .hrms-metric-card__value {
        font-family: 'Outfit', system-ui, sans-serif !important;
        font-size: 1.75rem !important;
        font-weight: 800 !important;
        line-height: 1 !important;
        letter-spacing: -0.02em;
        color: #0f1729 !important;
        margin-top: 0.125rem !important;
        opacity: 1 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card .hrms-metric-card__icon,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card .hrms-metric-card__icon,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card .hrms-metric-card__icon i,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card .hrms-metric-card__icon i {
        opacity: 1 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card .hrms-metric-card__subline,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card .hrms-metric-card__subline {
        font-size: 0.75rem !important;
        font-weight: 500 !important;
        color: #74767c !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .box-title,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .dashboard-section-title {
        color: #0f1729 !important;
    }

    /* Equal-height attendance + employment-type panels */
    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row {
        align-items: stretch !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row > * {
        display: flex !important;
        flex-direction: column !important;
        min-height: 0 !important;
        height: 100% !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .dashboard-section-header {
        flex-shrink: 0;
        min-height: 2.75rem;
        align-items: center;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-dashboard-chart-panel {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 auto !important;
        min-height: 0 !important;
        height: auto !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-dashboard-chart-panel .box-body {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 auto !important;
        min-height: 0 !important;
        height: 100% !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-dashboard-chart-panel__body {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 auto !important;
        min-height: 22rem !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-employee-types-panel__body {
        min-height: 0 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-employee-types-stage {
        position: relative;
        flex: 1 1 auto;
        height: 22rem;
        min-height: 22rem;
        max-height: 22rem;
        overflow: hidden;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-employee-types-view {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-employee-types-view.hidden {
        display: none !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-employee-types-view--chart .hrms-employee-types-chart {
        flex: 1 1 auto;
        min-height: 0 !important;
        height: 100% !important;
        width: 100% !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-employee-types-view--table .table-responsive {
        height: 100%;
        overflow-x: auto;
        overflow-y: auto;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-attendance-trends-chart,
    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-employee-types-chart {
        flex: 1 1 auto !important;
        min-height: 22rem !important;
        width: 100% !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-employee-types-panel .hrms-employee-types-chart {
        min-height: 0 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dashboard-charts-row .hrms-dashboard-chart-panel__footer {
        flex-shrink: 0;
    }

    .hrms-ui-ref.hrms-admin-dashboard .strength-acc-title {
        color: #0f1729 !important;
        font-weight: 600 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .strength-acc-subtitle {
        color: #74767c !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card .hrms-metric-card__footer,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card .hrms-metric-card__footer {
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        color: #6b7280 !important;
        margin-top: 0.5rem;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card__icon,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card__icon {
        width: 2.5rem !important;
        height: 2.5rem !important;
        min-width: 2.5rem !important;
        min-height: 2.5rem !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dash-icon-bg--present,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-dash-icon-bg--present {
        background-color: #10b981 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dash-icon-bg--absent,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-dash-icon-bg--absent {
        background-color: #ef4444 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dash-icon-bg--late,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-dash-icon-bg--late {
        background-color: #f59e0b !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dash-icon-bg--leave,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-dash-icon-bg--leave {
        background-color: #3b4cb8 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-dash-icon-bg--neutral,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-dash-icon-bg--neutral {
        background-color: #6366f1 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-kpi-palette-bg-1,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-kpi-palette-bg-1 {
        background-color: #3b4cb8 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-kpi-palette-bg-2,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-kpi-palette-bg-2 {
        background-color: #f59e0b !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-kpi-palette-bg-3,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-kpi-palette-bg-3 {
        background-color: #6366f1 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-kpi-palette-bg-4,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-kpi-palette-bg-4 {
        background-color: #10b981 !important;
    }

    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi {
        border-radius: 14px !important;
        border: 1px solid var(--hrms-kpi-border) !important;
        background: var(--hrms-kpi-surface) !important;
        box-shadow: var(--hrms-kpi-shadow) !important;
        min-height: 6.5rem;
    }

    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi .box-body {
        padding: 0.875rem 1rem;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        min-height: 6.5rem;
    }

    .hrms-ui-ref .hrms-ref-kpi-card .hrms-kpi-card__label {
        min-height: 1.75rem;
    }

    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi .box-body .hrms-kpi-card__label,
    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi .box-body .flex.items-start span.block.text-textmuted {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        line-height: 1.35;
        color: var(--hrms-kpi-text2) !important;
        text-transform: none;
        letter-spacing: normal;
    }

    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi .box-body h4 {
        font-family: 'Outfit', system-ui, sans-serif !important;
        font-weight: 800 !important;
        font-size: 1.5rem !important;
        line-height: 1 !important;
        letter-spacing: -0.02em;
        color: var(--hrms-kpi-text) !important;
        margin-top: 0.125rem;
    }

    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi .box-body .hrms-kpi-card__subline,
    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi .box-body h4 + div.text-xs {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        color: var(--hrms-kpi-text2) !important;
        margin-top: 0.25rem !important;
    }

    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi .box-body .hrms-kpi-card__footer,
    .hrms-ui-ref .hrms-ref-kpi-card.nvqf-ref-main-kpi .box-body > div.text-\[13px\] {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        line-height: 1.45;
        color: var(--hrms-kpi-text2) !important;
        margin-top: 0.5rem;
    }

    .hrms-ui-ref .hrms-kpi-palette-bg-1 { background-color: var(--hrms-kpi-palette-1) !important; color: #fff; }
    .hrms-ui-ref .hrms-kpi-palette-bg-2 { background-color: var(--hrms-kpi-palette-2) !important; color: #fff; }
    .hrms-ui-ref .hrms-kpi-palette-bg-3 { background-color: var(--hrms-kpi-palette-3) !important; color: #fff; }
    .hrms-ui-ref .hrms-kpi-palette-bg-4 { background-color: var(--hrms-kpi-palette-4) !important; color: #fff; }

    /* Reference KPI strip — icon top-left, value, label, bottom accent bar */
    .hrms-ui-ref .hrms-ref-kpi-strip {
        --hrms-strip-accent: var(--hrms-kpi-palette-1);
        --hrms-strip-icon: var(--hrms-kpi-palette-1);
        --hrms-strip-icon-bg: rgba(47, 71, 152, 0.09);
        border-radius: 16px !important;
        border: 1px solid var(--hrms-kpi-border) !important;
        background: #fff !important;
        box-shadow: var(--hrms-kpi-shadow) !important;
        transition: box-shadow 0.2s ease, transform 0.2s ease;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip:hover {
        box-shadow: 0 4px 12px rgba(15, 23, 41, 0.1) !important;
        transform: translateY(-2px);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip[data-hrms-palette='1'] {
        --hrms-strip-accent: #4b62be;
        --hrms-strip-icon: #4b62be;
        --hrms-strip-icon-bg: rgba(75, 98, 190, 0.1);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip[data-hrms-palette='2'] {
        --hrms-strip-accent: #f59e0b;
        --hrms-strip-icon: #d97706;
        --hrms-strip-icon-bg: rgba(245, 158, 11, 0.12);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip[data-hrms-palette='3'] {
        --hrms-strip-accent: #14b8a6;
        --hrms-strip-icon: #0d9488;
        --hrms-strip-icon-bg: rgba(20, 184, 166, 0.11);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip[data-hrms-palette='4'] {
        --hrms-strip-accent: #e354d4;
        --hrms-strip-icon: #db2777;
        --hrms-strip-icon-bg: rgba(227, 84, 212, 0.1);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip[data-hrms-tone='present'] {
        --hrms-strip-accent: #10b981;
        --hrms-strip-icon: #059669;
        --hrms-strip-icon-bg: rgba(16, 185, 129, 0.1);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip[data-hrms-tone='absent'] {
        --hrms-strip-accent: #ef4444;
        --hrms-strip-icon: #dc2626;
        --hrms-strip-icon-bg: rgba(239, 68, 68, 0.1);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip[data-hrms-tone='late'] {
        --hrms-strip-accent: #f59e0b;
        --hrms-strip-icon: #d97706;
        --hrms-strip-icon-bg: rgba(245, 158, 11, 0.12);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip[data-hrms-tone='leave'] {
        --hrms-strip-accent: #6366f1;
        --hrms-strip-icon: #4f46e5;
        --hrms-strip-icon-bg: rgba(99, 102, 241, 0.1);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip__inner {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        padding: 0.875rem 1rem 0.75rem;
        min-height: 0;
        height: auto;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip .hrms-ref-kpi-top {
        width: 100%;
        margin-bottom: 0.375rem;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip .hrms-ref-kpi-icon-wrap {
        width: 2.125rem;
        height: 2.125rem;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--hrms-strip-icon-bg);
        color: var(--hrms-strip-icon);
        flex-shrink: 0;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip .hrms-ref-kpi-icon {
        font-size: 1.125rem;
        line-height: 1;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip .kpi-trend-chip {
        font-size: 0.625rem;
        font-weight: 600;
        padding: 0.1875rem 0.4375rem;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 0.125rem;
        white-space: nowrap;
        line-height: 1.2;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip .chip-up {
        background: rgba(16, 185, 129, 0.09);
        color: #10b981;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip .chip-down {
        background: rgba(239, 68, 68, 0.09);
        color: #ef4444;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip__value {
        font-family: 'Outfit', system-ui, sans-serif !important;
        font-weight: 800 !important;
        font-size: 1.5rem !important;
        line-height: 1 !important;
        letter-spacing: -0.02em;
        color: #0f1729 !important;
        margin-bottom: 0.125rem !important;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip__label {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        font-size: 0.75rem !important;
        font-weight: 500 !important;
        color: #64748b !important;
        line-height: 1.25;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip__subline {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        font-size: 0.625rem !important;
        font-weight: 500 !important;
        color: #94a3b8 !important;
        margin-top: 0.125rem !important;
        line-height: 1.35;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip__footer {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        color: #64748b !important;
        margin-top: 0.5rem;
        line-height: 1.45;
    }

    .hrms-ui-ref .hrms-ref-kpi-strip__inner::after {
        content: '';
        display: block;
        width: 100%;
        height: 3px;
        border-radius: 2px;
        margin-top: 0.5rem;
        background: var(--hrms-strip-accent);
    }

    .hrms-ui-ref .hrms-ref-kpi-strip .box-body {
        padding: 0 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card.hrms-ref-kpi-strip .box-body,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card.hrms-ref-kpi-strip .box-body {
        padding: 0 !important;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card.hrms-ref-kpi-strip,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card.hrms-ref-kpi-strip {
        height: auto !important;
        min-height: 0 !important;
    }

    .hrms-ui-ref .hrms-metric-card--detail .hrms-ref-kpi-icon-wrap--detail {
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .hrms-ui-ref .hrms-metric-card--detail .hrms-ref-kpi-icon-wrap--palette-1 {
        background: rgba(75, 98, 190, 0.1);
        color: #4b62be;
    }

    .hrms-ui-ref .hrms-metric-card--detail .hrms-ref-kpi-icon-wrap--palette-2 {
        background: rgba(245, 158, 11, 0.12);
        color: #d97706;
    }

    .hrms-ui-ref .hrms-metric-card--detail .hrms-ref-kpi-icon-wrap--palette-3 {
        background: rgba(20, 184, 166, 0.11);
        color: #0d9488;
    }

    .hrms-ui-ref .hrms-metric-card--detail .hrms-ref-kpi-icon-wrap--palette-4 {
        background: rgba(227, 84, 212, 0.1);
        color: #db2777;
    }

    .hrms-ui-ref.hrms-admin-dashboard .hrms-metric-card.hrms-ref-kpi-strip,
    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card.hrms-ref-kpi-strip {
        border-radius: 16px !important;
    }

    /* List panel header + filter toolbar */
    .hrms-ui-ref .hrms-list-box-header--toolbar .hrms-list-box-header__title,
    .hrms-ui-ref .hrms-list-box-header--stacked-toolbar .hrms-list-box-header__title {
        padding-bottom: 0;
        border-bottom: none;
    }

    .hrms-ui-ref .hrms-list-box-header--stacked-toolbar .hrms-list-box-header__toolbar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        width: 100%;
    }

    .hrms-ui-ref .hrms-list-box-header--stacked-toolbar .hrms-list-filter-toolbar {
        width: 100%;
        margin-left: 0;
    }

    .hrms-ui-ref .hrms-list-box-header--toolbar .hrms-list-box-header__toolbar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        min-width: min(100%, 12rem);
    }

    .hrms-ui-ref .hrms-list-filter-toolbar {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: flex-end;
        gap: 0.5rem 0.625rem;
        width: auto;
        max-width: 100%;
        min-width: 0;
        margin-left: auto;
    }

    @media (max-width: 767px) {
        .hrms-ui-ref .hrms-list-filter-toolbar {
            flex-wrap: wrap;
        }
    }

    .hrms-ui-ref .hrms-list-filter-toolbar__fields {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        align-content: center;
        gap: 0.5rem 0.625rem;
        flex: 0 0 auto;
        min-width: 0;
    }

    @media (max-width: 767px) {
        .hrms-ui-ref .hrms-list-filter-toolbar__fields {
            flex-wrap: wrap;
        }
    }

    .hrms-ui-ref .hrms-list-filter-toolbar__actions {
        display: inline-flex;
        flex-wrap: nowrap;
        align-items: center;
        align-self: center;
        gap: 0.5rem;
        flex: 0 0 auto;
    }

    @media (max-width: 767px) {
        .hrms-ui-ref .hrms-list-box-header--toolbar .hrms-list-box-header__toolbar {
            justify-content: flex-start;
        }

        .hrms-ui-ref .hrms-list-filter-toolbar {
            width: 100%;
            margin-left: 0;
            justify-content: flex-start;
        }

        .hrms-ui-ref .hrms-list-filter-toolbar__actions {
            width: 100%;
            justify-content: flex-end;
        }
    }

    .hrms-ui-ref .hrms-list-box-header--inline .hrms-list-box-header__tools {
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 0.5rem;
    }

    .hrms-ui-ref .hrms-list-box-header .box-title,
    .hrms-ui-ref .hrms-list-box-header__title {
        line-height: 1.3;
        flex: 0 0 auto;
        text-align: left;
        align-self: flex-start;
        margin-right: auto;
    }

    .hrms-ui-ref .hrms-list-box-header--stacked-toolbar .hrms-list-box-header__title,
    .hrms-ui-ref .hrms-list-box-header--stacked .hrms-list-box-header__title {
        width: 100%;
        margin-right: 0;
    }

    .hrms-ui-ref .hrms-list-box-header--toolbar,
    .hrms-ui-ref .hrms-list-box-header--inline {
        justify-content: flex-start;
    }

    .hrms-ui-ref .hrms-list-box-header .hrms-list-filter-control,
    .hrms-ui-ref .hrms-list-box-header .form-control,
    .hrms-ui-ref .hrms-list-filter-toolbar .form-control {
        border-radius: 0.375rem;
        border-color: #e2e8f0;
        box-shadow: none;
        height: 2rem !important;
        min-height: 2rem !important;
        max-height: 2rem !important;
        padding: 0 0.5rem !important;
        font-size: 0.8125rem !important;
        line-height: 1.25;
    }

    .hrms-ui-ref .hrms-list-filter-date-range .hrms-list-filter-control {
        height: 1.875rem !important;
        min-height: 1.875rem !important;
        max-height: 1.875rem !important;
    }

    .hrms-ui-ref .hrms-list-filter-dropdown button[type="button"] {
        height: 2rem !important;
        min-height: 2rem !important;
        max-height: 2rem !important;
        padding: 0 0.5rem !important;
        font-size: 0.8125rem !important;
    }

    .hrms-ui-ref .hrms-list-filter-dropdown button[type="button"] span {
        font-size: 0.8125rem !important;
    }

    .hrms-ui-ref .hrms-list-filter-date-range input[type="date"],
    .hrms-ui-ref .hrms-list-filter-single-date input[type="date"],
    .hrms-ui-ref .hrms-list-filter-month input[type="month"] {
        color-scheme: light;
    }

    .hrms-ui-ref .hrms-list-filter-action-btn {
        height: 2rem !important;
        min-height: 2rem !important;
        padding: 0 0.75rem !important;
        font-size: 0.8125rem !important;
        line-height: 1.25;
        display: inline-flex !important;
        align-items: center !important;
    }

    .hrms-ui-ref .hrms-list-box-header,
    .hrms-ui-ref .hrms-list-box-header__tools,
    .hrms-ui-ref .hrms-list-box-header__toolbar,
    .hrms-ui-ref .hrms-list-filter-toolbar,
    .hrms-ui-ref .hrms-ref-panel-head.hrms-list-box-header {
        overflow: visible !important;
    }

    .hrms-ui-ref .hrms-list-filter-toolbar__fields > *,
    .hrms-ui-ref .hrms-list-box-header__tools > * {
        flex-shrink: 0;
    }

    .hrms-ui-ref .hrms-list-filter-dropdown .relative {
        overflow: visible !important;
    }

    .hrms-ui-ref .hrms-list-box-header--stacked-toolbar .hrms-workforce-quick-filters.hrms-list-filter-toolbar,
    .hrms-ui-ref .hrms-workforce-quick-filters.hrms-list-filter-toolbar {
        flex-wrap: wrap;
        justify-content: flex-start;
        width: 100%;
        margin-left: 0;
    }

    .hrms-ui-ref .hrms-workforce-quick-filters .hrms-list-filter-toolbar__fields,
    .hrms-ui-ref .hrms-workforce-quick-filters .hrms-list-filter-toolbar__actions {
        flex-wrap: wrap;
    }

    .hrms-ui-ref .hrms-employee-advanced-search__grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem 1.25rem;
        align-items: start;
    }

    @media (min-width: 640px) {
        .hrms-ui-ref .hrms-employee-advanced-search__grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (min-width: 1024px) {
        .hrms-ui-ref .hrms-employee-advanced-search__grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    .hrms-ui-ref .hrms-employee-advanced-search .hrms-list-filter-multiselect .ti-form-label,
    .hrms-ui-ref .hrms-employee-advanced-search .hrms-list-filter-select .ti-form-label {
        font-size: 0.8125rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.375rem;
        min-height: 1.25rem;
        line-height: 1.25rem;
        display: block;
    }

    .hrms-ui-ref .hrms-employee-advanced-search .hrms-list-filter-multiselect > div,
    .hrms-ui-ref .hrms-employee-advanced-search .hrms-list-filter-select > div {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .hrms-ui-ref .hrms-employee-advanced-search .hrms-list-filter-multiselect .relative > .form-control,
    .hrms-ui-ref .hrms-employee-advanced-search .hrms-list-filter-select .relative > button.form-control {
        width: 100% !important;
        height: 2.25rem !important;
        min-height: 2.25rem !important;
        max-height: 2.25rem !important;
        box-sizing: border-box !important;
        font-size: 0.8125rem !important;
    }

    .hrms-ui-ref .hrms-employee-advanced-search .hrms-list-filter-select .relative > button.form-control span {
        font-size: 0.8125rem !important;
        line-height: 1.25;
    }

    .hrms-ui-ref .hrms-employee-advanced-search__grid > .hrms-list-filter-multiselect {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        min-width: 0;
        width: 100%;
    }

    /* ESS employee dashboard */
    .hrms-ui-ref.hrms-ess-dashboard .hrms-ess-welcome {
        background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
    }

    .hrms-ui-ref.hrms-ess-dashboard .hrms-ess-quick-link {
        display: flex;
        align-items: center;
        gap: 0.875rem;
        padding: 1rem 1.125rem;
        border-radius: 0.75rem;
        border: 1px solid #e2e8f0;
        background: #fff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        text-decoration: none;
        color: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .hrms-ui-ref.hrms-ess-dashboard .hrms-ess-quick-link:hover {
        border-color: rgb(var(--primary-rgb) / 0.35);
        box-shadow: 0 4px 12px rgba(47, 71, 152, 0.1);
    }

    .hrms-ui-ref.hrms-ess-dashboard .hrms-ess-quick-link__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 0.5rem;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .hrms-ui-ref.hrms-ess-dashboard .hrms-ess-quick-link__body {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.125rem;
    }

    .hrms-ui-ref.hrms-ess-dashboard .hrms-ess-quick-link__title {
        font-size: 0.9375rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.3;
    }

    .hrms-ui-ref.hrms-ess-dashboard .hrms-ess-quick-link__hint {
        font-size: 0.75rem;
        color: #64748b;
        line-height: 1.3;
    }

    .hrms-ui-ref.hrms-ess-dashboard .hrms-ess-quick-link__arrow {
        font-size: 1.25rem;
        flex-shrink: 0;
        transition: color 0.15s ease;
    }

    .hrms-ui-ref.hrms-ess-dashboard .hrms-metric-card__subline--spacer {
        display: none;
    }

    /* Module tabs (visit-details pattern — training, etc.) */
    .hrms-ui-ref #hrms-training-box .box-header,
    .hrms-ui-ref #hrms-training-box .hrms-ref-panel-head {
        position: relative;
        overflow: visible;
    }

    .hrms-ui-ref #hrms-training-content-block {
        overflow: visible;
    }

    .hrms-ui-ref #hrms-training-box .hrms-training-tab-action-btn {
        border-radius: 0 !important;
    }

    .hrms-ui-ref .hrms-module-tabs-nav .border-primary {
        border-color: var(--primary-color, rgb(var(--primary))) !important;
        color: var(--primary-color, rgb(var(--primary))) !important;
    }

    /* Record view fields — gray bold label, normal dark value (institute view pattern). */
    .hrms-ui-ref .hrms-detail-dl dt,
    .hrms-ui-ref .hrms-detail-field__label {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        font-size: 0.75rem;
        font-weight: 700;
        line-height: 1.35;
        color: #64748b;
        margin-bottom: 0;
    }

    .hrms-ui-ref .hrms-detail-dl dd,
    .hrms-ui-ref .hrms-detail-field__value {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        font-size: 0.875rem;
        font-weight: 400;
        line-height: 1.45;
        color: #0f172a;
        margin-top: 0.25rem;
        margin-bottom: 0;
    }

    .hrms-ui-ref.hrms-record-view-page .hrms-detail-field__value a,
    .hrms-ui-ref.hrms-record-view-page .hrms-detail-dl dd a {
        font-size: inherit;
        font-weight: inherit;
        color: var(--primary-color, rgb(var(--primary)));
    }

    .hrms-ui-ref.hrms-record-view-page .hrms-detail-field__value a:hover,
    .hrms-ui-ref.hrms-record-view-page .hrms-detail-dl dd a:hover {
        color: var(--primary-color, rgb(var(--primary)));
        opacity: 0.85;
    }

    .hrms-ui-ref.hrms-record-view-page .hrms-detail-value-meta {
        font-size: 0.6875rem;
        font-weight: 500;
        line-height: 1.35;
        color: #94a3b8;
    }

    .hrms-ui-ref .hrms-hierarchy-path {
        font-size: 0.875rem;
        font-weight: 400;
        line-height: 1.45;
        color: #0f172a;
    }

    .hrms-ui-ref .hrms-org-child-list__name {
        font-size: 0.875rem;
        font-weight: 400;
        line-height: 1.45;
        color: #0f172a;
    }

    .hrms-ui-ref .hrms-employee-view-summary__photo {
        width: 6.5rem;
        height: 6.5rem;
        border-radius: 0.75rem;
        object-fit: cover;
        border: 1px solid #e2e8f0;
    }

    .hrms-ui-ref .hrms-employee-view-summary__photo--placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f1f5f9;
        color: #94a3b8;
        font-size: 2rem;
    }

    .hrms-ui-ref .hrms-employee-view-summary__name {
        font-family: 'Outfit', system-ui, sans-serif;
        font-size: 1.375rem;
        font-weight: 700;
        line-height: 1.2;
        color: #0f172a;
        margin-bottom: 0.25rem;
    }

    .hrms-ui-ref .hrms-employee-view-summary__code code {
        font-size: 0.8125rem;
        color: #2f4798;
        background: rgba(47, 71, 152, 0.08);
        padding: 0.125rem 0.375rem;
        border-radius: 0.25rem;
    }

    .hrms-ui-ref .hrms-employee-org-steps__item {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 0.5rem 1rem;
        padding: 0.625rem 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .hrms-ui-ref .hrms-employee-org-steps__item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .hrms-ui-ref .hrms-employee-org-steps__label {
        flex: 0 0 auto;
        min-width: 7rem;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: none;
        letter-spacing: normal;
        color: #64748b;
    }

    .hrms-ui-ref .hrms-employee-org-steps__value {
        flex: 1 1 auto;
        min-width: 0;
        font-size: 0.875rem;
        font-weight: 400;
        color: #0f172a;
        word-break: break-word;
    }


    .hrms-ui-ref .hrms-employee-view-sections .box-title,
    .hrms-ui-ref .hrms-ref-panel .box-title {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        font-size: 1rem;
        font-weight: 600;
        color: #0f172a;
    }

    .hrms-ui-ref .hrms-employee-details-unified__heading {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        font-size: 0.9375rem;
        font-weight: 600;
        color: #0f172a;
        margin: 0 0 1rem;
        padding-bottom: 0.625rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .hrms-ui-ref .hrms-employee-details-unified__section:last-child {
        border-bottom: none !important;
    }

    .profile-employee-details .hrms-employee-details-unified {
        border: none;
        box-shadow: none;
        border-radius: 0.5rem;
    }

    .profile-employee-details .hrms-employee-details-unified__hero {
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
    }

    .profile-employee-details .hrms-employee-panels {
        gap: 0.5rem !important;
    }

    .profile-employee-details .hrms-emp-hero {
        margin-bottom: 0.15rem;
    }

    .hrms-ui-ref .fi-fo-section-header-heading,
    .hrms-ui-ref .fi-section-header-heading {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        color: #0f172a !important;
    }

    .hrms-ui-ref .fi-fo-section-header-description,
    .hrms-ui-ref .fi-section-header-description {
        display: none !important;
    }

    /* Job posting form — two-column rubric-style layout */
    .hrms-job-form-page .hrms-job-form-fields .box-title {
        font-size: 1rem;
        font-weight: 600;
        color: #0f172a;
    }

    .hrms-job-form-page .hrms-job-form-fields .ti-form-label {
        font-weight: 600;
        font-size: 0.875rem;
        color: #334155;
        margin-bottom: 0.375rem;
    }

    .hrms-job-form-page .hrms-job-form-fields .form-control,
    .hrms-job-form-page .hrms-job-form-fields .ti-form-select {
        border-radius: 0.5rem;
        border-color: #e2e8f0;
        min-height: 2.5rem;
        padding: 0.6rem 0.75rem !important;
    }

    .hrms-job-form-page .hrms-job-form-fields .form-control::placeholder,
    .hrms-job-form-page .hrms-job-form-fields textarea.form-control::placeholder {
        color: #94a3b8;
        opacity: 1;
    }

    .hrms-job-form-page .hrms-job-form-fields .form-control:focus,
    .hrms-job-form-page .hrms-job-form-fields .ti-form-select:focus {
        border-color: #4b62be;
        box-shadow: 0 0 0 2px rgba(75, 98, 190, 0.15);
    }

    .hrms-job-form-page .hrms-job-form-fields .text-textmuted {
        color: #64748b !important;
    }

    .hrms-job-form-page .fi-hrms-job-form-footer {
        display: none !important;
    }

    .hrms-job-form-page .hrms-ref-form-wrap {
        max-width: 100%;
    }

    .hrms-job-form-page .fi-sc-form {
        gap: 0;
    }

    .hrms-job-form-page .hrms-channel-tile {
        position: relative;
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: 0.625rem;
        padding: 0.625rem 0.75rem;
        min-height: 0;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        background: #fff;
        cursor: pointer;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }

    .hrms-job-form-page .hrms-channel-tile:hover {
        border-color: #c7d2e8;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.05);
    }

    .hrms-job-form-page .hrms-channel-tile:has(input:checked) {
        border-color: #4b62be;
        background: rgba(75, 98, 190, 0.06);
        box-shadow: 0 0 0 1px rgba(75, 98, 190, 0.1);
    }

    .hrms-job-form-page .hrms-channel-tile-indicator {
        flex-shrink: 0;
        width: 1.125rem;
        height: 1.125rem;
        border-radius: 9999px;
        border: 1.5px solid #cbd5e1;
        background: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: transparent;
        font-size: 0.6875rem;
        transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
    }

    .hrms-job-form-page .hrms-channel-tile:has(input:checked) .hrms-channel-tile-indicator {
        border-color: #2f4798;
        background: #2f4798;
        color: #fff;
    }

    .hrms-job-form-page .hrms-channel-tile:has(input:focus-visible) {
        outline: 2px solid rgba(75, 98, 190, 0.45);
        outline-offset: 2px;
    }

    .hrms-job-form-page .hrms-channel-tile-icon {
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 0.375rem;
        background: rgba(75, 98, 190, 0.08);
        font-size: 1rem;
        line-height: 1;
    }

    .hrms-job-form-page .hrms-channel-tile-body {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.125rem;
    }

    .hrms-job-form-page .hrms-channel-tile-title {
        font-size: 0.8125rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.3;
    }

    /* Profile / change-password — match registration_sys-1 primary banner card */
    .profile-card {
        overflow: hidden;
    }

    .profile-card .profile-banner-img {
        position: relative;
        min-height: 226px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .profile-card .profile-banner-img::before {
        content: "";
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, #4b62be, #2f4798);
        z-index: 0;
    }

    .profile-card .profile-banner-logo-badge {
        border-radius: 0.75rem;
        background: #fff;
        border: 1px solid rgba(255, 255, 255, 0.35);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
        padding: 0.5rem 0.75rem;
        z-index: 1;
    }

    .profile-card .profile-content {
        margin-top: -5rem;
    }

    @media (max-width: 576px) {
        .profile-card .profile-content {
            margin-top: -3rem;
        }
    }

    .profile-card .avatar.avatar-xxl img {
        border: 4px solid rgba(75, 98, 190, 0.3);
    }

    .hrms-ui-ref.hrms-account-page .hrms-account-banner {
        min-height: 7.5rem;
    }

    .hrms-ui-ref.hrms-account-page .form-control:focus {
        border-color: rgb(var(--primary-rgb) / 0.45);
        box-shadow: 0 0 0 0.15rem rgb(var(--primary-rgb) / 0.12);
    }

    /* Filament table: card-like table, light header row, grid lines */
    .hrms-ui-ref .fi-ta {
        background: transparent !important;
    }

    .hrms-ui-ref .fi-ta-ctn {
        border: 1px solid #e5e7eb !important;
        border-radius: 0.5rem !important;
        overflow: visible;
        background: #fff !important;
    }

    .hrms-ui-ref .fi-ta-header-ctn {
        background: #f9fafb !important;
        border-bottom: 1px solid #e5e7eb !important;
    }

    .hrms-ui-ref .fi-ta-header-toolbar {
        gap: 0.75rem;
        padding: 0.75rem 1rem !important;
        flex-wrap: wrap;
        align-items: center;
    }

    /* Relation/table header: Filament defaults to a subtle link; ensure clicks work with layout pointer-events. */
    html[data-nav-layout="vertical"] .page .hrms-ui-ref .fi-ta-header-toolbar,
    html[data-nav-layout="vertical"] .page .hrms-ui-ref .fi-ta-header-toolbar a,
    html[data-nav-layout="vertical"] .page .hrms-ui-ref .fi-ta-header-toolbar button {
        pointer-events: auto !important;
    }

    .hrms-ui-ref .hrms-doc-upload-btn.fi-btn {
        font-weight: 600;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }

    .hrms-ui-ref .fi-ta-search-field .fi-input-wrp {
        border-radius: 0.375rem !important;
        border-color: #d1d5db !important;
        background: #fff !important;
    }

    .hrms-ui-ref .fi-ta-content-ctn table {
        border-collapse: separate;
        border-spacing: 0;
    }

    .hrms-ui-ref .fi-ta-header-cell {
        background: #f3f4f6 !important;
        color: #374151 !important;
        font-weight: 600 !important;
        font-size: 0.8125rem !important;
        border-bottom: 1px solid #e5e7eb !important;
    }

    .hrms-ui-ref .fi-ta-cell {
        border-color: #eef2f7 !important;
        color: #1f2937 !important;
        font-size: 0.875rem !important;
    }

    .hrms-ui-ref .fi-ta-row {
        background: #fff !important;
    }

    .hrms-ui-ref .fi-ta-row:hover {
        background: #f9fafb !important;
    }

    .hrms-ui-ref .fi-pagination {
        padding: 0.75rem 1rem !important;
        border-top: 1px solid #e5e7eb !important;
        background: #fafbfc !important;
    }

    .hrms-ui-ref .fi-ta-empty-state {
        padding: 2.5rem 1rem !important;
    }

    .hrms-ui-ref .fi-ta-empty-state-heading {
        font-size: 1.0625rem !important;
        font-weight: 600 !important;
        line-height: 1.4 !important;
        color: #1e293b !important;
    }

    .hrms-ui-ref .fi-ta-empty-state-description {
        font-size: 0.875rem !important;
        font-weight: 400 !important;
        line-height: 1.5 !important;
        color: #64748b !important;
        margin-top: 0.35rem !important;
    }

    html.fi.dark .hrms-ui-ref .fi-ta-empty-state-heading {
        color: #f1f5f9 !important;
    }

    html.fi.dark .hrms-ui-ref .fi-ta-empty-state-description {
        color: #94a3b8 !important;
    }

    /*
     | HRMS form pages: mirror User Management + theme .box (tailwind _components.scss)
     | Stacked white panels, box-title header, box-body padding, footer actions like UM.
     */
    .hrms-ref-form-user-mgmt-layout .fi-sc-section {
        margin-bottom: 1.5rem;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-section:last-of-type {
        margin-bottom: 0;
    }

    /* Match .box: rounded-md, shadow-defaultshadow, bg-white, border-0, text-[0.813rem] */
    .hrms-ref-form-user-mgmt-layout .fi-section {
        display: flex !important;
        flex-direction: column !important;
        border: 0 !important;
        border-radius: 0.375rem !important;
        background: #fff !important;
        box-shadow: 0 6px 16px 2px rgba(0, 0, 0, 0.05) !important;
        font-size: 0.813rem !important;
        position: relative !important;
    }

    html.dark .hrms-ref-form-user-mgmt-layout .fi-section {
        box-shadow: 0 2px 1px -1px rgba(255, 255, 255, 0.05) !important;
    }

    /* Match .box-header */
    .hrms-ref-form-user-mgmt-layout .fi-section-header {
        background: transparent !important;
        border-bottom: 0 !important;
        padding: 1rem 1rem 0.5rem 1rem !important;
        align-items: center !important;
    }

    /* Match .box-title */
    .hrms-ref-form-user-mgmt-layout .fi-section-header-heading {
        font-size: 0.95rem !important;
        font-weight: 500 !important;
        color: inherit !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-section-header-description {
        display: none !important;
    }

    /* Match .box-body p-4 */
    .hrms-ref-form-user-mgmt-layout .fi-section-content-ctn {
        padding: 1rem !important;
        background: transparent !important;
    }

    /*
     | UM field grid (e.g. Convener Information): full-width row, grid-cols-12 → three × col-span-4.
     | Ensure Filament schema grid uses full horizontal space like .box-body > .grid.
     */
    .hrms-ref-form-user-mgmt-layout .fi-sc-form {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 0 !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-section .fi-section-content-ctn {
        width: 100% !important;
        max-width: none !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-section-content {
        width: 100% !important;
        column-gap: 1.5rem !important;
        row-gap: 0.75rem !important;
        align-items: start !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-fo-field-wrp {
        min-width: 0 !important;
    }

    /* Match .ti-form-label + inputs */
    .hrms-ref-form-user-mgmt-layout .fi-fo-field-wrp label {
        display: block !important;
        font-size: 0.8rem !important;
        font-weight: 500 !important;
        margin-bottom: 0.5rem !important;
        color: inherit !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-input-wrp {
        border-radius: 0.35rem !important;
        border: 1px solid #e5e7eb !important;
        background: #fff !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important;
    }

    html.dark .hrms-ref-form-user-mgmt-layout .fi-input-wrp {
        border-color: rgb(51 65 85 / 0.85) !important;
        background: rgb(15 23 42 / 0.35) !important;
    }

    /* Filament non-native select (e.g. Wing): same visible frame as text inputs */
    .hrms-ref-form-user-mgmt-layout .fi-fo-select:not(.fi-fo-select-native) .fi-input-wrp-content-ctn {
        align-items: stretch !important;
        min-height: 2.5rem !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-fo-select:not(.fi-fo-select-native) div.fi-select-input {
        display: flex !important;
        align-items: center !important;
        width: 100% !important;
        min-height: 2.5rem !important;
    }

    /* Match .ti-form-control / UM inputs — consistent height and padding */
    .hrms-ref-form-user-mgmt-layout .fi-input {
        font-size: 0.875rem !important;
        line-height: 1.6 !important;
        padding: 0.5rem 0.85rem !important;
    }

    .hrms-ref-form-user-mgmt-layout select.fi-select-input {
        padding: 0.5rem 2rem 0.5rem 0.85rem !important;
        font-size: 0.875rem !important;
        line-height: 1.6 !important;
    }

    /*
     | Form footer: hug the right edge (column flex — align-self:end shrinks row to button width).
     */
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions,
    .hrms-ref-form-user-mgmt-layout .fi-form-actions {
        display: flex !important;
        flex-wrap: wrap !important;
        flex-direction: row !important;
        justify-content: flex-end !important;
        align-items: center !important;
        align-self: flex-end !important;
        gap: 0.75rem !important;
        width: auto !important;
        max-width: 100% !important;
        margin-top: 1rem !important;
        margin-left: auto !important;
        margin-right: 0 !important;
        margin-bottom: 0 !important;
        padding-top: 0 !important;
        padding-inline: 0 !important;
        border-top: none !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac.fi-align-end {
        display: flex !important;
        flex-wrap: wrap !important;
        flex-direction: row !important;
        justify-content: flex-end !important;
        width: auto !important;
        margin-left: auto !important;
        gap: 0.75rem !important;
    }

    /* Cancel (gray) → outline like UM; Filament primary → theme blue */
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-btn.fi-color-gray,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions a.fi-btn:not(.fi-color-primary):not(.ti-btn-primary) {
        background: #fff !important;
        border: 1px solid #e2e8f0 !important;
        color: inherit !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-btn.fi-color-primary:not(.ti-btn-primary) {
        background: linear-gradient(135deg, #4b62be 0%, #2f4798 100%) !important;
        color: #fff !important;
        border: 0 !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-btn.fi-color-primary:not(.ti-btn-primary):hover {
        filter: brightness(1.05);
    }

    /* User Management uses ti-btn-primary (theme --primary); ensure Filament sizing does not shrink */
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .ti-btn.ti-btn-primary {
        min-height: 2.25rem !important;
        padding-inline: 1rem !important;
        font-weight: 500 !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .ti-btn:not(.ti-btn-primary) {
        min-height: 2.25rem !important;
        padding-inline: 1rem !important;
        font-weight: 500 !important;
    }

    /*
     | filament-master + html.fi: restore default NVQF surface from --body-bg (footer, chrome, inputs).
     | Previous broad rules set color/background on .fi-ta and .fi-input-wrp and broke fields & footer.
     |
     | Only when html.dark: Filament “dark:” utilities paint HRMS tables nearly black — lighten the
     | table/card shells only; never set inherited color on wrappers that contain inputs.
     */
    html.fi body.fi-body {
        background-color: rgb(var(--body-bg)) !important;
    }

    html.fi.dark .fi-hrms-shell .fi-ta,
    html.fi.dark .fi-hrms-shell .fi-ta-ctn,
    html.fi.dark .fi-hrms-shell .fi-ta-main,
    html.fi.dark .main-content.app-content .fi-ta,
    html.fi.dark .main-content.app-content .fi-ta-ctn,
    html.fi.dark .main-content.app-content .fi-ta-main {
        background-color: #ffffff !important;
    }

    html.fi.dark .fi-hrms-shell .fi-ta-empty-state,
    html.fi.dark .main-content.app-content .fi-ta-empty-state {
        background-color: #ffffff !important;
    }

    html.fi.dark .fi-hrms-shell .box {
        background-color: #ffffff !important;
    }

    /*
     | Form / modal actions — registration_sys parity (gap-2, ti-btn-outline-primary + ti-btn-primary).
     */
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions,
    .hrms-ref-form-user-mgmt-layout .fi-form-actions,
    .hrms-ui-ref .fi-sc-actions:has(.ti-btn),
    .hrms-ui-ref .fi-form-actions:has(.ti-btn) {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 0.5rem !important;
        width: 100% !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .ti-btn,
    .hrms-ui-ref .btn-list .ti-btn {
        min-height: 2.375rem;
        padding-inline: 1rem;
        font-size: 0.875rem;
        font-weight: 500;
        border-radius: 0.375rem;
    }

    /*
     | HRMS primary submit: Filament renders two spinners (Livewire wire:loading + Alpine isProcessing).
     | Keep the first indicator only so one loader shows with “Saving…” / processing label.
     */
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.ti-btn-primary,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.hrms-form-primary-action {
        min-width: 9rem;
        transition: opacity 0.15s ease;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.ti-btn-primary.fi-processing,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.hrms-form-primary-action.fi-processing {
        opacity: 1 !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.ti-btn-primary.fi-btn .fi-loading-indicator ~ .fi-loading-indicator,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.hrms-form-primary-action.fi-btn .fi-loading-indicator ~ .fi-loading-indicator {
        display: none !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.ti-btn-primary.fi-btn .fi-loading-indicator,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.hrms-form-primary-action.fi-btn .fi-loading-indicator {
        align-items: center;
        justify-content: center;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.ti-btn-primary.fi-btn .fi-loading-indicator svg,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.ti-btn-primary.fi-btn .fi-loading-indicator circle,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.hrms-form-primary-action.fi-btn .fi-loading-indicator svg,
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.hrms-form-primary-action.fi-btn .fi-loading-indicator circle {
        color: #fff !important;
        stroke: #fff !important;
    }

    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.ti-btn-primary span[x-show],
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.ti-btn-primary span[x-text],
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.hrms-form-primary-action span[x-show],
    .hrms-ref-form-user-mgmt-layout .fi-sc-actions .fi-ac-btn-action.hrms-form-primary-action span[x-text] {
        color: #fff !important;
    }

    /*
     | Premium skin for Create Employee form only.
     */
    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section {
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.9rem !important;
        background: #ffffff !important;
        box-shadow: 0 12px 28px -18px rgba(15, 23, 42, 0.35) !important;
        overflow: visible !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section.fi-collapsed {
        overflow: hidden !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section.fi-collapsed > .fi-section-content-ctn,
    .hrms-ref-form-user-mgmt-layout .fi-section.fi-collapsed > .fi-section-content-ctn {
        display: none !important;
        padding: 0 !important;
        height: 0 !important;
        max-height: 0 !important;
        margin: 0 !important;
        overflow: hidden !important;
        visibility: hidden !important;
        border: none !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section-header {
        padding: 0.55rem 0.85rem !important;
        border-bottom: 1px solid #eef2f7 !important;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%) !important;
        cursor: pointer;
        min-height: 0 !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section.fi-collapsible > .fi-section-header {
        cursor: pointer;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section-collapse-btn {
        display: inline-flex !important;
        pointer-events: auto !important;
        margin-inline-start: auto;
        color: #64748b !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section-header-heading {
        font-size: 0.95rem !important;
        font-weight: 600 !important;
        color: #0f172a !important;
        line-height: 1.25 !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section-header-description {
        display: none !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section-content-ctn {
        padding: 0.75rem 0.85rem !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section-content {
        row-gap: 0.65rem !important;
        column-gap: 0.85rem !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-sc-section {
        margin-bottom: 0 !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section {
        margin-bottom: 0 !important;
    }

    /* Match module panel spacing (Personal / Employment vs Posting Details, etc.) */
    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-sc-form > .fi-sc.fi-sc-has-gap {
        gap: 0.5rem !important;
        row-gap: 0.5rem !important;
    }

    .hrms-employee-edit-modules {
        gap: 0.5rem !important;
    }

    .hrms-employee-edit-modules .box-body > .space-y-5,
    .hrms-employee-edit-modules .box-body > .space-y-3 {
        gap: 0.75rem;
        display: flex;
        flex-direction: column;
    }

    .hrms-employee-edit-modules .box-body > .space-y-5 > :not([hidden]) ~ :not([hidden]),
    .hrms-employee-edit-modules .box-body > .space-y-3 > :not([hidden]) ~ :not([hidden]) {
        margin-top: 0.75rem;
    }

    /* Shared View + Edit employee accordion panels */
    .hrms-employee-panels {
        gap: 0.4rem !important;
    }

    .hrms-emp-panel-wrap {
        min-width: 0;
    }

    .hrms-emp-panel {
        position: relative;
        border: 1px solid #e2e8f0;
        border-radius: 0.65rem;
        background: #ffffff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .hrms-emp-panel:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px -6px rgba(15, 23, 42, 0.12);
    }

    .hrms-emp-panel--open {
        border-color: rgba(47, 71, 152, 0.35);
        box-shadow: 0 6px 16px -8px rgba(47, 71, 152, 0.22);
    }

    .hrms-emp-panel--open::before {
        content: '';
        position: absolute;
        inset-block: 0;
        inset-inline-start: 0;
        width: 3px;
        background: #2f4798;
    }

    .hrms-emp-panel__header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
        padding-inline-end: 0.55rem;
    }

    .hrms-emp-panel--open > .hrms-emp-panel__header {
        border-bottom: 1px solid #eef2f7;
        background: linear-gradient(180deg, #f1f5fb 0%, #ffffff 100%);
    }

    .hrms-emp-panel__toggle {
        display: flex;
        width: 100%;
        align-items: center;
        gap: 0.65rem;
        min-height: 2.55rem;
        padding: 0.55rem 0.35rem 0.55rem 0.85rem;
        text-align: start;
        background: transparent;
        border: 0;
        cursor: pointer;
    }

    .hrms-emp-panel__manage {
        flex-shrink: 0;
    }

    .hrms-emp-panel__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 0.45rem;
        background: rgba(47, 71, 152, 0.08);
        color: #2f4798;
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .hrms-emp-panel__title {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        font-size: 0.875rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.25;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .hrms-emp-panel__count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 1.25rem;
        height: 1.25rem;
        padding: 0 0.35rem;
        border-radius: 999px;
        background: #e2e8f0;
        color: #475569;
        font-size: 0.6875rem;
        font-weight: 600;
        flex-shrink: 0;
    }

    .hrms-emp-panel--open .hrms-emp-panel__count {
        background: rgba(47, 71, 152, 0.12);
        color: #2f4798;
    }

    .hrms-emp-panel__chevron {
        display: inline-flex;
        color: #94a3b8;
        font-size: 1.15rem;
        line-height: 1;
        transition: transform 0.15s ease;
        flex-shrink: 0;
    }

    .hrms-emp-panel__chevron i {
        display: inline-block;
        transition: transform 0.15s ease;
    }

    .hrms-emp-panel__actions {
        display: flex;
        justify-content: flex-end;
        padding: 0 0.85rem 0.55rem;
        background: #ffffff;
    }

    .hrms-emp-panel__body {
        padding: 0.75rem 0.85rem 0.9rem;
        background: #ffffff;
    }

    /* Numbered accordion (Employee View) — matches reference: index badge + subtitle + Click to expand */
    .hrms-emp-panel--numbered {
        border-radius: 0.5rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }

    .hrms-emp-panel--numbered::before {
        display: none;
    }

    .hrms-emp-panel--numbered > .hrms-emp-panel__header {
        background: #ffffff;
        padding-inline-end: 0.75rem;
    }

    .hrms-emp-panel--numbered.hrms-emp-panel--open > .hrms-emp-panel__header {
        border-bottom: 1px solid #eef2f7;
        background: #ffffff;
    }

    .hrms-emp-panel--numbered .hrms-emp-panel__toggle {
        gap: 0.75rem;
        min-height: 3.15rem;
        padding: 0.65rem 0.5rem 0.65rem 0.75rem;
    }

    .hrms-emp-panel__index {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 0.35rem;
        background: #dbeafe;
        color: #1e40af;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        font-size: 0.8125rem;
        font-weight: 700;
        line-height: 1;
        flex-shrink: 0;
    }

    .hrms-emp-panel--numbered.hrms-emp-panel--open .hrms-emp-panel__index {
        background: #bfdbfe;
        color: #1e3a8a;
    }

    .hrms-emp-panel__text {
        display: flex;
        flex-direction: column;
        gap: 0.1rem;
        min-width: 0;
        text-align: start;
    }

    .hrms-emp-panel--numbered .hrms-emp-panel__title {
        white-space: normal;
        font-size: 0.9rem;
        font-weight: 700;
        color: #1e293b;
    }

    .hrms-emp-panel__subtitle {
        font-size: 0.75rem;
        font-weight: 500;
        color: #94a3b8;
        line-height: 1.2;
    }

    .hrms-emp-panel__expand {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        flex-shrink: 0;
        color: #64748b;
        font-size: 0.8125rem;
        font-weight: 500;
        white-space: nowrap;
    }

    .hrms-emp-panel__expand-label {
        display: none;
    }

    @media (min-width: 640px) {
        .hrms-emp-panel__expand-label {
            display: inline;
        }
    }

    .hrms-emp-panel__chevron-icon {
        display: inline-block;
        font-size: 1.15rem;
        line-height: 1;
        color: #94a3b8;
        transition: transform 0.15s ease;
    }

    .hrms-emp-panel--numbered .hrms-emp-panel__body {
        padding: 0.7rem 0.85rem 0.85rem;
    }

    .hrms-employee-view-sections.hrms-employee-panels {
        gap: 0.5rem !important;
    }

    .hrms-emp-hero {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.85rem 1.25rem;
        padding: 0.85rem 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        background:
            linear-gradient(135deg, rgba(47, 71, 152, 0.06) 0%, rgba(255, 255, 255, 0.9) 42%),
            #ffffff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .hrms-emp-hero__main {
        min-width: 0;
        flex: 1 1 14rem;
    }

    .hrms-emp-hero__meta {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.65rem 1.25rem;
        margin: 0;
        min-width: 0;
        flex: 1 1 16rem;
    }

    .hrms-emp-hero__meta dt {
        margin: 0;
        font-size: 0.6875rem;
        font-weight: 600;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        color: #64748b;
    }

    .hrms-emp-hero__meta dd {
        margin: 0.15rem 0 0;
        font-size: 0.875rem;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }

    .hrms-employee-view-page .hrms-employee-view-sections,
    .hrms-employee-view-page .hrms-employee-panels {
        gap: 0.4rem !important;
    }

    .hrms-ui-ref .hrms-employee-view-summary__name {
        font-size: 1.2rem;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section {
        border-radius: 0.65rem !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
        margin-bottom: 0 !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-sc-section {
        margin-bottom: 0 !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-sc-form > .fi-sc.fi-sc-has-gap {
        gap: 0.5rem !important;
        row-gap: 0.5rem !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section-header {
        padding: 0.55rem 0.85rem !important;
        min-height: 2.55rem !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-section-content-ctn {
        padding: 0.75rem 0.85rem !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-fo-field-wrp label {
        font-size: 0.78rem !important;
        font-weight: 600 !important;
        color: #475569 !important;
        letter-spacing: 0.01em;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-input-wrp {
        border: 1px solid #d8e0ee !important;
        border-radius: 0.65rem !important;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.75), 0 1px 2px rgba(15, 23, 42, 0.03) !important;
    }

    /*
     | Employee create/edit — same focus ring as HRMS list filters / Region dropdown.
     */
    html.fi .hrms-employee-form .hrms-employee-create-form-wrap .fi-input-wrp,
    html.fi .hrms-employee-form .hrms-ref-form-user-mgmt-layout .fi-input-wrp,
    html.fi.dark .hrms-employee-form .hrms-employee-create-form-wrap .fi-input-wrp,
    html.fi.dark .hrms-employee-form .hrms-ref-form-user-mgmt-layout .fi-input-wrp {
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-offset-shadow: 0 0 #0000 !important;
    }

    html.fi .hrms-employee-form .hrms-employee-create-form-wrap .fi-input-wrp:focus-within,
    html.fi .hrms-employee-form .hrms-employee-create-form-wrap .fi-input-wrp:has([aria-expanded="true"]),
    html.fi .hrms-employee-form .hrms-ref-form-user-mgmt-layout .fi-input-wrp:focus-within,
    html.fi .hrms-employee-form .hrms-ref-form-user-mgmt-layout .fi-input-wrp:has([aria-expanded="true"]),
    html.fi.dark .hrms-employee-form .hrms-employee-create-form-wrap .fi-input-wrp:focus-within,
    html.fi.dark .hrms-employee-form .hrms-employee-create-form-wrap .fi-input-wrp:has([aria-expanded="true"]),
    html.fi.dark .hrms-employee-form .hrms-ref-form-user-mgmt-layout .fi-input-wrp:focus-within,
    html.fi.dark .hrms-employee-form .hrms-ref-form-user-mgmt-layout .fi-input-wrp:has([aria-expanded="true"]) {
        border-color: #4b62be !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(75, 98, 190, 0.15) !important;
    }

    html.fi .hrms-employee-form .fi-input:focus,
    html.fi .hrms-employee-form .fi-input:focus-visible,
    html.fi .hrms-employee-form select.fi-select-input:focus,
    html.fi .hrms-employee-form .fi-select-input:focus,
    html.fi .hrms-employee-form .fi-select-input:focus-visible,
    html.fi.dark .hrms-employee-form .fi-input:focus,
    html.fi.dark .hrms-employee-form .fi-select-input:focus {
        outline: none !important;
        box-shadow: none !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-offset-shadow: 0 0 #0000 !important;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-input,
    .hrms-employee-create-premium .hrms-employee-create-form-wrap select.fi-select-input {
        min-height: 2.65rem !important;
    }

    /* Pending documents table (employee create) */
    .hrms-employee-create-premium .hrms-pending-documents-field {
        margin-top: 0.25rem;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field > .mb-3 .ti-form-label {
        font-weight: 600;
        color: #334155;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field table tbody td {
        vertical-align: middle !important;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-pending-doc-input-cell,
    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-pending-doc-action-cell {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 2.65rem;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-pending-doc-action-cell {
        align-items: flex-end;
    }

    /* Reusable file upload — registration-style Choose File + Selected row (employee form + modals) */
    .hrms-ui-ref .hrms-file-upload-field .form-control[type="file"] {
        padding: 0 !important;
        font-size: 0.875rem;
        line-height: 2.75rem;
        min-height: 2.75rem;
        border-color: #e2e8f0;
        border-radius: 0.375rem;
        background: #fff;
    }

    .hrms-ui-ref .hrms-file-upload-field .form-control[type="file"]::file-selector-button {
        height: 2.75rem !important;
        min-height: 2.75rem !important;
        padding: 0 1rem !important;
        margin: 0 0.75rem 0 0 !important;
        border: 0;
        border-right: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        font-weight: 500;
        vertical-align: middle;
    }

    .hrms-ui-ref .hrms-file-upload-field .mt-1 {
        margin-top: 0.35rem !important;
    }

    .hrms-ui-ref .hrms-profile-photo-field .hrms-file-upload-field,
    .hrms-ui-ref .hrms-employee-document-file-field .hrms-file-upload-field {
        width: 100%;
        max-width: none;
        padding: 0;
        margin: 0;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-pending-doc-text-input,
    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-file-upload-field--compact .form-control[type="file"] {
        height: 2.65rem !important;
        min-height: 2.65rem !important;
        margin: 0 !important;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-file-upload-field {
        width: 100%;
        max-width: none;
        padding: 0;
        margin: 0;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-file-upload-field--compact > .relative {
        margin: 0;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-file-upload-field--compact .form-control[type="file"] {
        padding: 0 !important;
        font-size: 0.8125rem;
        line-height: 2.65rem;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-saved-doc-file-input {
        height: 2.65rem !important;
        min-height: 2.65rem !important;
        margin: 0 !important;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-file-upload-field--compact .form-control[type="file"]::file-selector-button {
        height: 2.65rem !important;
        min-height: 2.65rem !important;
        padding: 0 1rem !important;
        margin: 0 0.75rem 0 0 !important;
        border: 0;
        background: #f1f5f9;
        color: #334155;
        font-weight: 500;
        vertical-align: middle;
    }

    .hrms-employee-create-premium .hrms-pending-documents-field .hrms-file-upload-field--compact .mt-1 {
        margin-top: 0.35rem !important;
    }

    /* Media preview modal — full PDF viewer canvas */
    .hrms-media-preview-pdf-canvas {
        background-color: #e8ecf1;
        background-image: radial-gradient(circle, #c5cdd8 1px, transparent 1px);
        background-size: 12px 12px;
    }

    /* Flatpickr date fields (employee create/edit) — readonly only blocks typing, still pickable */
    .hrms-ui-ref .hrms-flatpickr-date-input,
    .hrms-employee-action-modal .hrms-flatpickr-date-input,
    .hrms-employee-action-modal .form-control.hrms-flatpickr-date-input[readonly],
    .hrms-employee-create-form-wrap input.hrms-flatpickr-date-input,
    .hrms-employee-create-form-wrap input.hrms-flatpickr-date-input[readonly],
    .hrms-ref-form-user-mgmt-layout input.hrms-flatpickr-date-input,
    .hrms-ref-form-user-mgmt-layout input.hrms-flatpickr-date-input[readonly] {
        cursor: pointer !important;
        background-color: #fff !important;
        color: #0f172a !important;
        opacity: 1 !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='1.75' d='M8 2v3M16 2v3M3.5 9h17M5 5h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 0.75rem center !important;
        background-size: 1rem 1rem !important;
        padding-right: 2.25rem !important;
    }

    /* Required-field errors under inputs (employee create/edit) */
    .hrms-employee-create-form-wrap .fi-fo-field-wrp-error-list,
    .hrms-ref-form-user-mgmt-layout .fi-fo-field-wrp-error-list {
        margin: 0.35rem 0 0 !important;
        padding: 0 !important;
        list-style: none !important;
        display: block !important;
    }

    .hrms-employee-create-form-wrap .fi-fo-field-wrp-error-message,
    .hrms-ref-form-user-mgmt-layout .fi-fo-field-wrp-error-message,
    .hrms-employee-create-form-wrap [data-validation-error],
    .hrms-ref-form-user-mgmt-layout [data-validation-error] {
        color: #dc2626 !important;
        font-size: 0.8rem !important;
        font-weight: 500 !important;
        margin-top: 0.35rem !important;
        line-height: 1.35 !important;
        display: block !important;
    }

    .hrms-employee-create-form-wrap .fi-fo-field-wrp:has([aria-invalid="true"]) .fi-input-wrp,
    .hrms-ref-form-user-mgmt-layout .fi-fo-field-wrp:has([aria-invalid="true"]) .fi-input-wrp,
    .hrms-employee-create-form-wrap .fi-fo-field-wrp:has([data-validation-error]) .fi-input-wrp,
    .hrms-ref-form-user-mgmt-layout .fi-fo-field-wrp:has([data-validation-error]) .fi-input-wrp {
        border-color: #dc2626 !important;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
    }

    /* Flatpickr appends the calendar to <body>, so do not scope under .hrms-ui-ref only */
    .flatpickr-calendar {
        border-radius: 0.5rem !important;
        border: 1px solid #d8e0ee !important;
        box-shadow: 0 12px 28px -14px rgba(15, 23, 42, 0.35) !important;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
    }

    .flatpickr-months .flatpickr-monthDropdown-months,
    .flatpickr-months input.cur-year {
        font-weight: 600 !important;
        color: #0f172a !important;
    }

    .flatpickr-months input.cur-year {
        min-width: 4.5rem !important;
        width: auto !important;
    }

    .flatpickr-day.selected {
        background: #2f4798 !important;
        border-color: #2f4798 !important;
    }

    .flatpickr-calendar:not(.rangeMode) .flatpickr-day.startRange,
    .flatpickr-calendar:not(.rangeMode) .flatpickr-day.endRange,
    .flatpickr-calendar:not(.rangeMode) .flatpickr-day.inRange {
        background: transparent !important;
        border-color: transparent !important;
        box-shadow: none !important;
        color: inherit !important;
    }

    .flatpickr-day.today {
        border-color: #4b62be !important;
    }

    /* Employee-by-type chart — left-align appointment labels, avoid clipped/centred text */
    .hrms-ui-ref .hrms-employee-types-chart .apexcharts-yaxis-texts-g text {
        text-anchor: start !important;
    }

    .hrms-ui-ref .hrms-employee-types-chart .apexcharts-yaxis-label {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
    }

    .hrms-ui-ref .hrms-employee-types-chart .apexcharts-grid-borders line,
    .hrms-ui-ref .hrms-employee-types-chart .apexcharts-grid line {
        stroke: #f1f5f9 !important;
    }

    .hrms-ui-ref .hrms-employee-types-chart .apexcharts-datalabel,
    .hrms-ui-ref .hrms-employee-types-chart .apexcharts-datalabel-label {
        fill: #334155 !important;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        font-weight: 600 !important;
    }

    /* Native time picker (attendance check-in / check-out) */
    .hrms-ui-ref input[type="time"].form-control {
        min-height: 2.75rem;
        cursor: pointer;
    }

    .hrms-ui-ref input[type="time"].form-control::-webkit-calendar-picker-indicator {
        cursor: pointer;
        opacity: 0.65;
    }

    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-sc-actions,
    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-form-actions,
    .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-hrms-employee-form-footer {
        position: static !important;
        bottom: auto !important;
        z-index: auto !important;
        background: transparent !important;
        border: none !important;
        border-radius: 0 !important;
        backdrop-filter: none;
        -webkit-backdrop-filter: none;
        padding: 0.75rem 0 0 0 !important;
        margin-top: 0.5rem !important;
        box-shadow: none !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    html.dark .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-sc-actions,
    html.dark .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-form-actions,
    html.dark .hrms-employee-create-premium .hrms-employee-create-form-wrap .fi-hrms-employee-form-footer {
        background: transparent !important;
        border-color: transparent !important;
    }

    /*
     | Theme ti-btn-primary / ti-btn-secondary use legacy purple — use NVQF HRMS navy instead.
     */
    /*
     | HRMS native selects: hide browser default arrow, use clean chevron + padding (matches list filters).
     */
    .hrms-ui-ref select.ti-form-select:not(.ti-form-select--table-page-size),
    .hrms-ui-ref select.hrms-form-select {
        appearance: none !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        background-color: #fff !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 0.75rem center !important;
        background-size: 1rem 1rem !important;
        padding-top: 0.5rem !important;
        padding-bottom: 0.5rem !important;
        padding-inline-start: 0.85rem !important;
        padding-inline-end: 2.5rem !important;
        min-height: 2.75rem !important;
        border: 1px solid #e5e7eb !important;
        border-radius: 0.375rem !important;
        font-size: 0.875rem !important;
        line-height: 1.5 !important;
        color: #1e293b !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important;
        text-overflow: ellipsis !important;
        overflow: hidden !important;
        white-space: nowrap !important;
        cursor: pointer !important;
    }

    .hrms-ui-ref select.ti-form-select.text-sm:not(.ti-form-select--table-page-size),
    .hrms-ui-ref select.hrms-form-select.text-sm {
        min-height: 2rem !important;
        padding-top: 0.25rem !important;
        padding-bottom: 0.25rem !important;
        padding-inline-end: 2rem !important;
        font-size: 0.875rem !important;
        line-height: 1.5rem !important;
    }

    .hrms-ui-ref select.ti-form-select:focus,
    .hrms-ui-ref select.hrms-form-select:focus {
        border-color: #4b62be !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(75, 98, 190, 0.15) !important;
    }

    .hrms-ui-ref select.ti-form-select:disabled,
    .hrms-ui-ref select.hrms-form-select:disabled {
        opacity: 0.55 !important;
        cursor: not-allowed !important;
        background-color: #f8fafc !important;
    }

    html.fi .ti-btn.ti-btn-primary:not(.hrms-form-outline-action):not(.hrms-modal-btn-cancel):not(.hrms-modal-btn-danger) {
        background: linear-gradient(135deg, #4b62be 0%, #2f4798 100%) !important;
        color: #fff !important;
        border: 0 !important;
    }

    html.fi .ti-btn.ti-btn-primary:not(.hrms-form-outline-action):not(.hrms-modal-btn-cancel):not(.hrms-modal-btn-danger):hover:not(:disabled) {
        filter: brightness(1.05);
    }

    html.fi .ti-btn.ti-btn-secondary:not(.bg-light):not(.text-textmuted):not(.ti-dropdown-toggle) {
        background: #ffffff !important;
        color: #334155 !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06) !important;
    }

    html.fi .ti-btn.ti-btn-secondary:not(.bg-light):not(.text-textmuted):not(.ti-dropdown-toggle):hover:not(:disabled) {
        background: #f8fafc !important;
        border-color: #cbd5e1 !important;
        color: #1e293b !important;
    }

    /*
     | Table row Actions dropdown — registration_sys-1 parity (solid NAVTTC navy, white label + chevron).
     */
    html.fi .hs-dropdown.ti-dropdown > .ti-btn.ti-btn-sm.ti-btn-secondary.ti-dropdown-toggle,
    .hrms-ui-ref .hs-dropdown.ti-dropdown > .ti-btn.ti-btn-sm.ti-btn-secondary.ti-dropdown-toggle {
        background: rgb(47, 71, 152) !important;
        background-image: none !important;
        color: #fff !important;
        border: 0 !important;
        box-shadow: none !important;
        border-radius: 0.25rem !important;
        font-weight: 500;
        margin: 0 !important;
    }

    html.fi .hs-dropdown.ti-dropdown > .ti-btn.ti-btn-sm.ti-btn-secondary.ti-dropdown-toggle:hover:not(:disabled),
    .hrms-ui-ref .hs-dropdown.ti-dropdown > .ti-btn.ti-btn-sm.ti-btn-secondary.ti-dropdown-toggle:hover:not(:disabled) {
        background: rgb(40, 61, 130) !important;
        color: #fff !important;
        filter: none !important;
    }

    html.fi .hs-dropdown.ti-dropdown > .ti-btn.ti-btn-sm.ti-btn-secondary.ti-dropdown-toggle:focus,
    .hrms-ui-ref .hs-dropdown.ti-dropdown > .ti-btn.ti-btn-sm.ti-btn-secondary.ti-dropdown-toggle:focus {
        outline: none !important;
        box-shadow: 0 0 0 2px rgba(47, 71, 152, 0.35) !important;
    }

    /*
     | Page-header create buttons — registration_sys-1 parity (solid navy, subtle radius, no gradient/shadow).
     */
    html.fi .page-header-breadcrumb .btn-list .ti-btn-primary,
    html.fi .page-header-breadcrumb .btn-list a.ti-btn-primary,
    .hrms-ui-ref .page-header-breadcrumb .btn-list .ti-btn-primary {
        background: rgb(47, 71, 152) !important;
        background-image: none !important;
        color: #fff !important;
        border: 0 !important;
        box-shadow: none !important;
        border-radius: 0.25rem !important;
        font-weight: 500;
        filter: none !important;
        margin: 0 !important;
    }

    html.fi .page-header-breadcrumb .btn-list .ti-btn-primary:hover:not(:disabled),
    html.fi .page-header-breadcrumb .btn-list a.ti-btn-primary:hover,
    .hrms-ui-ref .page-header-breadcrumb .btn-list .ti-btn-primary:hover:not(:disabled) {
        background: rgb(40, 61, 130) !important;
        color: #fff !important;
        filter: none !important;
    }

    .ti-btn-primary.ti-btn,
    .hrms-ui-ref .ti-btn-primary {
        background: linear-gradient(135deg, #4b62be 0%, #2f4798 100%) !important;
        color: #fff !important;
        border-radius: 0.5rem !important;
        font-weight: 600;
        border: 0 !important;
    }

    .ti-btn-primary.ti-btn:hover,
    .hrms-ui-ref .ti-btn-primary:hover {
        filter: brightness(1.05);
    }

    /*
     | NVQF login page — registration_sys-1 field parity (loads last to beat Filament utilities).
     */
    html.fi .nvqf-login-page .nvqf-panel-form .fi-input-wrp,
    html.fi.dark .nvqf-login-page .nvqf-panel-form .fi-input-wrp {
        border: none !important;
        box-shadow: none !important;
        background: transparent !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-offset-shadow: 0 0 #0000 !important;
        outline: none !important;
    }

    html.fi .nvqf-login-page .nvqf-panel-form .fi-input-wrp:focus-within,
    html.fi.dark .nvqf-login-page .nvqf-panel-form .fi-input-wrp:focus-within {
        border: none !important;
        box-shadow: none !important;
        outline: none !important;
    }

    html.fi .nvqf-login-page .nvqf-panel-form .fi-input-wrp input.fi-input:not([type="checkbox"]),
    html.fi.dark .nvqf-login-page .nvqf-panel-form .fi-input-wrp input.fi-input:not([type="checkbox"]) {
        border: 1px solid rgb(222, 231, 241) !important;
        border-radius: 8px !important;
        background-color: #fff !important;
        color: #0f1729 !important;
        box-shadow: none !important;
    }

    html.fi .nvqf-login-page .nvqf-panel-form .fi-input-wrp input.fi-input:not([type="checkbox"]):focus,
    html.fi.dark .nvqf-login-page .nvqf-panel-form .fi-input-wrp input.fi-input:not([type="checkbox"]):focus {
        border-color: rgb(92, 103, 247) !important;
        box-shadow: 0 0 0 2px rgba(92, 103, 247, 0.2) !important;
        outline: none !important;
        background-color: #fff !important;
        color: #0f1729 !important;
    }

    html.fi .nvqf-login-page .fi-input-wrp:has(input[type="password"]),
    html.fi .nvqf-login-page .fi-input-wrp:has(input.fi-revealable),
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input[type="password"]),
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) {
        display: block !important;
    }

    html.fi .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-content-ctn,
    html.fi .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-input-wrp-content-ctn,
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-content-ctn,
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-input-wrp-content-ctn {
        border: none !important;
        border-right: none !important;
        box-shadow: none !important;
        width: 100% !important;
    }

    html.fi .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-inline,
    html.fi .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-inline,
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-inline,
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-inline {
        border: none !important;
        border-inline-start: none !important;
    }

    html.fi .nvqf-login-page .fi-input-wrp-suffix,
    html.fi .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-suffix,
    html.fi .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-input-wrp-suffix,
    html.fi.dark .nvqf-login-page .fi-input-wrp-suffix,
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-suffix,
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-input-wrp-suffix {
        border: none !important;
        border-inline-start: none !important;
        border-left: none !important;
        box-shadow: none !important;
        outline: none !important;
        display: flex !important;
    }

    html.fi .nvqf-login-page .fi-input-wrp-suffix::before,
    html.fi .nvqf-login-page .fi-input-wrp-suffix::after,
    html.fi.dark .nvqf-login-page .fi-input-wrp-suffix::before,
    html.fi.dark .nvqf-login-page .fi-input-wrp-suffix::after {
        display: none !important;
        content: none !important;
    }

    html.fi .nvqf-login-page .fi-input-wrp-actions,
    html.fi .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-actions,
    html.fi.dark .nvqf-login-page .fi-input-wrp-actions,
    html.fi.dark .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-actions {
        border: none !important;
        border-inline-start: none !important;
        box-shadow: none !important;
    }

    html.fi .nvqf-login-page .fi-input-wrp-suffix .fi-icon-btn,
    html.fi .nvqf-login-page .fi-input-wrp-suffix button,
    html.fi.dark .nvqf-login-page .fi-input-wrp-suffix .fi-icon-btn,
    html.fi.dark .nvqf-login-page .fi-input-wrp-suffix button {
        border: none !important;
        box-shadow: none !important;
        outline: none !important;
        --tw-ring-shadow: 0 0 #0000 !important;
    }

    html.fi .nvqf-login-page input#data\.remember[type="checkbox"],
    html.fi .nvqf-login-page input#form\.remember[type="checkbox"],
    html.fi .nvqf-login-page .nvqf-panel-form input[type="checkbox"].fi-checkbox-input,
    html.fi.dark .nvqf-login-page input#data\.remember[type="checkbox"],
    html.fi.dark .nvqf-login-page input#form\.remember[type="checkbox"],
    html.fi.dark .nvqf-login-page .nvqf-panel-form input[type="checkbox"].fi-checkbox-input {
        appearance: auto !important;
        -webkit-appearance: checkbox !important;
        width: 16px !important;
        height: 16px !important;
        min-width: 16px !important;
        min-height: 16px !important;
        margin: 0 !important;
        opacity: 1 !important;
        position: static !important;
        flex-shrink: 0 !important;
        border: 1px solid rgb(222, 231, 241) !important;
        border-radius: 4px !important;
        background-color: #fff !important;
        accent-color: #2f4798 !important;
        box-shadow: none !important;
        clip: auto !important;
        clip-path: none !important;
        overflow: visible !important;
    }

    html.fi .nvqf-login-page label.fi-fo-field-label:has(#data\.remember),
    html.fi .nvqf-login-page label.fi-fo-field-label:has(#form\.remember),
    html.fi.dark .nvqf-login-page label.fi-fo-field-label:has(#data\.remember),
    html.fi.dark .nvqf-login-page label.fi-fo-field-label:has(#form\.remember) {
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        color: #526080 !important;
    }

    /*
     | HRMS — hide field helper text, info icons, and upload hints.
     */
    .fi-hrms-shell .form-text,
    .hrms-ui-ref .form-text,
    .hrms-employee-form .form-text,
    .hrms-employee-create-premium .form-text,
    .hrms-job-form-page .form-text,
    .hrms-ref-form-user-mgmt-layout .form-text,
    html.nvqf-filament-theme-blend .fi-fo-section-header-description,
    html.nvqf-filament-theme-blend .fi-section-header-description,
    .fi-hrms-shell .fi-fo-section-header-description,
    .fi-hrms-shell .fi-section-header-description,
    .hrms-ui-ref .field-info-icon,
    .fi-hrms-shell .field-info-icon,
    html.nvqf-filament-theme-blend .fi-fo-field-wrp [class*="hint"],
    .fi-hrms-shell .fi-fo-field-wrp [class*="hint"],
    .hrms-ui-ref .fi-fo-field-wrp [class*="hint"],
    .hrms-ui-ref .hrms-ess-quick-link__hint,
    .fi-hrms-shell .hrms-ess-quick-link__hint {
        display: none !important;
    }

    /* Show phone/CNIC format helpers on employee create/edit */
    .hrms-employee-create-form-wrap .fi-fo-field-wrp .fi-fo-field-wrp-hint,
    .hrms-ref-form-user-mgmt-layout .fi-fo-field-wrp .fi-fo-field-wrp-hint,
    .hrms-employee-create-form-wrap .fi-fo-field-wrp [class*="hint"]:not(.field-info-icon),
    .hrms-ref-form-user-mgmt-layout .fi-fo-field-wrp [class*="hint"]:not(.field-info-icon) {
        display: block !important;
        margin-top: 0.35rem !important;
        font-size: 0.75rem !important;
        font-weight: 500 !important;
        color: #64748b !important;
        line-height: 1.35 !important;
    }

    /*
     | HRMS toasts — last cascade pass (Filament notification h3 vs theme headings).
     */
    html.fi body .fi-no .fi-no-notification {
        padding: 0.75rem 0.875rem 0.75rem 0.75rem !important;
        gap: 0.625rem !important;
        min-height: 2.75rem !important;
    }

    html.fi body .fi-no .fi-no-notification h3.fi-no-notification-title {
        font-size: 0.9375rem !important;
        font-weight: 400 !important;
        line-height: 1.45 !important;
    }

    /* Employee More-actions modals — match create-employee input look */
    .hrms-employee-action-modal .ti-form-label {
        font-size: 0.78rem !important;
        font-weight: 600 !important;
        color: #475569 !important;
        letter-spacing: 0.01em;
        margin-bottom: 0.5rem !important;
    }

    .hrms-employee-action-modal .form-control,
    .hrms-employee-action-modal select.ti-form-select,
    .hrms-employee-action-modal textarea.form-control {
        min-height: 2.65rem !important;
        border: 1px solid #d8e0ee !important;
        border-radius: 0.65rem !important;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.75), 0 1px 2px rgba(15, 23, 42, 0.03) !important;
        font-size: 0.875rem !important;
        padding: 0.5rem 0.85rem !important;
    }

    .hrms-employee-action-modal select.ti-form-select {
        padding-inline-end: 2.5rem !important;
    }

    .hrms-employee-action-modal textarea.form-control {
        min-height: 4.5rem !important;
    }

    .hrms-employee-action-modal .form-control:focus,
    .hrms-employee-action-modal select.ti-form-select:focus,
    .hrms-employee-action-modal textarea.form-control:focus {
        border-color: #4b62be !important;
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(75, 98, 190, 0.15) !important;
    }

    .hrms-employee-action-modal .form-control.bg-light,
    .hrms-employee-action-modal .form-control[readonly]:not(.hrms-flatpickr-date-input) {
        background-color: #f8fafc !important;
    }

</style>
