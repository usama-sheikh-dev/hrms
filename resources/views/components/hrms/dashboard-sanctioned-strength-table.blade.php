{{-- Sanctioned strength — collapsible accordion tables (+ optional grand total bar). --}}
@props([
    'dataset' => [],
    'colClass' => 'col-span-12',
    'showGrandBar' => false,
])

@php
    $rows = $dataset['rows'] ?? [];
    $naibQasidRows = $dataset['naibQasidByOffice'] ?? [];
    $sectionTitle = $dataset['title'] ?? __('Approved posts & vacancy summary');
    $sectionAsOf = $dataset['asOf'] ?? null;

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
            border: 1px solid #e2e8f5;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 41, 0.04);
            overflow: hidden;
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .strength-acc-row:has(.strength-acc-header.open) {
            border-color: #c5d9f5;
            box-shadow: 0 4px 18px rgba(24, 95, 165, 0.1);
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
            border-radius: 999px;
            border: 1px solid #e2e8f5;
            background: #fff;
            color: #526080;
            font-size: 1rem;
            line-height: 1;
            transition: transform 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }
        .strength-acc-header.open .strength-chevron {
            transform: rotate(90deg);
            color: #185fa5;
            border-color: #c5d9f5;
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
            border: 1px solid #e8ecf4;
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
            padding: 0.75rem 1rem 1rem;
            background: #f8fafc;
        }
        .strength-table-card {
            border: 1px solid #e8ecf4;
            border-radius: 12px;
            background: #fff;
            overflow: hidden;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }
        .strength-table-card--scroll {
            display: flex;
            flex-direction: column;
        }
        .strength-inner-table-scroll {
            --strength-visible-rows: 5;
            --strength-row-height: 2.75rem;
            --strength-head-height: 2.5rem;
            max-height: calc(var(--strength-head-height) + (var(--strength-visible-rows) * var(--strength-row-height)));
            overflow-y: auto;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-bottom: 1px solid #eef1f6;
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
        }
        .strength-inner-table--foot tbody tr.strength-row-total td {
            border-bottom: none;
        }
        .strength-inner-table--cadre {
            table-layout: fixed;
            min-width: 44rem;
        }
        .strength-inner-table--cadre .strength-col-hash { width: 5%; }
        .strength-inner-table--cadre .strength-col-post { width: 24%; }
        .strength-inner-table--cadre .strength-col-bps { width: 9%; }
        .strength-inner-table--cadre .strength-col-san,
        .strength-inner-table--cadre .strength-col-reg,
        .strength-inner-table--cadre .strength-col-dep,
        .strength-inner-table--cadre .strength-col-fill,
        .strength-inner-table--cadre .strength-col-vac { width: 10.5%; }
        .strength-inner-table--naib {
            table-layout: fixed;
        }
        .strength-inner-table--naib .strength-col-post { width: 40%; }
        .strength-inner-table--naib .strength-col-san,
        .strength-inner-table--naib .strength-col-fill,
        .strength-inner-table--naib .strength-col-vac,
        .strength-inner-table--naib .strength-col-rate { width: 15%; }
        .strength-inner-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            font-size: 13px;
            font-weight: 400;
            color: #1e293b;
        }
        .strength-inner-table thead th {
            padding: 0.625rem 0.875rem;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #64748b;
            border: none;
            border-bottom: 1px solid #eef1f6;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            white-space: nowrap;
        }
        .strength-inner-table tbody td {
            padding: 0.625rem 0.875rem;
            vertical-align: middle;
            border: none;
            border-bottom: 1px solid #f1f5f9;
        }
        .strength-inner-table tbody tr.strength-data-row:hover td {
            background: #f8fbff;
        }
        .strength-inner-table tbody tr.strength-data-row:last-of-type td {
            border-bottom: 1px solid #eef1f6;
        }
        .strength-inner-table .strength-col-num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            font-weight: 500;
            color: #334155;
        }
        .strength-inner-table .strength-col-post {
            text-align: left;
            font-weight: 500;
            color: #0f1729;
        }
        .strength-serial {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.5rem;
            padding: 0.1rem 0.35rem;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            background: #f1f5f9;
        }
        .strength-bps-badge {
            display: inline-block;
            padding: 0.15rem 0.45rem;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid #e8ecf4;
        }
        .strength-inner-table .strength-row-total td {
            font-weight: 600;
            font-size: 13px;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border-top: 2px solid #e2e8f0;
            border-bottom: none;
            color: #0f1729;
        }
        .strength-vacant-pos { color: #c2410c !important; font-weight: 600; }
        .strength-vacant-zero { color: #94a3b8 !important; font-weight: 500; }
        .strength-filled-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
            width: 100%;
        }
        .strength-filled-wrap > span:first-child {
            font-weight: 600;
            color: #0f1729;
        }
        .strength-fill-bar-track {
            display: inline-block;
            flex-shrink: 0;
            width: 40px;
            height: 4px;
            border-radius: 99px;
            background: #e8ecf0;
            overflow: hidden;
            box-shadow: inset 0 1px 2px rgba(15, 23, 41, 0.06);
        }
        .strength-fill-bar-fill {
            display: block;
            height: 100%;
            border-radius: 99px;
            max-width: 100%;
        }
        .strength-fill-bar-fill--good {
            background: linear-gradient(90deg, #14b8a6 0%, #1d9e75 100%);
            box-shadow: 0 0 6px rgba(29, 158, 117, 0.35);
        }
        .strength-fill-bar-fill--low {
            background: linear-gradient(90deg, #f97316 0%, #d85a30 100%);
            box-shadow: 0 0 6px rgba(216, 90, 48, 0.3);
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
                        <span class="strength-chevron" aria-hidden="true">›</span>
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
                                        <th scope="col" class="strength-col-num strength-col-hash">{{ __('#') }}</th>
                                        <th scope="col" class="strength-col-post">{{ __('Post') }}</th>
                                        <th scope="col" class="strength-col-bps strength-hide-bps-mobile strength-col-bps">{{ __('BPS') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-san">{{ __('Sanctioned') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-reg">{{ __('Regular') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-dep">{{ __('Deputation') }}</th>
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
                                        <td class="strength-col-num"><span class="strength-serial">{{ $row['serial'] ?? '' }}</span></td>
                                        <td class="strength-col-post">{{ $row['postName'] ?? '—' }}</td>
                                        <td class="strength-col-bps strength-hide-bps-mobile"><span class="strength-bps-badge">{{ $row['bps'] ?? '—' }}</span></td>
                                        <td class="strength-col-num">{{ $formatNum($row['sanctioned'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($row['regular'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($row['deputation'] ?? null) }}</td>
                                        <td class="strength-col-num">
                                            <span class="strength-filled-wrap">
                                                <span>{{ $formatNum($row['filled'] ?? null) }}</span>
                                                <span class="strength-fill-bar-track" aria-hidden="true">
                                                    <span class="strength-fill-bar-fill {{ $rowFillPct >= 70 ? 'strength-fill-bar-fill--good' : 'strength-fill-bar-fill--low' }}" style="width: {{ $rowSan > 0 ? round(($rowFill / $rowSan) * 100) : 0 }}%"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="strength-col-num {{ $vacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero' }}">{{ $formatNum($row['vacant'] ?? null) }}</td>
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
                                            <span class="strength-filled-wrap">
                                                <span>{{ $formatNum($managementTotal['filled'] ?? null) }}</span>
                                                <span class="strength-fill-bar-track" aria-hidden="true">
                                                    <span class="strength-fill-bar-fill {{ $totalFillPct >= 70 ? 'strength-fill-bar-fill--good' : 'strength-fill-bar-fill--low' }}" style="width: {{ $totalSan > 0 ? round(($totalFill / $totalSan) * 100) : 0 }}%"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="strength-col-num {{ $totalVacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero' }}">{{ $formatNum($managementTotal['vacant'] ?? null) }}</td>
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
                        <span class="strength-chevron" aria-hidden="true">›</span>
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
                                        <th scope="col" class="strength-col-num strength-col-hash">{{ __('#') }}</th>
                                        <th scope="col" class="strength-col-post">{{ __('Post') }}</th>
                                        <th scope="col" class="strength-col-bps strength-hide-bps-mobile strength-col-bps">{{ __('BPS') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-san">{{ __('Sanctioned') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-reg">{{ __('Regular') }}</th>
                                        <th scope="col" class="strength-col-num strength-col-dep">{{ __('Deputation') }}</th>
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
                                        <td class="strength-col-num"><span class="strength-serial">{{ $row['serial'] ?? '' }}</span></td>
                                        <td class="strength-col-post">{{ $row['postName'] ?? '—' }}</td>
                                        <td class="strength-col-bps strength-hide-bps-mobile"><span class="strength-bps-badge">{{ $row['bps'] ?? '—' }}</span></td>
                                        <td class="strength-col-num">{{ $formatNum($row['sanctioned'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($row['regular'] ?? null) }}</td>
                                        <td class="strength-col-num">{{ $formatNum($row['deputation'] ?? null) }}</td>
                                        <td class="strength-col-num">
                                            <span class="strength-filled-wrap">
                                                <span>{{ $formatNum($row['filled'] ?? null) }}</span>
                                                <span class="strength-fill-bar-track" aria-hidden="true">
                                                    <span class="strength-fill-bar-fill {{ $rowFillPct >= 70 ? 'strength-fill-bar-fill--good' : 'strength-fill-bar-fill--low' }}" style="width: {{ $rowSan > 0 ? round(($rowFill / $rowSan) * 100) : 0 }}%"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="strength-col-num {{ $vacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero' }}">{{ $formatNum($row['vacant'] ?? null) }}</td>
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
                                            <span class="strength-filled-wrap">
                                                <span>{{ $formatNum($supportTotal['filled'] ?? null) }}</span>
                                                <span class="strength-fill-bar-track" aria-hidden="true">
                                                    <span class="strength-fill-bar-fill {{ $totalFillPct >= 70 ? 'strength-fill-bar-fill--good' : 'strength-fill-bar-fill--low' }}" style="width: {{ $totalSan > 0 ? round(($totalFill / $totalSan) * 100) : 0 }}%"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="strength-col-num {{ $totalVacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero' }}">{{ $formatNum($supportTotal['vacant'] ?? null) }}</td>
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
                            <span class="strength-chevron" aria-hidden="true">›</span>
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
                                                <span class="strength-filled-wrap">
                                                    <span>{{ $formatNum($officeRow['filled'] ?? null) }}</span>
                                                    <span class="strength-fill-bar-track" aria-hidden="true">
                                                        <span class="strength-fill-bar-fill strength-fill-bar-fill--good" style="width: {{ $oSan > 0 ? round(($oFill / $oSan) * 100) : 0 }}%"></span>
                                                    </span>
                                                </span>
                                            </td>
                                            <td class="strength-col-num {{ $oVacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero' }}">{{ $formatNum($officeRow['vacant'] ?? null) }}</td>
                                            <td class="strength-col-num">
                                                <span class="strength-filled-wrap">
                                                    <span>{{ $oPct }}%</span>
                                                    <span class="strength-fill-bar-track" aria-hidden="true">
                                                        <span class="strength-fill-bar-fill strength-fill-bar-fill--good" style="width: {{ $oSan > 0 ? round(($oFill / $oSan) * 100) : 0 }}%"></span>
                                                    </span>
                                                </span>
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
                                                <span class="strength-filled-wrap">
                                                    <span>{{ $formatNum($naibTotalRow['filled'] ?? null) }}</span>
                                                    <span class="strength-fill-bar-track" aria-hidden="true">
                                                        <span class="strength-fill-bar-fill strength-fill-bar-fill--good" style="width: {{ $oSan > 0 ? round(($oFill / $oSan) * 100) : 0 }}%"></span>
                                                    </span>
                                                </span>
                                            </td>
                                            <td class="strength-col-num {{ $oVacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero' }}">{{ $formatNum($naibTotalRow['vacant'] ?? null) }}</td>
                                            <td class="strength-col-num">
                                                <span class="strength-filled-wrap">
                                                    <span>{{ $oPct }}%</span>
                                                    <span class="strength-fill-bar-track" aria-hidden="true">
                                                        <span class="strength-fill-bar-fill strength-fill-bar-fill--good" style="width: {{ $oSan > 0 ? round(($oFill / $oSan) * 100) : 0 }}%"></span>
                                                    </span>
                                                </span>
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

        @if($showGrandBar && $grandTotal !== [])
            <x-hrms.dashboard-strength-grand-bar :grand-total="$grandTotal" class="mt-4" />
        @endif
    </div>

    <script>
        (function () {
            function toggleStrength(key) {
                const header = document.querySelector('.strength-acc-header[data-key="' + key + '"]');
                const body = document.getElementById('strength-body-' + key);
                if (!header || !body) return;
                const isOpen = header.classList.contains('open');
                header.classList.toggle('open', !isOpen);
                header.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                body.style.display = isOpen ? 'none' : 'block';
            }
            window.toggleStrength = toggleStrength;
        })();
    </script>
</section>
