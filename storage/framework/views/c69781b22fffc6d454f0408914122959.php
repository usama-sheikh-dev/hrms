
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'dataset' => [],
    'colClass' => 'col-span-12',
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'dataset' => [],
    'colClass' => 'col-span-12',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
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
?>

<section <?php echo e($attributes->class(['hrms-sanctioned-strength', $colClass])); ?> aria-labelledby="hrms-ss-heading">
    <style>
        .strength-panel {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: auto;
            -moz-osx-font-smoothing: auto;
        }
        .strength-panel-header {
            margin-bottom: 1rem;
        }
        .strength-panel-header__title-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.35rem;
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
            gap: 0.625rem;
        }
        .strength-acc-row {
            border: 1px solid #e2e8f5;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 41, 0.04), 0 4px 16px rgba(15, 23, 41, 0.04);
            overflow: hidden;
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .strength-acc-row:has(.strength-acc-header.open) {
            border-color: #c5d9f5;
            box-shadow: 0 2px 8px rgba(24, 95, 165, 0.08), 0 8px 24px rgba(15, 23, 41, 0.06);
        }
        .strength-acc-header {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            padding: 1rem 1.125rem;
            cursor: pointer;
            user-select: none;
            background: linear-gradient(180deg, #fff 0%, #fafbfd 100%);
            border-bottom: 1px solid transparent;
            position: relative;
        }
        .strength-acc-header::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: transparent;
            border-radius: 14px 0 0 0;
            transition: background 0.2s ease;
        }
        .strength-acc-header:hover {
            background: linear-gradient(180deg, #fff 0%, #f4f7fc 100%);
        }
        .strength-acc-header.open {
            background: linear-gradient(180deg, #f8fbff 0%, #f0f5fc 100%);
            border-bottom-color: #e2eaf5;
        }
        .strength-acc-header.open::before {
            background: linear-gradient(180deg, #4b62be 0%, #185fa5 100%);
        }
        .strength-chevron {
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            font-size: 1.125rem;
            line-height: 1;
            color: #526080;
            background: #fff;
            border: 1px solid #e2e8f5;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 41, 0.04);
            transform: rotate(0deg);
        }
        .strength-acc-header.open .strength-chevron {
            transform: rotate(90deg);
            color: #185fa5;
            border-color: #c5d9f5;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(24, 95, 165, 0.1);
        }
        .strength-acc-header-text { flex: 1; min-width: 0; }
        .strength-acc-title {
            font-family: 'Outfit', system-ui, sans-serif;
            font-size: 15px;
            font-weight: 600;
            color: #0f1729;
            line-height: 1.3;
            letter-spacing: -0.01em;
        }
        .strength-acc-subtitle {
            margin-top: 0.2rem;
            font-size: 12px;
            font-weight: 500;
            color: #74767c;
            line-height: 1.45;
        }
        .strength-acc-pills {
            display: flex;
            flex-wrap: wrap;
            align-items: stretch;
            justify-content: flex-end;
            gap: 0.5rem;
            flex-shrink: 0;
        }
        .strength-pill {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 4.25rem;
            padding: 0.35rem 0.625rem;
            border-radius: 10px;
            background: #fff;
            border: 1px solid #e8ecf4;
            box-shadow: 0 1px 2px rgba(15, 23, 41, 0.03);
        }
        .strength-pill__lbl {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #94a3b8;
            line-height: 1.2;
        }
        .strength-pill__val {
            margin-top: 0.15rem;
            font-size: 14px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: #0f1729;
            line-height: 1.1;
        }
        .strength-pill-filled {
            background: linear-gradient(180deg, #f0fdf8 0%, #e1f5ee 100%);
            border-color: #b8e6d4;
        }
        .strength-pill-filled .strength-pill__lbl { color: #0f6e56; opacity: 0.85; }
        .strength-pill-filled .strength-pill__val { color: #0a5c44; }
        .strength-pill-vacant {
            background: linear-gradient(180deg, #fff8f5 0%, #faece7 100%);
            border-color: #f0cfc4;
        }
        .strength-pill-vacant .strength-pill__lbl { color: #993c1d; opacity: 0.85; }
        .strength-pill-vacant .strength-pill__val { color: #7a2f17; }
        .strength-pill-vacant-zero .strength-pill__val { color: #94a3b8; }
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
        .strength-pill-regular {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border-color: #dbe3ef;
        }
        .strength-pill-regular .strength-pill__lbl { color: #475569; opacity: 0.9; }
        .strength-pill-regular .strength-pill__val { color: #334155; }
        .strength-pill-deputation {
            background: linear-gradient(180deg, #f5f8ff 0%, #e8efff 100%);
            border-color: #cdd9f6;
        }
        .strength-pill-deputation .strength-pill__lbl { color: #3b4f7a; opacity: 0.9; }
        .strength-pill-deputation .strength-pill__val { color: #2a3f6b; }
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
        .strength-grand-bar {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem 1.25rem;
            margin-top: 1rem;
            padding: 1.125rem 1.375rem;
            border-radius: 14px;
            background: linear-gradient(135deg, #0f4d8c 0%, #185fa5 48%, #1e6bb8 100%);
            box-shadow: 0 4px 20px rgba(24, 95, 165, 0.25), inset 0 1px 0 rgba(255, 255, 255, 0.12);
        }
        @media (min-width: 640px) {
            .strength-grand-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (min-width: 992px) {
            .strength-grand-bar { grid-template-columns: repeat(5, minmax(0, 1fr)); }
        }
        .strength-grand-bar__item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            min-width: 0;
            padding-left: 0.75rem;
            border-left: 1px solid rgba(255, 255, 255, 0.15);
        }
        .strength-grand-bar__item:first-child { padding-left: 0; border-left: none; }
        .strength-grand-bar__label {
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            color: #a8d4f5;
        }
        .strength-grand-bar__value {
            font-family: 'Outfit', system-ui, sans-serif;
            font-size: 20px;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            color: #fff;
            line-height: 1.15;
            letter-spacing: -0.02em;
        }
        @media (max-width: 639px) {
            .strength-acc-header {
                flex-wrap: wrap;
                align-items: flex-start;
            }
            .strength-acc-pills {
                width: 100%;
                justify-content: flex-start;
                padding-left: 2.75rem;
            }
            .strength-inner-table .strength-col-bps,
            .strength-inner-table .strength-hide-bps-mobile { display: none; }
            .strength-grand-bar__item {
                padding-left: 0;
                border-left: none;
            }
        }
    </style>

    <div class="strength-panel">
        <header class="strength-panel-header" id="hrms-ss-heading">
            <div class="strength-panel-header__title-row">
                <h3 class="strength-panel-header__title"><?php echo e($sectionTitle); ?></h3>
            </div>
        </header>

        <div class="strength-accordion">
            
            <div class="strength-acc-row">
                <div class="strength-acc-header" data-key="mgmt" onclick="toggleStrength('mgmt')" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleStrength('mgmt');}">
                    <span class="strength-chevron" aria-hidden="true">›</span>
                    <div class="strength-acc-header-text">
                        <div class="strength-acc-title"><?php echo e(__('Officers & management posts')); ?></div>
                        <div class="strength-acc-subtitle"><?php echo e(__('Executive Director through Private Secretary · BPS 17 and above')); ?></div>
                    </div>
                    <div class="strength-acc-pills">
                        <span class="strength-pill"><span class="strength-pill__lbl"><?php echo e(__('Sanctioned')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($mgmtPillSan)); ?></span></span>
                        <span class="strength-pill strength-pill-regular"><span class="strength-pill__lbl"><?php echo e(__('Regular')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($mgmtPillReg)); ?></span></span>
                        <span class="strength-pill strength-pill-deputation"><span class="strength-pill__lbl"><?php echo e(__('Deputation')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($mgmtPillDep)); ?></span></span>
                        <span class="strength-pill strength-pill-filled"><span class="strength-pill__lbl"><?php echo e(__('Filled')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($mgmtPillFill)); ?></span></span>
                        <span class="strength-pill <?php echo e($mgmtPillVac > 0 ? 'strength-pill-vacant' : 'strength-pill-vacant-zero'); ?>"><span class="strength-pill__lbl"><?php echo e(__('Vacant')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($mgmtPillVac)); ?></span></span>
                    </div>
                </div>
                <div class="strength-acc-body" id="strength-body-mgmt" style="display:none">
                    <div class="strength-table-card strength-table-card--scroll">
                        <div class="strength-inner-table-scroll">
                            <table class="strength-inner-table strength-inner-table--cadre">
                                <thead>
                                    <tr>
                                        <th scope="col" class="strength-col-num strength-col-hash"><?php echo e(__('#')); ?></th>
                                        <th scope="col" class="strength-col-post"><?php echo e(__('Post')); ?></th>
                                        <th scope="col" class="strength-col-bps strength-hide-bps-mobile strength-col-bps"><?php echo e(__('BPS')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-san"><?php echo e(__('Sanctioned')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-reg"><?php echo e(__('Regular')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-dep"><?php echo e(__('Deputation')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-fill"><?php echo e(__('Filled')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-vac"><?php echo e(__('Vacant')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $managementRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $vacant = (int) ($row['vacant'] ?? 0);
                                        $rowSan = (int) ($row['sanctioned'] ?? 0);
                                        $rowFill = (int) ($row['filled'] ?? 0);
                                        $rowFillPct = $rowSan > 0 ? (int) round(($rowFill / $rowSan) * 100) : 0;
                                    ?>
                                    <tr class="strength-data-row">
                                        <td class="strength-col-num"><span class="strength-serial"><?php echo e($row['serial'] ?? ''); ?></span></td>
                                        <td class="strength-col-post"><?php echo e($row['postName'] ?? '—'); ?></td>
                                        <td class="strength-col-bps strength-hide-bps-mobile"><span class="strength-bps-badge"><?php echo e($row['bps'] ?? '—'); ?></span></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($row['sanctioned'] ?? null)); ?></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($row['regular'] ?? null)); ?></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($row['deputation'] ?? null)); ?></td>
                                        <td class="strength-col-num">
                                            <span class="strength-filled-wrap">
                                                <span><?php echo e($formatNum($row['filled'] ?? null)); ?></span>
                                                <span class="strength-fill-bar-track" aria-hidden="true">
                                                    <span class="strength-fill-bar-fill <?php echo e($rowFillPct >= 70 ? 'strength-fill-bar-fill--good' : 'strength-fill-bar-fill--low'); ?>" style="width: <?php echo e($rowSan > 0 ? round(($rowFill / $rowSan) * 100) : 0); ?>%"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="strength-col-num <?php echo e($vacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero'); ?>"><?php echo e($formatNum($row['vacant'] ?? null)); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                </tbody>
                            </table>
                        </div>
                        <!--[if BLOCK]><![endif]--><?php if($managementTotal): ?>
                            <?php
                                $totalVacant = (int) ($managementTotal['vacant'] ?? 0);
                                $totalSan = (int) ($managementTotal['sanctioned'] ?? 0);
                                $totalFill = (int) ($managementTotal['filled'] ?? 0);
                                $totalFillPct = $totalSan > 0 ? (int) round(($totalFill / $totalSan) * 100) : 0;
                            ?>
                            <table class="strength-inner-table strength-inner-table--cadre strength-inner-table--foot">
                                <tbody>
                                    <tr class="strength-row-total">
                                        <td class="strength-col-post" colspan="2"><?php echo e($managementTotal['postName'] ?? __('Total')); ?></td>
                                        <td class="strength-hide-bps-mobile"></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($managementTotal['sanctioned'] ?? null)); ?></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($managementTotal['regular'] ?? null)); ?></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($managementTotal['deputation'] ?? null)); ?></td>
                                        <td class="strength-col-num">
                                            <span class="strength-filled-wrap">
                                                <span><?php echo e($formatNum($managementTotal['filled'] ?? null)); ?></span>
                                                <span class="strength-fill-bar-track" aria-hidden="true">
                                                    <span class="strength-fill-bar-fill <?php echo e($totalFillPct >= 70 ? 'strength-fill-bar-fill--good' : 'strength-fill-bar-fill--low'); ?>" style="width: <?php echo e($totalSan > 0 ? round(($totalFill / $totalSan) * 100) : 0); ?>%"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="strength-col-num <?php echo e($totalVacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero'); ?>"><?php echo e($formatNum($managementTotal['vacant'] ?? null)); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </div>
            </div>

            
            <div class="strength-acc-row">
                <div class="strength-acc-header" data-key="support" onclick="toggleStrength('support')" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleStrength('support');}">
                    <span class="strength-chevron" aria-hidden="true">›</span>
                    <div class="strength-acc-header-text">
                        <div class="strength-acc-title"><?php echo e(__('Administrative & support staff')); ?></div>
                        <div class="strength-acc-subtitle"><?php echo e(__('Assistant Private Secretary through Sanitary Workers · BPS 16 and below')); ?></div>
                    </div>
                    <div class="strength-acc-pills">
                        <span class="strength-pill"><span class="strength-pill__lbl"><?php echo e(__('Sanctioned')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($supportPillSan)); ?></span></span>
                        <span class="strength-pill strength-pill-regular"><span class="strength-pill__lbl"><?php echo e(__('Regular')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($supportPillReg)); ?></span></span>
                        <span class="strength-pill strength-pill-deputation"><span class="strength-pill__lbl"><?php echo e(__('Deputation')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($supportPillDep)); ?></span></span>
                        <span class="strength-pill strength-pill-filled"><span class="strength-pill__lbl"><?php echo e(__('Filled')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($supportPillFill)); ?></span></span>
                        <span class="strength-pill <?php echo e($supportPillVac > 0 ? 'strength-pill-vacant' : 'strength-pill-vacant-zero'); ?>"><span class="strength-pill__lbl"><?php echo e(__('Vacant')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($supportPillVac)); ?></span></span>
                    </div>
                </div>
                <div class="strength-acc-body" id="strength-body-support" style="display:none">
                    <div class="strength-table-card strength-table-card--scroll">
                        <div class="strength-inner-table-scroll">
                            <table class="strength-inner-table strength-inner-table--cadre">
                                <thead>
                                    <tr>
                                        <th scope="col" class="strength-col-num strength-col-hash"><?php echo e(__('#')); ?></th>
                                        <th scope="col" class="strength-col-post"><?php echo e(__('Post')); ?></th>
                                        <th scope="col" class="strength-col-bps strength-hide-bps-mobile strength-col-bps"><?php echo e(__('BPS')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-san"><?php echo e(__('Sanctioned')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-reg"><?php echo e(__('Regular')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-dep"><?php echo e(__('Deputation')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-fill"><?php echo e(__('Filled')); ?></th>
                                        <th scope="col" class="strength-col-num strength-col-vac"><?php echo e(__('Vacant')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $supportRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $vacant = (int) ($row['vacant'] ?? 0);
                                        $rowSan = (int) ($row['sanctioned'] ?? 0);
                                        $rowFill = (int) ($row['filled'] ?? 0);
                                        $rowFillPct = $rowSan > 0 ? (int) round(($rowFill / $rowSan) * 100) : 0;
                                    ?>
                                    <tr class="strength-data-row">
                                        <td class="strength-col-num"><span class="strength-serial"><?php echo e($row['serial'] ?? ''); ?></span></td>
                                        <td class="strength-col-post"><?php echo e($row['postName'] ?? '—'); ?></td>
                                        <td class="strength-col-bps strength-hide-bps-mobile"><span class="strength-bps-badge"><?php echo e($row['bps'] ?? '—'); ?></span></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($row['sanctioned'] ?? null)); ?></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($row['regular'] ?? null)); ?></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($row['deputation'] ?? null)); ?></td>
                                        <td class="strength-col-num">
                                            <span class="strength-filled-wrap">
                                                <span><?php echo e($formatNum($row['filled'] ?? null)); ?></span>
                                                <span class="strength-fill-bar-track" aria-hidden="true">
                                                    <span class="strength-fill-bar-fill <?php echo e($rowFillPct >= 70 ? 'strength-fill-bar-fill--good' : 'strength-fill-bar-fill--low'); ?>" style="width: <?php echo e($rowSan > 0 ? round(($rowFill / $rowSan) * 100) : 0); ?>%"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="strength-col-num <?php echo e($vacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero'); ?>"><?php echo e($formatNum($row['vacant'] ?? null)); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                </tbody>
                            </table>
                        </div>
                        <!--[if BLOCK]><![endif]--><?php if($supportTotal): ?>
                            <?php
                                $totalVacant = (int) ($supportTotal['vacant'] ?? 0);
                                $totalSan = (int) ($supportTotal['sanctioned'] ?? 0);
                                $totalFill = (int) ($supportTotal['filled'] ?? 0);
                                $totalFillPct = $totalSan > 0 ? (int) round(($totalFill / $totalSan) * 100) : 0;
                            ?>
                            <table class="strength-inner-table strength-inner-table--cadre strength-inner-table--foot">
                                <tbody>
                                    <tr class="strength-row-total">
                                        <td class="strength-col-post" colspan="2"><?php echo e($supportTotal['postName'] ?? __('Total')); ?></td>
                                        <td class="strength-hide-bps-mobile"></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($supportTotal['sanctioned'] ?? null)); ?></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($supportTotal['regular'] ?? null)); ?></td>
                                        <td class="strength-col-num"><?php echo e($formatNum($supportTotal['deputation'] ?? null)); ?></td>
                                        <td class="strength-col-num">
                                            <span class="strength-filled-wrap">
                                                <span><?php echo e($formatNum($supportTotal['filled'] ?? null)); ?></span>
                                                <span class="strength-fill-bar-track" aria-hidden="true">
                                                    <span class="strength-fill-bar-fill <?php echo e($totalFillPct >= 70 ? 'strength-fill-bar-fill--good' : 'strength-fill-bar-fill--low'); ?>" style="width: <?php echo e($totalSan > 0 ? round(($totalFill / $totalSan) * 100) : 0); ?>%"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="strength-col-num <?php echo e($totalVacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero'); ?>"><?php echo e($formatNum($supportTotal['vacant'] ?? null)); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </div>
            </div>

            
            <!--[if BLOCK]><![endif]--><?php if($naibQasidRows !== []): ?>
                <div class="strength-acc-row">
                    <div class="strength-acc-header" data-key="naib" onclick="toggleStrength('naib')" role="button" tabindex="0" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleStrength('naib');}">
                        <span class="strength-chevron" aria-hidden="true">›</span>
                        <div class="strength-acc-header-text">
                            <div class="strength-acc-title"><?php echo e(__('Naib Qasid (BPS 1–3) — HQ & regional offices')); ?></div>
                            <div class="strength-acc-subtitle"><?php echo e(__('Location-wise sanctioned, filled, and vacant messenger/attendant posts at NAVTTC headquarters and regional offices')); ?></div>
                        </div>
                        <div class="strength-acc-pills">
                            <span class="strength-pill"><span class="strength-pill__lbl"><?php echo e(__('Sanctioned')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($naibPillSan)); ?></span></span>
                            <span class="strength-pill strength-pill-filled"><span class="strength-pill__lbl"><?php echo e(__('Filled')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($naibPillFill)); ?></span></span>
                            <span class="strength-pill <?php echo e($naibPillVac > 0 ? 'strength-pill-vacant' : 'strength-pill-vacant-zero'); ?>"><span class="strength-pill__lbl"><?php echo e(__('Vacant')); ?></span><span class="strength-pill__val"><?php echo e($formatNum($naibPillVac)); ?></span></span>
                        </div>
                    </div>
                    <div class="strength-acc-body" id="strength-body-naib" style="display:none">
                        <div class="strength-table-card strength-table-card--scroll">
                            <div class="strength-inner-table-scroll">
                                <table class="strength-inner-table strength-inner-table--naib">
                                    <thead>
                                        <tr>
                                            <th scope="col" class="strength-col-post"><?php echo e(__('NAVTTC location')); ?></th>
                                            <th scope="col" class="strength-col-num strength-col-san"><?php echo e(__('Sanctioned')); ?></th>
                                            <th scope="col" class="strength-col-num strength-col-fill"><?php echo e(__('Filled')); ?></th>
                                            <th scope="col" class="strength-col-num strength-col-vac"><?php echo e(__('Vacant')); ?></th>
                                            <th scope="col" class="strength-col-num strength-col-rate"><?php echo e(__('Fill rate')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $naibDataRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $officeRow): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $oSan = (int) ($officeRow['sanctioned'] ?? 0);
                                            $oFill = (int) ($officeRow['filled'] ?? 0);
                                            $oPct = $oSan > 0 ? (int) round(($oFill / $oSan) * 100) : 0;
                                            $oVacant = (int) ($officeRow['vacant'] ?? 0);
                                        ?>
                                        <tr class="strength-data-row">
                                            <td class="strength-col-post"><?php echo e($officeRow['office'] ?? '—'); ?></td>
                                            <td class="strength-col-num"><?php echo e($formatNum($officeRow['sanctioned'] ?? null)); ?></td>
                                            <td class="strength-col-num">
                                                <span class="strength-filled-wrap">
                                                    <span><?php echo e($formatNum($officeRow['filled'] ?? null)); ?></span>
                                                    <span class="strength-fill-bar-track" aria-hidden="true">
                                                        <span class="strength-fill-bar-fill strength-fill-bar-fill--good" style="width: <?php echo e($oSan > 0 ? round(($oFill / $oSan) * 100) : 0); ?>%"></span>
                                                    </span>
                                                </span>
                                            </td>
                                            <td class="strength-col-num <?php echo e($oVacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero'); ?>"><?php echo e($formatNum($officeRow['vacant'] ?? null)); ?></td>
                                            <td class="strength-col-num">
                                                <span class="strength-filled-wrap">
                                                    <span><?php echo e($oPct); ?>%</span>
                                                    <span class="strength-fill-bar-track" aria-hidden="true">
                                                        <span class="strength-fill-bar-fill strength-fill-bar-fill--good" style="width: <?php echo e($oSan > 0 ? round(($oFill / $oSan) * 100) : 0); ?>%"></span>
                                                    </span>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                    </tbody>
                                </table>
                            </div>
                            <!--[if BLOCK]><![endif]--><?php if($naibTotalRow): ?>
                                <?php
                                    $oSan = (int) ($naibTotalRow['sanctioned'] ?? 0);
                                    $oFill = (int) ($naibTotalRow['filled'] ?? 0);
                                    $oPct = $oSan > 0 ? (int) round(($oFill / $oSan) * 100) : 0;
                                    $oVacant = (int) ($naibTotalRow['vacant'] ?? 0);
                                ?>
                                <table class="strength-inner-table strength-inner-table--naib strength-inner-table--foot">
                                    <tbody>
                                        <tr class="strength-row-total">
                                            <td class="strength-col-post"><?php echo e($naibTotalRow['office'] ?? __('Total')); ?></td>
                                            <td class="strength-col-num"><?php echo e($formatNum($naibTotalRow['sanctioned'] ?? null)); ?></td>
                                            <td class="strength-col-num">
                                                <span class="strength-filled-wrap">
                                                    <span><?php echo e($formatNum($naibTotalRow['filled'] ?? null)); ?></span>
                                                    <span class="strength-fill-bar-track" aria-hidden="true">
                                                        <span class="strength-fill-bar-fill strength-fill-bar-fill--good" style="width: <?php echo e($oSan > 0 ? round(($oFill / $oSan) * 100) : 0); ?>%"></span>
                                                    </span>
                                                </span>
                                            </td>
                                            <td class="strength-col-num <?php echo e($oVacant > 0 ? 'strength-vacant-pos' : 'strength-vacant-zero'); ?>"><?php echo e($formatNum($naibTotalRow['vacant'] ?? null)); ?></td>
                                            <td class="strength-col-num">
                                                <span class="strength-filled-wrap">
                                                    <span><?php echo e($oPct); ?>%</span>
                                                    <span class="strength-fill-bar-track" aria-hidden="true">
                                                        <span class="strength-fill-bar-fill strength-fill-bar-fill--good" style="width: <?php echo e($oSan > 0 ? round(($oFill / $oSan) * 100) : 0); ?>%"></span>
                                                    </span>
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                    </div>
                </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>

        <!--[if BLOCK]><![endif]--><?php if($grandTotal !== []): ?>
            <div class="strength-grand-bar">
                <div class="strength-grand-bar__item">
                    <span class="strength-grand-bar__label"><?php echo e(__('Sanctioned')); ?></span>
                    <span class="strength-grand-bar__value"><?php echo e($formatNum($grandTotal['sanctioned'] ?? null)); ?></span>
                </div>
                <div class="strength-grand-bar__item">
                    <span class="strength-grand-bar__label"><?php echo e(__('Regular')); ?></span>
                    <span class="strength-grand-bar__value"><?php echo e($formatNum($grandTotal['regular'] ?? null)); ?></span>
                </div>
                <div class="strength-grand-bar__item">
                    <span class="strength-grand-bar__label"><?php echo e(__('Deputation')); ?></span>
                    <span class="strength-grand-bar__value"><?php echo e($formatNum($grandTotal['deputation'] ?? null)); ?></span>
                </div>
                <div class="strength-grand-bar__item">
                    <span class="strength-grand-bar__label"><?php echo e(__('Filled')); ?></span>
                    <span class="strength-grand-bar__value"><?php echo e($formatNum($grandTotal['filled'] ?? null)); ?></span>
                </div>
                <div class="strength-grand-bar__item">
                    <span class="strength-grand-bar__label"><?php echo e(__('Vacant')); ?></span>
                    <span class="strength-grand-bar__value"><?php echo e($formatNum($grandTotal['vacant'] ?? null)); ?></span>
                </div>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>

    <script>
        (function () {
            function toggleStrength(key) {
                const header = document.querySelector('.strength-acc-header[data-key="' + key + '"]');
                const body = document.getElementById('strength-body-' + key);
                if (!header || !body) return;
                const isOpen = header.classList.contains('open');
                header.classList.toggle('open', !isOpen);
                body.style.display = isOpen ? 'none' : 'block';
            }
            window.toggleStrength = toggleStrength;
        })();
    </script>
</section>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/dashboard-sanctioned-strength-table.blade.php ENDPATH**/ ?>