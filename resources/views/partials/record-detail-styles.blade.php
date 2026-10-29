{{-- Shared detail-page styles (aligned with Registration / Affiliation institute view). --}}
<style>
    /* Family Tree Add/Remove — hover must win without waiting on a Vite rebuild of filament-hrms.css */
    .hrms-employee-create-form-wrap .hrms-family-members-field .hrms-family-action-btn {
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease !important;
        cursor: pointer !important;
    }
    .hrms-employee-create-form-wrap .hrms-family-members-field .hrms-family-action-btn.ti-btn-soft-danger:hover:not(:disabled),
    .hrms-employee-create-form-wrap .hrms-family-members-field .hrms-family-action-btn.ti-btn-soft-danger:focus-visible:not(:disabled) {
        background-color: rgb(var(--danger)) !important;
        color: #fff !important;
        border-color: rgb(var(--danger)) !important;
    }
    .hrms-employee-create-form-wrap .hrms-family-members-field .hrms-family-action-btn.ti-btn-outline-primary:hover:not(:disabled),
    .hrms-employee-create-form-wrap .hrms-family-members-field .hrms-family-action-btn.ti-btn-outline-primary:focus-visible:not(:disabled) {
        background-color: rgb(var(--primary)) !important;
        color: #fff !important;
        border-color: rgb(var(--primary)) !important;
    }
    .hrms-employee-create-form-wrap .hrms-family-members-field .hrms-family-action-btn:disabled {
        opacity: 0.65 !important;
        cursor: wait !important;
    }

    @keyframes hrms-family-btn-spin {
        to { transform: rotate(360deg); }
    }
    .hrms-family-members-field .hrms-family-btn-spinner {
        display: inline-block;
        animation: hrms-family-btn-spin 0.7s linear infinite;
    }

    .ir-record-page {
        --ir-primary: rgb(var(--primary-rgb));
        --ir-primary-soft: rgb(var(--primary-rgb) / 0.12);
        --ir-primary-mid: rgb(var(--primary-tint1-rgb));
        --ir-text: rgb(var(--default-text-color));
        --ir-muted: rgb(var(--text-muted));
        --ir-border: rgb(var(--default-border));
        --ir-input-border: rgb(var(--input-border));
        --ir-card: rgb(var(--custom-white));
        --ir-success: rgb(var(--success));
        --ir-success-soft: rgb(var(--success) / 0.12);
        --ir-warning: rgb(var(--warning));
        --ir-warning-soft: rgb(var(--warning) / 0.12);
        --ir-danger: rgb(var(--danger));
    }

    .ir-record-page .ir-header {
        background: linear-gradient(135deg, var(--ir-primary) 0%, var(--ir-primary-mid) 100%);
        border-radius: 14px;
        padding: 30px 34px;
        color: #fff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px -12px rgb(var(--primary-rgb) / 0.45);
    }
    .ir-record-page .ir-header::before {
        content: "";
        position: absolute;
        inset: 0;
        background: repeating-linear-gradient(
            115deg,
            rgb(255 255 255 / 0.05) 0px,
            rgb(255 255 255 / 0.05) 1px,
            transparent 1px,
            transparent 34px
        );
        pointer-events: none;
    }
    .ir-record-page .ir-header > * { position: relative; z-index: 1; }

    /* Left: name/avatar — Right: status chips (attachment 2). */
    .ir-record-page .ir-header-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1.25rem 1.5rem;
        width: 100%;
    }
    .ir-record-page .ir-header-identity {
        display: flex;
        align-items: center;
        gap: 1.25rem;
        min-width: 0;
        flex: 1 1 auto;
    }
    .ir-record-page .ir-header-identity__text {
        min-width: 0;
    }
    .ir-record-page .ir-header-badges {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 0.5rem;
        flex: 0 1 auto;
        max-width: min(58%, 36rem);
        margin-left: auto;
        width: auto !important;
    }
    .ir-record-page .ir-header-badges__row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        justify-content: flex-end;
    }
    @media (max-width: 767px) {
        .ir-record-page .ir-header-top {
            flex-direction: column;
        }
        .ir-record-page .ir-header-badges {
            max-width: 100%;
            width: 100% !important;
            align-items: flex-start;
            margin-left: 0;
        }
        .ir-record-page .ir-header-badges__row {
            justify-content: flex-start;
        }
    }

    .ir-record-page .ir-seal {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: #fff;
        color: var(--ir-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 18px;
        letter-spacing: 0.02em;
        border: 2px solid rgb(255 255 255 / 0.35);
        flex-shrink: 0;
        overflow: hidden;
    }
    .ir-record-page .ir-seal img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .ir-record-page .ir-badge {
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        padding: 6px 12px;
        border-radius: 99px;
        border: 1px solid rgb(255 255 255 / 0.25);
        color: #fff;
        background: rgb(255 255 255 / 0.08);
        max-width: 100%;
        line-height: 1.25;
    }
    .ir-record-page .ir-badge.is-accent {
        background: #fff;
        color: var(--ir-primary);
        border-color: transparent;
    }
    .ir-record-page .ir-badge.is-danger {
        background: rgb(239 68 68 / 0.95);
        color: #fff;
        border-color: transparent;
    }
    /* Long OPS / Charge labels — wrap instead of overflowing the header. */
    .ir-record-page .ir-badge.ir-badge--chip {
        letter-spacing: 0.03em;
        white-space: normal;
        text-align: left;
    }

    .ir-record-page .ir-meta-row {
        display: flex;
        gap: 36px;
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid rgb(255 255 255 / 0.15);
        flex-wrap: wrap;
    }
    .ir-record-page .ir-meta .label {
        color: rgb(255 255 255 / 0.65);
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-size: 10.5px;
        margin-bottom: 4px;
    }
    .ir-record-page .ir-meta .value {
        color: #fff;
        font-size: 14px;
        font-weight: 500;
    }
    .ir-record-page .ir-meta .value.is-active { color: #bbf7d0; }

    .ir-record-page .ir-sections {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        margin-top: 1.5rem;
    }

    .ir-record-page .ir-card {
        background: var(--ir-card);
        border: 1px solid var(--ir-border);
        border-radius: 12px;
        padding: 26px 30px;
        box-shadow: 0 1px 2px rgb(33 43 55 / 0.03);
    }
    .ir-record-page .ir-card-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
        width: 100%;
    }
    .ir-record-page .ir-card-head .icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: rgb(241 243 250);
        color: #334b9e;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .ir-record-page .ir-card-head h2 {
        font-size: 15px;
        font-weight: 600;
        margin: 0;
        color: var(--ir-text);
        white-space: nowrap;
    }
    .ir-record-page .ir-card-head .ir-card-subtitle {
        font-size: 13px;
        font-weight: 500;
        color: var(--ir-muted);
        line-height: 1.3;
        min-width: 0;
    }
    .ir-record-page .ir-card-head .rule {
        flex: 1;
        height: 1px;
        background: var(--ir-border);
        margin-left: 6px;
        min-width: 1rem;
    }

    .ir-record-page .ir-field-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    .ir-record-page .ir-field-grid .ir-field-span-2 {
        grid-column: 1 / -1;
    }
    .ir-record-page .ir-field .value.copyable {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .ir-record-page .ir-copy-btn {
        border: 1px solid var(--ir-input-border);
        background: rgb(var(--default-background));
        color: var(--ir-muted);
        border-radius: 5px;
        padding: 3px 7px;
        font-size: 10.5px;
        cursor: pointer;
        line-height: 1.2;
    }
    .ir-record-page .ir-copy-btn:hover {
        background: var(--ir-primary-soft);
        color: var(--ir-primary);
        border-color: var(--ir-primary);
    }

    .ir-record-page .ir-status-pill {
        font-size: 11px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 99px;
        letter-spacing: 0.02em;
    }
    .ir-record-page .ir-status-pill.is-warning {
        background: var(--ir-warning-soft);
        color: var(--ir-warning);
    }
    .ir-record-page .ir-status-pill.is-success {
        background: var(--ir-success-soft);
        color: var(--ir-success);
    }
    .ir-record-page .ir-status-pill.is-danger {
        background: rgb(var(--danger) / 0.12);
        color: var(--ir-danger);
    }
    .ir-record-page .ir-status-pill.is-muted {
        background: rgb(var(--text-muted) / 0.12);
        color: var(--ir-muted);
    }
    .ir-record-page .ir-status-pill.is-info {
        background: rgb(var(--info) / 0.12);
        color: rgb(var(--info));
    }

    @media (max-width: 860px) {
        .ir-record-page .ir-field-grid {
            grid-template-columns: 1fr;
        }
        .ir-record-page .ir-header {
            padding: 22px 20px;
        }
        .ir-record-page .ir-card {
            padding: 20px;
        }
    }

    /*
     | Compact breadcrumb band on View/Edit employee (beats theme mb-7 + container pad).
     | Inline so it applies without a Vite rebuild.
     */
    .hrms-record-view-page .main-content.app-content,
    .hrms-employee-view-page .main-content.app-content,
    .hrms-employee-form.hrms-record-view-page .main-content.app-content {
        margin-top: 0 !important;
        padding-top: 0 !important;
    }
    .hrms-record-view-page .main-content .container-fluid.ir-record-page,
    .hrms-employee-view-page .main-content .container-fluid.ir-record-page,
    .hrms-employee-form.hrms-record-view-page .main-content .container-fluid.ir-record-page,
    .hrms-record-view-page .hrms-employee-record-top,
    .hrms-employee-view-page .hrms-employee-record-top,
    .hrms-employee-form.hrms-record-view-page .hrms-employee-record-top,
    .fi-resource-edit-record-page .hrms-employee-record-top,
    .fi-resource-view-record-page .hrms-employee-record-top {
        /* Same top inset on View + Edit under fixed app header */
        padding-top: 1.5rem !important;
        margin-top: 0 !important;
    }
    .hrms-record-view-page .page-header-breadcrumb,
    .hrms-employee-view-page .page-header-breadcrumb,
    .hrms-employee-form.hrms-record-view-page .page-header-breadcrumb,
    .fi-resource-edit-record-page .page-header-breadcrumb,
    .fi-resource-view-record-page .page-header-breadcrumb {
        margin-top: 0 !important;
        margin-bottom: 0.75rem !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        min-height: 0 !important;
    }
    .hrms-record-view-page .page-header-breadcrumb .btn-list .ti-btn,
    .hrms-employee-view-page .page-header-breadcrumb .btn-list .ti-btn,
    .hrms-employee-form.hrms-record-view-page .page-header-breadcrumb .btn-list .ti-btn {
        margin-top: 0 !important;
        margin-bottom: 0 !important;
    }

    /* Inline failsafe: kill .page flex whitespace strut above Livewire root (no Vite rebuild needed). */
    html.nvqf-filament-theme-blend .page {
        line-height: 0 !important;
    }
    html.nvqf-filament-theme-blend .page > * {
        line-height: normal !important;
    }
</style>
