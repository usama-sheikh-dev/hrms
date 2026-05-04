# AMS Admin Dashboard Layout UI Rule Book

## Purpose

This document defines how the `ams` admin dashboard must follow the final dashboard UI already implemented in `registration_sys`.

The objective is to make the AMS dashboard use the same shared NVQF/NAVTTC dashboard system, not a separate custom admin layout. Dummy cards may be used temporarily for data, but the page structure, visual language, spacing, controls, and component behavior must match the `registration_sys` implementation.

## Source Of Truth

Developers must use these files from `registration_sys` as the primary reference:

- `registration_sys/app/Filament/Resources/Dashboard/Pages/Dashboard.php`
- `registration_sys/resources/views/filament/resources/dashboard/registration-dashboard.blade.php`
- `registration_sys/resources/views/layouts/components/nvqf-text-size-control.blade.php`
- `registration_sys/resources/assets/scss/pages/nvqf-dashboard.scss`
- `registration_sys/resources/assets/js/nvqf-dashboard.js`

These are the target files in `ams` that must follow the same system:

- `ams/app/Filament/Resources/Dashboard/Pages/Dashboard.php`
- `ams/resources/views/filament/resources/dashboard/registration-dashboard.blade.php`
- `ams/resources/assets/scss/pages/nvqf-dashboard.scss`
- `ams/resources/assets/js/nvqf-dashboard.js`

## Non-Negotiable Rule

When implementing or updating the AMS admin dashboard:

- Use the `registration_sys` dashboard layout as the design authority.
- Do not create a new dashboard shell, card style, filter bar, or section system from scratch.
- Do not keep placeholder cards if they break the source dashboard spacing or structure.
- Do not remove the shared NVQF dashboard root, palette variables, or text-size behavior.
- Keep AMS data and business logic, but present it inside the same dashboard UI system.

## Required Root DOM Contract

The final AMS admin dashboard must keep the same root structure as the `registration_sys` dashboard.

Required outer structure:

1. `.main-content.app-content.mt-3`
2. `#nvqf-dashboard-root`
3. root classes must include:
   - `.container-fluid`
   - `.nvqf-dashboard`
   - `.nvqf-ref-ui`

Expected root element pattern:

`div.main-content.app-content.mt-3 > div#nvqf-dashboard-root`

Expected root class pattern:

`<div class="container-fluid nvqf-dashboard nvqf-ref-ui ... " id="nvqf-dashboard-root">`

The root must continue supporting:

- text scale classes such as `nvqf-text-scale-100`
- palette CSS variables such as:
  - `--nvqf-palette-primary`
  - `--nvqf-palette-primary-rgb`
  - `--nvqf-palette-1` to `--nvqf-palette-8`

## Shared Dashboard System Rules

The AMS dashboard must use the same dashboard framework already established in `registration_sys`.

That includes:

- the same dashboard container strategy
- the same page rhythm and section spacing
- the same card border radius, shadows, and inner padding
- the same section heading style
- the same top utility controls
- the same palette-driven card styling
- the same responsive behavior

Developers should treat the dashboard as a shared product shell with AMS data inserted into it.

## Required Layout Areas

The AMS admin dashboard should follow the same page composition used in `registration_sys`.

Required layout areas:

1. Page content wrapper
2. Optional page-header / breadcrumb area if the shared dashboard view uses it
3. Welcome banner block
4. Filter/topbar block
5. Key metrics section
6. KPI/stat cards section
7. Chart/table sections using the same `dashboard-section` pattern
8. Shared footer spacing and section stacking behavior

Do not flatten everything into one long list of boxes. Use the source section system:

- `.dashboard-section`
- `.dashboard-section-header`
- `.dashboard-section-title`
- `.dashboard-section-subtitle`
- `.dashboard-section-content`

## Banner Rules

The AMS dashboard must use the same welcome banner style as the `registration_sys` dashboard.

Rules:

- keep the `.main-dashboard-banner` block
- keep the same visual weight, spacing, and logo placement
- keep the same banner card shape and treatment
- update the text only where AMS naming requires it

Allowed content adaptation:

- dashboard title may reference Accreditation Management System
- subtitle may be updated for AMS context

Not allowed:

- changing the banner into a different hero design
- removing the NAVTTC logo treatment
- replacing the banner with plain heading text

## Topbar, Filter, And Utility Controls

The AMS dashboard must reuse the `registration_sys` control language.

Required behavior:

- preserve the dashboard filter bar structure
- preserve the hidden/JS-driven topbar approach where used
- preserve the text-size control behavior
- preserve palette support even if user palette switching is hidden

Important classes and IDs to keep aligned with the source:

- `#nvqf-dashboard-filters-box`
- `#nvqf-filter-bar`
- `.nvqf-ref-topbar`
- `.nvqf-text-size-control`
- `#nvqf-text-size-trigger`
- `#nvqf-text-size-dropdown`

If AMS does not yet use every filter option from `registration_sys`, developers should still follow the same filter bar design and interaction pattern rather than inventing a custom one.

## Card Rules

The current AMS dashboard includes dummy cards. Those are acceptable only as temporary content placeholders.

However, the cards must follow the `registration_sys` dashboard card system:

- same card shell
- same spacing
- same icon placement
- same title/value hierarchy
- same muted helper text style
- same palette-card usage where applicable
- same trend/change indicator style

Use the source card patterns such as:

- `.nvqf-palette-card`
- `.main-content-card`
- `box`
- `box-body`

Do not create random one-off card designs that visually diverge from the source dashboard.

## Key Metrics Section Rules

The source dashboard uses a dedicated overview section for key metrics. AMS must follow the same section treatment.

Rules:

- keep the section title treatment
- keep the icon + heading pattern
- keep the optional filter summary text behavior
- keep cards grouped inside the same section rhythm
- for admin dashboards, use the same metrics-row structure before deeper charts/tables

The wording can change to AMS-specific metrics, but the UI contract must remain the same.

## Charts, Tables, And Data Blocks

All deeper content areas on the AMS dashboard must follow the same registration dashboard structure.

Rules:

- charts must live inside the same `box` and `dashboard-section` system
- tables must use the same dashboard table styling approach
- scrolling table wrappers must match the source behavior
- chart blocks must align to the source spacing and heading hierarchy
- if a section is not yet implemented, use a placeholder inside the shared section shell, not outside it

Do not add raw standalone widgets that ignore the shared dashboard card and section system.

## Typography And Spacing Rules

Match the `registration_sys` dashboard in:

- heading scale
- metric value scale
- muted support text color
- section spacing
- top/bottom card spacing
- internal box padding
- breadcrumb/header spacing

The AMS dashboard already uses the same ecosystem of utility classes. Developers should preserve the same visual ratios instead of approximating with new arbitrary spacing.

## Palette And Theme Rules

The AMS dashboard must keep the same palette-driven dashboard styling used in `registration_sys`.

Rules:

- root CSS variables must still be applied on `#nvqf-dashboard-root`
- palette-based card colors must continue using the same pattern
- text-size scaling must still work using the same localStorage key and root class system
- the dashboard must remain visually compatible with the shared SCSS and JS assets

Do not hard-code disconnected dashboard colors if the source dashboard is using palette variables.

## Filament Page Rules

The dashboard is still a Filament page and must stay aligned with the backend page class structure.

Rules:

- keep the dashboard on the same Filament page/view pattern
- keep `layouts.filament-master` if that is the shared page shell
- keep the `dashboard-switcher` and related routing/view structure intact unless the change is explicitly requested
- update UI layout in the dashboard Blade layer without breaking page access logic, role logic, or metric loading

## AMS Current Gap To Fix

At the time of writing, the AMS dashboard contains placeholder or dummy metric content. It already uses parts of the NVQF dashboard system, but it must be normalized to the final `registration_sys` reference implementation.

The AMS dashboard should be reviewed against the source for:

- missing `nvqf-ref-ui` root class
- differences in `mt-3` page wrapper usage
- differences in topbar/filter styling
- differences in banner treatment
- differences in dashboard section headers
- differences in card composition and spacing
- differences in border radius overrides and responsive layout details

## Migration Guidance For AMS Developer

Use this order when implementing:

1. Start from `registration_sys/resources/views/filament/resources/dashboard/registration-dashboard.blade.php`.
2. Align the AMS root wrapper and top-level classes with the source.
3. Keep the same asset loading for dashboard SCSS and JS.
4. Port the same section system and banner system.
5. Replace AMS dummy cards with source-matching dashboard cards.
6. Inject AMS data labels and values only after the UI shell matches the source.
7. Keep existing AMS role and data logic from `ams/app/Filament/Resources/Dashboard/Pages/Dashboard.php`.
8. Verify desktop and responsive layouts before considering the dashboard complete.

## Acceptance Checklist

The AMS admin dashboard layout is only complete when all items below are true:

- [ ] Root wrapper is `div.main-content.app-content.mt-3`
- [ ] Dashboard root is `#nvqf-dashboard-root`
- [ ] Root includes `.container-fluid.nvqf-dashboard.nvqf-ref-ui`
- [ ] Palette CSS variables are applied on the dashboard root
- [ ] Text scale system works with the same root-class pattern
- [ ] Welcome banner matches `registration_sys` layout style
- [ ] Filter/topbar area matches the source dashboard behavior
- [ ] Key metrics section uses the same section header and content system
- [ ] Dummy cards are replaced or restyled to match the source card system
- [ ] Charts/tables live inside the same shared section shell
- [ ] Desktop spacing and responsive behavior match the source implementation
- [ ] AMS-specific data appears inside the shared registration dashboard UI system

## Rule For Future Dashboard Work

For future dashboard development in `ams`, treat the `registration_sys` dashboard as the UI baseline.

That means:

- new dashboard widgets must inherit the same dashboard section system
- new cards must reuse the shared visual language
- new filters and controls must extend the existing topbar pattern
- dashboard pages should evolve as one shared NAVTTC/NVQF design system, not as separate product-specific layouts
