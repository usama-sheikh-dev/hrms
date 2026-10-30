{{-- Sanctioned strength — collapsible accordion tables (+ optional grand total bar). --}}
@props([
    'dataset' => [],
    'colClass' => 'col-span-12',
    'showGrandBar' => false,
    'overview' => null,
])

@php
    $rows = $dataset['rows'] ?? [];
    $naibQasidRows = $dataset['naibQasidByOffice'] ?? [];
    $sectionTitle = $dataset['title'] ?? __('Approved posts & vacancy summary');
    $sectionAsOf = $dataset['asOf'] ?? null;
    $strengthOverview = is_array($overview) ? $overview : null;
    if ($showGrandBar && $strengthOverview === null) {
        $strengthOverview = \App\Support\HrmsDashboardMetrics::sanctionedStrengthByEmploymentType();
    }

    $grandTotal = collect($rows)->firstWhere('rowType', 'grand_total') ?? [];
    $managementTotal = collect($rows)->first(fn (array $r): bool => ($r['rowType'] ?? '') === 'total' && (int) ($r['sanctioned'] ?? 0) === 114);
    $supportTotal = collect($rows)->first(fn (array $r): bool => ($r['rowType'] ?? '') === 'total' && (int) ($r['sanctioned'] ?? 0) === 218);

    $managementRows = array_values(array_filter(
        $rows,
        static fn (array $r): bool => ($r['rowType'] ?? '') === 'data' && (int) ($r['serial'] ?? 0) >= 1 && (int) ($r['serial'] ?? 0) <= 8,
    ));
    $supportRows = array_values(array_filter(
        $rows,
        static fn (array $r): bool => ($r['rowType'] ?? '') === 'data' && (int) ($r['serial'] ?? 0) >= 9 && (int) ($r['serial'] ?? 0) <= 25,
    ));

    $mgmtPillSan = (int) ($managementTotal['sanctioned'] ?? collect($managementRows)->sum(fn (array $r): int => (int) ($r['sanctioned'] ?? 0)));
    $mgmtPillReg = (int) ($managementTotal['regular'] ?? collect($managementRows)->sum(fn (array $r): int => (int) ($r['regular'] ?? 0)));
    $mgmtPillDep = (int) ($managementTotal['deputation'] ?? collect($managementRows)->sum(fn (array $r): int => (int) ($r['deputation'] ?? 0)));
    $mgmtPillFill = (int) ($managementTotal['filled'] ?? collect($managementRows)->sum(fn (array $r): int => (int) ($r['filled'] ?? 0)));
    $mgmtPillVac = (int) ($managementTotal['vacant'] ?? collect($managementRows)->sum(fn (array $r): int => (int) ($r['vacant'] ?? 0)));

    $supportPillSan = (int) ($supportTotal['sanctioned'] ?? collect($supportRows)->sum(fn (array $r): int => (int) ($r['sanctioned'] ?? 0)));
    $supportPillReg = (int) ($supportTotal['regular'] ?? collect($supportRows)->sum(fn (array $r): int => (int) ($r['regular'] ?? 0)));
    $supportPillDep = (int) ($supportTotal['deputation'] ?? collect($supportRows)->sum(fn (array $r): int => (int) ($r['deputation'] ?? 0)));
    $supportPillFill = (int) ($supportTotal['filled'] ?? collect($supportRows)->sum(fn (array $r): int => (int) ($r['filled'] ?? 0)));
    $supportPillVac = (int) ($supportTotal['vacant'] ?? collect($supportRows)->sum(fn (array $r): int => (int) ($r['vacant'] ?? 0)));

    $naibTotal = collect($naibQasidRows)->first(fn (array $r): bool => ($r['office'] ?? '') === 'Total') ?? [];
    $naibPillSan = (int) ($naibTotal['sanctioned'] ?? collect($naibQasidRows)->reject(fn (array $r): bool => ($r['office'] ?? '') === 'Total')->sum(fn (array $r): int => (int) ($r['sanctioned'] ?? 0)));
    $naibPillFill = (int) ($naibTotal['filled'] ?? collect($naibQasidRows)->reject(fn (array $r): bool => ($r['office'] ?? '') === 'Total')->sum(fn (array $r): int => (int) ($r['filled'] ?? 0)));
    $naibPillVac = (int) ($naibTotal['vacant'] ?? collect($naibQasidRows)->reject(fn (array $r): bool => ($r['office'] ?? '') === 'Total')->sum(fn (array $r): int => (int) ($r['vacant'] ?? 0)));

    $naibDataRows = array_values(array_filter(
        $naibQasidRows,
        static fn (array $r): bool => ($r['office'] ?? '') !== 'Total',
    ));
    $naibTotalRow = collect($naibQasidRows)->first(fn (array $r): bool => ($r['office'] ?? '') === 'Total');

    $formatNum = static fn (mixed $v): string => ($v === null || $v === '') ? '—' : (is_numeric($v) ? number_format((int) $v) : (string) $v);
    $fillPct = static fn (int $fill, int $san): int => $san > 0 ? (int) round(($fill / $san) * 100) : 0;

    $mgmtFillPct = $fillPct($mgmtPillFill, $mgmtPillSan);
    $supportFillPct = $fillPct($supportPillFill, $supportPillSan);
    $naibFillPct = $fillPct($naibPillFill, $naibPillSan);
@endphp

<section {{ $attributes->class(['hrms-sanctioned-strength', $colClass]) }} aria-labelledby="hrms-ss-heading">
    <style>
        #nvqf-dashboard-root .hrms-sanctioned-strength {
            margin-bottom: 0;
        }
        .strength-panel {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .strength-panel-header {
            margin-bottom: 0.875rem;
        }
        .strength-panel-header__title-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .strength-panel-header__title {
            margin: 0;
            flex-shrink: 0;
            font-family: 'Outfit', system-ui, sans-serif;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #526080;
        }
        .strength-panel-header__title-row::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f5;
        }
        .strength-accordion {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .strength-acc-row {
            border: 1px solid #e8ecf4;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 1px 4px rgba(15, 23, 41, 0.04);
            overflow: hidden;
            transition: background 0.2s ease;
        }
        .strength-acc-row:has(.strength-acc-header.open) {
            background: #fff;
            box-shadow: none;
        }
        .strength-acc-header {
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
            padding: 1rem 1.125rem 1.125rem;
            cursor: pointer;
            user-select: none;
            background: #fff;
            border-bottom: 1px solid transparent;
        }
        .strength-acc-header:hover {
            background: #fbfdff;
        }
        .strength-acc-header.open {
            background: #f8fbff;
            border-bottom-color: #e2eaf5;
        }
        .strength-acc-top {
            display: flex;
            align-items: center;
            gap: 0.875rem;
        }
        .strength-acc-icon {
            flex-shrink: 0;
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: #fff;
        }
        .strength-acc-icon--mgmt {
            background: linear-gradient(145deg, #2f4798 0%, #185fa5 100%);
        }
        .strength-acc-icon--support {
            background: linear-gradient(145deg, #0f766e 0%, #14b8a6 100%);
        }
        .strength-acc-icon--naib {
            background: linear-gradient(145deg, #b45309 0%, #f59e0b 100%);
        }
        .strength-acc-header-text {
            flex: 1;
            min-width: 0;
        }
        .strength-acc-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-size: 15px;
            font-weight: 650;
            color: #0f1729;
            line-height: 1.3;
            letter-spacing: -0.01em;
        }
        .strength-acc-subtitle {
            margin-top: 0.15rem;
            font-size: 12px;
            font-weight: 500;
            color: #74767c;
            line-height: 1.4;
        }
        .strength-chevron {
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            padding: 0;
            border-radius: 999px;
            border: 1px solid #e2e8f5;
            background: #fff;
            color: #526080;
            line-height: 0;
            transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
        }
        .strength-chevron i {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            line-height: 1;
            width: 1em;
            height: 1em;
            margin: 0;
        }
        .strength-acc-header.open .strength-chevron {
            color: #185fa5;
            border-color: #c5d9f5;
            background: #eff6ff;
        }
        .strength-rate {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .strength-rate__track {
            flex: 1;
            height: 8px;
            border-radius: 999px;
            background: #eef2f7;
            overflow: hidden;
        }
        .strength-rate__fill {
            display: block;
            height: 100%;
            border-radius: 999px;
            max-width: 100%;
            background: linear-gradient(90deg, #14b8a6 0%, #0d9488 100%);
        }
        .strength-rate__fill--low {
            background: linear-gradient(90deg, #f59e0b 0%, #ea580c 100%);
        }
        .strength-rate__meta {
            flex-shrink: 0;
            min-width: 4.5rem;
            text-align: right;
            font-size: 12px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #334155;
        }
        .strength-rate__meta span {
            display: block;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #94a3b8;
        }
        .strength-acc-metrics {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0;
            border: none;
            border-radius: 12px;
            background: #f8fafc;
            overflow: hidden;
        }
        .strength-acc-metrics--3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .strength-metric {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
            padding: 0.7rem 0.65rem;
            min-width: 0;
            border-right: 1px solid #e8ecf4;
            text-align: center;
        }
        .strength-metric:last-child {
            border-right: none;
        }
        .strength-metric__val {
            font-family: 'Outfit', system-ui, sans-serif;
            font-size: 1.25rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1.1;
            letter-spacing: -0.02em;
            color: #0f1729;
        }
        .strength-metric__lbl {
            font-size: 10px;
            font-weight: 650;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #64748b;
        }
        .strength-metric--filled {
            background: linear-gradient(180deg, #f0fdf8 0%, #e7f8f1 100%);
        }
        .strength-metric--filled .strength-metric__val { color: #0f766e; }
        .strength-metric--filled .strength-metric__lbl { color: #0f766e; }
        .strength-metric--vacant {
            background: linear-gradient(180deg, #fff7f4 0%, #ffefe9 100%);
        }
        .strength-metric--vacant .strength-metric__val { color: #c2410c; }
        .strength-metric--vacant .strength-metric__lbl { color: #c2410c; }
        .strength-metric--vacant-zero .strength-metric__val { color: #94a3b8; }
        .strength-metric--vacant-zero .strength-metric__lbl { color: #94a3b8; }
        .strength-acc-body {
            padding: 0 1rem 1rem;
            background: linear-gradient(180deg, #f8fbff 0%, #f8fafc 100%);
        }
        .strength-table-card {
            border: 1px solid #e2e8f5;
            border-radius: 14px;
            background: #fff;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 41, 0.03);
        }
        .strength-table-card--scroll {
            display: flex;
            flex-direction: column;
        }
        .strength-inner-table-scroll {
            --strength-visible-rows: 6;
            --strength-row-height: 3.15rem;
            --strength-head-height: 2.75rem;
            max-height: calc(var(--strength-head-height) + (var(--strength-visible-rows) * var(--strength-row-height)));
            overflow-y: auto;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .strength-inner-table-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .strength-inner-table-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }
        .strength-inner-table-scroll::-webkit-scrollbar-track {
            background: #f8fafc;
        }
        .strength-inner-table-scroll .strength-inner-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
        }
        .strength-inner-table--foot {
            margin-bottom: 0;
            border-top: 1px solid #e2e8f5;
        }
        .strength-inner-table--foot tbody tr.strength-row-total td {
            border-bottom: none;
        }
        .strength-inner-table--cadre {
            table-layout: fixed;
            min-width: 0;
            width: 100%;
        }
        /* Balanced widths so long headers sit above their columns (no overflow/shift) */
        .strength-inner-table--cadre .strength-col-hash { width: 6%; }
        .strength-inner-table--cadre .strength-col-post { width: 22%; }
        .strength-inner-table--cadre .strength-col-bps { width: 10%; }
        .strength-inner-table--cadre .strength-col-san { width: 12%; }
        .strength-inner-table--cadre .strength-col-reg { width: 10%; }
        .strength-inner-table--cadre .strength-col-dep { width: 12%; }
        .strength-inner-table--cadre .strength-col-fill { width: 16%; }
        .strength-inner-table--cadre .strength-col-vac { width: 12%; }
        .strength-inner-table--naib {
            table-layout: fixed;
            min-width: 36rem;
        }
        .strength-inner-table--naib .strength-col-post { width: 36%; }
        .strength-inner-table--naib .strength-col-san { width: 14%; }
        .strength-inner-table--naib .strength-col-fill { width: 18%; }
        .strength-inner-table--naib .strength-col-vac { width: 14%; }
        .strength-inner-table--naib .strength-col-rate { width: 18%; }
        .strength-inner-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            font-size: 13px;
            font-weight: 400;
            color: #1e293b;
        }
        .strength-inner-table thead th {
            padding: 0.65rem 0.4rem;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #64748b;
            border: none;
            border-bottom: 1px solid #e2e8f5;
            background: #f8fafc;
            white-space: normal;
            line-height: 1.25;
            vertical-align: middle;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        /* Uniform header chrome for # / Post / BPS / numeric cols */
        .strength-inner-table--cadre thead th {
            padding: 0.65rem 0.4rem;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #64748b;
            background: #f8fafc;
        }
        .strength-inner-table thead th.strength-col-hash,
        .strength-inner-table thead th.strength-col-post {
            text-align: left;
        }
        .strength-inner-table thead th.strength-col-bps,
        .strength-inner-table thead th.strength-col-san,
        .strength-inner-table thead th.strength-col-reg,
        .strength-inner-table thead th.strength-col-dep,
        .strength-inner-table thead th.strength-col-fill,
        .strength-inner-table thead th.strength-col-vac,
        .strength-inner-table thead th.strength-col-rate {
            text-align: center;
        }
        .strength-inner-table tbody td {
            padding: 0.7rem 0.55rem;
            vertical-align: middle;
            border: none;
            border-bottom: 1px solid #f1f5f9;
        }
        .strength-inner-table--cadre thead th.strength-col-hash,
        .strength-inner-table--cadre tbody td.strength-col-hash,
        .strength-inner-table--cadre tbody td:first-child {
            text-align: left;
            padding-left: 0.75rem;
            padding-right: 0.35rem;
        }
        .strength-inner-table--cadre tbody td.strength-col-post {
            padding-left: 0.55rem;
        }
        .strength-inner-table tbody tr.strength-data-row:nth-child(even) td {
            background: #fcfdff;
        }
        .strength-inner-table tbody tr.strength-data-row:hover td {
            background: #f3f8ff;
        }
        .strength-inner-table tbody tr.strength-data-row:last-of-type td {
            border-bottom: none;
        }
        /* Beat compiled #nvqf-dashboard-root .hrms-sanctioned-strength .strength-col-num { text-align:right } */
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-num,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-bps,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-san,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-reg,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-dep,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-fill,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-vac,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-rate,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table thead th.strength-col-num,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table thead th.strength-col-bps {
            text-align: center !important;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            color: #334155;
        }
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-hash,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table td.strength-col-hash,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table th.strength-col-hash {
            text-align: left !important;
            font-weight: 700;
        }
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-col-post {
            text-align: left !important;
            font-weight: 600;
            color: #0f1729;
        }
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-bps-badge,
        #nvqf-dashboard-root .hrms-sanctioned-strength .strength-inner-table .strength-vacant-chip {
            margin-left: auto;
            margin-right: auto;
        }
        .strength-serial {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.65rem;
            height: 1.65rem;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            background: #eef2f7;
        }
        .strength-bps-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.25rem;
            padding: 0.2rem 0.5rem;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            color: #1e3a5f;
            background: #eef4ff;
            border: 1px solid #d7e4fb;
        }
        .strength-cell-stat {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            width: 100%;
        }
        .strength-cell-stat__val {
            font-weight: 700;
            color: #0f1729;
            font-variant-numeric: tabular-nums;
        }
        .strength-cell-stat__pct {
            display: inline-flex;
            align-items: center;
            padding: 0.12rem 0.4rem;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            line-height: 1.2;
            background: #ecfdf5;
            color: #0f766e;
        }
        .strength-cell-stat__pct--low {
            background: #fff7ed;
            color: #c2410c;
        }
        .strength-row-bar {
            display: block;
            width: 100%;
            max-width: 4.5rem;
            height: 5px;
            margin: 0.35rem auto 0;
            border-radius: 999px;
            background: #eef2f7;
            overflow: hidden;
        }
        .strength-row-bar > span {
            display: block;
            height: 100%;
            border-radius: 999px;
            max-width: 100%;
            background: linear-gradient(90deg, #14b8a6 0%, #0d9488 100%);
        }
        .strength-row-bar > span.is-low {
            background: linear-gradient(90deg, #f59e0b 0%, #ea580c 100%);
        }
        .strength-vacant-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2rem;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .strength-vacant-chip.is-open {
            background: #fff1eb;
            color: #c2410c;
            border: 1px solid #f5cfc0;
        }
        .strength-vacant-chip.is-zero {
            background: #f1f5f9;
            color: #94a3b8;
            border: 1px solid #e2e8f0;
        }
        .strength-inner-table .strength-row-total td {
            font-weight: 700;
            font-size: 13px;
            background: #f1f5fb;
            border-top: none;
            border-bottom: none;
            color: #0f1729;
            padding-top: 0.9rem;
            padding-bottom: 0.9rem;
        }
        .strength-inner-table .strength-row-total .strength-col-post {
            font-family: 'Outfit', system-ui, sans-serif;
            letter-spacing: -0.01em;
        }
        @media (max-width: 639px) {
            .strength-acc-metrics,
            .strength-acc-metrics--3 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .strength-metric {
                border-right: none;
                border-bottom: 1px solid #e8ecf4;
            }
            .strength-metric:nth-last-child(-n+2) {
                border-bottom: none;
            }
            .strength-metric__val {
                font-size: 1.125rem;
            }
            .strength-inner-table .strength-col-bps,
            .strength-inner-table .strength-hide-bps-mobile { display: none; }
        }
    </style>

    <div class="strength-panel">
        <header class="strength-panel-header" id="hrms-ss-heading">
            <div class="strength-panel-header__title-row">
                <h3 class="strength-panel-header__title">{{ $sectionTitle }}</h3>
            </div>
        </header>

        <div class="strength-accordion">
            {{-- Management cadre --}}
            <div class="strength-acc-row">
                <div class="strength-acc-header" data-key="mgmt" onclick="toggleStrength('mgmt')" role="button" tabindex="0" aria-expanded="false" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleStrength('mgmt');}">
                    <div class="strength-acc-top">
                        <span class="strength-acc-icon strength-acc-icon--mgmt" aria-hidden="true"><i class="ri-briefcase-4-line"></i></span>
                        <div class="strength-acc-header-text">
                            <div class="strength-acc-title">{{ __('Officers & management posts') }}</div>
                            <div class="strength-acc-subtitle">{{ __('Executive Director through Private Secretary · BPS 17 and above') }}</div>
                        </div>
                        <span class="strength-chevron" aria-hidden="true"><i class="ri-arrow-right-s-line"></i></span>
                    </div>
                    <div class="strength-rate" aria-label="{{ __('Fill rate') }}: {{ $mgmtFillPct }}%">
                        <div class="strength-rate__track">
                            <span class="strength-rate__fill {{ $mgmtFillPct >= 70 ? '' : 'strength-rate__fill--low' }}" style="width: {{ $mgmtFillPct }}%"></span>
                        </div>
                        <div class="strength-rate__meta">{{ $mgmtFillPct }}%<span>{{ __('Fill rate') }}</span></div>
                    </div>
                    <div class="strength-acc-metrics">
                        <div class="strength-metric">
                            <span class="strength-metric__val">{{ $formatNum($mgmtPillSan) }}</span>
                            <span class="strength-metric__lbl">{{ __('Sanctioned') }}</span>
                        </div>
                        <div class="strength-metric">
                            <span class="strength-metric__val">{{ $formatNum($mgmtPillReg) }}</span>
                            <span class="strength-metric__lbl">{{ __('Regular') }}</span>
                        </div>
                        <div class="strength-metric">
                            <span class="strength-metric__val">{{ $formatNum($mgmtPillDep) }}</span>
                            <span class="strength-metric__lbl">{{ __('Deputation') }}</span>
                        </div>
                        <div class="strength-metric strength-metric--filled">
                            <span class="strength-metric__val">{{ $formatNum($mgmtPillFill) }}</span>
                            <span class="strength-metric__lbl">{{ __('Filled') }}</span>
                        </div>
                        <div class="strength-metric {{ $mgmtPillVac > 0 ? 'strength-metric--vacant' : 'strength-metric--vacant-zero' }}">
                            <span class="strength-metric__val">{{ $formatNum($mgmtPillVac) }}</span>
                            <span class="strength-metric__lbl">{{ __('Vacant') }}</span>
                        </div>
                    </div>
                </div>
                <div class="strength-acc-body" id="strength-body-mgmt" style="display:none">
                    <div class="strength-table-card strength-table-card--scroll">
                        <div class="strength-inner-table-scroll">
                            <table class="strength-inner-table strength-inner-table--cadre">
                                <thead>
                                    <tr>
                                        <th scope="col" class="strength-col-hash">{{ __('#') }}</th>
                                        <th scope="col" class="strength-col-post">{{ __('Post') }}</th>
                                        <th scope="col" class="strength-col-bps strength-hide-bps-mobile">{{ __('BPS') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-san" title="{{ __('Sanctioned') }}">{{ __('San.') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-reg" title="{{ __('Regular') }}">{{ __('Reg.') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-dep" title="{{ __('Deputation') }}">{{ __('Dep.') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-fill">{{ __('Filled') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-vac">{{ __('Vacant') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach($managementRows as $row)
                                    @php
                                        $vacant = (int) ($row['vacant'] ?? 0);
                                        $rowSan = (int) ($row['sanctioned'] ?? 0);
                                        $rowFill = (int) ($row['filled'] ?? 0);
                                        $rowFillPct = $rowSan > 0 ? (int) round(($rowFill / $rowSan) * 100) : 0;
                                    @endphp
                                    <tr class="strength-data-row">
                                        <td class="strength-col-hash"><span class="strength-serial">{{ $row['serial'] ?? '' }}</span></td>
                                        <td class="strength-col-post">{{ $row['postName'] ?? '—' }}</td>
                                        <td class="strength-col-bps strength-hide-bps-mobile"><span class="strength-bps-badge">{{ $row['bps'] ?? '—' }}</span></td>
                                        <td class="strength-col-num">{{ $formatNum($row['sanctioned'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($row['regular'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($row['deputation'] ?? null) }}</td>
                                        <td class="strength-col-num">
                                            <div class="strength-cell-stat">
                                                <span class="strength-cell-stat__val">{{ $formatNum($row['filled'] ?? null) }}</span>
                                                <span class="strength-cell-stat__pct {{ $rowFillPct >= 70 ? '' : 'strength-cell-stat__pct--low' }}">{{ $rowFillPct }}%</span>
                                            </div>
                                            <span class="strength-row-bar" aria-hidden="true"><span class="{{ $rowFillPct >= 70 ? '' : 'is-low' }}" style="width: {{ $rowFillPct }}%"></span></span>
                                        </td>
                                        <td class="strength-col-num">
                                            <span class="strength-vacant-chip {{ $vacant > 0 ? 'is-open' : 'is-zero' }}">{{ $formatNum($row['vacant'] ?? null) }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($managementTotal)
                            @php
                                $totalVacant = (int) ($managementTotal['vacant'] ?? 0);
                                $totalSan = (int) ($managementTotal['sanctioned'] ?? 0);
                                $totalFill = (int) ($managementTotal['filled'] ?? 0);
                                $totalFillPct = $totalSan > 0 ? (int) round(($totalFill / $totalSan) * 100) : 0;
                            @endphp
                            <table class="strength-inner-table strength-inner-table--cadre strength-inner-table--foot">
                                <tbody>
                                    <tr class="strength-row-total">
                                        <td class="strength-col-post" colspan="2">{{ $managementTotal['postName'] ?? __('Total') }}</td>
                                        <td class="strength-hide-bps-mobile"></td>
                                        <td class="strength-col-num">{{ $formatNum($managementTotal['sanctioned'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($managementTotal['regular'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($managementTotal['deputation'] ?? null) }}</td>
                                        <td class="strength-col-num">
                                            <div class="strength-cell-stat">
                                                <span class="strength-cell-stat__val">{{ $formatNum($managementTotal['filled'] ?? null) }}</span>
                                                <span class="strength-cell-stat__pct {{ $totalFillPct >= 70 ? '' : 'strength-cell-stat__pct--low' }}">{{ $totalFillPct }}%</span>
                                            </div>
                                            <span class="strength-row-bar" aria-hidden="true"><span class="{{ $totalFillPct >= 70 ? '' : 'is-low' }}" style="width: {{ $totalFillPct }}%"></span></span>
                                        </td>
                                        <td class="strength-col-num">
                                            <span class="strength-vacant-chip {{ $totalVacant > 0 ? 'is-open' : 'is-zero' }}">{{ $formatNum($managementTotal['vacant'] ?? null) }}</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Support & operational cadre --}}
            <div class="strength-acc-row">
                <div class="strength-acc-header" data-key="support" onclick="toggleStrength('support')" role="button" tabindex="0" aria-expanded="false" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleStrength('support');}">
                    <div class="strength-acc-top">
                        <span class="strength-acc-icon strength-acc-icon--support" aria-hidden="true"><i class="ri-team-line"></i></span>
                        <div class="strength-acc-header-text">
                            <div class="strength-acc-title">{{ __('Administrative & support staff') }}</div>
                            <div class="strength-acc-subtitle">{{ __('Assistant Private Secretary through Sanitary Workers · BPS 16 and below') }}</div>
                        </div>
                        <span class="strength-chevron" aria-hidden="true"><i class="ri-arrow-right-s-line"></i></span>
                    </div>
                    <div class="strength-rate" aria-label="{{ __('Fill rate') }}: {{ $supportFillPct }}%">
                        <div class="strength-rate__track">
                            <span class="strength-rate__fill {{ $supportFillPct >= 70 ? '' : 'strength-rate__fill--low' }}" style="width: {{ $supportFillPct }}%"></span>
                        </div>
                        <div class="strength-rate__meta">{{ $supportFillPct }}%<span>{{ __('Fill rate') }}</span></div>
                    </div>
                    <div class="strength-acc-metrics">
                        <div class="strength-metric">
                            <span class="strength-metric__val">{{ $formatNum($supportPillSan) }}</span>
                            <span class="strength-metric__lbl">{{ __('Sanctioned') }}</span>
                        </div>
                        <div class="strength-metric">
                            <span class="strength-metric__val">{{ $formatNum($supportPillReg) }}</span>
                            <span class="strength-metric__lbl">{{ __('Regular') }}</span>
                        </div>
                        <div class="strength-metric">
                            <span class="strength-metric__val">{{ $formatNum($supportPillDep) }}</span>
                            <span class="strength-metric__lbl">{{ __('Deputation') }}</span>
                        </div>
                        <div class="strength-metric strength-metric--filled">
                            <span class="strength-metric__val">{{ $formatNum($supportPillFill) }}</span>
                            <span class="strength-metric__lbl">{{ __('Filled') }}</span>
                        </div>
                        <div class="strength-metric {{ $supportPillVac > 0 ? 'strength-metric--vacant' : 'strength-metric--vacant-zero' }}">
                            <span class="strength-metric__val">{{ $formatNum($supportPillVac) }}</span>
                            <span class="strength-metric__lbl">{{ __('Vacant') }}</span>
                        </div>
                    </div>
                </div>
                <div class="strength-acc-body" id="strength-body-support" style="display:none">
                    <div class="strength-table-card strength-table-card--scroll">
                        <div class="strength-inner-table-scroll">
                            <table class="strength-inner-table strength-inner-table--cadre">
                                <thead>
                                    <tr>
                                        <th scope="col" class="strength-col-hash">{{ __('#') }}</th>
                                        <th scope="col" class="strength-col-post">{{ __('Post') }}</th>
                                        <th scope="col" class="strength-col-bps strength-hide-bps-mobile">{{ __('BPS') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-san" title="{{ __('Sanctioned') }}">{{ __('San.') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-reg" title="{{ __('Regular') }}">{{ __('Reg.') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-dep" title="{{ __('Deputation') }}">{{ __('Dep.') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-fill">{{ __('Filled') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-vac">{{ __('Vacant') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach($supportRows as $row)
                                    @php
                                        $vacant = (int) ($row['vacant'] ?? 0);
                                        $rowSan = (int) ($row['sanctioned'] ?? 0);
                                        $rowFill = (int) ($row['filled'] ?? 0);
                                        $rowFillPct = $rowSan > 0 ? (int) round(($rowFill / $rowSan) * 100) : 0;
                                    @endphp
                                    <tr class="strength-data-row">
                                        <td class="strength-col-hash"><span class="strength-serial">{{ $row['serial'] ?? '' }}</span></td>
                                        <td class="strength-col-post">{{ $row['postName'] ?? '—' }}</td>
                                        <td class="strength-col-bps strength-hide-bps-mobile"><span class="strength-bps-badge">{{ $row['bps'] ?? '—' }}</span></td>
                                        <td class="strength-col-num">{{ $formatNum($row['sanctioned'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($row['regular'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($row['deputation'] ?? null) }}</td>
                                        <td class="strength-col-num">
                                            <div class="strength-cell-stat">
                                                <span class="strength-cell-stat__val">{{ $formatNum($row['filled'] ?? null) }}</span>
                                                <span class="strength-cell-stat__pct {{ $rowFillPct >= 70 ? '' : 'strength-cell-stat__pct--low' }}">{{ $rowFillPct }}%</span>
                                            </div>
                                            <span class="strength-row-bar" aria-hidden="true"><span class="{{ $rowFillPct >= 70 ? '' : 'is-low' }}" style="width: {{ $rowFillPct }}%"></span></span>
                                        </td>
                                        <td class="strength-col-num">
                                            <span class="strength-vacant-chip {{ $vacant > 0 ? 'is-open' : 'is-zero' }}">{{ $formatNum($row['vacant'] ?? null) }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($supportTotal)
                            @php
                                $totalVacant = (int) ($supportTotal['vacant'] ?? 0);
                                $totalSan = (int) ($supportTotal['sanctioned'] ?? 0);
                                $totalFill = (int) ($supportTotal['filled'] ?? 0);
                                $totalFillPct = $totalSan > 0 ? (int) round(($totalFill / $totalSan) * 100) : 0;
                            @endphp
                            <table class="strength-inner-table strength-inner-table--cadre strength-inner-table--foot">
                                <tbody>
                                    <tr class="strength-row-total">
                                        <td class="strength-col-post" colspan="2">{{ $supportTotal['postName'] ?? __('Total') }}</td>
                                        <td class="strength-hide-bps-mobile"></td>
                                        <td class="strength-col-num">{{ $formatNum($supportTotal['sanctioned'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($supportTotal['regular'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($supportTotal['deputation'] ?? null) }}</td>
                                        <td class="strength-col-num">
                                            <div class="strength-cell-stat">
                                                <span class="strength-cell-stat__val">{{ $formatNum($supportTotal['filled'] ?? null) }}</span>
                                                <span class="strength-cell-stat__pct {{ $totalFillPct >= 70 ? '' : 'strength-cell-stat__pct--low' }}">{{ $totalFillPct }}%</span>
                                            </div>
                                            <span class="strength-row-bar" aria-hidden="true"><span class="{{ $totalFillPct >= 70 ? '' : 'is-low' }}" style="width: {{ $totalFillPct }}%"></span></span>
                                        </td>
                                        <td class="strength-col-num">
                                            <span class="strength-vacant-chip {{ $totalVacant > 0 ? 'is-open' : 'is-zero' }}">{{ $formatNum($supportTotal['vacant'] ?? null) }}</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Naib Qasid distribution by office --}}
            @if($naibQasidRows !== [])
                <div class="strength-acc-row">
                    <div class="strength-acc-header" data-key="naib" onclick="toggleStrength('naib')" role="button" tabindex="0" aria-expanded="false" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleStrength('naib');}">
                        <div class="strength-acc-top">
                            <span class="strength-acc-icon strength-acc-icon--naib" aria-hidden="true"><i class="ri-building-4-line"></i></span>
                            <div class="strength-acc-header-text">
                                <div class="strength-acc-title">{{ __('Naib Qasid (BPS 1–3) — HQ & regional offices') }}</div>
                                <div class="strength-acc-subtitle">{{ __('Location-wise sanctioned, filled, and vacant messenger/attendant posts') }}</div>
                            </div>
                            <span class="strength-chevron" aria-hidden="true"><i class="ri-arrow-right-s-line"></i></span>
                        </div>
                        <div class="strength-rate" aria-label="{{ __('Fill rate') }}: {{ $naibFillPct }}%">
                            <div class="strength-rate__track">
                                <span class="strength-rate__fill {{ $naibFillPct >= 70 ? '' : 'strength-rate__fill--low' }}" style="width: {{ $naibFillPct }}%"></span>
                            </div>
                            <div class="strength-rate__meta">{{ $naibFillPct }}%<span>{{ __('Fill rate') }}</span></div>
                        </div>
                        <div class="strength-acc-metrics strength-acc-metrics--3">
                            <div class="strength-metric">
                                <span class="strength-metric__val">{{ $formatNum($naibPillSan) }}</span>
                                <span class="strength-metric__lbl">{{ __('Sanctioned') }}</span>
                            </div>
                            <div class="strength-metric strength-metric--filled">
                                <span class="strength-metric__val">{{ $formatNum($naibPillFill) }}</span>
                                <span class="strength-metric__lbl">{{ __('Filled') }}</span>
                            </div>
                            <div class="strength-metric {{ $naibPillVac > 0 ? 'strength-metric--vacant' : 'strength-metric--vacant-zero' }}">
                                <span class="strength-metric__val">{{ $formatNum($naibPillVac) }}</span>
                                <span class="strength-metric__lbl">{{ __('Vacant') }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="strength-acc-body" id="strength-body-naib" style="display:none">
                        <div class="strength-table-card strength-table-card--scroll">
                            <div class="strength-inner-table-scroll">
                                <table class="strength-inner-table strength-inner-table--naib">
                                    <thead>
                                        <tr>
                                            <th scope="col" class="strength-col-post">{{ __('NAVTTC location') }}</th>
                                            <th scope="col" class="strength-col-num strength-col-san">{{ __('Sanctioned') }}</th>
                                            <th scope="col" class="strength-col-num strength-col-fill">{{ __('Filled') }}</th>
                                            <th scope="col" class="strength-col-num strength-col-vac">{{ __('Vacant') }}</th>
                                            <th scope="col" class="strength-col-num strength-col-rate">{{ __('Fill rate') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($naibDataRows as $officeRow)
                                        @php
                                            $oSan = (int) ($officeRow['sanctioned'] ?? 0);
                                            $oFill = (int) ($officeRow['filled'] ?? 0);
                                            $oPct = $oSan > 0 ? (int) round(($oFill / $oSan) * 100) : 0;
                                            $oVacant = (int) ($officeRow['vacant'] ?? 0);
                                        @endphp
                                        <tr class="strength-data-row">
                                            <td class="strength-col-post">{{ $officeRow['office'] ?? '—' }}</td>
                                            <td class="strength-col-num">{{ $formatNum($officeRow['sanctioned'] ?? null) }}</td>
                                            <td class="strength-col-num">
                                                <div class="strength-cell-stat">
                                                    <span class="strength-cell-stat__val">{{ $formatNum($officeRow['filled'] ?? null) }}</span>
                                                    <span class="strength-cell-stat__pct {{ $oPct >= 70 ? '' : 'strength-cell-stat__pct--low' }}">{{ $oPct }}%</span>
                                                </div>
                                                <span class="strength-row-bar" aria-hidden="true"><span class="{{ $oPct >= 70 ? '' : 'is-low' }}" style="width: {{ $oPct }}%"></span></span>
                                            </td>
                                            <td class="strength-col-num">
                                                <span class="strength-vacant-chip {{ $oVacant > 0 ? 'is-open' : 'is-zero' }}">{{ $formatNum($officeRow['vacant'] ?? null) }}</span>
                                            </td>
                                            <td class="strength-col-num">
                                                <div class="strength-cell-stat">
                                                    <span class="strength-cell-stat__val">{{ $oPct }}%</span>
                                                </div>
                                                <span class="strength-row-bar" aria-hidden="true"><span class="{{ $oPct >= 70 ? '' : 'is-low' }}" style="width: {{ $oPct }}%"></span></span>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if($naibTotalRow)
                                @php
                                    $oSan = (int) ($naibTotalRow['sanctioned'] ?? 0);
                                    $oFill = (int) ($naibTotalRow['filled'] ?? 0);
                                    $oPct = $oSan > 0 ? (int) round(($oFill / $oSan) * 100) : 0;
                                    $oVacant = (int) ($naibTotalRow['vacant'] ?? 0);
                                @endphp
                                <table class="strength-inner-table strength-inner-table--naib strength-inner-table--foot">
                                    <tbody>
                                        <tr class="strength-row-total">
                                            <td class="strength-col-post">{{ $naibTotalRow['office'] ?? __('Total') }}</td>
                                            <td class="strength-col-num">{{ $formatNum($naibTotalRow['sanctioned'] ?? null) }}</td>
                                            <td class="strength-col-num">
                                                <div class="strength-cell-stat">
                                                    <span class="strength-cell-stat__val">{{ $formatNum($naibTotalRow['filled'] ?? null) }}</span>
                                                    <span class="strength-cell-stat__pct {{ $oPct >= 70 ? '' : 'strength-cell-stat__pct--low' }}">{{ $oPct }}%</span>
                                                </div>
                                                <span class="strength-row-bar" aria-hidden="true"><span class="{{ $oPct >= 70 ? '' : 'is-low' }}" style="width: {{ $oPct }}%"></span></span>
                                            </td>
                                            <td class="strength-col-num">
                                                <span class="strength-vacant-chip {{ $oVacant > 0 ? 'is-open' : 'is-zero' }}">{{ $formatNum($naibTotalRow['vacant'] ?? null) }}</span>
                                            </td>
                                            <td class="strength-col-num">
                                                <div class="strength-cell-stat">
                                                    <span class="strength-cell-stat__val">{{ $oPct }}%</span>
                                                </div>
                                                <span class="strength-row-bar" aria-hidden="true"><span class="{{ $oPct >= 70 ? '' : 'is-low' }}" style="width: {{ $oPct }}%"></span></span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>

        @if($showGrandBar && is_array($strengthOverview) && ($strengthOverview['types'] ?? []) !== [])
            <x-hrms.dashboard-strength-grand-bar :overview="$strengthOverview" class="mt-4" />
        @endif
    </div>

    <script>
        (function () {
            function toggleStrength(key) {
                const header = document.querySelector('.strength-acc-header[data-key="' + key + '"]');
                const body = document.getElementById('strength-body-' + key);
                if (!header || !body) return;
                const isOpen = header.classList.contains('open');
                const nextOpen = !isOpen;
                header.classList.toggle('open', nextOpen);
                header.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
                body.style.display = nextOpen ? 'block' : 'none';
                const icon = header.querySelector('.strength-chevron i');
                if (icon) {
                    icon.className = nextOpen ? 'ri-arrow-down-s-line' : 'ri-arrow-right-s-line';
                }
            }
            window.toggleStrength = toggleStrength;
        })();
    </script>
</section>
