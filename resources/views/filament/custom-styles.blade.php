{{--
  Filament STYLES_AFTER — early reinforcement after @filamentStyles.
  Final authority is filament-hrms.css (linked last in filament-master).
  Keep values identical to the FINAL block in filament-hrms.css.
--}}
<style>
    html.nvqf-filament-theme-blend body.fi-body,
    html.fi body.fi-body {
        background-color: rgb(var(--body-bg, 240 244 252)) !important;
        background-image: none !important;
        color: inherit !important;
        min-height: 100vh !important;
        overflow-x: clip !important;
    }

    html.nvqf-filament-theme-blend .page,
    .page {
        justify-content: flex-start !important;
    }

    /* Clear fixed header (4.25rem); registration uses padding-top: 0 on .main-content.app-content */
    html.nvqf-filament-theme-blend .page .main-content.app-content,
    .page .main-content.app-content {
        margin-top: 4.25rem !important;
        padding-top: 0 !important;
    }
    
    /* Header title must clear fixed sidebar (registration_sys uses ps-60 / 15rem) */
    @media (min-width: 992px) {
        html[data-nav-layout="vertical"] .page .app-header,
        .page .app-header,
        header.app-header {
            padding-inline-start: 230px !important;
            padding-left: 230px !important;
        }

        html[data-nav-layout="vertical"][data-toggled$="-closed"] .page .app-header,
        html[data-toggled$="-closed"] header.app-header {
            padding-inline-start: 5rem !important;
            padding-left: 5rem !important;
        }
    }
</style>
