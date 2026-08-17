<style>
    a.nvqf-systems-nav-link.ti-btn.ti-btn-sm.ti-btn-outline-primary.btn-wave.waves-effect.waves-light.\!my-0.whitespace-nowrap.transition-colors.bg-white.dark\:bg-bodybg,
    button.nvqf-header-dropdown-toggle.ti-btn.ti-btn-sm.ti-btn-outline-primary,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger {
        height: 30px !important;
        min-height: 30px !important;
        margin-top: 0px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        border: 1px solid #4B62BE !important;
        box-shadow: none !important;
        background-color: #ffffff !important;
        color: #4B62BE !important;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger i {
        color: #4B62BE !important;
    }

    button.nvqf-header-dropdown-toggle.ti-btn.ti-btn-sm.ti-btn-outline-primary:hover,
    button.nvqf-header-dropdown-toggle.ti-btn.ti-btn-sm.ti-btn-outline-primary:focus-visible,
    button.nvqf-header-dropdown-toggle.ti-btn.ti-btn-sm.ti-btn-outline-primary[aria-expanded="true"],
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:hover {
        border-color: #2F4798 !important;
        background-color: #4B62BE !important;
        color: #ffffff !important;
    }

    button.nvqf-header-dropdown-toggle.ti-btn.ti-btn-sm.ti-btn-outline-primary:hover i,
    button.nvqf-header-dropdown-toggle.ti-btn.ti-btn-sm.ti-btn-outline-primary:focus-visible i,
    button.nvqf-header-dropdown-toggle.ti-btn.ti-btn-sm.ti-btn-outline-primary[aria-expanded="true"] i,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:hover i {
        color: #ffffff !important;
    }

    /* Filter stays white + blue except real hover — beat .ti-btn-outline-primary:active / .active */
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger[aria-expanded="true"],
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger.active,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:focus,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:focus-visible,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:active {
        background-color: #ffffff !important;
        color: #4B62BE !important;
        box-shadow: none !important;
        outline: none !important;
    }
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger[aria-expanded="true"] i,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger.active i,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:focus i,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:focus-visible i,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:active i {
        color: #4B62BE !important;
    }
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:hover,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:hover:focus,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:hover[aria-expanded="true"] {
        background-color: #4B62BE !important;
        color: #ffffff !important;
    }
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:hover i,
    #hrms-dashboard-filter-trigger.hrms-dashboard-filter-trigger:hover[aria-expanded="true"] i {
        color: #ffffff !important;
    }

    .nvqf-system-switcher-toggle.ti-dropdown-toggle::after {
        display: none !important;
        content: none !important;
    }

    .header-content-right .nvqf-header-actions {
        gap: 0.375rem !important;
    }

    .nvqf-header-dropdown-menu {
        min-width: 14rem;
        margin: 0;
        padding-top: 0.25rem;
        padding-bottom: 0.25rem;
        list-style: none;
        background-color: #fff;
        border: 1px solid rgba(75, 98, 190, 0.4) !important;
        border-radius: 0.375rem;
        box-shadow: 0 4px 16px rgba(15, 23, 41, 0.1);
    }

    .dark .nvqf-header-dropdown-menu {
        background-color: rgb(var(--body-bg));
    }

    .nvqf-system-switcher-dropdown,
    .nvqf-header-dropdown-wrap {
        position: relative;
    }

    .nvqf-system-switcher-dropdown .nvqf-header-dropdown-menu,
    .nvqf-text-size-control .nvqf-header-dropdown-menu {
        position: absolute !important;
        inset-inline-end: 0;
        top: calc(100% + 4px) !important;
        margin-top: 0 !important;
        z-index: 1200;
        opacity: 1 !important;
    }

    .nvqf-header-dropdown-menu .nvqf-header-dropdown-section {
        padding: 0.5rem 0.75rem;
        border-bottom: 1px solid rgba(148, 163, 184, 0.35);
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #64748b;
    }

    .dark .nvqf-header-dropdown-menu .nvqf-header-dropdown-section {
        border-bottom-color: rgba(148, 163, 184, 0.2);
        color: rgba(148, 163, 184, 0.9);
    }

    .nvqf-header-dropdown-menu .nvqf-header-dropdown-option {
        display: flex;
        width: 100%;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 0.75rem;
        font-size: 0.8125rem;
        line-height: 1.35;
        color: inherit;
        text-align: start;
        text-decoration: none;
        border: 0;
        background: transparent;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
        white-space: normal;
    }

    .nvqf-header-dropdown-menu .nvqf-header-dropdown-option:hover,
    .nvqf-header-dropdown-menu .nvqf-header-dropdown-option:focus-visible {
        background-color: rgba(75, 98, 190, 0.08);
        color: inherit;
    }

    .dark .nvqf-header-dropdown-menu .nvqf-header-dropdown-option:hover,
    .dark .nvqf-header-dropdown-menu .nvqf-header-dropdown-option:focus-visible {
        background-color: rgba(255, 255, 255, 0.06);
    }

    .nvqf-header-dropdown-menu .nvqf-header-dropdown-option__icon {
        flex-shrink: 0;
        font-size: 1rem;
        line-height: 1;
        color: #4B62BE;
    }

    .nvqf-header-dropdown-menu .nvqf-header-dropdown-option__label {
        min-width: 0;
        flex: 1 1 auto;
    }

    .nvqf-header-dropdown-menu .nvqf-header-dropdown-option__suffix {
        flex-shrink: 0;
        font-size: 1rem;
        line-height: 1;
    }

    .nvqf-header-dropdown-menu .nvqf-text-size-opt {
        justify-content: space-between;
    }

    .nvqf-header-dropdown-menu > li {
        border-bottom: none !important;
    }

    /* Defeat theme/button resets that make Text size options look unlike registration_sys */
    .nvqf-header-dropdown-menu button.nvqf-header-dropdown-option {
        appearance: none !important;
        -webkit-appearance: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        min-height: 0 !important;
        height: auto !important;
        margin: 0 !important;
    }

    .app-header .nvqf-header-actions,
    .app-header .nvqf-header-dropdown-wrap,
    .app-header .nvqf-text-size-control,
    .app-header .nvqf-system-switcher-dropdown {
        overflow: visible !important;
    }
</style>
