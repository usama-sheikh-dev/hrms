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

    /* Clear fixed header (4.25rem) + air before breadcrumbs — not flush/merged */
    html.nvqf-filament-theme-blend .page .main-content.app-content,
    .page .main-content.app-content {
        margin-top: 4.25rem !important;
        padding-top: 1.5rem !important;
    }
</style>
