# Registration Dashboard – Sections Using NVQF JSON (window.nvqfDashboardData)

This document lists **only** the sections on **Registration Dashboard** (`registration-dashboard.blade.php`) that depend on **window.nvqfDashboardData** (NVQF JSON file: `public/data/nvqf-dashboard-data.json`). All other sections (Key Metrics, Registration KPIs, Registration Trends, Application Type Distribution, Institute Type Distribution, Recent/Pending Applications, Applications By District, Institutes/Assessors/Convenors by Province, Your Certificate Status) are implemented from the **database** via the Dashboard Livewire component and are not described here.

Data from the JSON is aggregated and rendered by **nvqf-dashboard.js** (e.g. `aggregateAllYears()`, then chart/table init). On Registration Dashboard, **Institutes, Assessors & Convenors by Province** (chart + table + totals) is overridden with DB data merged into `window.nvqfDashboardData` before the script runs, so that block shows real DB counts while still using the same JS.

---

## 1. Filter bar & Welcome banner

| Item | Data source | JSON path / logic |
|------|-------------|--------------------|
| Filter options (Year, Province, QAB, Stream) | **NVQF JSON** | `dashboardData.filters.years`, `dashboardData.filters.provinces`; QAB/Stream options may be derived from JSON or populated by JS. |
| Welcome banner (title, subtitle) | **NVQF JSON** | Filled by **nvqf-dashboard.js** from `window.nvqfDashboardData` (e.g. metadata or first-year summary). |

---

## 2. Enrollment & Qualifications section

### 2.1 Year Wise Enrollment (chart + table)

| Item | JSON path | Logic |
|------|-----------|--------|
| Chart & table (year × provinces, total) | `years[year].summary.yearWiseEnrollment` | `trend`, `provinceWise`, `total`. JS aggregates across selected years and builds series and table. |

### 2.2 CBT&A block (total, Male/Female/Trans, progress bars)

| Item | JSON path | Logic |
|------|-----------|--------|
| Total, male, female, trans | `summary.cbtaTotal` | `value`, `gender.male`, `gender.female`, `gender.trans`. JS updates `#cbta-total`, `#cbta-male`, `#cbta-female`, `#cbta-trans` and progress bar widths. |

### 2.3 Enrollment Distribution (CBT&A vs RPL pie)

| Item | JSON path | Logic |
|------|-----------|--------|
| Pie chart, title "CBT&A(X) / RPL(Y)" | `summary.cbtAssessment.total`, `summary.rplAssessment.total` (or equivalent) | JS builds pie and title from CBT/RPL totals. |

### 2.4 Institutes, Assessors & Convenors by Province (chart + table + totals)

| Item | Default source | On Registration Dashboard |
|------|----------------|---------------------------|
| Chart (grouped bar), table, totals | **NVQF JSON** | **Overridden with DB.** Data from `getInstitutesAssessorsConvenorsByProvince()` is merged into `window.nvqfDashboardData` (first year or flat summary) so **nvqf-dashboard.js** still renders the block but using DB counts (tbl_institute, tbl_assessors_basic_profile, tbl_conveners_info via district/province). |

---

## 3. ISCED Wise Enrollment (chart + table)

| Item | JSON path | Logic |
|------|-----------|--------|
| Horizontal bar chart & table (category, enrollment) | `summary.iscedWiseEnrollment.detailedCategories` | `labels`, `values`. JS populates chart and table. |

---

## 4. Province Map (choropleth) + Province Map Summary (chart/table)

| Item | JSON path | Logic |
|------|-----------|--------|
| Map (Pakistan provinces) | `summary.instituteProvinceWise.breakdown`, `assessorsByProvince`, `convenorsByProvince` | JS colours provinces; geo from `pakistan-provinces.json`, etc. On Registration Dashboard, province counts are DB-sourced after merge. |
| Summary chart/table (Enrollments, Institutes, Assessors, Convenors) | Same | When a province is selected, summary shows that province’s figures from the same data. |

---

## 5. Industry Demand vs Enrollment (Top Qualifications) chart

| Item | JSON path | Logic |
|------|-----------|--------|
| Bar chart (demand vs enrollment, top qualifications) | Industry demand and enrollment by qualification in JSON | JS builds chart (positive = enrollment, negative = demand). |

---

## 6. District Wise Enrollment (Top 15) (chart + table)

| Item | JSON path | Logic |
|------|-----------|--------|
| Chart & table (district, enrollment) | `districtTop15` | `labels`, `values`. No registration DB. |

---

## 7. CBT Qualification (Top 15) & RPL Qualification (Top 15)

| Item | JSON path | Logic |
|------|-----------|--------|
| Charts & tables (qualification name, enrollment) | `cbtQualificationTop15`, `rplQualificationTop15` | `labels`, `values`. No registration DB. |

---

## 8. Assessments section

All of the following use **NVQF JSON** and **nvqf-dashboard.js**. No registration DB.

| Item | JSON path | Notes |
|------|-----------|--------|
| CBT Assessment (Assessment Status + Certificate Status pies) | `summary.cbtAssessment.assessmentStatus`, `certificateStatus` | Pie charts. |
| RPL Assessment (same) | `summary.rplAssessment` (assessmentStatus, certificateStatus) | Pie charts. |
| Certificates Overview (Issued vs Pending, CBT+RPL) | Combined from CBT/RPL certificate status | Single pie. |
| Instructors card (total, male, female, trend) | `summary.instructors` | Card + trend. |
| Dropout card (total, male, female, rate) | `summary.dropout` | Card. |
| CBT&A Status card (Completed, NYC, Abandoned) | `summary.cbtaStatus` | Card. |
| RPL Status card (same) | `summary.rplStatus` | Card. |
| CBT Enrollment Status chart | CBT enrollment status in summary | Chart. |
| RPL Enrollment Status chart | RPL enrollment status in summary | Chart. |
| Age Distribution (chart + table) | `ageDistribution` | `labels`, `values`/`counts`. |
| Gender Wise by Province table | `genderWise` (or equivalent) | Province × Male/Female/Trans. |
| Stream Wise by Province table | `streamWise` | Province × CBT&A/RPL. |

---

*All other dashboard sections (Key Metrics carousel, Registration KPIs, Registration Trends, Application Type Distribution, Institute Type Distribution, Recent/Pending Applications, Applications By District, Institutes/Assessors/Convenors by Province data, Your Certificate Status) are implemented from the database and are not listed in this document.*
