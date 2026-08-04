<?php $__env->startPush('styles'); ?>
<link href="<?php echo e(asset('build/assets/icon-fonts/icons.css')); ?>" rel="stylesheet" data-navigate-track="reload">
<link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Nunito:wght@500;600&display=swap" rel="stylesheet">
<style>
    /* Layout + brand panel: palette nvqf-login.html v3 — login/password borders match .input-email / .input-pass; checkbox matches .remember. */
    :root {
        --nvqf-login-blue: #4B62BE;
        --nvqf-login-blue2: #2F4798;
        --nvqf-login-bluebg: rgba(75, 98, 190, 0.08);
        --nvqf-login-text: #0F1729;
        --nvqf-login-text2: #526080;
        --nvqf-login-text3: #9AAABF;
        --nvqf-login-surface: #FFFFFF;
        --nvqf-login-border: #E2E8F5;
        --nvqf-login-amber: #F59E0B;
        /* Form header — match sample / screenshot (Sign In + subline) */
        --nvqf-login-form-title: #001a33;
        --nvqf-login-form-subtitle: #4a6fa5;
        /* Match global _forms.scss: Tailwind inputborder + primary focus ring */
        --nvqf-field-border-idle: rgb(222, 231, 241);
        --nvqf-field-border-focus: rgb(92, 103, 247);
        --nvqf-field-ring: rgba(92, 103, 247, 0.2);
        --nvqf-field-radius: 8px;
    }

    html, body {
        height: 100%;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
    }

    .fi-simple-main-ctn,
    .fi-simple-main,
    .fi-simple-layout {
        height: 100vh !important;
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    html.fi .fi-simple-page:has(.nvqf-login-page),
    html.fi .fi-simple-page-content:has(.nvqf-login-page) {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: none !important;
    }

    html.fi main.fi-simple-main:has(.nvqf-login-page),
    html.fi main.fi-simple-main.fi-width-large:has(.nvqf-login-page),
    html.fi main.fi-simple-main.fi-width-full:has(.nvqf-login-page) {
        width: 100% !important;
        max-width: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .nvqf-login-page {
        box-sizing: border-box;
        min-height: 100vh;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        font-size: 15px;
        color: var(--nvqf-login-text);
        background: var(--nvqf-login-bluebg);
        background-image: radial-gradient(rgba(75, 98, 190, 0.12) 1px, transparent 1px);
        background-size: 20px 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px 16px;
    }

    .nvqf-login-page *,
    .nvqf-login-page *::before,
    .nvqf-login-page *::after {
        box-sizing: border-box;
    }

    .nvqf-login-shell {
        width: 100%;
        max-width: 920px;
        border-radius: 20px;
        overflow: hidden;
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        box-shadow: 0 4px 24px rgba(15, 23, 41, 0.08), 0 12px 48px rgba(15, 23, 41, 0.06);
        background: var(--nvqf-login-surface);
    }

    .nvqf-panel-brand {
        background: var(--nvqf-login-blue2);
        color: #fff;
        padding: 32px 28px 28px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 520px;
        overflow-y: auto;
    }

    .nvqf-panel-brand-inner {
        width: 100%;
        max-width: 36rem;
        margin: 0 auto;
        text-align: center;
    }

    .nvqf-brand-logo {
        width: fit-content;
        max-width: 100%;
        border-radius: 14px;
        background: #fff;
        border: 1px solid var(--nvqf-login-border);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        padding: 10px 14px;
    }

    .nvqf-brand-logo img {
        display: block;
        width: 115px;
        max-width: 100%;
        height: auto;
        object-fit: contain;
    }

    .nvqf-brand-welcome-title {
        font-size: 1.125rem;
        font-weight: 600;
        line-height: 1.35;
        margin: 0 0 6px;
        color: #fff;
    }

    .nvqf-brand-welcome-urdu {
        font-family: 'Nunito', 'Plus Jakarta Sans', sans-serif;
        font-size: 0.95rem;
        font-weight: 600;
        line-height: 1.45;
        margin: 0 0 14px;
        color: #fff;
    }

    .nvqf-brand-mission {
        font-size: 0.875rem;
        line-height: 1.6;
        color: rgba(255, 255, 255, 0.82);
        margin: 0 0 18px;
        text-align: center;
    }

    .nvqf-brand-info {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 12px;
        text-align: center;
    }

    .nvqf-brand-info:last-of-type {
        margin-bottom: 18px;
    }

    .nvqf-brand-info p {
        margin: 0;
        font-size: 0.875rem;
        color: #fff;
        line-height: 1.5;
    }

    .nvqf-brand-info .nvqf-brand-info-sub {
        font-size: 0.75rem;
        color: rgba(255, 255, 255, 0.7);
        margin-top: 6px;
    }

    .nvqf-brand-info strong {
        color: var(--nvqf-login-amber);
        font-weight: 700;
    }

    .nvqf-brand-info-icon {
        display: inline-block;
        vertical-align: middle;
        margin-right: 6px;
        color: #9EB7F0;
    }

    .nvqf-brand-info-icon svg {
        width: 18px;
        height: 18px;
        display: block;
    }

    .nvqf-brand-qr-block {
        margin-top: 6px;
    }

    .nvqf-brand-qr-title {
        font-size: 1rem;
        font-weight: 600;
        margin: 0 0 12px;
        color: #fff;
    }

    .nvqf-brand-qr-box {
        display: inline-block;
        background: #fff;
        padding: 12px;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        margin-bottom: 10px;
    }

    .nvqf-brand-qr-placeholder {
        width: 100px;
        height: 100px;
        background: #E5E7EB;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.65rem;
        color: #6B7280;
        text-align: center;
        line-height: 1.3;
        padding: 6px;
    }

    .nvqf-brand-qr-note {
        font-size: 0.75rem;
        color: rgba(255, 255, 255, 0.7);
        margin: 0;
    }

    .nvqf-brand-qr-note a {
        color: var(--nvqf-login-amber);
        font-weight: 600;
        text-decoration: underline;
        margin-left: 4px;
    }

    .nvqf-brand-qr-note a:hover {
        opacity: 0.9;
    }

    .nvqf-brand-footer {
        font-size: 0.7rem;
        color: rgba(255, 255, 255, 0.5);
        margin-top: 22px;
    }

    .nvqf-panel-form {
        background: var(--nvqf-login-surface);
        padding: 44px 40px 36px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        color-scheme: light;
    }

    /* Same as palette nvqf-login.html .form-header / .form-header h1 / .form-header p */
    .nvqf-form-header {
        text-align: center;
        margin-bottom: 32px;
    }

    .nvqf-login-page .nvqf-form-header h1 {
        font-family: inherit;
        font-size: 1.65rem;
        font-weight: 800 !important;
        letter-spacing: -0.02em;
        line-height: 1.2;
        margin: 0 0 8px;
        color: var(--nvqf-login-form-title);
    }

    .nvqf-login-page .nvqf-form-header p {
        font-family: inherit;
        font-weight: 400;
        margin: 0;
        font-size: 0.9rem;
        color: var(--nvqf-login-form-subtitle);
    }

    .fi-simple-page-content:has(.nvqf-login-page) > header.fi-simple-header {
        display: none !important;
    }

    .nvqf-login-page .nvqf-panel-form .fi-fo-field-label {
        color: var(--nvqf-login-text2) !important;
    }

    .nvqf-form-footer {
        text-align: center;
        margin-top: 28px;
    }

    .nvqf-form-footer a {
        color: var(--nvqf-login-text2);
        font-size: 0.88rem;
        text-decoration: none;
        font-weight: 500;
    }

    .nvqf-form-footer a:hover {
        color: var(--nvqf-login-blue);
        text-decoration: underline;
    }

    .nvqf-form-footer p {
        margin: 0;
        font-size: 0.88rem;
        color: var(--nvqf-login-text2);
    }

    /* Filament form: consistent vertical rhythm (do not rely on Tailwind utilities on auth layout). */
    .nvqf-login-page form .fi-sc-form,
    .nvqf-login-page form .fi-fo,
    .nvqf-login-page form .fi-fo-schema {
        display: flex !important;
        flex-direction: column !important;
        gap: 20px !important;
        width: 100% !important;
    }

    .nvqf-login-page form .fi-sc {
        gap: 20px !important;
    }

    .nvqf-login-page form .fi-sc-component,
    .nvqf-login-page form .fi-sc-component-fi-fo-field {
        margin-bottom: 0 !important;
    }

    .nvqf-login-page .fi-fo-field-wrp {
        width: 100% !important;
        max-width: 100% !important;
        margin-bottom: 0 !important;
    }

    .nvqf-login-page .fi-fo-field-wrp .fi-fo-field-label-col {
        margin-bottom: 8px !important;
    }

    .nvqf-login-page .nvqf-login-submit-wrap {
        display: block !important;
        width: 100% !important;
        margin-top: 28px !important;
        padding-top: 0 !important;
    }

    .nvqf-login-page .fi-input-wrp {
        position: relative !important;
        width: 100% !important;
        border: none !important;
        box-shadow: none !important;
        background: transparent !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-offset-shadow: 0 0 #0000 !important;
        outline: none !important;
    }

    .nvqf-login-page .fi-input-wrp:focus-within {
        border: none !important;
        box-shadow: none !important;
        outline: none !important;
    }

    .nvqf-login-page .fi-input-wrp-content-ctn {
        width: 100% !important;
        position: relative !important;
    }

    .nvqf-login-page .fi-input {
        width: 100% !important;
    }

    /* Filament v4: data.* wire ids; v3: form.* — generic panel wrapper beats html.dark Filament utilities */
    .nvqf-login-page #form\.login.fi-input,
    .nvqf-login-page #data\.login.fi-input,
    .nvqf-login-page .nvqf-panel-form .fi-input-wrp input.fi-input:not([type="checkbox"]) {
        height: 46px !important;
        min-height: 46px !important;
        padding: 0 14px !important;
        border: 1px solid var(--nvqf-field-border-idle) !important;
        border-radius: var(--nvqf-field-radius) !important;
        background-color: #fff !important;
        color: var(--nvqf-login-text) !important;
        box-shadow: none !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
    }

    .nvqf-login-page #form\.login.fi-input:focus,
    .nvqf-login-page #data\.login.fi-input:focus,
    .nvqf-login-page .nvqf-panel-form .fi-input-wrp input.fi-input:not([type="checkbox"]):focus {
        outline: none !important;
        border-color: var(--nvqf-field-border-focus) !important;
        box-shadow: 0 0 0 2px var(--nvqf-field-ring) !important;
        background-color: #fff !important;
        color: var(--nvqf-login-text) !important;
    }

    .nvqf-login-page #form\.password.fi-input,
    .nvqf-login-page #data\.password.fi-input,
    .nvqf-login-page .nvqf-panel-form .fi-input-wrp:has(input.fi-revealable) input.fi-input,
    .nvqf-login-page .nvqf-panel-form .fi-input-wrp:has(input[type="password"]) input.fi-input {
        padding: 0 2.75rem 0 14px !important;
    }

    .nvqf-login-page #form\.password.fi-input:focus,
    .nvqf-login-page #data\.password.fi-input:focus,
    .nvqf-login-page .nvqf-panel-form .fi-input-wrp:has(input.fi-revealable) input.fi-input:focus {
        outline: none !important;
        background-color: #fff !important;
        color: var(--nvqf-login-text) !important;
        border-color: var(--nvqf-field-border-focus) !important;
        box-shadow: 0 0 0 2px var(--nvqf-field-ring) !important;
    }

    .nvqf-login-page .fi-fo-field-wrp:has(#form\.login) .fi-fo-field-label,
    .nvqf-login-page .fi-fo-field-wrp:has(#form\.login) .fi-fo-field-label *,
    .nvqf-login-page .fi-fo-field-wrp:has(#data\.login) .fi-fo-field-label,
    .nvqf-login-page .fi-fo-field-wrp:has(#data\.login) .fi-fo-field-label * {
        color: var(--nvqf-login-blue) !important;
    }

    .nvqf-login-page .fi-fo-field-wrp:has(#form\.password) .fi-fo-field-label,
    .nvqf-login-page .fi-fo-field-wrp:has(#form\.password) .fi-fo-field-label *,
    .nvqf-login-page .fi-fo-field-wrp:has(#data\.password) .fi-fo-field-label,
    .nvqf-login-page .fi-fo-field-wrp:has(#data\.password) .fi-fo-field-label * {
        color: var(--nvqf-login-text3) !important;
    }

    /* Palette .remember — visible 16×16 checkbox + row layout */
    .nvqf-login-page .fi-fo-field-wrp:has(#form\.remember),
    .nvqf-login-page .fi-fo-field-wrp:has(#data\.remember) {
        margin-bottom: 24px !important;
        grid-column: 1 / -1 !important;
    }

    .nvqf-login-page .fi-fo-field-wrp:has(#form\.remember) .fi-fo-field-label-col,
    .nvqf-login-page .fi-fo-field-wrp:has(#data\.remember) .fi-fo-field-label-col {
        width: 100% !important;
        max-width: 100% !important;
    }

    .nvqf-login-page label.fi-fo-field-label:has(#form\.remember),
    .nvqf-login-page label.fi-fo-field-label:has(#data\.remember),
    .nvqf-login-page label.fi-fo-field-label:has(input[id*="remember"]) {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 10px !important;
        font-size: 0.88rem !important;
        font-weight: 500 !important;
        color: var(--nvqf-login-text2) !important;
        cursor: pointer !important;
        margin: 0 !important;
        line-height: 1.25 !important;
    }

    .nvqf-login-page #form\.remember.fi-checkbox-input,
    .nvqf-login-page #data\.remember.fi-checkbox-input,
    .nvqf-login-page input#form\.remember[type="checkbox"],
    .nvqf-login-page input#data\.remember[type="checkbox"],
    .nvqf-login-page .nvqf-panel-form input[type="checkbox"].fi-checkbox-input {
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
        accent-color: var(--nvqf-login-blue2) !important;
        border: 1px solid var(--nvqf-field-border-idle) !important;
        border-radius: 4px !important;
        cursor: pointer !important;
        clip: auto !important;
        clip-path: none !important;
        overflow: visible !important;
        transform: none !important;
        background-color: #fff !important;
        color: var(--nvqf-login-text) !important;
        box-shadow: none !important;
        vertical-align: middle !important;
    }

    .nvqf-login-page input#form\.remember.fi-sr-only,
    .nvqf-login-page input#data\.remember.fi-sr-only,
    .nvqf-login-page input#form\.remember.sr-only,
    .nvqf-login-page input#data\.remember.sr-only {
        position: static !important;
        width: 16px !important;
        height: 16px !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
        clip: auto !important;
        clip-path: none !important;
        white-space: normal !important;
        border: 1px solid var(--nvqf-field-border-idle) !important;
    }

    .nvqf-login-page .fi-fo-field-wrp:has(#form\.remember) .fi-fo-field-content-col,
    .nvqf-login-page .fi-fo-field-wrp:has(#data\.remember) .fi-fo-field-content-col {
        display: none !important;
    }

    .nvqf-login-page .fi-fo-field-wrp:has(#form\.remember) .fi-fo-field-label-col,
    .nvqf-login-page .fi-fo-field-wrp:has(#data\.remember) .fi-fo-field-label-col {
        margin-bottom: 0 !important;
    }

    .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-suffix,
    .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-input-wrp-suffix,
    .nvqf-login-page .fi-input-wrp:has(.fi-revealable) .fi-input-wrp-suffix {
        position: absolute !important;
        right: 0.75rem !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        z-index: 10 !important;
        background: transparent !important;
        padding: 0 !important;
        margin: 0 !important;
        cursor: pointer !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: auto !important;
        width: auto !important;
        pointer-events: auto !important;
    }

    .nvqf-login-page [wire\:key*="password"] .fi-input-wrp-suffix,
    .nvqf-login-page .fi-fo-field-wrp:has(input[type="password"]) .fi-input-wrp-suffix {
        position: absolute !important;
        right: 0.75rem !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        z-index: 10 !important;
        background: transparent !important;
        padding: 0 !important;
        margin: 0 !important;
        cursor: pointer !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: auto !important;
        width: auto !important;
        pointer-events: auto !important;
    }

    .nvqf-login-page input[type="password"],
    .nvqf-login-page input.fi-revealable,
    .nvqf-login-page .fi-input.fi-revealable {
        padding-right: 2.75rem !important;
    }

    .nvqf-login-page .fi-input-wrp-suffix button,
    .nvqf-login-page .fi-input-wrp-suffix [type="button"],
    .nvqf-login-page .fi-input-wrp-suffix svg,
    .nvqf-login-page .fi-input-wrp-suffix .fi-icon-btn,
    .nvqf-login-page .fi-input-wrp-suffix > * {
        background: transparent !important;
        border: none !important;
        padding: 0.25rem !important;
        margin: 0 !important;
        color: rgb(110, 130, 159) !important;
        cursor: pointer !important;
    }

    .dark .nvqf-login-page .fi-input-wrp-suffix button,
    .dark .nvqf-login-page .fi-input-wrp-suffix [type="button"],
    .dark .nvqf-login-page .fi-input-wrp-suffix .fi-icon-btn,
    .dark .nvqf-login-page .fi-input-wrp-suffix > * {
        color: rgba(255, 255, 255, 0.7) !important;
    }

    .nvqf-login-page .fi-input-wrp-suffix svg {
        display: none !important;
    }

    .nvqf-login-page .fi-input-wrp-suffix .ri-eye-off-line,
    .nvqf-login-page .fi-input-wrp-suffix .ri-eye-line {
        display: inline-block !important;
        font-size: 1.25rem !important;
    }

    .nvqf-login-page .fi-input-wrp:has(input[type="password"]),
    .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) {
        display: block !important;
    }

    .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-content-ctn,
    .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-input-wrp-content-ctn {
        border: none !important;
        border-right: none !important;
        box-shadow: none !important;
        width: 100% !important;
    }

    .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-inline,
    .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-inline {
        border: none !important;
        border-inline-start: none !important;
    }

    .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-suffix,
    .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-input-wrp-suffix {
        border: none !important;
        border-inline-start: none !important;
        border-left: none !important;
        box-shadow: none !important;
        outline: none !important;
    }

    .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-input-wrp-actions,
    .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-input-wrp-actions {
        border: none !important;
        border-inline-start: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
    }

    .nvqf-login-page .fi-input-wrp:has(input[type="password"]) .fi-icon-btn,
    .nvqf-login-page .fi-input-wrp:has(input.fi-revealable) .fi-icon-btn {
        border: none !important;
        box-shadow: none !important;
        outline: none !important;
        --tw-ring-shadow: 0 0 #0000 !important;
        --tw-ring-offset-shadow: 0 0 #0000 !important;
    }

    .nvqf-login-page form .fi-fo {
        width: 100% !important;
    }

    .nvqf-login-page form .fi-ac,
    .nvqf-login-page form [data-slot="form-actions"],
    .nvqf-login-page .fi-fo-footer {
        width: 100% !important;
        max-width: 100% !important;
        min-height: 0 !important;
    }

    /* Palette primary button (submit) — not an input field */
    .nvqf-login-page .nvqf-btn-login {
        width: 100%;
        height: 48px;
        border: none;
        border-radius: 10px;
        background: var(--nvqf-login-blue2);
        color: #fff;
        font-family: inherit;
        font-size: 0.95rem;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(47, 71, 152, 0.35);
        transition: opacity 0.15s, transform 0.1s;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 0.5rem !important;
    }

    .nvqf-login-page .nvqf-btn-login:hover:not(:disabled) {
        opacity: 0.94;
    }

    .nvqf-login-page .nvqf-btn-login:active:not(:disabled) {
        transform: translateY(1px);
    }

    .nvqf-login-page .nvqf-btn-login:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .nvqf-login-alert {
        margin-bottom: 1rem;
    }

    /* Mobile: brand panel + form must both scroll into view (no clipping from 100vh + center flex). */
    @media (max-width: 768px) {
        html:has(.nvqf-login-page),
        body:has(.nvqf-login-page),
        body.fi-body:has(.nvqf-login-page) {
            height: auto !important;
            min-height: 100vh !important;
            min-height: 100dvh !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch;
        }

        .fi-simple-layout:has(.nvqf-login-page),
        .fi-simple-main-ctn:has(.nvqf-login-page),
        .fi-simple-main:has(.nvqf-login-page),
        main.fi-simple-main:has(.nvqf-login-page),
        main:has(.nvqf-login-page) {
            height: auto !important;
            min-height: 0 !important;
            max-height: none !important;
            overflow: visible !important;
        }

        .nvqf-login-page {
            align-items: flex-start !important;
            justify-content: flex-start !important;
            min-height: 100dvh;
            padding: 12px 12px 32px !important;
        }

        .nvqf-login-shell {
            grid-template-columns: 1fr;
            grid-template-rows: auto auto;
            width: 100% !important;
            max-width: min(100%, 440px) !important;
            margin-left: auto;
            margin-right: auto;
            border-radius: 16px;
        }

        .nvqf-panel-brand {
            display: flex !important;
            visibility: visible !important;
            opacity: 1 !important;
            position: relative !important;
            z-index: 1;
            min-height: auto !important;
            padding: 24px 18px 20px;
            order: 1;
        }

        .nvqf-panel-form {
            padding: 28px 20px 24px;
            order: 2;
        }
    }
</style>
<?php $__env->stopPush(); ?>

<div class="nvqf-login-page">
    <div class="nvqf-login-shell">
        <aside class="nvqf-panel-brand" aria-label="NAVTTC welcome">
            <div class="nvqf-panel-brand-inner">
                <div class="nvqf-brand-logo">
                    <img src="<?php echo e(asset('images/navttclogo.png')); ?>" alt="NAVTTC Logo" width="115" height="auto" loading="lazy" decoding="async">
                </div>

                <h2 class="nvqf-brand-welcome-title">Welcome to NAVTTC Online Human Resource Management System</h2>
                <p class="nvqf-brand-welcome-urdu">نیوٹک آن لائن ہیومن ریسورسز مینجمنٹ سسٹم میں خوش آمدید</p>
                <p class="nvqf-brand-mission">
                    Our mission is to provide direction, support, and an enabling environment to the public and
                    private sectors to implement training for skills development, enhancing social and economic progress.
                </p>

                <div class="nvqf-brand-info">
                    <p>
                        <span class="nvqf-brand-info-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                        </span>
                        Need help? Call us at <strong>0800-88866</strong>
                    </p>
                    <p class="nvqf-brand-info-sub">(Available: Mon - Fri, 8:30 AM - 4:30 PM)</p>
                </div>

                <div class="nvqf-brand-info">
                    <p>
                        <span class="nvqf-brand-info-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                                <polyline points="22,6 12,13 2,6" />
                            </svg>
                        </span>
                        Email us at <strong>hr@navttc.gov.pk</strong>
                    </p>
                </div>

                <?php
                    $hasQrInstructionRoute = \Illuminate\Support\Facades\Route::has('filament.admin.pages.QR-instruction');
                    $hasDownloadGuideRoute = \Illuminate\Support\Facades\Route::has('filament.admin.pages.download-registration-pdf');
                    $qrCodeRoute = $hasQrInstructionRoute ? route('filament.admin.pages.QR-instruction') : null;
                    $downloadGuideRoute = $hasDownloadGuideRoute ? route('filament.admin.pages.download-registration-pdf') : null;
                ?>
                <!--[if BLOCK]><![endif]--><?php if($hasQrInstructionRoute || $hasDownloadGuideRoute): ?>
                    <div class="nvqf-brand-qr-block">
                        <h3 class="nvqf-brand-qr-title">HRMS help &amp; resources</h3>
                        <div class="nvqf-brand-qr-box">
                            <!--[if BLOCK]><![endif]--><?php if($hasQrInstructionRoute && class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode')): ?>
                                <?php echo \SimpleSoftwareIO\QrCode\Facades\QrCode::size(100)->errorCorrection('H')->generate($qrCodeRoute); ?>

                            <?php else: ?>
                                <div class="nvqf-brand-qr-placeholder">QR Code<br>Placeholder</div>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                        <p class="nvqf-brand-qr-note">
                            <!--[if BLOCK]><![endif]--><?php if($downloadGuideRoute): ?>
                                Or click
                                <a href="<?php echo e($downloadGuideRoute); ?>" target="_blank" rel="noopener">here</a>
                                to open in a new tab.
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </p>
                    </div>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                <p class="nvqf-brand-footer">NAVTTC · Human Resource Management System</p>
            </div>
        </aside>

        <main class="nvqf-panel-form">
            <div class="nvqf-form-header">
                <h1>Sign In</h1>
                <p>Enter your credentials to continue</p>
            </div>

            <!--[if BLOCK]><![endif]--><?php if($this->alertMessage): ?>
                <div class="nvqf-login-alert">
                    <?php if (isset($component)) { $__componentOriginal5194778a3a7b899dcee5619d0610f5cf = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5194778a3a7b899dcee5619d0610f5cf = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.alert','data' => ['type' => $this->alertType,'message' => $this->alertMessage,'autoDismiss' => true,'dismissTimeout' => 5000]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('alert'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['type' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->alertType),'message' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->alertMessage),'autoDismiss' => true,'dismissTimeout' => 5000]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5194778a3a7b899dcee5619d0610f5cf)): ?>
<?php $attributes = $__attributesOriginal5194778a3a7b899dcee5619d0610f5cf; ?>
<?php unset($__attributesOriginal5194778a3a7b899dcee5619d0610f5cf); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5194778a3a7b899dcee5619d0610f5cf)): ?>
<?php $component = $__componentOriginal5194778a3a7b899dcee5619d0610f5cf; ?>
<?php unset($__componentOriginal5194778a3a7b899dcee5619d0610f5cf); ?>
<?php endif; ?>
                </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <form wire:submit="authenticate">
                <?php echo e($this->form); ?>

                <div class="nvqf-login-submit-wrap">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="nvqf-btn-login disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none"
                    >
                        <span wire:loading.remove wire:target="authenticate" class="inline-flex items-center">
                            Login
                        </span>
                        <span wire:loading wire:target="authenticate" class="inline-flex items-center">
                            <span class="loading me-2">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin"></i>
                            </span>
                            <span>Signing in...</span>
                        </span>
                    </button>
                </div>
            </form>

        </main>
    </div>
</div>

<?php $__env->startPush('scripts'); ?>
<script>
    (function() {
        function replacePasswordIcon() {
            const passwordRevealButtons = document.querySelectorAll('.nvqf-login-page .fi-input-wrp-suffix button, .nvqf-login-page .fi-input-wrp-suffix [type="button"]');

            passwordRevealButtons.forEach(button => {
                const svg = button.querySelector('svg');
                if (!svg) return;
                if (button.querySelector('.ri-eye-off-line, .ri-eye-line')) return;

                const inputWrapper = button.closest('.fi-input-wrp');
                if (!inputWrapper) return;

                const passwordInput = inputWrapper.querySelector('input[type="password"], input.fi-revealable');
                if (!passwordInput) return;

                svg.style.display = 'none';

                const icon = document.createElement('i');
                icon.className = 'ri-eye-off-line align-middle';
                icon.style.display = 'inline-block';

                button.appendChild(icon);

                function updateIcon() {
                    const isRevealed = passwordInput.type === 'text';
                    if (isRevealed) {
                        icon.classList.remove('ri-eye-off-line');
                        icon.classList.add('ri-eye-line');
                    } else {
                        icon.classList.remove('ri-eye-line');
                        icon.classList.add('ri-eye-off-line');
                    }
                }

                const observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.type === 'attributes' && mutation.attributeName === 'type') {
                            updateIcon();
                        }
                    });
                });

                observer.observe(passwordInput, {
                    attributes: true,
                    attributeFilter: ['type']
                });

                button.addEventListener('click', function() {
                    setTimeout(updateIcon, 50);
                });

                updateIcon();
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', replacePasswordIcon);
        } else {
            replacePasswordIcon();
        }

        if (typeof Livewire !== 'undefined') {
            Livewire.hook('morph.updated', () => {
                setTimeout(replacePasswordIcon, 100);
            });
        }

        document.addEventListener('livewire:initialized', () => setTimeout(replacePasswordIcon, 100));
        document.addEventListener('livewire:navigated', () => setTimeout(replacePasswordIcon, 100));

        if (typeof Alpine !== 'undefined') {
            document.addEventListener('alpine:init', () => {
                setTimeout(replacePasswordIcon, 100);
            });
        }

        let attempts = 0;
        const maxAttempts = 15;
        const interval = setInterval(() => {
            replacePasswordIcon();
            attempts++;
            if (attempts >= maxAttempts) {
                clearInterval(interval);
            }
        }, 300);
    })();
</script>
<?php $__env->stopPush(); ?>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/auth/login.blade.php ENDPATH**/ ?>