@push('styles')
<style>
    .hrms-reports-index-card {
        position: relative;
        display: flex;
        flex-direction: column;
        height: 100%;
        min-height: 11.5rem;
        border-radius: 0.875rem;
        box-shadow: 0 1px 2px rgb(15 23 42 / 0.04);
        transition: border-color 0.2s ease, box-shadow 0.25s ease, transform 0.2s ease;
        overflow: hidden;
    }

    .hrms-report-card-link {
        text-decoration: none;
        color: inherit;
        display: block;
        height: 100%;
    }

    .hrms-report-card-link:focus-visible .hrms-reports-index-card {
        outline: 2px solid rgb(var(--primary-rgb, 59 130 246) / 0.55);
        outline-offset: 2px;
    }

    .hrms-report-card-link:hover .hrms-reports-index-card {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px -8px rgb(15 23 42 / 0.12), 0 4px 8px -4px rgb(15 23 42 / 0.06);
    }

    .hrms-reports-index-card__body {
        display: flex;
        flex-direction: column;
        flex: 1;
        padding: 1.25rem 1.35rem 1.15rem;
    }

    .hrms-reports-index-card__icon {
        width: 2.75rem;
        height: 2.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.65rem;
        flex-shrink: 0;
        font-size: 1.35rem;
        line-height: 1;
    }

    .hrms-reports-index-card__cta {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin-top: auto;
        padding-top: 1.1rem;
        font-size: 0.8125rem;
        font-weight: 600;
        letter-spacing: 0.01em;
        transition: gap 0.2s ease;
    }

    .hrms-report-card-link:hover .hrms-reports-index-card__cta { gap: 0.5rem; }
    .hrms-reports-index-card__cta i { font-size: 1rem; transition: transform 0.2s ease; }
    .hrms-report-card-link:hover .hrms-reports-index-card__cta i { transform: translateX(3px); }

    .hrms-reports-index-card--sanctioned .hrms-reports-index-card__icon { background: rgb(37 99 235 / 0.1); color: rgb(29 78 216); }
    .hrms-reports-index-card--sanctioned .hrms-reports-index-card__cta { color: rgb(29 78 216); }
    .hrms-reports-index-card--attendance .hrms-reports-index-card__icon { background: rgb(14 165 233 / 0.1); color: rgb(2 132 199); }
    .hrms-reports-index-card--attendance .hrms-reports-index-card__cta { color: rgb(2 132 199); }
    .hrms-reports-index-card--late .hrms-reports-index-card__icon { background: rgb(245 158 11 / 0.12); color: rgb(180 83 9); }
    .hrms-reports-index-card--late .hrms-reports-index-card__cta { color: rgb(180 83 9); }
    .hrms-reports-index-card--absent .hrms-reports-index-card__icon { background: rgb(239 68 68 / 0.1); color: rgb(220 38 38); }
    .hrms-reports-index-card--absent .hrms-reports-index-card__cta { color: rgb(220 38 38); }
    .hrms-reports-index-card--checkout .hrms-reports-index-card__icon { background: rgb(168 85 247 / 0.12); color: rgb(126 34 206); }
    .hrms-reports-index-card--checkout .hrms-reports-index-card__cta { color: rgb(126 34 206); }
    .hrms-reports-index-card--analytics .hrms-reports-index-card__icon { background: rgb(16 185 129 / 0.12); color: rgb(5 150 105); }
    .hrms-reports-index-card--analytics .hrms-reports-index-card__cta { color: rgb(5 150 105); }
    .hrms-reports-index-card--leave .hrms-reports-index-card__icon { background: rgb(244 63 94 / 0.1); color: rgb(190 18 60); }
    .hrms-reports-index-card--leave .hrms-reports-index-card__cta { color: rgb(190 18 60); }

    .hrms-report-page .box-header { position: relative; overflow: visible; }
    .hrms-report-page [id^="dropdownMenu-"] { z-index: 9999 !important; }
    .hrms-report-page .data-table-wrapper {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        width: 100%;
    }
    .hrms-report-page .data-table-component { min-width: 100%; width: 100%; }
    .hrms-report-page .data-table-component thead th {
        padding: 0.5rem 0.75rem !important;
        font-size: 0.875rem !important;
    }

    /*
     | Report data tables — wrap cell text.
     | Theme .ti-custom-table td uses whitespace-nowrap (_tables.scss).
     | Scoped to .hrms-report-page so other pages that include this file are unchanged.
     */
    .hrms-report-page .table-bordered > table.ti-custom-table > thead > tr > th,
    .hrms-report-page .table-bordered > table.ti-custom-table > tbody > tr > td {
        white-space: normal !important;
        overflow-wrap: anywhere;
        word-break: break-word;
        vertical-align: middle;
    }

    /* Badges and compact numeric cells stay on one line */
    .hrms-report-page .table-bordered > table.ti-custom-table .badge,
    .hrms-report-page .table-bordered > table.ti-custom-table td.tabular-nums {
        white-space: nowrap !important;
    }

    /* Optional width cap so long text wraps instead of stretching the table */
    .hrms-report-page .table-bordered > table.ti-custom-table td.hrms-report-cell-wrap {
        max-width: 14rem;
        min-width: 8rem;
    }

    .hrms-report-page .table-bordered > table.ti-custom-table td.hrms-report-cell-wrap--wide {
        max-width: 20rem;
        min-width: 10rem;
    }

    /* Distributed seats matrix — wrap long Post / office header labels */
    .hrms-report-page .table-bordered > table.hrms-ss-alloc-matrix > thead > tr > th {
        max-width: 9rem;
    }

    .hrms-report-page .table-bordered > table.hrms-ss-alloc-matrix > thead > tr:first-child > th:first-child,
    .hrms-report-page .table-bordered > table.hrms-ss-alloc-matrix > thead > tr:first-child > th:nth-child(2) {
        max-width: 14rem;
    }

    /* Filter toolbar on report pages */
    .hrms-report-page .hrms-list-box-header--stacked-toolbar .hrms-list-filter-toolbar,
    .hrms-report-page .hrms-list-box-header--toolbar .hrms-list-filter-toolbar {
        gap: 0.625rem 0.875rem;
        flex-wrap: wrap;
        justify-content: flex-end;
        width: 100%;
        margin-left: 0;
    }
    .hrms-report-page .hrms-list-box-header--stacked-toolbar .hrms-list-filter-toolbar__fields {
        flex-wrap: wrap;
        justify-content: flex-end;
    }
    .hrms-report-page .hrms-list-box-header--stacked-toolbar .hrms-list-filter-toolbar__actions {
        justify-content: flex-end;
    }

    /* Employee report: search + export actions responsive toolbar */
    .hrms-report-page .hrms-employee-report-toolbar .hrms-list-box-header__toolbar {
        width: 100%;
        justify-content: stretch;
    }
    .hrms-report-page .hrms-employee-report-toolbar__controls {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        width: 100%;
        min-width: 0;
        align-items: stretch;
    }
    .hrms-report-page .hrms-employee-report-toolbar__meta {
        width: 100%;
    }
    .hrms-report-page .hrms-employee-report-toolbar__tools {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        width: 100%;
        min-width: 0;
    }
    .hrms-report-page .hrms-employee-report-toolbar__search {
        width: 100%;
        min-width: 0;
    }
    .hrms-report-page .hrms-employee-report-toolbar__search .hrms-list-filter-search {
        width: 100% !important;
        max-width: none !important;
    }
    /* PDF / Excel / Print — always one horizontal row */
    .hrms-report-page .hrms-employee-report-toolbar__exports,
    .hrms-ui-ref .hrms-employee-report-toolbar__exports {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        justify-content: flex-end !important;
        gap: 0.5rem !important;
        width: auto !important;
        flex-shrink: 0 !important;
    }
    .hrms-report-page .hrms-employee-report-toolbar__exports .ti-btn,
    .hrms-ui-ref .hrms-employee-report-toolbar__exports .ti-btn {
        width: auto !important;
        flex: 0 0 auto !important;
        white-space: nowrap !important;
    }

    @media (min-width: 992px) {
        .hrms-report-page .hrms-employee-report-toolbar__controls {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .hrms-report-page .hrms-employee-report-toolbar__meta {
            width: auto;
            flex-shrink: 0;
        }
        .hrms-report-page .hrms-employee-report-toolbar__tools {
            flex-direction: row;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: flex-end;
            width: auto;
            margin-left: auto;
            gap: 0.5rem;
        }
        .hrms-report-page .hrms-employee-report-toolbar__search {
            width: 16rem;
            max-width: 18rem;
            flex: 0 1 18rem;
        }
    }

    /* Visit Pipeline–style filter row: fixed-width fields in a horizontal wrap */
    .hrms-report-filters__row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 0.5rem;
        width: 100%;
    }
    .hrms-report-filters--centered .hrms-report-filters__row--center {
        justify-content: center;
    }
    .hrms-report-filters__row--second {
        margin-top: 1rem;
    }
    .hrms-report-filters__field {
        flex: 0 0 12rem;
        width: 12rem;
        max-width: 12rem;
        min-width: 0;
    }
    .hrms-report-filters__field > div {
        width: 100%;
    }
    .hrms-report-filters__field--date > div {
        width: 100%;
        max-width: none;
    }
    .hrms-report-filters__field .reusable-dropdown-trigger,
    .hrms-report-filters__field .form-control {
        min-height: 2.625rem;
        border-radius: 0.375rem;
        width: 100%;
    }
    .hrms-report-filters__actions {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 0.5rem;
        margin-left: 0;
        flex: 1 1 auto;
        min-width: 17.5rem;
    }
    .hrms-report-filters__search {
        flex: 0 0 20rem;
        width: 20rem;
        max-width: 20rem;
        min-width: 12rem;
    }
    .hrms-report-filters__search .form-control {
        width: 100%;
    }
    @media (min-width: 1024px) {
        .hrms-report-filters__actions {
            margin-left: auto;
        }
    }
    .hrms-report-page .box.hrms-report-panel > .box-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid rgb(226 232 240 / 0.9);
        overflow: visible;
    }
    @media (min-width: 768px) {
        .hrms-report-page .box.hrms-report-panel > .box-header {
            padding: 1.25rem 1.5rem;
        }
    }

    /* Daily attendance date filter — match status dropdown height/width */
    .hrms-list-filter-single-date > div {
        width: 100%;
    }
    .hrms-list-filter-single-date .ti-form-label {
        display: none;
    }
    .hrms-list-filter-single-date .hrms-flatpickr-date-input,
    .hrms-list-filter-single-date .form-control {
        height: 38px;
        min-height: 38px;
        max-height: 38px;
        box-sizing: border-box;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
        line-height: 36px;
        cursor: pointer;
    }
</style>
@endpush
