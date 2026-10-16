{{-- Application-details accordion styles (aligned with registration_sys admin-application-details). --}}
<style>
    .ad-page {
        --ad-primary: rgb(var(--primary-rgb));
        --ad-primary-mid: rgb(var(--primary-tint1-rgb));
        --ad-primary-soft: rgb(var(--primary-rgb) / 0.12);
        --ad-text: rgb(var(--default-text-color));
        --ad-muted: rgb(var(--text-muted));
        --ad-border: rgb(var(--default-border));
        --ad-input-border: rgb(var(--input-border));
        --ad-card: rgb(var(--custom-white));
        --ad-success: rgb(var(--success));
        --ad-success-soft: rgb(var(--success) / 0.12);
        --ad-warning: rgb(var(--warning));
        --ad-warning-soft: rgb(var(--warning) / 0.12);
    }

    .ad-page .ad-steps-head {
        /* Keep tight under ir-header — 34px left a large empty band above "Employee Profile". */
        margin: 12px 0 12px 0;
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .ad-page .ad-steps-head h2 {
        font-size: 20px;
        font-weight: 600;
        margin: 0;
        color: var(--ad-text);
    }
    .ad-page .ad-steps-head p {
        font-size: 13px;
        color: var(--ad-muted);
        margin: 4px 0 0 0;
    }
    .ad-page .ad-legend {
        display: flex;
        gap: 16px;
        font-size: 12px;
        color: var(--ad-muted);
    }
    .ad-page .ad-legend span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .ad-page .ad-accordion {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .ad-page .ad-step {
        background: var(--ad-card);
        border: 1px solid var(--ad-border);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 2px rgb(33 43 55 / 0.04);
        transition: box-shadow .2s ease;
    }
    .ad-page .ad-step:hover {
        box-shadow: 0 4px 12px rgb(33 43 55 / 0.1);
    }
    .ad-page .ad-step-head {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px 22px;
        cursor: pointer;
        user-select: none;
        width: 100%;
        text-align: left;
        background: transparent;
        border: 0;
    }
    .ad-page .ad-step-num {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: rgb(230 233 242);
        color: var(--ad-primary);
        font-weight: 600;
        font-size: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .ad-page .ad-step-title-wrap { flex: 1; min-width: 0; }
    .ad-page .ad-step-title {
        font-size: 15px;
        font-weight: 600;
        color: var(--ad-text);
    }
    .ad-page .ad-step-sub {
        font-size: 12px;
        color: var(--ad-muted);
        margin-top: 3px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .ad-page .ad-mini-bar {
        width: 120px;
        height: 5px;
        border-radius: 99px;
        background: var(--ad-border);
        overflow: hidden;
        flex-shrink: 0;
        display: inline-block;
        vertical-align: middle;
    }
    .ad-page .ad-mini-bar-fill {
        display: block;
        height: 100%;
        width: 0%;
        background: var(--ad-primary);
        border-radius: 99px;
        transition: width .35s ease;
    }
    .ad-page .ad-progress-pill {
        font-size: 11px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 99px;
        white-space: nowrap;
    }
    .ad-page .ad-progress-pill.zero {
        background: var(--ad-warning-soft);
        color: var(--ad-warning);
    }
    .ad-page .ad-progress-pill.partial {
        background: var(--ad-primary-soft);
        color: var(--ad-primary);
    }
    .ad-page .ad-progress-pill.full {
        background: var(--ad-success-soft);
        color: var(--ad-success);
    }
    .ad-page .ad-chevron {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        color: var(--ad-muted);
        transition: transform .2s ease;
    }
    /* Only this step’s header chevron — never nested child accordion chevrons. */
    .ad-page .ad-step.is-open > .ad-step-head .ad-chevron { transform: rotate(180deg); }
    .ad-page .ad-step-panel {
        border-top: 1px solid var(--ad-border);
    }
    .ad-page .ad-step-body-inner {
        padding: 6px 22px 26px 22px;
    }

    .ad-page .ad-group-block { margin-top: 20px; }
    .ad-page .ad-group-block:first-child { margin-top: 18px; }
    .ad-page .ad-group-tab {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: var(--ad-primary);
        font-weight: 700;
        background: var(--ad-primary-soft);
        border: 1px solid var(--ad-primary);
        padding: 4px 11px 4px 9px;
        border-radius: 99px;
        margin-bottom: 12px;
    }
    .ad-page .ad-group-tab .n {
        background: var(--ad-primary);
        color: #fff;
        border-radius: 99px;
        padding: 1px 7px;
        font-size: 10px;
    }

    .ad-page .ad-field-rows {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 14px;
    }
    .ad-page .ad-frow {
        display: flex;
        gap: 11px;
        align-items: flex-start;
        border: 1px solid var(--ad-input-border);
        border-radius: 9px;
        padding: 11px 13px;
        background: var(--ad-card);
        transition: border-color .15s ease, background .15s ease;
        min-width: 0;
    }
    .ad-page .ad-frow.missing {
        background: rgb(var(--default-background));
        border-style: dashed;
    }
    .ad-page .ad-frow:hover { border-color: var(--ad-primary); }
    .ad-page .ad-frow .status-icon {
        width: 17px;
        height: 17px;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .ad-page .ad-frow .status-icon.on { color: var(--ad-success); }
    .ad-page .ad-frow .status-icon.off { color: var(--ad-muted); }
    .ad-page .ad-frow .fcontent { flex: 1; min-width: 0; }

    .ad-page .ad-empty-state {
        padding: 34px 10px;
        text-align: center;
    }
    .ad-page .ad-empty-icon {
        font-size: 2.5rem;
        color: var(--ad-muted);
        margin-bottom: 14px;
        display: block;
    }
    .ad-page .ad-empty-text {
        font-size: 13.5px;
        color: var(--ad-muted);
        margin-bottom: 0;
    }

    .ad-page .ad-frow .app-detail-file-view,
    .ad-page .ad-frow a.ti-btn,
    .ad-page .ad-frow button.ti-btn {
        display: inline-flex !important;
        align-items: center;
        gap: 6px;
        font-size: 12px !important;
        font-weight: 600;
        color: var(--ad-primary) !important;
        background: var(--ad-primary-soft) !important;
        border: 1px solid var(--ad-primary) !important;
        padding: 4px 10px 4px 8px !important;
        border-radius: 6px !important;
        line-height: 1.2 !important;
    }
    .ad-page .ad-frow .app-detail-file-view:hover,
    .ad-page .ad-frow a.ti-btn:hover,
    .ad-page .ad-frow button.ti-btn:hover {
        background: var(--ad-primary) !important;
        color: #fff !important;
    }

    @media (max-width: 760px) {
        .ad-page .ad-field-rows { grid-template-columns: 1fr; }
        .ad-page .ad-mini-bar { width: 70px; }
        .ad-page .ad-step-head { padding: 14px 16px; }
        .ad-page .ad-step-body-inner { padding: 6px 16px 20px; }
    }

    /*
     | Nested accordions inside an open panel (e.g. Training rows on Edit).
     | Keep them as compact create-style cards — do not inherit outer profile step chrome.
     */
    .ad-page .ad-step-panel .ad-accordion,
    .ad-page .ad-step-body-inner .ad-accordion {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    .ad-page .ad-step-panel .ad-step,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step {
        border: 1px solid #e2e8f0;
        border-radius: 0.65rem;
        background: #ffffff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .ad-page .ad-step-panel .ad-step:hover,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px -6px rgba(15, 23, 42, 0.12);
    }
    .ad-page .ad-step-panel .ad-step.is-open,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step.is-open {
        border-color: rgba(47, 71, 152, 0.35);
        box-shadow: 0 6px 16px -8px rgba(47, 71, 152, 0.18);
    }
    .ad-page .ad-step-panel .ad-step-head,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step > .ad-step-head {
        padding: 0.75rem 1rem;
        gap: 0.75rem;
    }
    .ad-page .ad-step-panel .ad-step-num,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step .ad-step-num {
        width: 2rem;
        height: 2rem;
        border-radius: 999px;
        background: var(--ad-primary-soft);
        color: var(--ad-primary);
        font-size: 0.8125rem;
    }
    .ad-page .ad-step-panel .ad-step-title,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step .ad-step-title {
        font-size: 0.875rem;
        font-weight: 600;
    }
    .ad-page .ad-step-panel .ad-step-sub,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step .ad-step-sub {
        font-size: 0.75rem;
        margin-top: 0.15rem;
    }
    .ad-page .ad-step-panel .ad-step-panel,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step > .ad-step-panel {
        border-top: 1px solid #f1f5f9;
    }
    .ad-page .ad-step-panel .ad-step-body-inner,
    .ad-page .ad-step-body-inner .ad-accordion > .ad-step .ad-step-body-inner {
        padding: 0.75rem 1rem 1rem;
    }
</style>
