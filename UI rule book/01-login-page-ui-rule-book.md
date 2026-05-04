# AMS Login Page UI Rule Book

## Purpose

This document is the implementation guide for making the `ams` login page match the final UI design already implemented in `registration_sys`.

The goal is not "similar enough". The goal is to reproduce the same visual structure, spacing, styling language, responsive behavior, and Filament integration pattern from `registration_sys`, while only changing product-specific content where needed for AMS.

## Source Of Truth

Developers must use these files from `registration_sys` as the primary reference:

- `registration_sys/app/Filament/Auth/Pages/Login.php`
- `registration_sys/resources/views/filament/auth/login.blade.php`

These are the target files in `ams` that must follow the same pattern:

- `ams/app/Filament/Auth/Pages/Login.php`
- `ams/resources/views/filament/auth/login.blade.php`

## Non-Negotiable Rule

When implementing or updating the AMS login page:

- Copy the layout system, DOM structure, CSS naming convention, spacing logic, and responsive behavior from `registration_sys`.
- Do not invent a new auth layout.
- Do not use the old split-screen cover layout currently present in `ams`.
- Do not change the page back to generic Filament auth styling.
- Keep authentication logic and AMS-specific business rules intact unless a backend change is explicitly requested.

## Required DOM Contract

The login page in `ams` must use the same root structure and CSS class strategy as `registration_sys`.

Required structure:

1. Root wrapper: `.nvqf-login-page`
2. Main container: `.nvqf-login-shell`
3. Left brand panel: `.nvqf-panel-brand`
4. Brand content wrapper: `.nvqf-panel-brand-inner`
5. Right form panel: `.nvqf-panel-form`
6. Form header: `.nvqf-form-header`
7. Submit button: `.nvqf-btn-login`

This DOM path is mandatory for the final login page:

`div.nvqf-login-page`

The page should remain a Filament auth page, but visually it must render as the custom NVQF/NAVTTC branded login shell.

## Visual Rules

The AMS login page must mirror the `registration_sys` login design exactly in these areas:

- Full-screen auth experience with custom wrapper, not a boxed default Filament card.
- Soft dotted background with light blue tint.
- Centered white shell with rounded corners and shadow.
- Two-column desktop layout:
  - Brand panel on the left
  - Sign-in form on the right
- Mobile layout under the same breakpoint behavior as `registration_sys`:
  - Panels stack vertically
  - Brand panel remains visible
  - Outer container must allow vertical scrolling

Core layout values to preserve from the source implementation:

- `max-width: 920px` for `.nvqf-login-shell`
- `border-radius: 20px`
- Brand panel background `#2F4798`
- Outer page background based on `rgba(75, 98, 190, 0.08)` plus radial dot pattern
- Desktop grid ratio `minmax(0, 1.55fr) minmax(0, 1fr)`
- Mobile stacked layout at `max-width: 768px`

## Content Rules

The UI design must match `registration_sys`, but the product naming must match AMS where required.

Allowed content changes:

- Change portal/product wording from Registration to Accreditation where the screen is AMS-specific.
- Keep NAVTTC branding, bilingual presentation, and tone consistent with the source design.

Recommended AMS content:

- English title: `Welcome to NAVTTC Online Accreditation Management System`
- Urdu subtitle: AMS-specific Urdu wording approved by the product owner
- Mission paragraph: keep the same structure and formatting as the source unless the business owner provides revised copy

Do not remove these content blocks unless explicitly approved:

- Logo block
- English welcome heading
- Urdu welcome line
- Mission statement
- Help/contact card
- Email contact card
- Footer brand line

If AMS does not yet support the QR/instructions area used in `registration_sys`, preserve the visual section and replace the dynamic feature with a safe placeholder only after confirming there is no AMS route for it.

## Filament And Livewire Rules

The page must continue using Filament auth conventions, but follow the custom view approach used in `registration_sys`.

Rules:

- `ams/app/Filament/Auth/Pages/Login.php` must keep `protected string $view = 'filament.auth.login';`
- Keep `protected static string $layout = 'filament-panels::components.layout.base';`
- Continue using the Filament form schema for login, password, and remember fields
- Continue using `wire:submit="authenticate"`
- Keep session-expired and account-status alerts working
- Keep password reveal behavior working
- Keep Livewire re-render compatibility for any custom password icon script

Important implementation detail:

- The submit button should be rendered in the Blade view as part of the custom layout, following the `registration_sys` pattern.
- Avoid duplicate Filament footer actions if a custom submit button is present.

## Form Styling Rules

Match the source styling pattern for:

- input height
- border radius
- border color
- focus ring
- label appearance
- remember-me checkbox layout
- password reveal icon alignment
- submit button size and weight

Do not rely on approximate Tailwind-only restyling if the source uses targeted CSS selectors for Filament fields. The `registration_sys` login page already solves several Filament-specific layout issues; reuse that approach.

## Header And Wrapper Rules

Hide the default Filament simple-page header when the custom login page is rendered, exactly like the source implementation.

The following wrapper behavior must also be preserved:

- `html` and `body` sizing reset
- `.fi-simple-main-ctn`, `.fi-simple-main`, and `.fi-simple-layout` must be expanded to full viewport height
- mobile overflow behavior must allow the stacked layout to scroll naturally

## Migration Guidance For AMS Developer

Use this order when implementing:

1. Replace the old `ams/resources/views/filament/auth/login.blade.php` visual layout with the `registration_sys` structure.
2. Port the `.nvqf-*` CSS and keep selectors scoped to `.nvqf-login-page`.
3. Update only the product-specific copy for AMS.
4. Align `ams/app/Filament/Auth/Pages/Login.php` with the source page behavior where needed, especially around:
   - custom view usage
   - removal of duplicate form actions if necessary
   - field labels/placeholders
   - alert handling
   - password reveal support
5. Verify the page at desktop and mobile widths before considering the task complete.

## Current AMS Gap To Fix

At the time of writing, `ams/resources/views/filament/auth/login.blade.php` is still using an older `authentication-cover` split-screen design. That implementation does not follow the final shared UI language and should be treated as temporary/replaceable.

AMS must move to the same login shell pattern used in `registration_sys`:

- `.nvqf-login-page`
- `.nvqf-login-shell`
- `.nvqf-panel-brand`
- `.nvqf-panel-form`

## Acceptance Checklist

The AMS login page is only complete when all items below are true:

- [ ] Root wrapper is `div.nvqf-login-page`
- [ ] Desktop layout visually matches `registration_sys`
- [ ] Mobile layout stacks correctly and scrolls correctly
- [ ] Brand panel remains visible on mobile
- [ ] Form panel matches source spacing and typography
- [ ] Filament header is hidden for the custom login screen
- [ ] Login, password, and remember-me fields match source styling
- [ ] Password reveal icon placement works after Livewire updates
- [ ] Submit button matches source size, radius, weight, and loading behavior
- [ ] AMS-specific wording is updated without changing the source UI system
- [ ] Existing AMS authentication flow still works

## Rule For Future Work

For all future auth pages in `ams`, the `registration_sys` final UI should be treated as the design authority.

That means:

- login pages should be implemented first using the shared NVQF/NAVTTC auth shell
- register, forgot-password, OTP, and related auth screens should follow the same component language
- new UI work in `ams` should extend this pattern instead of introducing a parallel auth design
