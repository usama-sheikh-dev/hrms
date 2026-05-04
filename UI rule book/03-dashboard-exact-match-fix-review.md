# AMS Dashboard Exact Match Fix Review

## Purpose

This document is a correction review for the current AMS dashboard implementation.

The current AMS dashboard is **not yet an exact match** to the `registration_sys` layout system. Some dashboard content was moved in the right direction, but the complete shared shell was not replicated. The result is that the page still feels different even when individual sections look similar.

This document defines the fixes required so AMS matches the `registration_sys` dashboard **exactly** in layout, color treatment, spacing, header behavior, sidebar behavior, and dashboard composition.

## Source Of Truth

These files in `registration_sys` are the exact reference:

- `registration_sys/resources/views/layouts/filament-master.blade.php`
- `registration_sys/resources/views/layouts/components/header.blade.php`
- `registration_sys/resources/views/layouts/components/sidebar.blade.php`
- `registration_sys/resources/views/filament/resources/dashboard/registration-dashboard.blade.php`
- `registration_sys/resources/views/layouts/components/nvqf-text-size-control.blade.php`
- `registration_sys/resources/assets/scss/pages/nvqf-dashboard.scss`
- `registration_sys/resources/assets/js/nvqf-dashboard.js`

These AMS files must be corrected against them:

- `ams/resources/views/layouts/filament-master.blade.php`
- `ams/resources/views/layouts/components/header.blade.php`
- `ams/resources/views/layouts/components/sidebar.blade.php`
- `ams/resources/views/filament/resources/dashboard/registration-dashboard.blade.php`

## Review Result

The current AMS dashboard implementation is **partially aligned** but **not exact**.

Main problem:

- the developer copied portions of the dashboard UI
- but did **not** fully copy the `registration_sys` layout shell
- and did **not** preserve the same control placement and section order

Because of that, the final page still looks like a custom AMS variation instead of the shared registration-system dashboard.

## Must-Fix Issues

## 1. Header Is Not Matching `registration_sys`

Current AMS issue:

- the AMS header still behaves like a generic application header with profile content on the right
- the `registration_sys` dashboard header has a special dashboard-only overview block in the center/left area
- the `registration_sys` header also places dashboard controls in the header itself

Required exact behavior from `registration_sys`:

- keep logo and product title at left
- keep the dashboard-only overview block in the header on dashboard route
- keep the text-size control in the header right area
- keep the certificate indicator in the header right area on dashboard route

Required fix:

- AMS `header.blade.php` must copy the dashboard-route-specific header structure from `registration_sys`
- the right side of the header must stop behaving as a custom AMS profile-focused area on the dashboard page
- dashboard-specific controls must be placed exactly where `registration_sys` places them

## 2. Text Size Control Is In The Wrong Place

Current AMS issue:

- `Text size` is appearing inside the main dashboard content
- in `registration_sys`, text-size control belongs in the header, not in the main content flow

This is one of the most visible reasons the dashboard does not feel identical.

Required fix:

- remove the text-size control include from the dashboard content area
- render it from the header exactly as `registration_sys` does
- ensure `filament-master.blade.php` loads the dashboard-only text-size JS on the dashboard route just like the source implementation

Exact rule:

- no dashboard utility control that belongs to the header may appear inside `div.main-content.app-content`

## 3. Dashboard Header Overview Block Is Missing

Current AMS issue:

- the `registration_sys` dashboard header contains a dashboard-only overview text block:
  - welcome sentence
  - live status
  - updated timestamp/month
- AMS does not reproduce this exact header treatment

Required fix:

- port the same dashboard-only header overview block from `registration_sys/header.blade.php`
- keep the same spacing, typography, dot indicator, and metadata row
- only change wording where AMS product naming requires it

Without this block, the dashboard top area cannot visually match the source.

## 4. Sidebar Branding Is Still Not An Exact Match

Current AMS issue:

- sidebar uses the shared NVQF shell, but it is still simplified compared with `registration_sys`
- branding block is missing the second descriptive line used in the source
- the dashboard item is missing the `Live` badge shown in the source
- sidebar structure is not fully copied at the branding/detail level

Required exact behavior from `registration_sys`:

- logo badge
- product/system title
- subtitle block under the title
- same spacing and branding density
- dashboard nav item with the extra `Live` badge

Required fix:

- copy the `registration_sys` sidebar branding block exactly
- copy the dashboard menu row treatment exactly
- keep AMS menu entries where product routes differ, but do not simplify the shell, spacing, or nav item treatment

## 5. Dashboard Top Content Order Is Wrong

Current AMS issue:

- inside the content area, AMS currently shows:
  - `Text size`
  - `Your Certificate Status`
  - `News & Announcements`
- this does not match the source dashboard composition

In `registration_sys`, the top content flow is different:

- hidden palette container
- pending recommendations alert
- convenor/assessor KPI section when applicable
- filter bar
- loading overlay
- key metrics section

Required fix:

- restore the exact section order from `registration_sys`
- remove AMS-only top content blocks that are not part of the source layout flow
- if certificate-related information is needed, it must follow the same source placement strategy, not an arbitrary inserted box
- if announcements are needed, they must not appear before source-critical dashboard controls and overview content

## 6. `registration-dashboard.blade.php` Is Still Using The Wrong Top-Level Composition

Current AMS issue:

- the AMS dashboard Blade still includes old structural elements that do not exist in the source composition
- the source uses a stricter shared order and shared helper classes

Required exact structure:

1. `div.main-content.app-content.mt-3`
2. `div.container-fluid.nvqf-dashboard.nvqf-ref-ui#nvqf-dashboard-root`
3. source-aligned top utility / hidden palette block
4. source-aligned alert and conditional blocks
5. source-aligned filter bar
6. source-aligned overview section

Required fix:

- copy the top 350 to 400 lines of `registration_sys/resources/views/filament/resources/dashboard/registration-dashboard.blade.php` structurally, then inject AMS data into that structure
- do not rebuild this section manually from memory

## 7. AMS Dashboard Root Still Fails The Exact Root Contract

Current AMS issue:

- AMS still does not consistently match the root wrapper contract used by `registration_sys`
- missing or inconsistent classes make the page feel different

Required exact root contract:

- wrapper: `.main-content.app-content.mt-3`
- dashboard root:
  - `.container-fluid`
  - `.nvqf-dashboard`
  - `.nvqf-ref-ui`
  - `id="nvqf-dashboard-root"`

Required fix:

- match the root wrapper classes exactly
- do not omit `mt-3`
- do not omit `nvqf-ref-ui`
- do not replace the source root class composition with an AMS variation

## 8. KPI Cards Are Not Using The Final `registration_sys` Card Pattern

Current AMS issue:

- AMS cards are still closer to the older centered-card presentation
- the source dashboard uses a more refined KPI presentation in key areas:
  - left-aligned internal structure
  - trend chip usage
  - `nvqf-ref-kpi` treatment
  - refined icon placement

Required fix:

- use the same KPI card structure from the source
- preserve the same alignment, padding, icon wrapper, text hierarchy, and trend chip behavior
- do not keep older centered dashboard cards where the source uses refined reference KPI cards

## 9. Section Styling Is Not Strict Enough

Current AMS issue:

- AMS is using parts of the section system, but not all of the final source classes and spacing conventions

Required exact section language:

- `.dashboard-section`
- `.nvqf-ref-section`
- `.dashboard-section-header`
- `.dashboard-section-title`
- `.dashboard-section-subtitle`
- `.dashboard-section-content`

Required fix:

- use the same section classes and spacing from `registration_sys`
- preserve the same margin rhythm between sections
- preserve the same header spacing before cards/charts/tables

## 10. Dashboard Controls And Supporting JS Are Not Fully Mirrored

Current AMS issue:

- AMS copied some visual controls but did not fully move the supporting logic to the same layout level as `registration_sys`

Required fix:

- `filament-master.blade.php` must conditionally load the dashboard text-size JS on the dashboard route exactly as the source does
- dashboard header must include the dashboard control partials from the same layout layer
- dashboard content should not own header responsibilities

## Exact Implementation Rules

To fix the AMS dashboard properly:

1. Start by copying `registration_sys` `filament-master.blade.php` dashboard-specific behavior into AMS.
2. Replace the AMS dashboard header structure with the `registration_sys` header structure for the dashboard route.
3. Replace the AMS sidebar branding/detail treatment with the `registration_sys` sidebar treatment.
4. Rebuild the top section of AMS `registration-dashboard.blade.php` by structurally following the source file, not by patching isolated components.
5. Move `Text size` out of dashboard content and back into the header.
6. Remove or relocate AMS-only blocks that break source ordering.
7. Add any AMS-specific content only after the shared shell is an exact match.

## Strict Do Not Rules

Do not do any of the following:

- do not keep `Text size` inside the dashboard content area
- do not keep a custom dashboard page-header/breadcrumb block if the source dashboard does not use it in that position
- do not simplify the sidebar brand block
- do not omit the dashboard header overview block
- do not keep old centered KPI cards where the source uses the refined reference KPI cards
- do not preserve AMS-specific top content boxes if they change source ordering
- do not treat header, sidebar, and dashboard body as separate design systems

## Recommended Rebuild Strategy

The fastest correct way is:

1. make `ams/layouts/filament-master.blade.php` match `registration_sys` dashboard behavior
2. make `ams/layouts/components/header.blade.php` match `registration_sys`
3. make `ams/layouts/components/sidebar.blade.php` match `registration_sys`
4. replace the top portion of `ams/resources/views/filament/resources/dashboard/registration-dashboard.blade.php` with the source structure
5. only then reinsert AMS metrics/data labels where needed

If the developer keeps patching isolated sections one by one, the dashboard will continue to feel close but not exact.

## Final Acceptance Checklist

The AMS dashboard is only acceptable when all are true:

- [ ] `Text size` is in the header, not in main content
- [ ] dashboard header has the same overview block as `registration_sys`
- [ ] header right-side dashboard controls match the source layout
- [ ] sidebar branding block matches the source layout density
- [ ] sidebar dashboard row includes the same visual treatment as the source
- [ ] dashboard content starts with the same section order as the source
- [ ] root wrapper matches `registration_sys` exactly
- [ ] `nvqf-ref-ui` is present on `#nvqf-dashboard-root`
- [ ] key metric cards use the final source card pattern
- [ ] section spacing and titles match the source
- [ ] overall visual result is indistinguishable from `registration_sys` except for AMS-specific wording and AMS-specific data
