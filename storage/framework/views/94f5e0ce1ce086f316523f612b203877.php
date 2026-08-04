<?php $__env->startPush('styles'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/assets/scss/pages/nvqf-dashboard.scss'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('build/assets/libs/swiper/swiper-bundle.min.css')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        .page:has(#nvqf-dashboard-root) { justify-content: flex-start !important; }
        .page:has(#nvqf-dashboard-root) .main-content.app-content,
        .main-content.app-content:has(#nvqf-dashboard-root) {
            padding-bottom: 0 !important;
            margin-bottom: 0 !important;
            min-height: 0 !important;
            height: auto !important;
            flex: 0 0 auto !important;
        }
        .main-content .container-fluid#nvqf-dashboard-root,
        #nvqf-dashboard-root.container-fluid {
            padding-bottom: 1rem !important;
            margin-bottom: 0 !important;
            min-height: 0 !important;
            height: auto !important;
        }
        .page:has(#nvqf-dashboard-root) > footer,
        .page:has(#nvqf-dashboard-root) > footer.mt-auto {
            margin-top: 1.25rem !important;
        }
        /* Equal-height metrics row (Admin / Director / AD): donuts + budget/deputation stack */
        #nvqf-dashboard-root .hrms-metrics-equal-row {
            align-items: stretch;
        }
        /* Keep Key Metrics KPI row stable (avoid full-width single card if Swiper resets) */
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-wrapper {
            display: flex;
        }
        #nvqf-dashboard-root .dashboard-cards-swiper .swiper-slide {
            height: auto;
            box-sizing: border-box;
        }
        @media (min-width: 1200px) {
            #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-wrapper {
                display: grid !important;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 14px;
                transform: none !important;
            }
            #nvqf-dashboard-root .dashboard-cards-swiper:not(.swiper-initialized) .swiper-slide {
                width: auto !important;
                margin: 0 !important;
            }
        }
        #nvqf-dashboard-root .hrms-metrics-equal-row > [class*="col-span"] {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        #nvqf-dashboard-root .hrms-metrics-equal-row > [class*="col-span"] > .box.hrms-metrics-equal-card,
        #nvqf-dashboard-root .hrms-metrics-equal-row .hrms-budget-column-stack {
            flex: 1 1 auto;
            width: 100%;
            min-height: 380px; /* header + chart(232) + footer — same for every portal */
            height: 100%;
        }
        #nvqf-dashboard-root .hrms-budget-column-stack {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-self: stretch;
        }
        #nvqf-dashboard-root .hrms-budget-column-stack > .box {
            flex: 1 1 0;
            min-height: 0;
            margin-bottom: 0 !important;
            display: flex;
            flex-direction: column;
        }
        #nvqf-dashboard-root .hrms-budget-column-stack > .box > .box-body {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
        }
        #nvqf-dashboard-root .hrms-ad-deputation-card {
            height: 100%;
            min-height: 0;
            flex: 1 1 auto;
        }
        #nvqf-dashboard-root .hrms-ad-deputation-spark {
            width: 100% !important;
            max-width: 100%;
            margin-inline-start: 0;
        }
        #nvqf-dashboard-root .hrms-ad-deputation-spark .apexcharts-canvas {
            margin-inline-start: 0 !important;
        }
        #nvqf-dashboard-root .hrms-budget-trend-chart {
            width: 140px;
            min-width: 120px;
            min-height: 70px;
            margin-inline-end: 0.5rem;
            align-self: flex-end;
        }
        #nvqf-dashboard-root .hrms-budget-trend-chart .apexcharts-canvas {
            margin-inline-start: 0 !important;
        }
        #nvqf-dashboard-root .hrms-budget-card-balance-label {
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.2;
            color: inherit;
        }
        #nvqf-dashboard-root .hrms-budget-card-mask-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.2;
            padding-bottom: 0.25rem;
        }
    </style>
<?php $__env->stopPush(); ?>

    <!-- Start::app-content -->
    <div class="main-content app-content mt-3">
        <div class="container-fluid nvqf-dashboard nvqf-ref-ui" id="nvqf-dashboard-root">
            <div id="hrms-dashboard-wire-anchor" class="hidden" data-wire-id="<?php echo e($this->getId()); ?>" aria-hidden="true"></div>
            <?php echo $__env->make('filament.resources.dashboard.partials.hrms-dashboard-filter-panel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php
                $userRole = $this->getUserRole();
                $isConvenorOrAssessor = in_array($userRole, ['INST_REG_CONVENOR', 'INST_REG_ASSESSOR'], true);
                $visitStats = $userRole === 'INST_REG_CONVENOR' ? $this->getVisitStats() : [];
                $assessorVisitStats = $userRole === 'INST_REG_ASSESSOR' ? $this->getAssessorVisitStats() : [];
                $provinceData = [];
                $instituteDistrictWiseFromDb = ['instituteDistrictWise' => [], 'instituteDivisionWise' => []];
                $instituteDistrictWiseZero = ['instituteDistrictWise' => [], 'instituteDivisionWise' => []];
                $registrationTrends = [];
                $visitStatus = [];
                $appTypeDistribution = [];
                $regionalDistribution = [];
                $dashboardApplicationsTotal = 0;
                $feeCollectionTrends = [];
                $qabPerformanceOverview = [];
                $widgetInstitutesMetrics = ['govt' => 0, 'private' => 0, 'total' => 0];
                $widgetCertificatesMetrics = ['registration' => 0, 'affiliation' => 0, 'pending' => 0, 'total' => 0];
                $widgetFeeChallansMetrics = ['paid' => 0, 'pending' => 0, 'total' => 0];
                $dashboardPalettePresets = config('dashboard-palette.presets', []);
                $dashboardPaletteDefaultId = config('dashboard-palette.default_palette_id', 'forest');
                $dashboardPaletteForJs = collect($dashboardPalettePresets)->mapWithKeys(function ($preset, $id) {
                    return [$id => ['id' => $id, 'label' => $preset['name'] ?? $id, 'colors' => $preset['colors'] ?? []]];
                })->all();
                $defaultColors = $dashboardPalettePresets[$dashboardPaletteDefaultId]['colors'] ?? ['#5c67f7', '#e354d4'];
                $registrationGeoData = $registrationGeoData ?? $this->registrationGeoData ?? [];
                $registrationGradeDistributionDemo = [];
                $registrationNvqfLevelWiseDemo = [];
                $registrationTradeWiseDemo = [];
            ?>
            <script>
            window.nvqfPalettePresets = <?php echo json_encode($dashboardPaletteForJs, 15, 512) ?>;
            window.nvqfDefaultPaletteId = <?php echo json_encode($dashboardPaletteDefaultId, 15, 512) ?>;
            </script>
            <script>
            (function(){var s=localStorage.getItem('nvqf-dashboard-text-scale')||'100';var v=['90','100','112','125'].includes(s)?s:'100';var r=document.getElementById('nvqf-dashboard-root');if(r)r.classList.add('nvqf-text-scale-'+v);})();
            </script>
            <script>
            (function(){
                var key='nvqf-dashboard-color-palette',customKey='nvqf-dashboard-custom-colors';
                var presets=window.nvqfPalettePresets||{};var defaultId=window.nvqfDefaultPaletteId||'forest';
                var presetsFlat={};Object.keys(presets).forEach(function(k){presetsFlat[k]=presets[k].colors;});if(!presetsFlat[defaultId])presetsFlat[defaultId]=presetsFlat.default||['#5c67f7','#e354d4','#ff8e6f','#0ca3e7','#fe5454','#10b981','#f59e0b','#6366f1'];
                function hexToRgb(h){if(!h)return '92, 103, 247';var m=h.match(/^#?([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/);if(!m)return '92, 103, 247';return [parseInt(m[1],16),parseInt(m[2],16),parseInt(m[3],16)].join(', ');}
                var stored=localStorage.getItem(key)||defaultId;var colors=stored==='custom'?(function(){try{var raw=localStorage.getItem(customKey);var c=raw?JSON.parse(raw):[];var f=presetsFlat[defaultId]||presetsFlat.default;if(!c.length)return f;var out=c.slice(0,8).map(function(x){return /^#[0-9A-Fa-f]{6}$/.test(x)?x:f[0];});while(out.length<8)out.push(f[out.length%f.length]);return out;}catch(e){return presetsFlat[defaultId]||presetsFlat.default;}})():(presetsFlat[stored]||presetsFlat[defaultId]);
                var root=document.getElementById('nvqf-dashboard-root');if(root&&colors.length){var p=colors[0],pr=hexToRgb(p);root.style.setProperty('--nvqf-palette-primary',p);root.style.setProperty('--nvqf-palette-primary-rgb',pr);for(var i=0;i<8;i++){root.style.setProperty('--nvqf-palette-'+(i+1),colors[i]||p);root.style.setProperty('--nvqf-palette-'+(i+1)+'-rgb',hexToRgb(colors[i]||p));}}
            })();
            </script>
            <style>
                /* Province map summary box corner behavior */
                #nvqf-dashboard-root .province-map-summary-box {
                    border-top-right-radius: 16px !important;
                    border-top-left-radius: 16px !important;
                    border-bottom-right-radius: 16px !important;
                }
                #nvqf-dashboard-root .province-map-box {
                    border-bottom-right-radius: 16px !important;
                    border-bottom-left-radius: 16px !important;
                    border-top-left-radius: 16px !important;
                }
                #nvqf-dashboard-root #province-map-summary-chart .apexcharts-legend {
                    display: none !important;
                }
                /* District drill-down: chart/table viewport matches province map canvas; overflow scrolls */
                #nvqf-dashboard-root .province-map-summary-chart-scroll--active {
                    overflow-y: auto !important;
                    overflow-x: hidden !important;
                    scrollbar-width: thin;
                    scrollbar-color: #6b7280 #e5e7eb;
                }
                #nvqf-dashboard-root .province-map-summary-chart-scroll--active::-webkit-scrollbar {
                    width: 8px;
                }
                #nvqf-dashboard-root .province-map-summary-chart-scroll--active::-webkit-scrollbar-track {
                    background: #e5e7eb;
                    border-radius: 8px;
                }
                #nvqf-dashboard-root .province-map-summary-chart-scroll--active::-webkit-scrollbar-thumb {
                    background: #6b7280;
                    border-radius: 8px;
                }
                #nvqf-dashboard-root .province-map-summary-table-wrap.province-map-summary-table-wrap--district {
                    overflow-y: auto !important;
                    scrollbar-width: thin;
                    scrollbar-color: #6b7280 #e5e7eb;
                }
                #nvqf-dashboard-root .province-map-summary-table-wrap {
                    overflow-x: auto !important;
                    scrollbar-width: auto;
                    scrollbar-color: #6b7280 #e5e7eb;
                }
                #nvqf-dashboard-root .province-map-summary-table-wrap::-webkit-scrollbar {
                    height: 10px;
                }
                #nvqf-dashboard-root .province-map-summary-table-wrap::-webkit-scrollbar-track {
                    background: #e5e7eb;
                    border-radius: 10px;
                }
                #nvqf-dashboard-root .province-map-summary-table-wrap::-webkit-scrollbar-thumb {
                    background: #6b7280;
                    border-radius: 10px;
                }
                /* Date range input: match height of form-select (e.g. filter-qab) */
                #nvqf-dashboard-root #filter-daterange,
                #nvqf-dashboard-root .nvqf-daterange-input,
                #nvqf-dashboard-root input.flatpickr-input {
                    height: 42px !important;
                    min-height: 42px !important;
                }
                /* Desktop/xxl: remove left-side corners */
                @media (max-width: 1200px) {
                    #nvqf-dashboard-root .province-map-summary-box {
                        border-top-left-radius: 0 !important;
                        border-top-right-radius: 0 !important;
                        border-bottom-left-radius: 16px !important;
                    }
                    #nvqf-dashboard-root .province-map-box {
                        border-top-right-radius: 16px !important;
                        border-bottom-left-radius: 0 !important;
                        border-bottom-right-radius: 0 !important;
                    }
                }
                @media (min-width: 1400px) {
                    #nvqf-dashboard-root .province-map-summary-box {
                        border-top-left-radius: 0 !important;
                        border-bottom-left-radius: 0 !important;
                    }
                    #nvqf-dashboard-root .province-map-box {
                        border-top-right-radius: 0 !important;
                        border-bottom-right-radius: 0 !important;
                    }
                }
                /* Center: Institutes / Assessors / Convenors (override .ti-custom-table th { text-start }) */
                #nvqf-dashboard-root #province-institutes-assessors-convenors-table thead th.text-center,
                #nvqf-dashboard-root #province-institutes-assessors-convenors-table tbody td.text-center,
                #nvqf-dashboard-root #registration-trends-table thead th.text-center,
                #nvqf-dashboard-root #registration-trends-table tbody td.text-center,
                #nvqf-dashboard-root #fee-collection-trends-table thead th.text-center,
                #nvqf-dashboard-root #fee-collection-trends-table tbody td.text-center,
                #nvqf-dashboard-root #qab-performance-overview-table thead th.text-center,
                #nvqf-dashboard-root #qab-performance-overview-table tbody td.text-center {
                    text-align: center !important;
                }
                /* Leave Trends: allow Apex tooltip above the plot; scroll legend / wide charts */
                #nvqf-dashboard-root .leave-trends-box {
                    overflow: visible !important;
                }
                #nvqf-dashboard-root .leave-trends-box-body,
                #nvqf-dashboard-root .leave-trends-box .cedefop-bar-block,
                #nvqf-dashboard-root #qab-performance-overview-chart-view {
                    overflow: visible !important;
                }
                #nvqf-dashboard-root .leave-trends-chart-scroll {
                    position: relative;
                    overflow: visible;
                }
                #nvqf-dashboard-root .leave-trends-chart-scroll--x {
                    overflow-x: auto;
                    overflow-y: hidden;
                    padding-bottom: 0.25rem;
                    -webkit-overflow-scrolling: touch;
                    scrollbar-width: thin;
                }
                #nvqf-dashboard-root .leave-trends-chart .apexcharts-canvas,
                #nvqf-dashboard-root .leave-trends-chart .apexcharts-svg {
                    overflow: visible !important;
                }
                #nvqf-dashboard-root .leave-trends-chart .apexcharts-tooltip {
                    z-index: 70 !important;
                    opacity: 1 !important;
                    pointer-events: none;
                }
                #nvqf-dashboard-root .leave-trends-chart .apexcharts-tooltip.apexcharts-active {
                    opacity: 1 !important;
                }
                #nvqf-dashboard-root .leave-trends-chart .apexcharts-xaxistooltip,
                #nvqf-dashboard-root .leave-trends-chart .apexcharts-yaxistooltip {
                    z-index: 71 !important;
                }
                #nvqf-dashboard-root .leave-trends-chart .apexcharts-legend {
                    max-height: 64px;
                    overflow-x: hidden !important;
                    overflow-y: auto !important;
                    flex-wrap: wrap !important;
                    scrollbar-width: thin;
                    padding: 0 4px;
                }
                /* Center: ISCED Wise Enrollment — Enrollment column (overrides td.text-end from cached JS) */
                #nvqf-dashboard-root #isced-table thead th:nth-child(2),
                #nvqf-dashboard-root #isced-table tbody td:nth-child(2) {
                    text-align: center !important;
                }
                /* Align numeric table headers with right-aligned body cells (override .ti-custom-table th text-start) */
                #nvqf-dashboard-root #district-top15-table thead th.text-end,
                #nvqf-dashboard-root #cbt-qualification-top15-table thead th.text-end,
                #nvqf-dashboard-root #rpl-qualification-top15-table thead th.text-end,
                #nvqf-dashboard-root #age-distribution-table thead th.text-end {
                    text-align: right;
                }
            </style>

            
            <div class="hidden">
                <div class="relative nvqf-color-palette-control overflow-visible">
                    <button type="button"
                            id="nvqf-color-palette-trigger"
                            class="ti-btn ti-btn-soft-primary ti-btn-sm gap-1"
                            aria-label="Colour palette"
                            aria-expanded="false"
                            title="Colour palette"
                            onclick="(function(e){var d=document.getElementById('nvqf-color-palette-dropdown');var t=document.getElementById('nvqf-color-palette-trigger');if(d){var h=d.classList.contains('hidden');d.classList.toggle('hidden',!h);d.setAttribute('aria-hidden',h?'false':'true');if(t)t.setAttribute('aria-expanded',h?'true':'false');}e.preventDefault();e.stopPropagation();})(event)">
                        <i class="ri-palette-line text-lg"></i>
                        <span class="hidden sm:inline">Colour</span>
                        <i class="ri-arrow-down-s-line text-sm"></i>
                    </button>
                    <div id="nvqf-color-palette-dropdown"
                         class="absolute right-0 top-full mt-1 z-[100] min-w-[220px] rounded-lg border border-defaultborder dark:border-defaultborder/20 bg-body shadow-lg py-2 hidden"
                         role="menu"
                         aria-hidden="true">
                        <div class="px-3 py-2 border-b border-defaultborder dark:border-defaultborder/20">
                            <span class="text-sm font-medium text-defaulttextcolor dark:text-defaulttextcolor/90">Colour palette</span>
                        </div>
                        <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $dashboardPalettePresets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $paletteId => $palette): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button type="button" class="nvqf-palette-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-palette-id="<?php echo e($paletteId); ?>">
                            <span><?php echo e($palette['name'] ?? $paletteId); ?></span>
                            <i class="ri-check-line nvqf-palette-check <?php echo e($paletteId === $dashboardPaletteDefaultId ? 'text-primary' : 'opacity-0'); ?>" data-palette-id="<?php echo e($paletteId); ?>"></i>
                        </button>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                        <!-- <div class="px-3 py-2 border-t border-defaultborder dark:border-defaultborder/20 mt-1">
                            <span class="text-xs font-medium text-textmuted dark:text-textmuted/70 block mb-2">Custom colours</span>
                            <div class="flex gap-2 items-center mb-2">
                                <label class="text-xs text-defaulttextcolor dark:text-defaulttextcolor/80">Primary</label>
                                <input type="color" id="nvqf-custom-primary" class="h-8 w-10 rounded border border-defaultborder dark:border-defaultborder/20 cursor-pointer" value="<?php echo e($defaultColors[0] ?? '#5c67f7'); ?>" title="Primary">
                            </div>
                            <div class="flex gap-2 items-center mb-2">
                                <label class="text-xs text-defaulttextcolor dark:text-defaulttextcolor/80">Secondary</label>
                                <input type="color" id="nvqf-custom-secondary" class="h-8 w-10 rounded border border-defaultborder dark:border-defaultborder/20 cursor-pointer" value="<?php echo e($defaultColors[1] ?? '#e354d4'); ?>" title="Secondary">
                            </div>
                            <button type="button" id="nvqf-palette-apply-custom" class="ti-btn ti-btn-primary ti-btn-sm w-full">Apply custom</button>
                        </div>
                        <div class="px-3 py-2 border-t border-defaultborder dark:border-defaultborder/20">
                            <button type="button" id="nvqf-palette-reset" class="ti-btn ti-btn-light ti-btn-sm w-full text-sm">Reset to default</button>
                        </div> -->
                    </div>
                </div>
            </div>

            <?php echo $__env->make('filament.resources.dashboard.partials.institute-pending-visit-recommendations-alert', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <!--[if BLOCK]><![endif]--><?php if($isConvenorOrAssessor): ?>
                <?php
                    $visitCarouselMom = $userRole === 'INST_REG_CONVENOR'
                        ? $this->getConvenorVisitCarouselMonthOverMonthTrendPct()
                        : $this->getAssessorVisitCarouselMonthOverMonthTrendPct();
                ?>
                <?php echo $__env->make('filament.resources.dashboard.partials.convenor-assessor-nvqf-kpi', ['visitCarouselMom' => $visitCarouselMom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if (! ($isConvenorOrAssessor)): ?>
            <!-- Filter Bar -->
            <?php
                $dashboardDataForFilters = $dashboardData ?? [];
                $filterYearsRaw = $dashboardDataForFilters['filters']['years'] ?? ['All'];
                $filterProvincesRaw = $dashboardDataForFilters['filters']['provinces'] ?? ['All'];
                $yearFilterOptions = [['id' => 'all', 'name' => 'All Years']];
                foreach ($filterYearsRaw as $y) {
                    if ($y !== 'All' && $y !== '') {
                        $yearFilterOptions[] = ['id' => (string) $y, 'name' => (string) $y];
                    }
                }
                $provinceFilterOptions = [['id' => 'all', 'name' => 'All Provinces']];
                foreach ($filterProvincesRaw as $p) {
                    if ($p !== 'All' && $p !== '') {
                        $provinceFilterOptions[] = ['id' => strtolower($p), 'name' => $p];
                    }
                }
                $streamFilterOptions = [
                    ['id' => 'all', 'name' => 'All Streams'],
                    ['id' => 'cbta', 'name' => 'CBT&A'],
                    ['id' => 'rpl', 'name' => 'RPL'],
                    ['id' => 'conventional', 'name' => 'Conventional'],
                ];
                // QAB options are province-dependent; JS will populate/update options at runtime.
                $qabFilterOptions = [['id' => 'all', 'name' => 'All QABs']];
            ?>
            <div class="box mb-4 hidden nvqf-ref-topbar" id="nvqf-dashboard-filters-box" aria-hidden="true">
                <div class="box-body py-3">
                    <div class="grid grid-cols-12 gap-3 gap-y-3 items-end nvqf-ref-filter-row" id="nvqf-filter-bar">

                        <!-- Year Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['label' => 'Year','options' => $yearFilterOptions,'name' => 'filter-year','placeholder' => 'All Years','searchPlaceholder' => 'Search years...','colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Year','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($yearFilterOptions),'name' => 'filter-year','placeholder' => 'All Years','searchPlaceholder' => 'Search years...','colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $attributes = $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $component = $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
                        </div>

                        <!-- Province Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['label' => 'Province','options' => $provinceFilterOptions,'name' => 'filter-province','placeholder' => 'All Provinces','searchPlaceholder' => 'Search provinces...','colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Province','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($provinceFilterOptions),'name' => 'filter-province','placeholder' => 'All Provinces','searchPlaceholder' => 'Search provinces...','colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $attributes = $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $component = $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
                        </div>

                        <!-- QAB Filter (province-dependent options; updated by JS) -->
                        <div class="xl:col-span-2 col-span-6" id="nvqf-qab-dropdown">
                            <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['label' => 'QAB','options' => $qabFilterOptions,'name' => 'filter-qab','placeholder' => 'All QABs','searchPlaceholder' => 'Search QABs...','colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'QAB','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($qabFilterOptions),'name' => 'filter-qab','placeholder' => 'All QABs','searchPlaceholder' => 'Search QABs...','colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $attributes = $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $component = $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
                        </div>
                        
                        <!-- Stream Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['label' => 'Stream','options' => $streamFilterOptions,'name' => 'filter-stream','placeholder' => 'All Streams','searchPlaceholder' => 'Search...','colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Stream','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($streamFilterOptions),'name' => 'filter-stream','placeholder' => 'All Streams','searchPlaceholder' => 'Search...','colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $attributes = $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $component = $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
                        </div>
                        
                        <!-- Date -->
                        <div class="xl:col-span-2 col-span-6">
                            <label class="form-label">Date</label>
                            <input type="text" id="filter-daterange" class="form-control nvqf-daterange-input" placeholder="Select date" readonly>
                        </div>
                        
                        <!-- Buttons -->
                        <div class="xl:col-span-2 col-span-12 flex gap-2">
                            <button id="btn-apply-filter" class="ti-btn ti-btn-primary" style="display: none;">
                                <i class="ri-filter-3-line me-1"></i> Apply
                            </button>
                            <button id="btn-reset-filter" type="button" class="ti-btn ti-btn-light nvqf-ref-btn-reset">
                                <i class="ri-refresh-line me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="filter-loading-overlay" class="fixed inset-0 z-[9999] hidden flex items-center justify-center bg-black/30" style="display: none;">
                <div class="rounded-lg bg-white dark:bg-bodybg px-6 py-4 shadow-xl border border-defaultborder dark:border-defaultborder/20 flex items-center gap-3">
                    <div class="nvqf-overlay-spin h-6 w-6 rounded-full border-2 border-primary border-t-transparent shrink-0" role="status" aria-label="Loading"></div>
                    <span class="text-sm font-medium text-defaulttextcolor dark:text-defaulttextcolor/90">Updating dashboard...</span>
                </div>
            </div>

            <?php echo $__env->make('filament.resources.dashboard.partials.registration-master-filter-panel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <!-- Section: Key Metrics (Overview) - all data from getKeyMetrics() -->
            <?php
                $keyMetrics = $keyMetrics ?? $this->keyMetrics ?? [];
                $regDashboardUserRole = $keyMetrics['regDashboardUserRole'] ?? null;
                $regDashboardIsAdmin = $keyMetrics['regDashboardIsAdmin'] ?? false;
                $isInstituteUser = $keyMetrics['isInstituteUser'] ?? false;
                $isRegistrationSystemAdmin = ($regDashboardUserRole === \App\Enums\RegistrationRoleCode::INST_REG_ADMIN->value);
                $isRegistrationSuperAdmin = ($regDashboardUserRole === \App\Enums\RegistrationRoleCode::INST_REG_SUPER_ADMIN->value);
                $isQabManager = ($regDashboardUserRole === \App\Enums\RegistrationRoleCode::INST_REG_QAB_MGR->value);
                $isRegistrationAdminView = $isRegistrationSystemAdmin || $isQabManager;
                $showDistributionWidgets = ! $isRegistrationSystemAdmin && ! $isRegistrationSuperAdmin && ! $isQabManager;
                $instituteKeyMetrics = $keyMetrics['instituteKeyMetrics'] ?? [];
                $coreMetrics = $keyMetrics['coreMetrics'] ?? [];
                $visitStatus = $keyMetrics['visitStatus'] ?? [];
                $registrationGradeDistributionDemo = $keyMetrics['gradeDistribution'] ?? [];
                $registrationNvqfLevelWiseDemo = $keyMetrics['nvqfLevelWise'] ?? [];
                $registrationTradeWiseDemo = $keyMetrics['topTradesByInstituteCount'] ?? [];
                $appTypeDistribution = $keyMetrics['appTypeDistribution'] ?? [];
                $registrationTrends = $keyMetrics['registrationTrends'] ?? [];
                $feeCollectionTrends = $keyMetrics['feeCollectionTrends'] ?? [];
                $qabPerformanceOverview = $keyMetrics['qabPerformanceOverview'] ?? [];
                $regionalDistribution = $keyMetrics['regionalDistribution'] ?? [];
                $recentApplications = $keyMetrics['recentApplications'] ?? collect();
                $usersWaitingForApproval = $keyMetrics['usersWaitingForApproval'] ?? collect();
                $applicationsWaitingForVerification = $keyMetrics['applicationsWaitingForVerification'] ?? collect();
                $qabFeeSubmittedMetrics = $keyMetrics['qabFeeSubmittedMetrics'] ?? ['pending' => 0, 'paid' => 0];
                $qabInstituteStatusMetrics = $keyMetrics['qabInstituteStatusMetrics'] ?? ['recommended' => 0, 'not_recommended' => 0];
                $qabFeeSubmittedChange = $keyMetrics['qabFeeSubmittedChange'] ?? 0;
                $qabInstituteStatusChange = $keyMetrics['qabInstituteStatusChange'] ?? 0;
                $districtWiseApplications = $keyMetrics['districtWiseApplications'] ?? [];
                $totalAppChange = $keyMetrics['totalAppChange'] ?? 0;
                $revenueChange = $keyMetrics['revenueChange'] ?? 0;
                $completedChange = $keyMetrics['completedChange'] ?? 0;
                $mom = $keyMetrics['carouselMomTrendPct'] ?? [];
                $registrationAdminKeyMetrics = $keyMetrics['registrationAdminKeyMetrics'] ?? [];
                $dashboardApplicationsTotal = (int) ($registrationAdminKeyMetrics['applications'] ?? 0);
                $registrationAdminApplicationData = $keyMetrics['registrationAdminApplicationData'] ?? [];
                $widgetInstGovt = (int) ($registrationAdminApplicationData['govt_institutes'] ?? 0);
                $widgetInstPrivate = (int) ($registrationAdminApplicationData['private_institutes'] ?? 0);
                $widgetInstTotal = (int) ($registrationAdminApplicationData['total_institutes'] ?? 0);
                $hrmsEmployeesOverview = $keyMetrics['hrmsEmployeesOverview'] ?? null;
                if (is_array($hrmsEmployeesOverview)) {
                    // Reuse institutes widget slots: govt → Active, private → Inactive.
                    $widgetInstGovt = (int) ($hrmsEmployeesOverview['active'] ?? 0);
                    $widgetInstPrivate = (int) ($hrmsEmployeesOverview['inactive'] ?? 0);
                    $widgetInstTotal = (int) ($hrmsEmployeesOverview['total'] ?? ($widgetInstGovt + $widgetInstPrivate));
                }
                $widgetInstGovtPct = $widgetInstTotal > 0 ? (int) round($widgetInstGovt / $widgetInstTotal * 100) : 0;
                $widgetInstPrivatePct = $widgetInstTotal > 0 ? 100 - $widgetInstGovtPct : 0;
                $widgetCertReg = (int) ($registrationAdminApplicationData['registration_certificates'] ?? 0);
                $widgetCertAff = (int) ($registrationAdminApplicationData['affiliation_certificates'] ?? 0);
                $widgetCertPending = (int) (($registrationAdminApplicationData['registration_pending'] ?? 0) + ($registrationAdminApplicationData['affiliation_pending'] ?? 0));
                $widgetCertTotal = $widgetCertReg + $widgetCertAff + $widgetCertPending;
                $hrmsGenderOverview = $keyMetrics['hrmsGenderOverview'] ?? null;
                if (is_array($hrmsGenderOverview)) {
                    // Reuse certificates widget slots: registration → Male, affiliation → Female, pending → Others.
                    $widgetCertReg = (int) ($hrmsGenderOverview['male'] ?? 0);
                    $widgetCertAff = (int) ($hrmsGenderOverview['female'] ?? 0);
                    $widgetCertPending = (int) ($hrmsGenderOverview['others'] ?? 0);
                    $widgetCertTotal = (int) ($hrmsGenderOverview['total'] ?? ($widgetCertReg + $widgetCertAff + $widgetCertPending));
                }
                $widgetCertRegPct = $widgetCertTotal > 0 ? (int) round($widgetCertReg / $widgetCertTotal * 100) : 0;
                $widgetCertAffPct = $widgetCertTotal > 0 ? (int) round($widgetCertAff / $widgetCertTotal * 100) : 0;
                $widgetCertPendingPct = $widgetCertTotal > 0 ? 100 - $widgetCertRegPct - $widgetCertAffPct : 0;
                $widgetFeePaid = (int) ($registrationAdminApplicationData['fee_paid'] ?? 0);
                $widgetFeePending = (int) ($registrationAdminApplicationData['fee_pending'] ?? 0);
                $widgetFeeTotal = (int) ($registrationAdminApplicationData['total_fees'] ?? 0);
                $hrmsSanctionedStrengthOverview = $keyMetrics['hrmsSanctionedStrengthOverview'] ?? null;
                if (is_array($hrmsSanctionedStrengthOverview)) {
                    // Reuse fee-challans widget slots: paid → Filled, pending → Vacant.
                    $widgetFeePaid = (int) ($hrmsSanctionedStrengthOverview['filled'] ?? 0);
                    $widgetFeePending = (int) ($hrmsSanctionedStrengthOverview['vacant'] ?? 0);
                    $widgetFeeTotal = (int) ($hrmsSanctionedStrengthOverview['total'] ?? ($widgetFeePaid + $widgetFeePending));
                }
                $widgetFeePaidPct = $widgetFeeTotal > 0 ? (int) round($widgetFeePaid / $widgetFeeTotal * 100) : 0;
                $widgetFeePendingPct = $widgetFeeTotal > 0 ? 100 - $widgetFeePaidPct : 0;
                $widgetInstitutesMetrics = ['govt' => $widgetInstGovt, 'private' => $widgetInstPrivate, 'total' => $widgetInstTotal];
                $widgetCertificatesMetrics = ['registration' => $widgetCertReg, 'affiliation' => $widgetCertAff, 'pending' => $widgetCertPending, 'total' => $widgetCertTotal];
                $widgetFeeChallansMetrics = ['paid' => $widgetFeePaid, 'pending' => $widgetFeePending, 'total' => $widgetFeeTotal];
                // HRMS replica: registration module routes are not present � use dashboard anchors.
                $dashboardUrl = \App\Filament\Resources\Dashboard\Pages\Dashboard::getUrl();
                $visitDetailsUrl = $dashboardUrl;
                $qabVisitDetailsUrl = $dashboardUrl;
                $affiliationsUrl = $dashboardUrl;
                $kpiApplicationsUrl = \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('index');
                $kpiNewEmployeesUrl = (string) ($keyMetrics['hrmsNewEmployeesListUrl'] ?? $kpiApplicationsUrl);
                $kpiAwaitingApprovalUrl = \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('index');
                $visitStatusViewAllUrl = $dashboardUrl;
                $institutesListUrl = $dashboardUrl;
                $tradeWiseInstituteReportUrl = $dashboardUrl;
                $printedCertificatesUrl = $dashboardUrl;
                $qabCertificatesUrl = $dashboardUrl;
                $adminFeeDetailsUrl = $dashboardUrl;
                $newEmployeesLast30Days = (int) ($registrationAdminKeyMetrics['applications'] ?? 0);
                $hrmsJobsOverview = $keyMetrics['hrmsJobsOverview'] ?? [
                    'total' => (int) ($registrationAdminKeyMetrics['visit_pending'] ?? 0),
                    'published' => 0,
                    'draft' => 0,
                ];
                $hrmsCarouselPack = $keyMetrics['hrmsCarouselPack'] ?? [
                    'mode' => 'admin',
                    'tile3Label' => 'On Deputation',
                    'tile4Label' => 'Open Vacancy Slots',
                ];
                $carouselIsAd = (($hrmsCarouselPack['mode'] ?? 'admin') === 'ad');
                $registrationAdminKpiCards = [
                    [
                        'palette' => 1,
                        'icon' => 'ti-user-plus',
                        'iconType' => 'tabler',
                        'trendKey' => 'applications',
                        'value' => $newEmployeesLast30Days,
                        'label' => (string) (($hrmsCarouselPack['newEmployeesLabel'] ?? null) ?: 'New Employees In Last 30 Days'),
                        'dataId' => 'carousel-card-applications',
                        'url' => $kpiNewEmployeesUrl,
                    ],
                    [
                        'palette' => 4,
                        'icon' => 'ti-briefcase',
                        'iconType' => 'tabler',
                        'trendKey' => 'visit_pending',
                        'value' => (int) ($hrmsJobsOverview['total'] ?? 0),
                        'label' => '',
                        'subline' => 'Total Jobs · Published '.number_format((int) ($hrmsJobsOverview['published'] ?? 0)).' | Draft '.number_format((int) ($hrmsJobsOverview['draft'] ?? 0)),
                        'dataId' => 'carousel-card-visit-pending',
                        'url' => $kpiAwaitingApprovalUrl,
                    ],
                    [
                        'palette' => 3,
                        'icon' => $carouselIsAd ? 'ti-calendar-off' : 'ti-user-share',
                        'iconType' => 'tabler',
                        'trendKey' => null,
                        'hideTrend' => true,
                        'value' => (int) ($registrationAdminKeyMetrics['on_deputation'] ?? 0),
                        'label' => (string) ($hrmsCarouselPack['tile3Label'] ?? 'On Deputation'),
                        'dataId' => 'carousel-card-on-deputation',
                        'url' => $kpiApplicationsUrl,
                    ],
                    [
                        'palette' => 5,
                        'icon' => $carouselIsAd ? 'ti-clock-hour-4' : 'ti-briefcase-off',
                        'iconType' => 'tabler',
                        'trendKey' => null,
                        'hideTrend' => true,
                        'value' => (int) ($registrationAdminKeyMetrics['open_positions'] ?? 0),
                        'label' => (string) ($hrmsCarouselPack['tile4Label'] ?? 'Open Vacancy Slots'),
                        'dataId' => 'carousel-card-open-positions',
                        'url' => $carouselIsAd ? $kpiApplicationsUrl : $kpiAwaitingApprovalUrl,
                    ],
                ];
                
                // Province data for Institutes, Assessors & Convenors by Province table/chart
                $provinceData = $keyMetrics['institutesAssessorsConvenorsByProvince'] ?? [];
                $instituteBreakdown = $provinceData['instituteProvinceWise']['breakdown'] ?? [];
                $assessorsByProvince = $provinceData['assessorsByProvince'] ?? [];
                $convenorsByProvince = $provinceData['convenorsByProvince'] ?? [];
                $provinceInstitutesTotal = $provinceData['instituteProvinceWise']['total'] ?? 0;
                $provinceAssessorsTotal = $provinceData['assessors']['total'] ?? 0;
                $provinceConvenorsTotal = $provinceData['convenors']['total'] ?? 0;
                $allProvinceNames = array_values(array_unique(array_merge(
                    array_column($instituteBreakdown, 'province'),
                    array_column($assessorsByProvince, 'province'),
                    array_column($convenorsByProvince, 'province')
                )));
                sort($allProvinceNames);
                $instituteByProvince = array_column($instituteBreakdown, 'count', 'province');
                $assessorByProvince = array_column($assessorsByProvince, 'count', 'province');
                $convenorByProvince = array_column($convenorsByProvince, 'count', 'province');
                $instituteDistrictWiseFromDb = $keyMetrics['instituteDistrictWiseFromDb'] ?? ['instituteDistrictWise' => [], 'instituteDivisionWise' => []];
                $instituteDistrictWiseZero = [
                    'instituteDistrictWise' => [],
                    'instituteDivisionWise' => [],
                ];
            ?>
            <div class="dashboard-section nvqf-ref-section mb-0" data-section="overview" style="padding-bottom: 0px !important;">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-dashboard-3-line text-primary"></i>
                            Key Metrics
                        </h3>
                        <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                </div>
                <div class="dashboard-section-content">
                    <!--[if BLOCK]><![endif]--><?php if($isInstituteUser): ?>
                        <?php
                            $ik = $instituteKeyMetrics;
                            $cctvOk = !empty($ik['cctvInstalled']);
                            $fireOk = !empty($ik['fireSafety']);
                        ?>
                        
                        <div class="grid grid-cols-12 gap-x-6 mb-0">
                            <div class="xl:col-span-12 col-span-12">
                                <div class="swiper swiper-basic dashboard-cards-swiper">
                                    <div class="swiper-wrapper">
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="5" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'qualifications-book'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'qualifications', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-qualifications"><?php echo e(number_format($ik['qualifications'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Qualifications</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="6" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'competencies-list'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'competencies', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-competencies"><?php echo e(number_format($ik['competencies'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Competencies</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="3" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'enrollment-cap'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'enrollment', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-enrollment"><?php echo e(number_format($ik['enrollment'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Enrollment</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="2" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'teacher'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'teachers', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70"><?php echo e(number_format($ik['teachers'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Teachers</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="8" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'staff-briefcase'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'staffMembers', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70"><?php echo e(number_format($ik['staffMembers'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Staff Members</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="dashboard-section-header mb-3 mt-0">
                            <div class="flex items-center justify-between gap-4 flex-wrap">
                                <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                                    <i class="ri-file-chart-line text-primary"></i>
                                    Application Data
                                </h3>
                            </div>
                        </div>
                        <div class="grid grid-cols-12 gap-x-6 mb-0">
                            <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                                <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                    <div class="box-body">
                                        <div class="flex items-start justify-between mb-2">
                                            <div>
                                                <div class="mb-1">
                                                    <span class="text-textmuted dark:text-textmuted/50 block">Classrooms</span>
                                                </div>
                                                <h4 class="font-medium mb-0"><?php echo e(number_format($ik['classrooms'] ?? 0)); ?></h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">Rooms in use</div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="4" aria-hidden="true">
                                                    <i class="ti ti-building text-[1.25rem]"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            <span>From institute profile</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                                <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                    <div class="box-body">
                                        <div class="flex items-start justify-between mb-2">
                                            <div>
                                                <div class="mb-1">
                                                    <span class="text-textmuted dark:text-textmuted/50 block">Labs/Workshops</span>
                                                </div>
                                                <h4 class="font-medium mb-0"><?php echo e(number_format($ik['labsWorkshops'] ?? 0)); ?></h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">Lab &amp; workshop spaces</div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="7" aria-hidden="true">
                                                    <i class="ti ti-flask-2 text-[1.25rem]"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            <span>From institute profile</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                                <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                    <div class="box-body">
                                        <div class="flex items-start justify-between mb-2">
                                            <div>
                                                <div class="mb-1">
                                                    <span class="text-textmuted dark:text-textmuted/50 block">Installed CCTV System</span>
                                                </div>
                                                <h4 class="font-medium mb-0"><?php echo e($cctvOk ? 'Yes' : 'No'); ?></h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="1" aria-hidden="true">
                                                    <i class="ti ti-video text-[1.25rem]"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            <!--[if BLOCK]><![endif]--><?php if($cctvOk): ?>
                                                <span class="text-success">System installed</span>
                                            <?php else: ?>
                                                <span class="text-danger">No installed CCTV system</span>
                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                                <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                    <div class="box-body">
                                        <div class="flex items-start justify-between mb-2">
                                            <div>
                                                <div class="mb-1">
                                                    <span class="text-textmuted dark:text-textmuted/50 block">Fire Safety</span>
                                                </div>
                                                <h4 class="font-medium mb-0"><?php echo e($fireOk ? 'Yes' : 'No'); ?></h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="6" aria-hidden="true">
                                                    <i class="ti ti-flame text-[1.25rem]"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            <!--[if BLOCK]><![endif]--><?php if($fireOk): ?>
                                                <span class="text-success">Fire safety in place</span>
                                            <?php else: ?>
                                                <span class="text-danger">No fire safety</span>
                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                    <!-- Summary Cards Carousel (Registration admin / QAB manager: 5; other admins: 9) -->
                    <div class="grid grid-cols-12 gap-x-6 mb-0">
                        <div class="xl:col-span-12 col-span-12" wire:ignore>
                            <div class="swiper swiper-basic dashboard-cards-swiper" wire:ignore.self>
                                <div class="swiper-wrapper">
                                    <!--[if BLOCK]><![endif]--><?php if($isRegistrationAdminView): ?>
                                        
                                        <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $registrationAdminKpiCards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kpiCard): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <a href="<?php echo e($kpiCard['url']); ?>" class="nvqf-ref-kpi-link block no-underline text-inherit cursor-pointer rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2" aria-label="<?php echo e(trim(($kpiCard['label'] ?? '').' '.($kpiCard['subline'] ?? '')) ?: 'KPI'); ?>: <?php echo e(number_format($kpiCard['value'])); ?>">
                                                        <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="<?php echo e($kpiCard['palette']); ?>" data-palette-tint="true">
                                                            <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                                <div class="nvqf-ref-kpi-icon-wrap">
                                                                    <!--[if BLOCK]><![endif]--><?php if(($kpiCard['iconType'] ?? 'svg') === 'tabler'): ?>
                                                                        <i class="ti <?php echo e($kpiCard['icon']); ?> text-[1.25rem] nvqf-palette-icon" aria-hidden="true"></i>
                                                                    <?php else: ?>
                                                                        <?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => $kpiCard['icon']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                                </div>
                                                                <!--[if BLOCK]><![endif]--><?php if(empty($kpiCard['hideTrend'])): ?>
                                                                <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => $kpiCard['trendKey'], 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                            </div>
                                                            <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="<?php echo e($kpiCard['dataId']); ?>"><?php echo e(number_format($kpiCard['value'])); ?></h4>
                                                            <!--[if BLOCK]><![endif]--><?php if(($kpiCard['label'] ?? '') !== ''): ?>
                                                                <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0"><?php echo e($kpiCard['label']); ?></p>
                                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                            <!--[if BLOCK]><![endif]--><?php if(! empty($kpiCard['subline'])): ?>
                                                                <p class="text-textmuted dark:text-textmuted/50 text-xs mb-0 mt-1" <?php if(($kpiCard['dataId'] ?? '') === 'carousel-card-visit-pending'): ?> data-id="carousel-card-jobs-subline" <?php endif; ?>><?php echo e($kpiCard['subline']); ?></p>
                                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                        </div>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                    <?php else: ?>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="1" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'qab-buildings'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'qabs', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-qabs"><?php echo e(number_format($keyMetrics['qabs'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">QAB's</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="2" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'institute'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'institutes', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-institutes"><?php echo e(number_format($keyMetrics['institutes'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Institutes</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="7" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'enrollment-cap'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'enrollment', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-enrollment"><?php echo e(number_format($keyMetrics['enrollment'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Enrollment</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="4" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'assessor-badge'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'assessors', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-assessors"><?php echo e(number_format($keyMetrics['assessors'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Assessors</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="5" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'convenor-clipboard'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'convenors', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-convenors"><?php echo e(number_format($keyMetrics['convenors'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Convenors</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="6" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'qualifications-book'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'qualifications', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-qualifications"><?php echo e(number_format($keyMetrics['qualifications'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Qualifications</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="8" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'competencies-list'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'competencies', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-competencies"><?php echo e(number_format($keyMetrics['competencies'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Competencies</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="3" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'government'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'government', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-government"><?php echo e(number_format($keyMetrics['instituteTypeGovernment'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Government</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="4" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap"><?php echo $__env->make('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'private-building'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                                                            <?php echo $__env->make('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'private', 'mom' => $mom], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-private"><?php echo e(number_format($keyMetrics['instituteTypePrivate'] ?? 0)); ?></h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Private</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                    <!--[if BLOCK]><![endif]--><?php if(!$isInstituteUser): ?>
                    <!-- Application Data: detailed KPI row (Total Applications, Active Visit, Fees, Completed) -->
                    <div class="dashboard-section-header mb-3 <?php echo e($isQabManager ? 'mt-2' : 'mt-0'); ?>">
                        <div class="flex items-center justify-between gap-4 flex-wrap">
                            <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                                <i class="ri-file-chart-line text-primary"></i>
                                Application Data
                            </h3>
                        </div>
                    </div>
                    <!--[if BLOCK]><![endif]--><?php if (! ($isQabManager)): ?>
                    <!-- Section: Registration KPIs -->
                    <!-- KPI Cards Row -->
                    <div class="grid grid-cols-12 gap-x-6 mb-0">
                        <!--[if BLOCK]><![endif]--><?php if($isRegistrationSystemAdmin): ?>
                        <div class="xxl:col-span-3 hidden xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <a href="<?php echo e($institutesListUrl); ?>" class="nvqf-ref-kpi-link block no-underline text-inherit cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2" aria-label="Total Institutes: <?php echo e(number_format($registrationAdminApplicationData['total_institutes'] ?? 0)); ?>">
                                    <div class="box-body">
                                        <div class="flex items-start justify-between mb-2">
                                            <div>
                                                <div class="mb-1">
                                                    <span class="text-textmuted dark:text-textmuted/50 block">Total Institutes</span>
                                                </div>
                                                <h4 class="font-medium mb-0"><?php echo e(number_format($registrationAdminApplicationData['total_institutes'] ?? 0)); ?></h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                    Govt: <?php echo e(number_format($registrationAdminApplicationData['govt_institutes'] ?? 0)); ?> | Private: <?php echo e(number_format($registrationAdminApplicationData['private_institutes'] ?? 0)); ?>

                                                </div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="2" aria-hidden="true">
                                                    <i class="ti ti-building-community text-[1.25rem]"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            <?php $institutesChange = (float) ($registrationAdminApplicationData['institutes_change'] ?? 0); ?>
                                            <!--[if BLOCK]><![endif]--><?php if($institutesChange >= 0): ?>
                                                Increased By <span class="text-success"><?php echo e(number_format(abs($institutesChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                            <?php else: ?>
                                                Decreased By <span class="text-danger"><?php echo e(number_format(abs($institutesChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 hidden xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <a href="<?php echo e($printedCertificatesUrl); ?>" class="nvqf-ref-kpi-link block no-underline text-inherit cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2" aria-label="Certificates: <?php echo e(number_format($registrationAdminApplicationData['total_certificates'] ?? 0)); ?>">
                                    <div class="box-body">
                                        <div class="flex items-start justify-between mb-2">
                                            <div>
                                                <div class="mb-1">
                                                    <span class="text-textmuted dark:text-textmuted/50 block">Certificates</span>
                                                </div>
                                                <h4 class="font-medium mb-0"><?php echo e(number_format($registrationAdminApplicationData['total_certificates'] ?? 0)); ?></h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                    Registration: <?php echo e(number_format($registrationAdminApplicationData['registration_certificates'] ?? 0)); ?> | Affiliation: <?php echo e(number_format($registrationAdminApplicationData['affiliation_certificates'] ?? 0)); ?>

                                                </div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="5" aria-hidden="true">
                                                    <i class="ti ti-certificate text-[1.25rem]"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            <?php $certificatesChange = (float) ($registrationAdminApplicationData['certificates_change'] ?? 0); ?>
                                            <!--[if BLOCK]><![endif]--><?php if($certificatesChange >= 0): ?>
                                                Increased By <span class="text-success"><?php echo e(number_format(abs($certificatesChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                            <?php else: ?>
                                                Decreased By <span class="text-danger"><?php echo e(number_format(abs($certificatesChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 hidden xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Fee Challans</span>
                                            </div>
                                            <h4 class="font-medium mb-0"><?php echo e(number_format($registrationAdminApplicationData['total_fees'] ?? 0)); ?></h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                Pending: <?php echo e(number_format($registrationAdminApplicationData['fee_pending'] ?? 0)); ?> | Paid: <?php echo e(number_format($registrationAdminApplicationData['fee_paid'] ?? 0)); ?>

                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="6" aria-hidden="true">
                                                <i class="ti ti-receipt text-[1.25rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        <?php $feesChange = (float) ($registrationAdminApplicationData['fees_change'] ?? 0); ?>
                                        <!--[if BLOCK]><![endif]--><?php if($feesChange >= 0): ?>
                                            Increased By <span class="text-success"><?php echo e(number_format(abs($feesChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        <?php else: ?>
                                            Decreased By <span class="text-danger"><?php echo e(number_format(abs($feesChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 hidden xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Total Fees Collected</span>
                                            </div>
                                            <h4 class="font-medium mb-0">Rs. <?php echo e(number_format($coreMetrics['total_revenue'])); ?></h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="7" aria-hidden="true">
                                                <span class="font-semibold text-[0.6875rem]">PKR</span>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        <!--[if BLOCK]><![endif]--><?php if($revenueChange >= 0): ?>
                                            Increased By <span class="text-success"><?php echo e(number_format(abs($revenueChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        <?php else: ?>
                                            Decreased By <span class="text-danger"><?php echo e(number_format(abs($revenueChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Total Applications</span>
                                            </div>
                                            <h4 class="font-medium mb-0"><?php echo e(number_format($coreMetrics['total_applications'])); ?></h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                <!--[if BLOCK]><![endif]--><?php if($isQabManager): ?>
                                                    Pending: <?php echo e(number_format($coreMetrics['qab_verification_pending'] ?? $coreMetrics['new_registrations'] ?? 0)); ?> | Verified: <?php echo e(number_format($coreMetrics['qab_verification_verified'] ?? $coreMetrics['renewals'] ?? 0)); ?>

                                                <?php else: ?>
                                                    New: <?php echo e(number_format($coreMetrics['new_registrations'])); ?> | Renewal: <?php echo e(number_format($coreMetrics['renewals'])); ?>

                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="2" aria-hidden="true">
                                                <i class="ti ti-file-text text-[1.25rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        <!--[if BLOCK]><![endif]--><?php if($totalAppChange >= 0): ?>
                                            Increased By <span class="text-success"><?php echo e(number_format(abs($totalAppChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        <?php else: ?>
                                            Decreased By <span class="text-danger"><?php echo e(number_format(abs($totalAppChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!--[if BLOCK]><![endif]--><?php if($isQabManager): ?>
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Fee Submitted</span>
                                            </div>
                                            <h4 class="font-medium mb-0"><?php echo e(number_format(($qabFeeSubmittedMetrics['paid'] ?? 0) + ($qabFeeSubmittedMetrics['pending'] ?? 0))); ?></h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                Pending: <?php echo e(number_format($qabFeeSubmittedMetrics['pending'] ?? 0)); ?> | Paid: <?php echo e(number_format($qabFeeSubmittedMetrics['paid'] ?? 0)); ?>

                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="6" aria-hidden="true">
                                                <i class="ti ti-receipt text-[1.25rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        <!--[if BLOCK]><![endif]--><?php if($qabFeeSubmittedChange >= 0): ?>
                                            Increased By <span class="text-success"><?php echo e(number_format(abs($qabFeeSubmittedChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        <?php else: ?>
                                            Decreased By <span class="text-danger"><?php echo e(number_format(abs($qabFeeSubmittedChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Institute Status</span>
                                            </div>
                                            <h4 class="font-medium mb-0"><?php echo e(number_format(($qabInstituteStatusMetrics['recommended'] ?? 0) + ($qabInstituteStatusMetrics['not_recommended'] ?? 0))); ?></h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                Recommended: <?php echo e(number_format($qabInstituteStatusMetrics['recommended'] ?? 0)); ?> | Not Recommended: <?php echo e(number_format($qabInstituteStatusMetrics['not_recommended'] ?? 0)); ?>

                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="5" aria-hidden="true">
                                                <i class="ti ti-building-community text-[1.25rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        <!--[if BLOCK]><![endif]--><?php if($qabInstituteStatusChange >= 0): ?>
                                            Increased By <span class="text-success"><?php echo e(number_format(abs($qabInstituteStatusChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        <?php else: ?>
                                            Decreased By <span class="text-danger"><?php echo e(number_format(abs($qabInstituteStatusChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Completed Applications</span>
                                            </div>
                                            <h4 class="font-medium mb-0"><?php echo e(number_format($coreMetrics['completed_applications'])); ?></h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="6" aria-hidden="true">
                                                <i class="ti ti-circle-check text-[1.25rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        <!--[if BLOCK]><![endif]--><?php if($completedChange >= 0): ?>
                                            Increased By <span class="text-success"><?php echo e(number_format(abs($completedChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        <?php else: ?>
                                            Decreased By <span class="text-danger"><?php echo e(number_format(abs($completedChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Active Visit</span>
                                            </div>
                                            <h4 class="font-medium mb-0"><?php echo e(number_format(array_sum($visitStatus))); ?></h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                Recommended: <?php echo e(number_format($visitStatus['Recommended'] ?? 0)); ?>

                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="5" aria-hidden="true">
                                                <i class="ti ti-clipboard-check text-[1.25rem]"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        <?php
                                            $totalVisits = array_sum($visitStatus);
                                            $recommendedPercent = $totalVisits > 0 ? (($visitStatus['Recommended'] ?? 0) / $totalVisits) * 100 : 0;
                                        ?>
                                        <span class="text-success"><?php echo e(number_format($recommendedPercent, 1)); ?>% Recommended</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Total Fees Collected</span>
                                            </div>
                                            <h4 class="font-medium mb-0">Rs. <?php echo e(number_format($coreMetrics['total_revenue'])); ?></h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="nvqf-ref-main-kpi-icon-wrap shrink-0" data-palette-index="7" aria-hidden="true">
                                                <span class="font-semibold text-[0.6875rem]">PKR</span>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        <!--[if BLOCK]><![endif]--><?php if($revenueChange >= 0): ?>
                                            Increased By <span class="text-success"><?php echo e(number_format(abs($revenueChange), 2)); ?>%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        <?php else: ?>
                                            Decreased By <span class="text-danger"><?php echo e(number_format(abs($revenueChange), 2)); ?>%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                    <!-- Sanctioned Strength + Employees + Gender + House/Medical (single row) -->
                    <div class="grid grid-cols-12 gap-x-6 mb-2 mt-0 items-stretch hrms-metrics-equal-row">
                        <div class="xxl:col-span-3 xl:col-span-6 pb-4 col-span-12 h-full">
                            <?php
                                $sanctionedStrengthUrl = \App\Filament\Pages\HrmsSanctionedStrength::getUrl();
                            ?>
                            <a
                                href="<?php echo e($sanctionedStrengthUrl); ?>"
                                class="box overflow-hidden h-full flex flex-col mb-0 hrms-metrics-equal-card no-underline text-inherit hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary focus-visible:outline-offset-2 transition-shadow"
                                aria-label="<?php echo e(__('View sanctioned strength details')); ?>"
                            >
                                <div class="box-header justify-between shrink-0">
                                    <div class="box-title flex items-center gap-2">
                                        <i class="ti ti-building-bank text-primary"></i>
                                        Sanctioned Strength
                                    </div>
                                    <span class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm pointer-events-none">
                                        <?php echo e(__('View')); ?><i class="ti ti-arrow-narrow-right ms-1"></i>
                                    </span>
                                </div>
                                <div class="box-body p-0 flex flex-col flex-1">
                                    <div id="balanceAnalysis" class="registration-admin-widget-chart flex flex-1 min-h-[232px] w-full items-center justify-center" data-center-label="Total" data-widget-metrics='<?php echo json_encode($widgetFeeChallansMetrics, 15, 512) ?>'></div>
                                    <div class="border-t border-dashed p-4 border-defaultborder dark:border-defaultborder/10">
                                        <div class="flex gap-4 items-center justify-between text-center p-4 bg-light rounded-md">
                                            <div>
                                                <span class="mb-1 block inline-flex items-center justify-center gap-1"><span class="nvqf-palette-swatch-1 w-2 h-2 rounded-full shrink-0 inline-block" aria-hidden="true"></span> Filled</span>
                                                <h6 class="mb-0" data-widget-footer-count="fee-challans-paid"><?php echo e(number_format($widgetFeePaid)); ?></h6>
                                            </div>
                                            <div>
                                                <span class="mb-1 block inline-flex items-center justify-center gap-1"><span class="nvqf-palette-swatch-4 w-2 h-2 rounded-full shrink-0 inline-block" aria-hidden="true"></span> Vacant</span>
                                                <h6 class="mb-0" data-widget-footer-count="fee-challans-pending"><?php echo e(number_format($widgetFeePending)); ?></h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <div class="xxl:col-span-3 xl:col-span-6 pb-4 col-span-12 h-full">
                            <div class="box overflow-hidden h-full flex flex-col mb-0 hrms-metrics-equal-card">
                                <div class="box-header justify-between shrink-0">
                                    <div class="box-title flex items-center gap-2">
                                        <i class="ti ti-users text-primary"></i>
                                        Employees
                                    </div>
                                    <!--[if BLOCK]><![endif]--><?php if (! ($isQabManager)): ?>
                                    <a href="<?php echo e(\App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('index')); ?>" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">View All<i class="ti ti-arrow-narrow-right ms-1"></i></a>
                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                </div>
                                <div class="box-body p-0 flex flex-col flex-1">
                                    <div id="monthly-target" class="registration-admin-widget-chart flex flex-1 min-h-[232px] w-full items-center justify-center" data-center-label="Employees" data-widget-metrics='<?php echo json_encode($widgetInstitutesMetrics, 15, 512) ?>'>
                                    </div>
                                    <div class="border-t border-dashed p-4 border-defaultborder dark:border-defaultborder/10">
                                        <div class="flex gap-4 items-center justify-between text-center p-4 bg-light rounded-md">
                                            <div>
                                                <span class="mb-1 block inline-flex items-center justify-center gap-1"><span class="nvqf-palette-swatch-3 w-2 h-2 rounded-full shrink-0 inline-block" aria-hidden="true"></span> Active</span>
                                                <h6 class="mb-0" data-widget-footer-count="institutes-govt"><?php echo e(number_format($widgetInstGovt)); ?></h6>
                                            </div>
                                            <div>
                                                <span class="mb-1 block inline-flex items-center justify-center gap-1"><span class="nvqf-palette-swatch-4 w-2 h-2 rounded-full shrink-0 inline-block" aria-hidden="true"></span> Inactive</span>
                                                <h6 class="mb-0" data-widget-footer-count="institutes-private"><?php echo e(number_format($widgetInstPrivate)); ?></h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 xl:col-span-6 pb-4 col-span-12 h-full">
                            <div class="box overflow-hidden h-full flex flex-col mb-0 hrms-metrics-equal-card">
                                <div class="box-header justify-between shrink-0">
                                    <div class="box-title flex items-center gap-2">
                                        <i class="ti ti-gender-bigender text-primary"></i>
                                        Gender
                                    </div>
                                </div>
                                <div class="box-body p-0 flex flex-col flex-1 overflow-visible">
                                    <div id="orders" class="registration-admin-widget-chart flex flex-1 min-h-[232px] w-full items-center justify-center overflow-visible" data-widget-metrics='<?php echo json_encode($widgetCertificatesMetrics, 15, 512) ?>'></div>
                                    <div class="border-t border-dashed p-4 border-defaultborder dark:border-defaultborder/10">
                                        <div class="flex gap-4 items-center justify-between text-center p-4 bg-light rounded-md">
                                            <div>
                                                <span class="mb-1 block inline-flex items-center justify-center gap-1"><span class="nvqf-palette-swatch-1 w-2 h-2 rounded-full shrink-0 inline-block" aria-hidden="true"></span> Male</span>
                                                <h6 class="mb-0" data-widget-footer-count="certificates-registration"><?php echo e(number_format($widgetCertReg)); ?></h6>
                                            </div>
                                            <div>
                                                <span class="mb-1 block inline-flex items-center justify-center gap-1"><span class="nvqf-palette-swatch-5 w-2 h-2 rounded-full shrink-0 inline-block" aria-hidden="true"></span> Female</span>
                                                <h6 class="mb-0" data-widget-footer-count="certificates-affiliation"><?php echo e(number_format($widgetCertAff)); ?></h6>
                                            </div>
                                            <div>
                                                <span class="mb-1 block inline-flex items-center justify-center gap-1"><span class="nvqf-palette-swatch-4 w-2 h-2 rounded-full shrink-0 inline-block" aria-hidden="true"></span> Others</span>
                                                <h6 class="mb-0" data-widget-footer-count="certificates-pending"><?php echo e(number_format($widgetCertPending)); ?></h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="xxl:col-span-3 xl:col-span-6 pb-4 col-span-12 h-full">
                            <?php
                                $budgetPack = $keyMetrics['hrmsBudgetColumnPack'] ?? ['mode' => 'house_medical'];
                                $budgetIsSubstitute = (($budgetPack['mode'] ?? 'house_medical') === 'ad_substitutes');
                                $houseMedicalTotals = $keyMetrics['hrmsHouseMedicalTotals'] ?? [
                                    'medicalTotal' => 0,
                                    'medicalBudget' => 0,
                                    'medicalBalance' => 0,
                                    'houseTotal' => 0,
                                    'houseBudget' => 0,
                                    'houseBalance' => 0,
                                ];
                                $houseMedicalTrends = $keyMetrics['hrmsHouseMedicalBalanceTrends'] ?? [
                                    'medical' => ['labels' => [], 'series' => ['balance' => []]],
                                    'house' => ['labels' => [], 'series' => ['balance' => []]],
                                ];
                                // Admin: Total = FY budget; masked primary = remaining (budget − claims).
                                // AD substitute cards keep count-style totals from the substitute pack.
                                $medicalRemaining = (float) ($houseMedicalTotals['medicalBalance'] ?? 0);
                                $houseRemaining = (float) ($houseMedicalTotals['houseBalance'] ?? 0);
                                $medicalTotalAmount = $budgetIsSubstitute
                                    ? (float) ($houseMedicalTotals['medicalTotal'] ?? 0)
                                    : (float) ($houseMedicalTotals['medicalBudget'] ?? 0);
                                $houseTotalAmount = $budgetIsSubstitute
                                    ? (float) ($houseMedicalTotals['houseTotal'] ?? 0)
                                    : (float) ($houseMedicalTotals['houseBudget'] ?? 0);
                                $medicalTrendPayload = [
                                    'labels' => $houseMedicalTrends['medical']['labels'] ?? [],
                                    'series' => ['total' => $houseMedicalTrends['medical']['series']['balance'] ?? []],
                                ];
                                $houseTrendPayload = [
                                    'labels' => $houseMedicalTrends['house']['labels'] ?? [],
                                    'series' => ['total' => $houseMedicalTrends['house']['series']['balance'] ?? []],
                                ];
                                $upperLabel = $budgetIsSubstitute
                                    ? (string) ($budgetPack['upperLabel'] ?? 'Missing Documents')
                                    : 'Medical Reimbursement';
                                $lowerLabel = $budgetIsSubstitute
                                    ? (string) ($budgetPack['lowerLabel'] ?? 'Deputation Ending Soon')
                                    : 'House Requisition';
                                $upperUnit = $budgetIsSubstitute
                                    ? (string) ($budgetPack['upperUnit'] ?? '')
                                    : 'PKR';
                                $lowerUnit = $budgetIsSubstitute
                                    ? (string) ($budgetPack['lowerUnit'] ?? '')
                                    : 'PKR';
                                $upperTotalLabel = $budgetIsSubstitute
                                    ? (string) ($budgetPack['upperTotalLabel'] ?? 'Incomplete')
                                    : 'Total';
                                $lowerTotalLabel = $budgetIsSubstitute
                                    ? (string) ($budgetPack['lowerTotalLabel'] ?? 'Within 90 Days')
                                    : 'Total';
                                $upperPrimaryDisplay = $budgetIsSubstitute
                                    ? number_format((int) $medicalRemaining)
                                    : number_format($medicalRemaining, 2);
                                $upperSecondaryDisplay = $budgetIsSubstitute
                                    ? number_format((int) $medicalTotalAmount)
                                    : number_format($medicalTotalAmount, 2);
                                $lowerPrimaryDisplay = $budgetIsSubstitute
                                    ? number_format((int) $houseRemaining)
                                    : number_format($houseRemaining, 2);
                                $lowerSecondaryDisplay = $budgetIsSubstitute
                                    ? number_format((int) $houseTotalAmount)
                                    : number_format($houseTotalAmount, 2);
                            ?>
                            <!--[if BLOCK]><![endif]--><?php if($budgetIsSubstitute): ?>
                            
                            <div class="hrms-budget-column-stack hrms-ad-deputation-stack">
                                <div class="box overflow-hidden flex flex-col flex-1 mb-0 min-h-0">
                                    <div class="box-body p-0 flex flex-col flex-1 min-h-0">
                                        <div class="nvqf-palette-card nvqf-ref-kpi hrms-ad-deputation-card rounded-lg p-4 flex flex-col flex-1 min-h-0 text-left" data-palette-index="6" data-palette-tint="true">
                                            <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2 shrink-0">
                                                <div class="nvqf-ref-kpi-icon-wrap">
                                                    <i class="ti ti-file-x text-[1.25rem] nvqf-palette-icon" aria-hidden="true"></i>
                                                </div>
                                                <span class="text-[11px] font-medium uppercase tracking-wide text-textmuted dark:text-textmuted/50 pe-0"><?php echo e($upperTotalLabel); ?></span>
                                            </div>
                                            <div class="mt-3 flex-1 flex flex-col min-h-0">
                                                <p class="text-textmuted dark:text-textmuted/50 text-sm mb-1"><?php echo e($upperLabel); ?></p>
                                                <h4 class="font-semibold text-3xl mb-0 text-defaulttextcolor dark:text-defaulttextcolor/80 leading-none">
                                                    <span
                                                        id="medical-reimbursement-balance-value"
                                                        class="hrms-budget-balance-value"
                                                        data-value="<?php echo e($upperPrimaryDisplay); ?>"
                                                        data-visible="true"
                                                        aria-live="polite"
                                                    ><?php echo e($upperPrimaryDisplay); ?></span>
                                                </h4>
                                                <div class="mt-auto pt-3">
                                                    <div id="medical-balance-trend-chart" class="hrms-budget-trend-chart hrms-ad-deputation-spark" data-chart-name="<?php echo e($upperLabel); ?>" data-spark-color="danger" data-trends='<?php echo json_encode($medicalTrendPayload, 15, 512) ?>'></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="box overflow-hidden flex flex-col flex-1 mb-0 min-h-0">
                                    <div class="box-body p-0 flex flex-col flex-1 min-h-0">
                                        <div class="nvqf-palette-card nvqf-ref-kpi hrms-ad-deputation-card rounded-lg p-4 flex flex-col flex-1 min-h-0 text-left" data-palette-index="3" data-palette-tint="true">
                                            <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2 shrink-0">
                                                <div class="nvqf-ref-kpi-icon-wrap">
                                                    <i class="ti ti-calendar-due text-[1.25rem] nvqf-palette-icon" aria-hidden="true"></i>
                                                </div>
                                                <span class="text-[11px] font-medium uppercase tracking-wide text-textmuted dark:text-textmuted/50 pe-0"><?php echo e($lowerTotalLabel); ?></span>
                                            </div>
                                            <div class="mt-3 flex-1 flex flex-col min-h-0">
                                                <p class="text-textmuted dark:text-textmuted/50 text-sm mb-1"><?php echo e($lowerLabel); ?></p>
                                                <h4 class="font-semibold text-3xl mb-0 text-defaulttextcolor dark:text-defaulttextcolor/80 leading-none">
                                                    <span
                                                        id="house-requisition-balance-value"
                                                        class="hrms-budget-balance-value"
                                                        data-value="<?php echo e($lowerPrimaryDisplay); ?>"
                                                        data-visible="true"
                                                        aria-live="polite"
                                                    ><?php echo e($lowerPrimaryDisplay); ?></span>
                                                </h4>
                                                <div class="mt-auto pt-3">
                                                    <div id="house-balance-trend-chart" class="hrms-budget-trend-chart hrms-ad-deputation-spark" data-chart-name="<?php echo e($lowerLabel); ?>" data-spark-color="success" data-trends='<?php echo json_encode($houseTrendPayload, 15, 512) ?>'></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="hrms-budget-column-stack">
                            <div class="box overflow-hidden flex flex-col flex-1 mb-0 min-h-0">
                                <div class="box-body pb-0 pe-0 flex flex-col flex-1">
                                    <div class="mb-4">
                                        <div class="flex justify-between flex-wrap">
                                            <span class="avatar avatar-rounded bg-danger svg-white">
                                                <span class="font-semibold text-[0.6875rem]"><?php echo e($upperUnit); ?></span>
                                            </span>
                                            <span class="font-medium text-[13px] text-textmuted dark:text-textmuted/50 pe-3"><?php echo e($upperLabel); ?></span>
                                        </div>
                                    </div>
                                    <div class="flex items-end justify-between mt-auto">
                                        <div class="pb-3 pe-2">
                                            <div class="hrms-budget-card-balance-label">RS.</div>
                                            <div class="hrms-budget-card-mask-row fees-collected-balance-row">
                                                <span
                                                    id="medical-reimbursement-balance-value"
                                                    class="hrms-budget-balance-value"
                                                    data-value="<?php echo e($upperPrimaryDisplay); ?>"
                                                    data-visible="false"
                                                    aria-live="polite"
                                                >••••••••</span>
                                                <button
                                                    type="button"
                                                    id="medical-reimbursement-balance-toggle"
                                                    class="hrms-budget-balance-toggle inline-flex items-center justify-center border-0 bg-transparent p-0 text-textmuted dark:text-textmuted/50 hover:text-danger focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/40 rounded"
                                                    aria-label="Show remaining medical reimbursement"
                                                    aria-pressed="false"
                                                    title="Show remaining"
                                                    data-storage-key="hrms-medical-balance-visible"
                                                >
                                                    <i class="ri-eye-line text-[22px] leading-none" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <div class="text-textmuted dark:text-textmuted/50 text-[12px] mt-1">
                                                <?php echo e($upperTotalLabel); ?>

                                                <span id="medical-reimbursement-total-value" class="text-defaulttextcolor dark:text-defaulttextcolor/80 font-semibold"><?php echo e($upperSecondaryDisplay); ?></span>
                                            </div>
                                        </div>
                                        <div id="medical-balance-trend-chart" class="hrms-budget-trend-chart" data-chart-name="Claims" data-spark-color="success" data-trends='<?php echo json_encode($medicalTrendPayload, 15, 512) ?>'></div>
                                    </div>
                                </div>
                            </div>

                            <div class="box overflow-hidden flex flex-col flex-1 mb-0 min-h-0">
                                <div class="box-body pb-0 pe-0 flex flex-col flex-1">
                                    <div class="mb-4">
                                        <div class="flex justify-between flex-wrap">
                                            <span class="avatar avatar-rounded nvqf-palette-bg-3 svg-white">
                                                <span class="font-semibold text-[0.6875rem]"><?php echo e($lowerUnit); ?></span>
                                            </span>
                                            <span class="font-medium text-[13px] text-textmuted dark:text-textmuted/50 pe-3"><?php echo e($lowerLabel); ?></span>
                                        </div>
                                    </div>
                                    <div class="flex items-end justify-between mt-auto">
                                        <div class="pb-3 pe-2">
                                            <div class="hrms-budget-card-balance-label">RS.</div>
                                            <div class="hrms-budget-card-mask-row fees-collected-balance-row">
                                                <span
                                                    id="house-requisition-balance-value"
                                                    class="hrms-budget-balance-value"
                                                    data-value="<?php echo e($lowerPrimaryDisplay); ?>"
                                                    data-visible="false"
                                                    aria-live="polite"
                                                >••••••••</span>
                                                <button
                                                    type="button"
                                                    id="house-requisition-balance-toggle"
                                                    class="hrms-budget-balance-toggle inline-flex items-center justify-center border-0 bg-transparent p-0 text-textmuted dark:text-textmuted/50 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 rounded"
                                                    aria-label="Show remaining house requisition"
                                                    aria-pressed="false"
                                                    title="Show remaining"
                                                    data-storage-key="hrms-house-balance-visible"
                                                >
                                                    <i class="ri-eye-line text-[22px] leading-none" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <div class="text-textmuted dark:text-textmuted/50 text-[12px] mt-1">
                                                <?php echo e($lowerTotalLabel); ?>

                                                <span id="house-requisition-total-value" class="text-defaulttextcolor dark:text-defaulttextcolor/80 font-semibold"><?php echo e($lowerSecondaryDisplay); ?></span>
                                            </div>
                                        </div>
                                        <div id="house-balance-trend-chart" class="hrms-budget-trend-chart" data-chart-name="Claims" data-spark-color="success" data-trends='<?php echo json_encode($houseTrendPayload, 15, 512) ?>'></div>
                                    </div>
                                </div>
                            </div>
                            </div>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                    </div>

                    <!-- Row-2: Application Trends + Application Type Distribution + Institute Type Distribution (TTC vs TVET) - demo data -->
                    <div class="grid grid-cols-12 gap-x-6 mb-0">
                        <div class="<?php echo e($showDistributionWidgets ? 'xxl:col-span-8 xl:col-span-8' : 'col-span-12'); ?> col-span-12">
                            <div class="grid grid-cols-12 gap-x-6 gap-y-3 items-stretch">
                            <?php
                                $visitStatusPaletteSlots = [];
                                $__vsPaletteCycle = [1, 2, 3, 4, 5, 6];
                                $__vsIdx = 0;
                                foreach (array_keys($visitStatus) as $__vsLabel) {
                                    $visitStatusPaletteSlots[$__vsLabel] = $__vsPaletteCycle[$__vsIdx % count($__vsPaletteCycle)];
                                    $__vsIdx++;
                                }
                                $visitStatusBreakdownTotal = max(1, array_sum($visitStatus));
                                // Donut center Total uses applicationsTotal when not employees-by-type;
                                // for Employees By Type, keep the sum available as the chart total.
                                $dashboardApplicationsTotal = (int) array_sum($visitStatus);
                                $__rtSummary = ($registrationTrends ?? [])['summary'] ?? [];
                                $__rtIsAttendanceTrends = (bool) (($registrationTrends['attendanceTrends'] ?? false));
                                $__rtIsQabTrends = false;
                                $__rtPresentCount = (int) ($__rtSummary['presentCount'] ?? 0);
                                $__rtAbsentCount = (int) ($__rtSummary['absentCount'] ?? 0);
                                $__rtLateCount = (int) ($__rtSummary['lateCount'] ?? 0);
                                $__rtTotalApps = (int) ($__rtSummary['totalCount'] ?? 0);
                                $__rtPresentPct = (float) ($__rtSummary['presentPercent'] ?? 0);
                                $__rtAbsentPct = (float) ($__rtSummary['absentPercent'] ?? 0);
                                $__rtLatePct = (float) ($__rtSummary['latePercent'] ?? 0);
                                $__rtNewCount = $__rtPresentCount;
                                $__rtRenewCount = $__rtAbsentCount;
                                $__rtSubmittedCount = $__rtLateCount;
                                $__rtNewPct = $__rtPresentPct;
                                $__rtRenewPct = $__rtAbsentPct;
                                $__rtSubmittedPct = $__rtLatePct;
                                $__rtNewAffCount = 0;
                                $__rtRenewAffCount = 0;
                            ?>
                                <div class="xxl:col-span-8 xl:col-span-8 col-span-12 h-full" wire:ignore>
                            <div class="box overflow-hidden cedefop-bar-stack flex flex-col h-full mb-0">
                                <div class="box-header justify-between flex-wrap gap-y-2 shrink-0">
                                    <div class="box-title flex items-center gap-2 mb-0">
                                        <i class="ri-line-chart-line text-primary"></i>
                                        Attendance Trends
                                    </div>
                                    <div class="flex gap-1 items-center shrink-0">
                                        <button type="button" id="registration-trends-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                            <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                        </button>
                                        <button type="button" id="registration-trends-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                            <i class="ri-table-line me-1"></i> Table
                                        </button>
                                    </div>
                                </div>
                                <div class="box-body cedefop-bar-stack-body flex-1 min-h-0">
                                    <div class="cedefop-bar-block !pt-0 !border-b-0 !pb-0">
                                        <div id="registration-trends-chart-view" class="registration-trends-view">
                                            <ul id="registration-trends-summary" class="registration-trends-summary flex flex-wrap mb-3 list-none gap-3 justify-around p-4 border rounded-sm border-dashed border-defaultborder dark:border-defaultborder/10" data-attendance-trends="1" data-qab-trends="0">
                                                <li>
                                                    <div class="flex items-start gap-3">
                                                        <span class="avatar avatar-lg avatar-rounded registration-trends-summary-icon" data-palette-slot="3">
                                                            <i class="ri-user-follow-line text-xl"></i>
                                                        </span>
                                                        <div>
                                                            <span class="block mb-0 text-sm font-medium text-textmuted dark:text-textmuted/50">Present</span>
                                                            <h4 id="registration-trends-summary-new" class="font-semibold text-xl mb-0 text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(number_format($__rtPresentPct, 1)); ?>%</h4>
                                                        </div>
                                                    </div>
                                                </li>
                                                <li>
                                                    <div class="flex items-start gap-3">
                                                        <span class="avatar avatar-lg avatar-rounded registration-trends-summary-icon" data-palette-slot="6">
                                                            <i class="ri-user-unfollow-line text-xl"></i>
                                                        </span>
                                                        <div>
                                                            <span class="block mb-0 text-sm font-medium text-textmuted dark:text-textmuted/50">Absent</span>
                                                            <h4 id="registration-trends-summary-renewal" class="font-semibold text-xl mb-0 text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(number_format($__rtAbsentPct, 1)); ?>%</h4>
                                                        </div>
                                                    </div>
                                                </li>
                                                <li>
                                                    <div class="flex items-start gap-3">
                                                        <span class="avatar avatar-lg avatar-rounded registration-trends-summary-icon" data-palette-slot="4">
                                                            <i class="ri-time-line text-xl"></i>
                                                        </span>
                                                        <div>
                                                            <span class="block mb-0 text-sm font-medium text-textmuted dark:text-textmuted/50">Late</span>
                                                            <h4 id="registration-trends-summary-submitted" class="font-semibold text-xl mb-0 text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(number_format($__rtLatePct, 1)); ?>%</h4>
                                                        </div>
                                                    </div>
                                                </li>
                                            </ul>
                                            <div id="registration-trends" class="registration-trends-chart-tall" data-attendance-trends="1" data-qab-trends="0" data-trends='<?php echo json_encode($registrationTrends ?? [], 15, 512) ?>' style="min-height: 360px;"></div>
                                        </div>
                                        <div id="registration-trends-table-view" class="registration-trends-view hidden">
                                            <div class="table-responsive registration-trends-table-wrap overflow-y-auto" style="max-height: 335px !important;">
                                                <table id="registration-trends-table" class="ti-custom-table ti-custom-table-head text-nowrap" data-attendance-trends="1" data-qab-trends="0">
                                                    <thead>
                                                        <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                            <th scope="col" class="text-start">Month</th>
                                                            <th scope="col" class="text-center">Present %</th>
                                                            <th scope="col" class="text-center">Absent %</th>
                                                            <th scope="col" class="text-center">Late %</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="registration-trends-table-body">
                                                        <?php
                                                            $__rt = $registrationTrends ?? [];
                                                            $__labels = $__rt['labels'] ?? [];
                                                            $__rtNew = $__rt['data'] ?? [];
                                                            $__rtRen = $__rt['renewalData'] ?? [];
                                                            $__rtSubmitted = $__rt['submittedData'] ?? [];
                                                        ?>
                                                        <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $__labels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $__idx => $__label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                                <td><?php echo e($__label); ?></td>
                                                                <td class="text-center"><?php echo e(number_format((float) ($__rtNew[$__idx] ?? 0), 1)); ?>%</td>
                                                                <td class="text-center"><?php echo e(number_format((float) ($__rtRen[$__idx] ?? 0), 1)); ?>%</td>
                                                                <td class="text-center"><?php echo e(number_format((float) ($__rtSubmitted[$__idx] ?? 0), 1)); ?>%</td>
                                                            </tr>
                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                                            <tr>
                                                                <td colspan="4" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td>
                                                            </tr>
                                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                                <div class="xxl:col-span-4 xl:col-span-4 col-span-12 h-full">
                            <div class="box mb-0 h-full flex flex-col visit-status-card">
                                <div class="box-header justify-between shrink-0">
                                    <div class="box-title flex items-center gap-2">
                                        <i class="ri-pie-chart-2-line text-primary"></i>
                                        Employees By Type
                                    </div>
                                </div>
                                <div class="box-body visit-status-card-body flex flex-col flex-1 min-h-0 items-center gap-3 pt-1 pb-3 px-3">
                                    <div
                                        id="visit-status-chart"
                                        class="visit-status-chart-wrap flex-shrink-0 w-full flex justify-center"
                                        data-employees-by-type="1"
                                        data-visit-status='<?php echo json_encode($visitStatus, 15, 512) ?>'
                                    ></div>
                                    <div class="w-full flex-1 min-h-0 overflow-y-auto visit-status-breakdown-scroll" id="visit-status-breakdown">
                                        <ul class="list-none mb-0 p-0 space-y-2" id="visit-status-breakdown-list">
                                            <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $visitStatus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $statusLabel => $statusCount): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                                <?php
                                                    $statusPct = ($statusCount / $visitStatusBreakdownTotal) * 100;
                                                    $paletteSlot = $visitStatusPaletteSlots[$statusLabel] ?? 1;
                                                ?>
                                                <li class="visit-status-breakdown-item" data-status-label="<?php echo e($statusLabel); ?>">
                                                    <div class="flex items-center justify-between gap-2 mb-1 text-xs">
                                                        <span class="flex items-center gap-2 min-w-0">
                                                            <span class="visit-status-legend-dot shrink-0" data-palette-slot="<?php echo e($paletteSlot); ?>"></span>
                                                            <span class="font-medium text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e($statusLabel); ?></span>
                                                        </span>
                                                        <span class="shrink-0 text-defaulttextcolor dark:text-defaulttextcolor/80 text-xs">
                                                            <span class="visit-status-breakdown-count font-semibold"><?php echo e(number_format($statusCount)); ?></span>
                                                        </span>
                                                    </div>
                                                    <div class="visit-status-progress-track rounded-full">
                                                        <div
                                                            class="visit-status-progress-bar rounded-full nvqf-palette-bg-<?php echo e($paletteSlot); ?>"
                                                            role="progressbar"
                                                            style="width: <?php echo e(max($statusPct, $statusCount > 0 ? 4 : 0)); ?>%;"
                                                            aria-valuenow="<?php echo e($statusPct); ?>"
                                                            aria-valuemin="0"
                                                            aria-valuemax="100"
                                                        ></div>
                                                    </div>
                                                </li>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                                <li class="text-center text-textmuted dark:text-textmuted/50 text-xs py-4">No employment types found</li>
                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                        </ul>
                                    </div>
                                </div>
                            </div>
                                </div>
                            </div>
                        </div>
                        <!--[if BLOCK]><![endif]--><?php if($showDistributionWidgets): ?>
                        <div class="xl:col-span-4 col-span-12 flex flex-col gap-3">
                            <!-- Application Type Distribution -->
                            <div class="box overflow-hidden h-full flex flex-col mb-0">
                                <div class="box-header justify-between shrink-0">
                                    <div class="box-title flex items-center gap-2">
                                        <i class="ti ti-category text-primary"></i>
                                        Application Type Distribution
                                    </div>
                                    <a href="<?php echo e('#'); ?>" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">View All<i class="ti ti-arrow-narrow-right ms-1"></i></a>
                                </div>
                                <div class="box-body p-0">
                                    <div class="p-4 pb-0">
                                        <?php
                                            $totalApps = array_sum($appTypeDistribution ?? []);
                                            $appTypePercentages = [];
                                            foreach ($appTypeDistribution ?? [] as $type => $count) {
                                                $appTypePercentages[$type] = $totalApps > 0 ? ($count / $totalApps) * 100 : 0;
                                            }
                                            $appTypePaletteMap = [
                                                'New Registration' => 5,
                                                'Renewal' => 3,
                                                'Affiliation' => 4,
                                                'RPL Assessment' => 6,
                                            ];
                                            $appTypePaletteFallback = [3, 4, 5, 6, 7, 8];
                                            $appTypePaletteBg = [
                                                1 => 'nvqf-palette-bg-1',
                                                2 => 'nvqf-palette-bg-2',
                                                3 => 'nvqf-palette-bg-3',
                                                4 => 'nvqf-palette-bg-4',
                                                5 => 'nvqf-palette-bg-5',
                                                6 => 'nvqf-palette-bg-6',
                                                7 => 'nvqf-palette-bg-7',
                                                8 => 'nvqf-palette-bg-8',
                                            ];
                                        ?>
                                        <div class="progress-stacked progress-sm mb-3 flex gap-1">
                                            <?php $i = 0; ?>
                                            <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $appTypePercentages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type => $percent): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <?php
                                                    $paletteIdx = $appTypePaletteMap[$type] ?? $appTypePaletteFallback[$i % count($appTypePaletteFallback)];
                                                    $barClass = $appTypePaletteBg[$paletteIdx] ?? 'nvqf-palette-bg-1';
                                                ?>
                                                <div class="progress-bar <?php echo e($barClass); ?> <?php echo e($i == 0 ? '' : '!rounded-none'); ?> <?php echo e($i == count($appTypePercentages) - 1 ? '!rounded-tr-md !rounded-br-md' : ''); ?>" style="width: <?php echo e($percent); ?>%" role="progressbar" aria-valuenow="<?php echo e($percent); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                <?php $i++; ?>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                        </div>
                                        <div class="flex items-center justify-between mb-2">
                                            <div>Total Applications</div>
                                            <div class="h6 mb-0"><span class="text-success me-2 text-[11px]"><?php echo e(number_format($totalApps)); ?></span></div>
                                        </div>
                                    </div>
                                    <div class="table-responsive top-categories">
                                        <table class="table text-nowrap">
                                            <tbody>
                                                <?php $i = 0; ?>
                                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $appTypeDistribution ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <?php
                                                        $percent = $totalApps > 0 ? ($count / $totalApps) * 100 : 0;
                                                        $isLast = $i == count($appTypeDistribution) - 1;
                                                        $paletteIdx = $appTypePaletteMap[$type] ?? $appTypePaletteFallback[$i % count($appTypePaletteFallback)];
                                                    ?>
                                                    <tr class="<?php echo e(!$isLast ? 'border-b border-defaultborder dark:border-defaultborder/10' : ''); ?>">
                                                        <td><span class="font-medium"><?php echo e($type); ?></span></td>
                                                        <td><span class="font-medium"><?php echo e(number_format($count)); ?></span></td>
                                                        <td class="text-center"><span class="text-textmuted dark:text-textmuted/50 text-xs"><?php echo e(number_format($percent, 1)); ?>%</span></td>
                                                        <td class="!text-end"><span class="badge nvqf-distribution-badge" data-palette-index="<?php echo e($paletteIdx); ?>"><?php echo e(number_format($percent, 1)); ?>%</span></td>
                                                    </tr>
                                                    <?php $i++; ?>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                                <!--[if BLOCK]><![endif]--><?php if(empty($appTypeDistribution)): ?>
                                                    <tr><td colspan="4" class="text-center text-textmuted dark:text-textmuted/50">No data available</td></tr>
                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <!-- Institute Type Distribution (under Application Type Distribution on desktop) -->
                            <?php echo $__env->make('filament.resources.dashboard.partials.nvqf-institute-type-distribution-card', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>

                    <!-- Row-3: Employees By Office (organogram × office) -->
                    <div class="grid grid-cols-12 gap-x-6 mb-0 mt-6">
                        <div class="<?php echo e($isQabManager ? 'col-span-12' : 'xxl:col-span-6 col-span-12'); ?> flex flex-col min-h-0" data-master-filter-exclude="true">
                            <div class="box overflow-hidden cedefop-bar-stack h-full flex flex-col min-h-0">
                                <div class="box-header justify-between flex-wrap gap-y-2 shrink-0">
                                    <div class="box-title flex items-center gap-2 mb-0">
                                        <i class="ri-building-4-line text-primary"></i>
                                        Employees By Office
                                    </div>
                                    <div class="flex gap-1 items-center shrink-0">
                                        <button type="button" id="fee-collection-trends-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                            <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                        </button>
                                        <button type="button" id="fee-collection-trends-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                            <i class="ri-table-line me-1"></i> Table
                                        </button>
                                    </div>
                                </div>
                                <div class="box-body cedefop-bar-stack-body flex-1 min-h-0">
                                    <div class="cedefop-bar-block !pt-0 !border-b-0 !pb-0">
                                        <div id="fee-collection-trends-chart-view" class="fee-collection-trends-view">
                                            <div
                                                id="fee-collection-trends-chart"
                                                class="fee-collection-trends-chart"
                                                data-organization-chart="1"
                                                data-trends='<?php echo json_encode($feeCollectionTrends ?? [], 15, 512) ?>'
                                                style="min-height: 360px;"
                                            ></div>
                                        </div>
                                        <div id="fee-collection-trends-table-view" class="fee-collection-trends-view hidden">
                                            <div class="table-responsive fee-collection-trends-table-wrap overflow-y-auto" style="max-height: 335px !important;">
                                                <table id="fee-collection-trends-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                                    <thead>
                                                        <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                            <th scope="col" class="text-start">Role</th>
                                                            <th scope="col" class="text-center">Head Office</th>
                                                            <th scope="col" class="text-center">Regional Office</th>
                                                            <th scope="col" class="text-center">Sub Office</th>
                                                            <th scope="col" class="text-center">Admin Pool</th>
                                                            <th scope="col" class="text-center">Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="fee-collection-trends-table-body">
                                                        <?php
                                                            $__fct = $feeCollectionTrends ?? [];
                                                            $__fctLabels = $__fct['labels'] ?? [];
                                                            $__fctSeries = $__fct['series'] ?? [];
                                                            $__fctHo = $__fctSeries['head_office'] ?? [];
                                                            $__fctRo = $__fctSeries['regional_office'] ?? [];
                                                            $__fctSo = $__fctSeries['sub_office'] ?? [];
                                                            $__fctAp = $__fctSeries['admin_pool'] ?? [];
                                                        ?>
                                                        <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $__fctLabels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $__fctIdx => $__fctLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                                            <?php
                                                                $__isHeadRow = $__fctLabel === 'Head';
                                                                $__ho = $__fctHo[$__fctIdx] ?? null;
                                                                $__ro = $__fctRo[$__fctIdx] ?? null;
                                                                $__so = $__fctSo[$__fctIdx] ?? null;
                                                                $__ap = $__fctAp[$__fctIdx] ?? null;
                                                                $__headVal = (int) (($__fctSeries['head'][$__fctIdx] ?? null) ?? 0);
                                                            ?>
                                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                                <td><?php echo e($__fctLabel); ?></td>
                                                                <!--[if BLOCK]><![endif]--><?php if($__isHeadRow): ?>
                                                                    <td class="text-center" colspan="4">Covers all offices</td>
                                                                    <td class="text-center"><?php echo e(number_format($__headVal ?: 1)); ?></td>
                                                                <?php else: ?>
                                                                    <td class="text-center"><?php echo e(number_format((int) ($__ho ?? 0))); ?></td>
                                                                    <td class="text-center"><?php echo e(number_format((int) ($__ro ?? 0))); ?></td>
                                                                    <td class="text-center"><?php echo e(number_format((int) ($__so ?? 0))); ?></td>
                                                                    <td class="text-center"><?php echo e(number_format((int) ($__ap ?? 0))); ?></td>
                                                                    <td class="text-center"><?php echo e(number_format((int) ($__ho ?? 0) + (int) ($__ro ?? 0) + (int) ($__so ?? 0) + (int) ($__ap ?? 0))); ?></td>
                                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                            </tr>
                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                                            <tr>
                                                                <td colspan="6" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td>
                                                            </tr>
                                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!--[if BLOCK]><![endif]--><?php if (! ($isQabManager)): ?>
                        <div class="xxl:col-span-6 col-span-12 flex flex-col min-h-0" wire:ignore>
                            <div class="box leave-trends-box cedefop-bar-stack h-full flex flex-col min-h-0">
                                <div class="box-header justify-between flex-wrap gap-y-2 shrink-0">
                                    <div class="box-title flex items-center gap-2 mb-0">
                                        <i class="ri-calendar-check-line text-primary"></i>
                                        Leave Trends
                                    </div>
                                    <div class="flex gap-1 items-center shrink-0">
                                        <button type="button" id="qab-performance-overview-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                            <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                        </button>
                                        <button type="button" id="qab-performance-overview-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                            <i class="ri-table-line me-1"></i> Table
                                        </button>
                                    </div>
                                </div>
                                <div class="box-body cedefop-bar-stack-body flex-1 min-h-0 leave-trends-box-body">
                                    <div class="cedefop-bar-block !pt-0 !border-b-0 !pb-0">
                                        <div id="qab-performance-overview-chart-view" class="qab-performance-overview-view leave-trends-chart-scroll">
                                            <div
                                                id="qab-performance-overview-chart"
                                                class="qab-performance-overview-chart registration-trends-chart-tall leave-trends-chart"
                                                data-leave-trends="1"
                                                data-overview='<?php echo json_encode($qabPerformanceOverview ?? [], 15, 512) ?>'
                                                style="min-height: 360px;"
                                            ></div>
                                        </div>
                                        <div id="qab-performance-overview-table-view" class="qab-performance-overview-view hidden">
                                            <div class="table-responsive qab-performance-overview-table-wrap overflow-x-auto overflow-y-auto" style="max-height: 335px !important;">
                                                <table id="qab-performance-overview-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                                    <thead>
                                                        <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                            <th scope="col" class="text-start">Month</th>
                                                            <!--[if BLOCK]><![endif]--><?php $__currentLoopData = ($qabPerformanceOverview['series'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $__leaveSeries): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                <th scope="col" class="text-center"><?php echo e($__leaveSeries['name'] ?? 'Leave'); ?></th>
                                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                                            <th scope="col" class="text-center">Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="qab-performance-overview-table-body">
                                                        <?php
                                                            $__ltLabels = $qabPerformanceOverview['labels'] ?? [];
                                                            $__ltSeries = $qabPerformanceOverview['series'] ?? [];
                                                            $__ltColspan = max(2, count($__ltSeries) + 2);
                                                        ?>
                                                        <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $__ltLabels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $__ltIdx => $__ltLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                                            <?php
                                                                $__ltTotal = 0;
                                                                foreach ($__ltSeries as $__ltS) {
                                                                    $__ltTotal += (int) (($__ltS['data'][$__ltIdx] ?? 0));
                                                                }
                                                            ?>
                                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                                <td><?php echo e($__ltLabel); ?></td>
                                                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $__ltSeries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $__ltS): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                                    <td class="text-center"><?php echo e(number_format((int) ($__ltS['data'][$__ltIdx] ?? 0))); ?></td>
                                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                                                <td class="text-center"><?php echo e(number_format($__ltTotal)); ?></td>
                                                            </tr>
                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                                            <tr>
                                                                <td colspan="<?php echo e($__ltColspan); ?>" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td>
                                                            </tr>
                                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>

                </div>
            </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if (! ($isInstituteUser)): ?>
            <!-- Section: Employee Strength (sanctioned / filled / vacant) -->
            <div class="dashboard-section nvqf-ref-section mb-6" data-section="employee-strength">
                <div class="dashboard-section-content">
                    <div class="grid grid-cols-12 gap-x-6 gap-y-4">
                        <?php
                            $sanctionedStrength = \App\Support\HrmsDashboardMetrics::sanctionedStrengthDataCheck();
                            $sanctionedStrength['title'] = __('Employee Strength');
                        ?>
                        <?php if (isset($component)) { $__componentOriginal217e4e40b6825577c284b2ee95cfd290 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal217e4e40b6825577c284b2ee95cfd290 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.dashboard-sanctioned-strength-table','data' => ['dataset' => $sanctionedStrength]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.dashboard-sanctioned-strength-table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['dataset' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($sanctionedStrength)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal217e4e40b6825577c284b2ee95cfd290)): ?>
<?php $attributes = $__attributesOriginal217e4e40b6825577c284b2ee95cfd290; ?>
<?php unset($__attributesOriginal217e4e40b6825577c284b2ee95cfd290); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal217e4e40b6825577c284b2ee95cfd290)): ?>
<?php $component = $__componentOriginal217e4e40b6825577c284b2ee95cfd290; ?>
<?php unset($__componentOriginal217e4e40b6825577c284b2ee95cfd290); ?>
<?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            
            <!--[if BLOCK]><![endif]--><?php if (! ($isRegistrationAdminView)): ?>
            <!-- Section: Enrollment & Qualifications -->
            <div class="dashboard-section nvqf-ref-section mb-0" data-section="enrollment">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-line-chart-line text-primary"></i>
                            <!--[if BLOCK]><![endif]--><?php if($isInstituteUser): ?>
                                Enrollment
                            <?php elseif($isQabManager): ?>
                                Province wise Data
                            <?php else: ?>
                                Performance Insights
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </h3>
                        <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                </div>
                <div class="dashboard-section-content">
            <!-- Enrollment overview (not for Institute User) + bar charts / ISCED -->
            <div class="grid grid-cols-12 gap-x-6 mb-0" data-row-id="row-1">
                <!--[if BLOCK]><![endif]--><?php if (! ($isRegistrationAdminView)): ?>
                <!--[if BLOCK]><![endif]--><?php if(!$isInstituteUser): ?>
                <!-- Enrollment overview -->
                <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 md:col-span-12 col-span-12">
                    <div class="box overflow-hidden cedefop-bar-stack h-full">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                <i class="ri-line-chart-line text-primary"></i>
                                Enrollment overview
                            </div>
                            <p class="text-sm text-textmuted dark:text-textmuted/50 mb-0">Year wise enrollment, CBT&A by gender, and CBT&A / RPL distribution.</p>
                        </div>
                        <div class="box-body cedefop-bar-stack-body">
                            <div class="cedefop-bar-block" data-card-id="card-year-wise-enrollment">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <h4 class="cedefop-bar-block-title mb-0">Year Wise Enrollment</h4>
                                    <div class="flex gap-1">
                                        <button type="button" id="year-wise-enrollment-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                            <i class="ri-line-chart-line me-1"></i> Chart
                                        </button>
                                        <button type="button" id="year-wise-enrollment-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                            <i class="ri-table-line me-1"></i> Table
                                        </button>
                                    </div>
                                </div>
                                <div id="year-wise-enrollment-chart-view" class="year-wise-enrollment-view">
                                    <div id="year-wise-enrollment-chart" style="min-height: 260px;"></div>
                                </div>
                                <div id="year-wise-enrollment-table-view" class="year-wise-enrollment-view hidden">
                                    <div class="flex justify-end mb-2">
                                        <div class="ti-dropdown hs-dropdown">
                                            <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">
                                                Export <i class="ri-arrow-down-s-line"></i>
                                            </a>
                                            <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                                <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="year-wise-enrollment-table" data-filename="year-wise-enrollment" data-format="csv">CSV</a></li>
                                                <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="year-wise-enrollment-table" data-filename="year-wise-enrollment" data-format="xls">Excel</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table id="year-wise-enrollment-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                            <thead>
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <th scope="col">Year</th>
                                                    <th scope="col" class="text-end">AJK</th>
                                                    <th scope="col" class="text-end">Baluchistan</th>
                                                    <th scope="col" class="text-end">GB</th>
                                                    <th scope="col" class="text-end">ICT</th>
                                                    <th scope="col" class="text-end">KP</th>
                                                    <th scope="col" class="text-end">FATA</th>
                                                    <th scope="col" class="text-end">Punjab</th>
                                                    <th scope="col" class="text-end">Sindh</th>
                                                    <th scope="col" class="text-end">Total</th>
                                                </tr>
                                            </thead>
                                            <tbody id="year-wise-enrollment-table-body">
                                                <!-- Populated by JavaScript -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="cedefop-bar-block" data-card-id="card-cbta">
                                <h4 class="cedefop-bar-block-title flex items-center gap-2">CBT&A <i class="ri-pencil-line text-textmuted text-sm"></i></h4>
                                <h4 class="font-semibold text-2xl mb-4" id="cbta-total">517,099</h4>
                                <div class="mb-3">
                                    <div class="flex items-center justify-between mb-1">
                                        <div class="flex items-center gap-2">
                                            <i class="ri-men-line nvqf-palette-text-4"></i>
                                            <span class="text-sm font-medium">Male</span>
                                        </div>
                                        <span class="text-sm font-medium" id="cbta-male">265,253</span>
                                    </div>
                                    <div class="progress progress-sm" role="progressbar">
                                        <div class="progress-bar nvqf-palette-bg-4" id="cbta-male-progress" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="flex items-center justify-between mb-1">
                                        <div class="flex items-center gap-2">
                                            <i class="ri-women-line nvqf-palette-text-5"></i>
                                            <span class="text-sm font-medium">Female</span>
                                        </div>
                                        <span class="text-sm font-medium" id="cbta-female">251,799</span>
                                    </div>
                                    <div class="progress progress-sm" role="progressbar">
                                        <div class="progress-bar nvqf-palette-bg-5" id="cbta-female-progress" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="nvqf-palette-tint-6 rounded p-1">
                                        <i class="ri-group-line nvqf-palette-text-6"></i>
                                    </div>
                                    <span class="text-sm font-medium" id="cbta-trans">47</span>
                                </div>
                            </div>
                            <!--[if BLOCK]><![endif]--><?php if(!$isInstituteUser): ?>
                            <div class="cedefop-bar-block" data-card-id="card-enrollment-distribution">
                                <h4 class="cedefop-bar-block-title" id="enrollment-distribution-title">CBT&A(0) / RPL(0)</h4>
                                <div id="enrollment-distribution-chart" style="min-height: 260px;"></div>
                                <div class="flex justify-center gap-4 mt-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-4 h-4 nvqf-palette-swatch-6 rounded"></div>
                                        <span class="text-sm font-medium">CBT&A</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-4 h-4 nvqf-palette-swatch-7 rounded"></div>
                                        <span class="text-sm font-medium">RPL</span>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                    </div>
                </div>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                <!--[if BLOCK]><![endif]--><?php if(!$isInstituteUser && !$isQabManager): ?>
                <!-- Bar charts: province chart (8) + Live Activity Feed (4); ISCED full width below when shown -->
                <div class="<?php echo e($isRegistrationAdminView ? 'xxl:col-span-12 xl:col-span-12 lg:col-span-12' : 'xxl:col-span-6 xl:col-span-6 lg:col-span-6'); ?> md:col-span-12 col-span-12 hidden">
                    <div class="grid grid-cols-12 gap-x-6 gap-y-4 items-stretch">
                        <div class="xxl:col-span-8 lg:col-span-12 col-span-12 flex flex-col min-h-0">
                            <div class="box overflow-hidden cedefop-bar-stack h-full flex flex-col min-h-0">
                        <div class="box-header justify-between flex-wrap gap-y-2 shrink-0">
                            <div class="box-title flex items-center gap-2 mb-0">
                                <i class="ri-bar-chart-horizontal-line text-primary"></i>
                                Institutes, Assessors &amp; Convenors by Province
                            </div>
                            <div class="flex gap-1 items-center shrink-0">
                                <button type="button" id="province-institutes-assessors-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                    <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                </button>
                                <button type="button" id="province-institutes-assessors-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                    <i class="ri-table-line me-1"></i> Table
                                </button>
                            </div>
                        </div>
                        <div class="box-body cedefop-bar-stack-body flex-1 min-h-0">
                            <div class="cedefop-bar-block !pt-0 !border-b-0 !pb-0">
                                <div id="province-institutes-assessors-convenors-chart-view" class="province-institutes-assessors-view">
                                    <div id="province-institutes-assessors-convenors-chart" class="cedefop-bar-chart" style="min-height: 500px;"></div>
                                </div>
                                <div id="province-institutes-assessors-convenors-table-view" class="province-institutes-assessors-view hidden">
                                    <div class="flex justify-end mb-2">
                                        <div class="ti-dropdown hs-dropdown">
                                            <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">
                                                Export <i class="ri-arrow-down-s-line"></i>
                                            </a>
                                            <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                                <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="province-institutes-assessors-convenors-table" data-filename="institutes-assessors-convenors-by-province" data-format="csv">CSV</a></li>
                                                <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="province-institutes-assessors-convenors-table" data-filename="institutes-assessors-convenors-by-province" data-format="xls">Excel</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table id="province-institutes-assessors-convenors-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                            <thead>
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <th scope="col" class="text-start">Province</th>
                                                    <th scope="col" class="text-center">Institutes</th>
                                                    <th scope="col" class="text-center">Assessors</th>
                                                    <th scope="col" class="text-center">Convenors</th>
                                                </tr>
                                            </thead>
                                            <tbody id="province-institutes-assessors-convenors-table-body">
                                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $allProvinceNames; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $province): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <td class="text-start"><?php echo e($province); ?></td>
                                                    <td class="text-center"><?php echo e(number_format($instituteByProvince[$province] ?? 0)); ?></td>
                                                    <td class="text-center"><?php echo e(number_format($assessorByProvince[$province] ?? 0)); ?></td>
                                                    <td class="text-center"><?php echo e(number_format($convenorByProvince[$province] ?? 0)); ?></td>
                                                </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="nvqf-province-chart-totals flex flex-wrap justify-center items-center gap-x-6 gap-y-2 mt-2 pt-0.5" role="group" aria-label="Totals for chart series">
                                    <div class="nvqf-province-chart-total-series flex items-center gap-2">
                                        <span class="nvqf-province-chart-total-marker nvqf-palette-swatch-4 inline-block shrink-0 rounded-full" aria-hidden="true"></span>
                                        <span class="nvqf-province-chart-total-label">Institutes</span>
                                        <span id="institute-province-total" class="nvqf-province-chart-total-value"><?php echo e(number_format($provinceInstitutesTotal)); ?></span>
                                    </div>
                                    <div class="nvqf-province-chart-total-series flex items-center gap-2">
                                        <span class="nvqf-province-chart-total-marker nvqf-palette-swatch-3 inline-block shrink-0 rounded-full" aria-hidden="true"></span>
                                        <span class="nvqf-province-chart-total-label">Assessors</span>
                                        <span id="assessors-province-total" class="nvqf-province-chart-total-value"><?php echo e(number_format($provinceAssessorsTotal)); ?></span>
                                    </div>
                                    <div class="nvqf-province-chart-total-series flex items-center gap-2">
                                        <span class="nvqf-province-chart-total-marker nvqf-palette-swatch-2 inline-block shrink-0 rounded-full" aria-hidden="true"></span>
                                        <span class="nvqf-province-chart-total-label">Convenors</span>
                                        <span id="convenors-province-total" class="nvqf-province-chart-total-value"><?php echo e(number_format($provinceConvenorsTotal)); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                        </div>
                        <!--[if BLOCK]><![endif]--><?php if (! ($isRegistrationAdminView)): ?>
                        <div class="col-span-12">
                            <?php echo $__env->make('filament.resources.dashboard.partials.nvqf-isced-wise-enrollment-panel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </div>
                <?php elseif($isInstituteUser): ?>
                <!-- Institute User: ISCED (8) | right: CBT&A Male/Female → CBT&A vs RPL → RPL&A Male/Female (dummy counts) -->
                <div class="col-span-12">
                    <div class="grid grid-cols-12 gap-x-6 gap-y-4 items-stretch">
                        <div class="xxl:col-span-8 xl:col-span-8 lg:col-span-12 col-span-12 flex flex-col min-h-0">
                            <?php echo $__env->make('filament.resources.dashboard.partials.nvqf-isced-wise-enrollment-panel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </div>
                        <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-12 col-span-12 flex flex-col gap-0 min-h-0">
                            <?php echo $__env->make('filament.resources.dashboard.partials.nvqf-institute-type-distribution-card', [
                                'distributionCardTitle' => 'CBT&A',
                                'distributionData' => ['Male' => 142, 'Female' => 58],
                                'distributionPaletteMap' => ['Male' => 4, 'Female' => 5],
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php echo $__env->make('filament.resources.dashboard.partials.nvqf-institute-type-distribution-card', [
                                'distributionCardTitle' => 'RPL',
                                'distributionData' => ['Male' => 88, 'Female' => 112],
                                'distributionPaletteMap' => ['Male' => 6, 'Female' => 7],
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php echo $__env->make('filament.resources.dashboard.partials.nvqf-cbta-vs-rpl-assessments-card', [
                                'cbtaRpl' => $instituteKeyMetrics['cbtaVsRpl'] ?? ['CBT&A' => 0, 'RPL' => 0],
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            </div>

            <!--[if BLOCK]><![endif]--><?php if(!$isInstituteUser): ?>
            <!-- Province Map (left) + Summary Chart/Table (right) - side by side, no overlap -->
            <div class="hidden grid grid-cols-12 mb-6" <?php if($isQabManager): ?> data-nvqf-province-map-institutes-only="1" <?php endif; ?>>
                <div class="xxl:col-span-8 col-span-12">
                    <div class="box overflow-hidden nvqf-no-zoom h-full province-map-box">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                <i class="ri-map-2-line text-primary"></i>
                                Province Map
                            </div>
                        </div>
                        <div class="box-body p-0" id="province-institutes-assessors-convenors-map-view" data-geo-url="<?php echo e(asset('assets/data/pakistan-provinces.json')); ?>" data-occupied-kashmir-url="<?php echo e(asset('assets/data/occupied-kashmir.json')); ?>" data-district-geo-url="<?php echo e(asset('assets/data/' . config('nvqf-dashboard.district_geo_file', 'pakistan-districts-major-divisions.json'))); ?>">
                            <div style="height: 530px !important;">
                                <canvas id="province-choropleth-canvas" style="width: 100%; height: 100%;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box h-full province-map-summary-box" style="box-shadow: none !important;">
                        <div class="box-header justify-between flex-wrap gap-2" style="padding-top: 8px !important; padding-bottom: 8px !important;">
                            <h4 class="box-title mb-0" id="province-map-summary-heading">Pakistan</h4>
                            <div class="flex gap-1 items-center shrink-0 flex-wrap">
                                <button type="button" id="province-map-summary-show-all" class="ti-btn ti-btn-soft-primary ti-btn-sm hidden" title="Show all provinces">Show all</button>
                                <button type="button" id="province-map-summary-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                    <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                </button>
                                <button type="button" id="province-map-summary-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                    <i class="ri-table-line me-1"></i> Table
                                </button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div id="province-map-summary-chart-view" class="province-map-summary-view">
                                <div class="province-map-summary-chart-scroll">
                                    <div id="province-map-summary-chart"></div>
                                </div>
                                <div id="province-map-summary-empty" class="hidden text-center text-textmuted dark:text-textmuted/50 text-sm py-8">
                                    No data available for selected province.
                                </div>
                            </div>
                            <div id="province-map-summary-table-view" class="province-map-summary-view hidden">
                                <div class="flex justify-end mb-2">
                                    <div class="ti-dropdown hs-dropdown">
                                        <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">Export <i class="ri-arrow-down-s-line"></i></a>
                                        <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="province-map-summary-table" data-filename="province-map-institutes-assessors-convenors" data-format="csv">CSV</a></li>
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="province-map-summary-table" data-filename="province-map-institutes-assessors-convenors" data-format="xls">Excel</a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="table-responsive province-map-summary-table-wrap">
                                    <table id="province-map-summary-table" class="ti-custom-table ti-custom-table-head text-nowrap" data-nvqf-hide-map-summary-enrollments="<?php echo e(($isRegistrationAdminView || $isQabManager) ? '1' : '0'); ?>" data-nvqf-hide-map-summary-assessors-convenors="<?php echo e($isQabManager ? '1' : '0'); ?>" data-nvqf-institutes-only="<?php echo e($isQabManager ? '1' : '0'); ?>">
                                        <thead>
                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                <th scope="col" id="province-map-summary-table-first-header">Province</th>
                                                <!--[if BLOCK]><![endif]--><?php if (! ($isRegistrationAdminView)): ?>
                                                <th scope="col" class="text-center">Enrollments</th>
                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                <th scope="col" class="text-center">Institutes</th>
                                                <!--[if BLOCK]><![endif]--><?php if (! ($isQabManager)): ?>
                                                <th scope="col" class="text-center">Assessors</th>
                                                <th scope="col" class="text-center">Convenors</th>
                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                            </tr>
                                        </thead>
                                        <tbody id="province-map-summary-table-body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>



            <!-- Top 15: independent cards (hidden for registration system admin) -->
            <!--[if BLOCK]><![endif]--><?php if(!$isRegistrationAdminView): ?>
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">District Wise Enrollment (Top 15)</div>
                            <div class="flex gap-1 items-center shrink-0">
                                <button type="button" id="district-top15-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                    <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                </button>
                                <button type="button" id="district-top15-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                    <i class="ri-table-line me-1"></i> Table
                                </button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div id="district-top15-chart-view" class="district-top15-view">
                                <div id="district-top15-chart"></div>
                            </div>
                            <div id="district-top15-table-view" class="district-top15-view hidden">
                                <div class="flex justify-end mb-2">
                                    <div class="ti-dropdown hs-dropdown">
                                        <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">Export <i class="ri-arrow-down-s-line"></i></a>
                                        <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="district-top15-table" data-filename="district-wise-enrollment-top15" data-format="csv">CSV</a></li>
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="district-top15-table" data-filename="district-wise-enrollment-top15" data-format="xls">Excel</a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="district-top15-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                        <thead>
                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                <th scope="col" class="text-start">District</th>
                                                <th scope="col" class="text-end">Enrollment</th>
                                            </tr>
                                        </thead>
                                        <tbody id="district-top15-table-body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">CBT Qualification (Top 15)</div>
                            <div class="flex gap-1 items-center shrink-0">
                                <button type="button" id="cbt-qual-top15-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                    <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                </button>
                                <button type="button" id="cbt-qual-top15-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                    <i class="ri-table-line me-1"></i> Table
                                </button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div id="cbt-qual-top15-chart-view" class="cbt-qual-top15-view">
                                <div id="cbt-qualification-top15-chart"></div>
                            </div>
                            <div id="cbt-qual-top15-table-view" class="cbt-qual-top15-view hidden">
                                <div class="flex justify-end mb-2">
                                    <div class="ti-dropdown hs-dropdown">
                                        <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">Export <i class="ri-arrow-down-s-line"></i></a>
                                        <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="cbt-qualification-top15-table" data-filename="cbt-qualification-top15" data-format="csv">CSV</a></li>
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="cbt-qualification-top15-table" data-filename="cbt-qualification-top15" data-format="xls">Excel</a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="cbt-qualification-top15-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                        <thead>
                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                <th scope="col" class="text-start">Qualification</th>
                                                <th scope="col" class="text-end">Enrollment</th>
                                            </tr>
                                        </thead>
                                        <tbody id="cbt-qualification-top15-table-body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">RPL Qualification (Top 15)</div>
                            <div class="flex gap-1 items-center shrink-0">
                                <button type="button" id="rpl-qual-top15-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                    <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                </button>
                                <button type="button" id="rpl-qual-top15-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                    <i class="ri-table-line me-1"></i> Table
                                </button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div id="rpl-qual-top15-chart-view" class="rpl-qual-top15-view">
                                <div id="rpl-qualification-top15-chart"></div>
                            </div>
                            <div id="rpl-qual-top15-table-view" class="rpl-qual-top15-view hidden">
                                <div class="flex justify-end mb-2">
                                    <div class="ti-dropdown hs-dropdown">
                                        <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">Export <i class="ri-arrow-down-s-line"></i></a>
                                        <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="rpl-qualification-top15-table" data-filename="rpl-qualification-top15" data-format="csv">CSV</a></li>
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="rpl-qualification-top15-table" data-filename="rpl-qualification-top15" data-format="xls">Excel</a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="rpl-qualification-top15-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                        <thead>
                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                <th scope="col" class="text-start">Qualification</th>
                                                <th scope="col" class="text-end">Enrollment</th>
                                            </tr>
                                        </thead>
                                        <tbody id="rpl-qualification-top15-table-body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if($isInstituteUser): ?>
            <!-- Section: Assessments (Institute User only: Certificates, Recent/Pending/District, Coming/Completed, CBT&A vs RPL) -->
            <div class="dashboard-section nvqf-ref-section mb-0" data-section="assessments" style=" padding-bottom:0px !important;">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-file-check-line text-primary"></i>
                            Assessments
                        </h3>
                    </div>
                </div>
                <div class="dashboard-section-content">
                    <!-- Coming & Completed assessments: Qualification + Date; same scroll shell as Recent Applications row -->
                    <div class="grid grid-cols-12 gap-x-6 mb-0 items-stretch nvqf-dashboard-apps-row">
                        <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-12 col-span-12 flex flex-col min-h-0">
                            <div class="box overflow-hidden h-full flex flex-col min-h-0">
                                <div class="box-header justify-between shrink-0">
                                    <div class="box-title flex items-center gap-2">
                                        Coming Assessments
                                    </div>
                                    <span class="invisible ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm select-none" aria-hidden="true" tabindex="-1">More<i class="ti ti-arrow-narrow-right ms-1"></i></span>
                                </div>
                                <div class="box-body p-0 flex-1 flex flex-col min-h-0 overflow-auto" style="max-height: 390px;">
                                    <div class="table-responsive nvqf-dashboard-apps-scroll flex-1 min-h-0 overflow-y-auto overflow-x-auto">
                                        <table class="ti-custom-table w-full table-fixed nvqf-institute-assessment-table">
                                            <colgroup>
                                                <col />
                                                <col style="width: 7.5rem" />
                                            </colgroup>
                                            <thead class="sticky top-0 bg-white dark:bg-bodybg z-10">
                                                <tr><th class="min-w-0">Qualification</th><th class="whitespace-nowrap w-[7.5rem]">Date</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                    $assessmentRowPaletteOrder = [3, 4, 5, 6, 7, 8];
                                                    $comingRows = array_values(array_pad(
                                                        array_slice($instituteKeyMetrics['comingAssessments'] ?? [], 0, 6),
                                                        6,
                                                        ['name' => null, 'date' => null]
                                                    ));
                                                ?>
                                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $comingRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <?php $rowPaletteIdx = $assessmentRowPaletteOrder[$loop->index % count($assessmentRowPaletteOrder)]; ?>
                                                    <tr>
                                                        <td class="min-w-0 align-top">
                                                            <div class="flex items-start gap-2 min-w-0">
                                                                <span class="nvqf-dashboard-row-icon-wrap shrink-0" data-palette-index="<?php echo e($rowPaletteIdx); ?>" aria-hidden="true"><i class="ti ti-building text-[1rem]"></i></span>
                                                                <span class="font-medium whitespace-normal break-words"><?php echo e(filled($row['name'] ?? null) ? $row['name'] : '—'); ?></span>
                                                            </div>
                                                        </td>
                                                        <td class="align-top whitespace-nowrap w-[7.5rem]"><span class="text-xs"><?php echo e(filled($row['date'] ?? null) ? $row['date'] : '—'); ?></span></td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-12 col-span-12 flex flex-col min-h-0">
                            <div class="box overflow-hidden h-full flex flex-col min-h-0">
                                <div class="box-header justify-between shrink-0">
                                    <div class="box-title flex items-center gap-2">
                                        Completed Assessments
                                    </div>
                                    <span class="invisible ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm select-none" aria-hidden="true" tabindex="-1">More<i class="ti ti-arrow-narrow-right ms-1"></i></span>
                                </div>
                                <div class="box-body p-0 flex-1 flex flex-col min-h-0 overflow-auto" style="max-height: 390px;">
                                    <div class="table-responsive nvqf-dashboard-apps-scroll flex-1 min-h-0 overflow-y-auto overflow-x-auto">
                                        <table class="ti-custom-table w-full table-fixed nvqf-institute-assessment-table">
                                            <colgroup>
                                                <col />
                                                <col style="width: 7.5rem" />
                                            </colgroup>
                                            <thead class="sticky top-0 bg-white dark:bg-bodybg z-10">
                                                <tr><th class="min-w-0">Qualification</th><th class="whitespace-nowrap w-[7.5rem]">Date</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                    $completedRows = array_values(array_pad(
                                                        array_slice($instituteKeyMetrics['completedAssessments'] ?? [], 0, 6),
                                                        6,
                                                        ['name' => null, 'date' => null]
                                                    ));
                                                ?>
                                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $completedRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <?php $rowPaletteIdx = $assessmentRowPaletteOrder[$loop->index % count($assessmentRowPaletteOrder)]; ?>
                                                    <tr>
                                                        <td class="min-w-0 align-top">
                                                            <div class="flex items-start gap-2 min-w-0">
                                                                <span class="nvqf-dashboard-row-icon-wrap shrink-0" data-palette-index="<?php echo e($rowPaletteIdx); ?>" aria-hidden="true"><i class="ti ti-building text-[1rem]"></i></span>
                                                                <span class="font-medium whitespace-normal break-words"><?php echo e(filled($row['name'] ?? null) ? $row['name'] : '—'); ?></span>
                                                            </div>
                                                        </td>
                                                        <td class="align-top whitespace-nowrap w-[7.5rem]"><span class="text-xs"><?php echo e(filled($row['date'] ?? null) ? $row['date'] : '—'); ?></span></td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            
            <!--[if BLOCK]><![endif]--><?php if(!$isRegistrationAdminView || $isInstituteUser): ?>
            <!-- Section: Assessments -->
            <div class="dashboard-section nvqf-ref-section mb-0" data-section="assessments" style=" padding-bottom:0px !important;">
                <!-- <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-file-check-line text-primary"></i>
                            Assessments
                        </h3>
                        <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                </div> -->
                <div class="dashboard-section-content">
            <!-- CBT Assessment & RPL Assessment Row -->
            <div class="grid grid-cols-12 gap-x-6 mb-0 dashboard-row" data-row-id="row-2">
                
                <!-- Card 2: CBT Assessment Pie Charts -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-cbt-assessment">
                    <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi relative">
                        <div class="box-header justify-between">
                            <div class="box-title">CBT Assessment</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <div class="text-center mb-2 text-sm font-medium">Assessment Status</div>
                                    <div id="cbt-assessment-status-chart" style="min-height: 200px;"></div>
                                </div>
                                <div>
                                    <div class="text-center mb-2 text-sm font-medium">Certificate Status</div>
                                    <div id="cbt-certificate-status-chart" style="min-height: 200px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: RPL Assessment Pie Charts -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-rpl-assessment">
                    <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi relative">
                        <div class="box-header justify-between">
                            <div class="box-title">RPL Assessment</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <div class="text-center mb-2 text-sm font-medium">Assessment Status</div>
                                    <div id="rpl-assessment-status-chart" style="min-height: 200px;"></div>
                                </div>
                                <div>
                                    <div class="text-center mb-2 text-sm font-medium">Certificate Status</div>
                                    <div id="rpl-certificate-status-chart" style="min-height: 200px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card: Certificates Overview (CBT + RPL combined) - shown to all including Institute User -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-certificates-overview">
                    <div class="box overflow-hidden main-content-card nvqf-ref-main-kpi relative">
                        <div class="box-header justify-between">
                            <div class="box-title">Certificates Overview</div>
                        </div>
                        <div class="box-body">
                            <div class="text-center mb-2 text-sm font-medium">Issued vs Pending (CBT + RPL)</div>
                            <div id="certificates-overview-chart" style="min-height: 200px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Statistics Cards Row (Instructors, Dropout, CBT&A Status, RPL Status) - Row 4; Instructors/Dropout hidden for Institute_User -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 dashboard-row" data-row-id="row-4">
                <!--[if BLOCK]><![endif]--><?php if (! ($isInstituteUser)): ?>
                <!-- Card: Instructors -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-instructors-stat">
                    <div class="box overflow-hidden h-full relative">
                        <div class="box-body p-0 h-full">
                            <div class="nvqf-palette-bg-4 rounded-lg p-4 h-full min-h-[120px] flex flex-col justify-between relative">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="bg-white/20 rounded-lg p-2">
                                            <i class="ri-user-line text-white text-2xl"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-white font-semibold text-2xl mb-0" id="card-instructors">7,565</h4>
                                            <p class="text-white/80 text-sm mb-0">Instructors</p>
                                        </div>
                                    </div>
                                    <span id="instructors-trend" class="absolute top-3 right-3 text-xs font-medium px-2 py-0.5 rounded-full bg-white/20 text-white" title="vs previous period"></span>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-white/90 text-sm mt-2">
                                    <span class="flex items-center gap-1">
                                        <i class="ri-men-line text-sm"></i>
                                        <span id="instructors-male">—</span>
                                        <span id="instructors-male-pct" class="text-white/70 text-xs"></span>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <i class="ri-women-line text-sm"></i>
                                        <span id="instructors-female">—</span>
                                        <span id="instructors-female-pct" class="text-white/70 text-xs"></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                <!--[if BLOCK]><![endif]--><?php if (! ($isInstituteUser)): ?>
                <!-- Card: Dropout -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-dropout-stat">
                    <div class="box overflow-hidden h-full relative">
                        <div class="box-body p-0 h-full">
                            <div class="nvqf-palette-bg-6 rounded-lg p-4 h-full min-h-[120px] flex flex-col justify-between relative overflow-hidden">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="bg-white/20 rounded-lg p-2">
                                            <i class="ri-user-unfollow-line text-white text-2xl"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-white font-semibold text-2xl mb-0" id="card-dropout">14,351</h4>
                                            <p class="text-white/80 text-sm mb-0">Dropout <span id="dropout-rate" class="text-white/70 text-xs font-normal" title="% of total enrollment"></span></p>
                                        </div>
                                    </div>
                                    <span id="dropout-trend" class="absolute top-3 right-3 text-xs font-medium px-2 py-0.5 rounded-full bg-white/20 text-white" title="vs previous period"></span>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-white/90 text-sm mt-2">
                                    <span class="flex items-center gap-1">
                                        <i class="ri-men-line text-sm"></i>
                                        <span id="dropout-male">9,179</span>
                                        <span id="dropout-male-pct" class="text-white/70 text-xs"></span>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <i class="ri-women-line text-sm"></i>
                                        <span id="dropout-female">5,167</span>
                                        <span id="dropout-female-pct" class="text-white/70 text-xs"></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                <!-- Card: CBT&A Status -->
                <div class="<?php echo e($isInstituteUser ? 'xxl:col-span-6 xl:col-span-6 lg:col-span-6' : 'xxl:col-span-3 xl:col-span-4 lg:col-span-4'); ?> md:col-span-6 col-span-12 dashboard-card" data-card-id="card-cbta-status">
                    <div class="box overflow-hidden h-full relative">
                        <div class="box-header justify-between">
                            <div class="box-title">CBT&A Status</div>
                        </div>

                        <div class="box-body p-0 h-full">
                            <div class="p-4 h-full min-h-[120px] flex flex-col justify-center">
                                <div class="flex flex-col gap-2">
                                    <div class="nvqf-palette-bg-4 rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-close-circle-line text-white"></i>
                                        <span class="text-white font-medium">
                                            NYC: <span id="cbta-nyc">5,890</span>
                                        </span>
                                    </div>
                                    <div class="nvqf-palette-bg-5 rounded-lg px-3 py-2 flex items-center gap-2">
                                        <span class="text-white font-medium">
                                            Ab: <span id="cbta-abandoned">19,670</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card: RPL Status -->
                <div class="<?php echo e($isInstituteUser ? 'xxl:col-span-6 xl:col-span-6 lg:col-span-6' : 'xxl:col-span-3 xl:col-span-4 lg:col-span-4'); ?> md:col-span-6 col-span-12 dashboard-card" data-card-id="card-rpl-status">
                    <div class="box overflow-hidden h-full relative">
                        <div class="box-header justify-between">
                            <div class="box-title">RPL Status</div>
                        </div>

                        <div class="box-body p-0 h-full">
                            <div class="p-4 h-full min-h-[120px] flex flex-col justify-center">
                                <div class="flex flex-col gap-2">
                                    <div class="nvqf-palette-bg-6 rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-close-circle-line text-white"></i>
                                        <span class="text-white font-medium">
                                            NYC: <span id="rpl-nyc">4,322</span>
                                        </span>
                                    </div>
                                    <div class="nvqf-palette-bg-7 rounded-lg px-3 py-2 flex items-center gap-2">
                                        <span class="text-white font-medium">
                                            Ab: <span id="rpl-abandoned">11,642</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                </div>
            </div>

            </div>

            <!-- Charts Row 3: Status 30 Days Area Charts -->
            <div class="grid grid-cols-12 gap-x-6 mb-0">
                <div class="xxl:col-span-3 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">CBT Enrollment Status (last 30 days)</div>
                        </div>
                        <div class="box-body">
                            <div id="cbt-enrollment-status-chart"></div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-3 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">RPL Enrollment Status (last 30 days)</div>
                        </div>
                        <div class="box-body">
                            <div id="rpl-enrollment-status-chart"></div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-3 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Modular Assessment Status (last 30 days)</div>
                        </div>
                        <div class="box-body">
                            <div id="modular-assessment-status-chart"></div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-3 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Intg Assessment Status (last 30 days)</div>
                        </div>
                        <div class="box-body">
                            <div id="intg-assessment-status-chart"></div>
                        </div>
                    </div>
                </div>
            </div>
                </div>
            </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if(!$isInstituteUser && !$isRegistrationAdminView): ?>
            <!-- Section: Demographics (hidden for institute portal users) -->
            <div class="dashboard-section nvqf-ref-section mb-6" data-section="demographics">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-user-line text-primary"></i>
                            Demographics
                        </h3>
                        <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">Gender and age distribution, and enrollment by province and stream.</p>
                </div>
                <div class="dashboard-section-content">
            <!-- Charts Row 1: Male%, Female%, Disability%, and Age Distribution (4 cards in one line) -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 items-stretch">
                <!-- Male% Pie Chart -->
                <div class="xxl:col-span-3 col-span-12 flex">
                    <div class="box flex flex-col flex-1 w-full">
                        <div class="box-header justify-between">
                            <div class="box-title">Male%</div>
                        </div>
                        <div class="box-body flex-1 flex flex-col min-h-[250px]">
                            <div id="male-completion-chart" class="flex-1 min-h-[250px]"></div>
                        </div>
                    </div>
                </div>

                <!-- Female% Pie Chart -->
                <div class="xxl:col-span-3 col-span-12 flex">
                    <div class="box flex flex-col flex-1 w-full">
                        <div class="box-header justify-between">
                            <div class="box-title">Female%</div>
                        </div>
                        <div class="box-body flex-1 flex flex-col min-h-[250px]">
                            <div id="female-completion-chart" class="flex-1 min-h-[250px]"></div>
                        </div>
                    </div>
                </div>

                <!-- Disability% Pie Chart -->
                <div class="xxl:col-span-3 col-span-12 flex">
                    <div class="box flex flex-col flex-1 w-full">
                        <div class="box-header justify-between">
                            <div class="box-title">Disability%</div>
                        </div>
                        <div class="box-body flex-1 flex flex-col min-h-[250px]">
                            <div id="disability-chart" class="flex-1 min-h-[250px]"></div>
                        </div>
                    </div>
                </div>

                <!-- Age Distribution Pie -->
                <div class="xxl:col-span-3 col-span-12 flex">
                    <div class="box flex flex-col flex-1 w-full">
                        <div class="box-header justify-between">
                            <div class="box-title">Age wise enrolment%</div>
                            <div class="flex gap-1 items-center shrink-0">
                                <button type="button" id="age-distribution-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                    <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                </button>
                                <button type="button" id="age-distribution-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                    <i class="ri-table-line me-1"></i> Table
                                </button>
                            </div>
                        </div>
                        <div class="box-body flex-1 flex flex-col min-h-[250px]">
                            <div id="age-distribution-chart-view" class="age-distribution-view">
                                <div id="age-distribution-chart" class="flex-1 min-h-[250px]"></div>
                            </div>
                            <div id="age-distribution-table-view" class="age-distribution-view hidden">
                                <div class="flex justify-end mb-2">
                                    <div class="ti-dropdown hs-dropdown">
                                        <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">Export <i class="ri-arrow-down-s-line"></i></a>
                                        <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="age-distribution-table" data-filename="age-wise-enrolment" data-format="csv">CSV</a></li>
                                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="age-distribution-table" data-filename="age-wise-enrolment" data-format="xls">Excel</a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="age-distribution-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                        <thead>
                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                <th scope="col" class="text-start">Age group</th>
                                                <th scope="col" class="text-end">Count</th>
                                            </tr>
                                        </thead>
                                        <tbody id="age-distribution-table-body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Tables Row -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <!-- Gender Wise Table -->
                <div class="xxl:col-span-6 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Gender Wise by Province</div>
                            <div class="ti-dropdown hs-dropdown">
                                <a href="javascript:void(0);" 
                                   class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">
                                    Export <i class="ri-arrow-down-s-line"></i>
                                </a>
                                <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">CSV</a></li>
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">Excel</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="box-body p-0">
                            <div class="table-responsive">
                                <table class="ti-custom-table ti-custom-table-head text-nowrap" style="table-layout: fixed; width: 100%;">
                                    <colgroup>
                                        <col style="width: 28%;">
                                        <col style="width: 18%;">
                                        <col style="width: 18%;">
                                        <col style="width: 18%;">
                                        <col style="width: 18%;">
                                    </colgroup>
                                    <thead>
                                        <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                            <th scope="col" class="text-start">Province</th>
                                            <th scope="col" class="text-center">Male</th>
                                            <th scope="col" class="text-center">Female</th>
                                            <th scope="col" class="text-center">Disability</th>
                                            <th scope="col" class="text-center">Trans</th>
                                        </tr>
                                    </thead>
                                    <tbody id="gender-wise-table-body">
                                        <!-- Populated by JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stream Wise Table -->
                <div class="xxl:col-span-6 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Stream Wise by Province</div>
                            <div class="ti-dropdown hs-dropdown">
                                <a href="javascript:void(0);" 
                                   class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">
                                    Export <i class="ri-arrow-down-s-line"></i>
                                </a>
                                <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">CSV</a></li>
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">Excel</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="box-body p-0">
                            <div class="table-responsive">
                                <table class="ti-custom-table ti-custom-table-head text-nowrap" style="table-layout: fixed; width: 100%;">
                                    <colgroup>
                                        <col style="width: 40%;">
                                        <col style="width: 30%;">
                                        <col style="width: 30%;">
                                    </colgroup>
                                    <thead>
                                        <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                            <th scope="col" class="text-start">Province</th>
                                            <th scope="col" class="text-center">CBT&A</th>
                                            <th scope="col" class="text-center">RPL</th>
                                        </tr>
                                    </thead>
                                    <tbody id="stream-wise-table-body">
                                        <!-- Populated by JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
                </div>
            </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if (! ($isRegistrationAdminView)): ?>
            <!-- Section: Courses -->
            <div class="dashboard-section nvqf-ref-section mb-0" data-section="courses" style=" padding-bottom:0px !important;">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-book-open-line text-primary"></i>
                            Courses
                        </h3>
                        <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                </div>
                <div class="dashboard-section-content">
                    <div class="box overflow-hidden mb-0">
                        <div class="box-header justify-between">
                            <div class="box-title">Latest Courses</div>
                            <a href="javascript:void(0);" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">View All<i class="ti ti-arrow-narrow-right ms-1"></i></a>
                        </div>
                        <div class="box-body pt-1 overflow-hidden">
                            <div class="swiper nvqf-latest-courses-swiper swiper-basic">
                                <div class="swiper-wrapper">
                                    <?php
                                        $courses = $dashboardData['latestCourses'] ?? [];
                                        if (empty($courses)) {
                                            $courses = [
                                                ['title' => 'Coding Classes', 'image' => 'build/assets/images/media/media-78.png', 'rating' => '4.2', 'date' => '2025-01-15'],
                                                ['title' => 'Data Science', 'image' => 'build/assets/images/media/media-76.png', 'rating' => '4.2', 'date' => '2025-01-18'],
                                                ['title' => 'Marketing', 'image' => 'build/assets/images/media/media-79.png', 'rating' => '4.2', 'date' => '2025-01-22'],
                                                ['title' => 'Java', 'image' => 'build/assets/images/media/media-78.png', 'rating' => '4.2', 'date' => '2025-02-01'],
                                                ['title' => 'UX/UI Design', 'image' => 'build/assets/images/media/media-76.png', 'rating' => '4.2', 'date' => '2025-02-10'],
                                            ];
                                        }
                                    ?>
                                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $courses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $course): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="swiper-slide">
                                        <div class="box mb-0 border border-defaultborder dark:border-defaultborder/10 shadow-none h-full">
                                            <div class="box-body p-0">
                                                <div class="relative">
                                                    <img src="<?php echo e(asset($course['image'] ?? 'build/assets/images/media/media-78.png')); ?>" alt="<?php echo e($course['title'] ?? 'Course'); ?>" class="img-fluid card-img-top w-full object-cover" style="height: 140px;">
                                                    <div class="p-4">
                                                        <div class="min-w-fit text-[11px] text-defaulttextcolor dark:text-defaulttextcolor/90 inline-flex">
                                                            <span><i class="ri-star-fill text-warning"></i> <?php echo e($course['rating'] ?? '4.2'); ?></span>
                                                        </div>
                                                        <div class="flex flex-col gap-1 mt-1">
                                                            <div>
                                                                <h6 class="font-medium text-[14px] mb-0"><?php echo e($course['title'] ?? 'Course'); ?></h6>
                                                                <a href="javascript:void(0)" class="text-primary text-xs">Read More</a>
                                                            </div>
                                                            <span class="text-textmuted dark:text-textmuted/50 text-xs flex items-center gap-1 mt-1">
                                                                <i class="ri-calendar-line"></i>
                                                                <?php echo e(!empty($course['date']) ? \Carbon\Carbon::parse($course['date'])->format('M d, Y') : '—'); ?>

                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                </div>
                                <div class="swiper-pagination mt-3">                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!-- Footer -->
            <!-- <div class="mt-4 mb-4">
                <footer class="text-center py-4 border-t border-defaultborder dark:border-defaultborder/10">
                    <p class="text-textmuted dark:text-textmuted/50 mb-0">
                        Copyright © <?php echo e(date('Y')); ?>, NVQS Registry All rights reserved. 
                        <a href="/admin/login" class="text-primary hover:underline">User Login</a>
                    </p>
                </footer>
            </div> -->

        </div>
    </div>

    <!-- End::app-content -->

<?php $__env->startPush('scripts'); ?>
    <!-- Embed JSON Data -->
    <script>
        window.nvqfDashboardData = <?php echo json_encode($dashboardData ?? [], 15, 512) ?>;
        
        window.nvqfRegDashboardUseIscedDummyData = <?php echo json_encode($isInstituteUser ?? false, 15, 512) ?>;
        window.nvqfQabManagerDashboard = <?php echo json_encode($isQabManager ?? false, 15, 512) ?>;
        window.registrationGeoDemoData = <?php echo json_encode($registrationGeoData ?? [], 15, 512) ?>;
        window.registrationProvinceData = <?php echo json_encode($provinceData ?? [], 15, 512) ?>;
        window.registrationGradeDistributionDemo = <?php echo json_encode($registrationGradeDistributionDemo ?? [], 15, 512) ?>;
        window.registrationNvqfLevelWiseDemo = <?php echo json_encode($registrationNvqfLevelWiseDemo ?? [], 15, 512) ?>;
        window.registrationTradeWiseDemo = <?php echo json_encode($registrationTradeWiseDemo ?? [], 15, 512) ?>;
        window.dashboardData = window.dashboardData || {};
        window.dashboardData.registrationGradeDistributionDemo = window.registrationGradeDistributionDemo || [];
        window.dashboardData.registrationNvqfLevelWiseDemo = window.registrationNvqfLevelWiseDemo || [];
        window.dashboardData.registrationTradeWiseDemo = window.registrationTradeWiseDemo || [];
        window.instituteDistrictWiseFromDb = <?php echo json_encode($instituteDistrictWiseFromDb ?? ['instituteDistrictWise' => [], 'instituteDivisionWise' => []], 512) ?>;
        (function() {
            var inst = window.instituteDistrictWiseFromDb;
            var zero = <?php echo json_encode($instituteDistrictWiseZero ?? ['instituteDistrictWise' => [], 'instituteDivisionWise' => []], 512) ?>;
            var nvqf = window.nvqfDashboardData;
            if (!inst || !inst.instituteDistrictWise || !Object.keys(inst.instituteDistrictWise).length || !nvqf) return;
            if (nvqf.years) {
                var years = Object.keys(nvqf.years);
                years.forEach(function(yr, i) {
                    var y = nvqf.years[yr];
                    if (!y) return;
                    y.summary = y.summary || {};
                    if (i === 0) {
                        y.summary.instituteDistrictWise = inst.instituteDistrictWise || {};
                        y.summary.instituteDivisionWise = inst.instituteDivisionWise || {};
                    } else {
                        y.summary.instituteDistrictWise = zero.instituteDistrictWise || {};
                        y.summary.instituteDivisionWise = zero.instituteDivisionWise || {};
                    }
                });
            } else {
                nvqf.summary = nvqf.summary || {};
                nvqf.summary.instituteDistrictWise = inst.instituteDistrictWise || {};
                nvqf.summary.instituteDivisionWise = inst.instituteDivisionWise || {};
            }
        })();
        (function() {
            var d = window.registrationProvinceData;
            var nvqf = window.nvqfDashboardData;
            if (!d) return;
            var zeroBreakdown = { total: 0, breakdown: [] };
            var zeroByProvince = { total: 0, byProvince: [] };
            var qabInstitutesOnly = window.nvqfQabManagerDashboard === true;
            var zeroAssessorsConvenors = qabInstitutesOnly ? [] : (d.assessorsByProvince || []);
            var zeroAssessorsSummary = qabInstitutesOnly ? zeroByProvince : (d.assessors || zeroByProvince);
            var zeroConvenorsSummary = qabInstitutesOnly ? zeroByProvince : (d.convenors || zeroByProvince);
            if (nvqf && nvqf.years) {
                var years = Object.keys(nvqf.years);
                years.forEach(function(yr, i) {
                    var y = nvqf.years[yr];
                    if (!y) return;
                    y.summary = y.summary || {};
                    if (i === 0) {
                        y.summary.instituteProvinceWise = d.instituteProvinceWise || zeroBreakdown;
                        y.summary.assessors = zeroAssessorsSummary;
                        y.summary.convenors = zeroConvenorsSummary;
                        y.assessorsByProvince = zeroAssessorsConvenors;
                        y.convenorsByProvince = qabInstitutesOnly ? [] : (d.convenorsByProvince || []);
                    } else {
                        y.summary.instituteProvinceWise = zeroBreakdown;
                        y.summary.assessors = zeroByProvince;
                        y.summary.convenors = zeroByProvince;
                        y.assessorsByProvince = [];
                        y.convenorsByProvince = [];
                    }
                });
            } else if (nvqf) {
                nvqf.summary = nvqf.summary || {};
                nvqf.summary.instituteProvinceWise = d.instituteProvinceWise || zeroBreakdown;
                nvqf.summary.assessors = zeroAssessorsSummary;
                nvqf.summary.convenors = zeroConvenorsSummary;
                nvqf.assessorsByProvince = zeroAssessorsConvenors;
                nvqf.convenorsByProvince = qabInstitutesOnly ? [] : (d.convenorsByProvince || []);
            }
        })();
    </script>

    <!-- Registration Dashboard: chart data, date picker, and Registration Trends chart -->
    <script>
        if (!window.dashboardData) { window.dashboardData = {}; }
        window.dashboardData.applicationsTotal = <?php echo json_encode($dashboardApplicationsTotal, 15, 512) ?>;
        window.dashboardData.registrationTrends = <?php echo json_encode($registrationTrends ?? [], 15, 512) ?>;
        window.dashboardData.feeCollectionTrends = <?php echo json_encode($feeCollectionTrends ?? [], 15, 512) ?>;
        window.dashboardData.qabPerformanceOverview = <?php echo json_encode($qabPerformanceOverview ?? [], 15, 512) ?>;
        window.dashboardData.visitStatus = <?php echo json_encode($visitStatus ?? [], 15, 512) ?>;
        window.dashboardData.visitStatusBreakdown = <?php echo json_encode($visitStatus ?? [], 15, 512) ?>;
        window.dashboardData.appTypeDistribution = <?php echo json_encode($appTypeDistribution ?? [], 15, 512) ?>;
        window.dashboardData.regionalDistribution = <?php echo json_encode($regionalDistribution ?? [], 15, 512) ?>;
        window.dashboardData.registrationAdminWidgets = {
            institutes: <?php echo json_encode($widgetInstitutesMetrics, 15, 512) ?>,
            certificates: <?php echo json_encode($widgetCertificatesMetrics, 15, 512) ?>,
            feeChallans: <?php echo json_encode($widgetFeeChallansMetrics, 15, 512) ?>,
        };
        (function() {
            let datePicker = null;
            let componentId = <?php echo \Illuminate\Support\Js::from($this->getId())->toHtml() ?>;
            let initialFromDate = <?php echo \Illuminate\Support\Js::from($this->fromDate)->toHtml() ?>;
            let initialToDate = <?php echo \Illuminate\Support\Js::from($this->toDate)->toHtml() ?>;
            function getLivewireComponent() { return (typeof window.Livewire !== 'undefined' && window.Livewire.find(componentId)) || null; }
            function updateLivewireDates(startDate, endDate) {
                var c = getLivewireComponent();
                if (c) { c.set('fromDate', startDate); c.set('toDate', endDate); if (startDate && endDate) c.call('applyFilter'); }
            }
            function initDatePicker() {
                var el = document.querySelector("#daterange");
                if (!el || typeof flatpickr === 'undefined') return;
                if (el._flatpickr) el._flatpickr.destroy();
                var c = getLivewireComponent();
                var fromDate = (c && c.get('fromDate')) || initialFromDate;
                var toDate = (c && c.get('toDate')) || initialToDate;
                var defaultDates = (fromDate && toDate) ? [fromDate, toDate] : [];
                datePicker = flatpickr("#daterange", {
                    mode: "range", dateFormat: "Y-m-d", defaultDate: defaultDates.length ? defaultDates : null,
                    onChange: function(s, str, i) { if (s.length === 2) updateLivewireDates(s[0].toISOString().split('T')[0], s[1].toISOString().split('T')[0]); },
                    onClose: function(s) {
                        if (s.length === 2) updateLivewireDates(s[0].toISOString().split('T')[0], s[1].toISOString().split('T')[0]);
                        else if (s.length === 0) updateLivewireDates(null, null);
                    }
                });
                if (typeof window.Livewire !== 'undefined') {
                    window.Livewire.hook('message.processed', function(msg, comp) {
                        setTimeout(function() {
                            if (!datePicker || !comp || comp.id !== componentId) return;
                            var nf = comp.get('fromDate'), nt = comp.get('toDate');
                            if (nf && nt) {
                                var cur = datePicker.selectedDates;
                                if (!cur.length || (cur.length === 2 && (cur[0].toISOString().split('T')[0] !== nf || cur[1].toISOString().split('T')[0] !== nt)))
                                    datePicker.setDate([nf, nt], false);
                            } else if (!nf && !nt && datePicker.selectedDates.length) datePicker.clear();
                        }, 100);
                    });
                }
            }
            function fillRegistrationTrendsSummary() {
                var d = window.dashboardData && window.dashboardData.registrationTrends;
                var summary = d && d.summary ? d.summary : null;
                var isQabTrends = !!(window.nvqfQabManagerDashboard || (d && d.qabTrends));
                if (!summary && d && isQabTrends) {
                    var qn = d.data || [], qr = d.renewalData || [], qna = d.newAffiliationData || [], qra = d.renewalAffiliationData || [];
                    var qNewTotal = 0, qRenewTotal = 0, qNewAffTotal = 0, qRenewAffTotal = 0, qi;
                    for (qi = 0; qi < qn.length; qi++) { qNewTotal += Number(qn[qi]) || 0; }
                    for (qi = 0; qi < qr.length; qi++) { qRenewTotal += Number(qr[qi]) || 0; }
                    for (qi = 0; qi < qna.length; qi++) { qNewAffTotal += Number(qna[qi]) || 0; }
                    for (qi = 0; qi < qra.length; qi++) { qRenewAffTotal += Number(qra[qi]) || 0; }
                    summary = {
                        newCount: qNewTotal,
                        renewalCount: qRenewTotal,
                        newAffiliationCount: qNewAffTotal,
                        renewalAffiliationCount: qRenewAffTotal,
                    };
                }
                if (!summary && d && !isQabTrends) {
                    var n = d.data || [], r = d.renewalData || [], t = d.totalData || [], s = d.submittedData || [];
                    var newTotal = 0, renewTotal = 0, submittedTotal = 0, totalApps = 0, i;
                    for (i = 0; i < n.length; i++) { newTotal += Number(n[i]) || 0; }
                    for (i = 0; i < r.length; i++) { renewTotal += Number(r[i]) || 0; }
                    for (i = 0; i < s.length; i++) { submittedTotal += Number(s[i]) || 0; }
                    for (i = 0; i < t.length; i++) { totalApps += Number(t[i]) || 0; }
                    if (totalApps <= 0) { totalApps = newTotal + renewTotal; }
                    summary = {
                        totalApplications: totalApps,
                        newPercent: totalApps > 0 ? Math.round((newTotal / totalApps) * 1000) / 10 : 0,
                        renewalPercent: totalApps > 0 ? Math.round((renewTotal / totalApps) * 1000) / 10 : 0,
                        submittedPercent: totalApps > 0 ? Math.round((submittedTotal / totalApps) * 1000) / 10 : 0,
                    };
                }
                var elNew = document.getElementById('registration-trends-summary-new');
                var elRenew = document.getElementById('registration-trends-summary-renewal');
                var isAttendanceTrends = !!(d && d.attendanceTrends);
                if (isAttendanceTrends) {
                    var elLate = document.getElementById('registration-trends-summary-submitted');
                    if (!elNew || !elRenew || !elLate) return;
                    var formatPct = function (value) {
                        var n = Number(value);
                        if (!isFinite(n)) n = 0;
                        return n.toFixed(1) + '%';
                    };
                    var presentPct = Number((summary && summary.presentPercent) || 0);
                    var absentPct = Number((summary && summary.absentPercent) || 0);
                    var latePct = Number((summary && summary.latePercent) || 0);
                    if (!summary || (summary.presentPercent == null && summary.absentPercent == null && summary.latePercent == null)) {
                        var pn = d.data || [], ab = d.renewalData || [], lt = d.submittedData || [];
                        var present = 0, absent = 0, late = 0, ai;
                        for (ai = 0; ai < pn.length; ai++) { present += Number(pn[ai]) || 0; }
                        for (ai = 0; ai < ab.length; ai++) { absent += Number(ab[ai]) || 0; }
                        for (ai = 0; ai < lt.length; ai++) { late += Number(lt[ai]) || 0; }
                        var total = present + absent + late;
                        // Payload may already be percentages (monthly shares); average non-zero months.
                        if ((d.valueUnit === 'percent') || (total > 0 && total <= (pn.length * 100) + 0.01 && Math.max.apply(null, pn.concat(ab, lt)) <= 100)) {
                            var months = Math.max(pn.length, ab.length, lt.length, 1);
                            presentPct = present / months;
                            absentPct = absent / months;
                            latePct = late / months;
                        } else {
                            presentPct = total > 0 ? Math.round((present / total) * 1000) / 10 : 0;
                            absentPct = total > 0 ? Math.round((absent / total) * 1000) / 10 : 0;
                            latePct = total > 0 ? Math.round((late / total) * 1000) / 10 : 0;
                        }
                    }
                    elNew.textContent = formatPct(presentPct);
                    elRenew.textContent = formatPct(absentPct);
                    elLate.textContent = formatPct(latePct);
                    return;
                }
                if (isQabTrends) {
                    var elNewAff = document.getElementById('registration-trends-summary-new-affiliation');
                    var elRenewAff = document.getElementById('registration-trends-summary-renewal-affiliation');
                    if (!elNew || !elRenew || !elNewAff || !elRenewAff) return;
                    elNew.textContent = Number(summary ? summary.newCount || 0 : 0).toLocaleString();
                    elRenew.textContent = Number(summary ? summary.renewalCount || 0 : 0).toLocaleString();
                    elNewAff.textContent = Number(summary ? summary.newAffiliationCount || 0 : 0).toLocaleString();
                    elRenewAff.textContent = Number(summary ? summary.renewalAffiliationCount || 0 : 0).toLocaleString();
                    return;
                }
                var elSubmitted = document.getElementById('registration-trends-summary-submitted');
                if (!elNew || !elRenew || !elSubmitted) return;
                var elTotal = document.getElementById('registration-trends-summary-total');
                if (!elTotal) return;
                var applicationsTotal = window.dashboardData && window.dashboardData.applicationsTotal;
                var total = applicationsTotal != null && !isNaN(Number(applicationsTotal))
                    ? Number(applicationsTotal)
                    : (summary ? Number(summary.totalApplications || 0) : 0);
                var newPct = summary ? Number(summary.newPercent || 0) : 0;
                var renewPct = summary ? Number(summary.renewalPercent || 0) : 0;
                var submittedPct = summary ? Number(summary.submittedPercent || 0) : 0;
                elTotal.textContent = total.toLocaleString();
                elNew.textContent = newPct.toFixed(1) + '%';
                elRenew.textContent = renewPct.toFixed(1) + '%';
                elSubmitted.textContent = submittedPct.toFixed(1) + '%';
            }
            window.fillRegistrationTrendsSummary = fillRegistrationTrendsSummary;
            function fillRegistrationTrendsTable() {
                var d = window.dashboardData && window.dashboardData.registrationTrends;
                var tb = document.getElementById('registration-trends-table-body');
                var table = document.getElementById('registration-trends-table');
                if (!tb) return;
                var isQabTrends = !!(window.nvqfQabManagerDashboard || (d && d.qabTrends) || (table && table.getAttribute('data-qab-trends') === '1'));
                var isAttendanceTrends = !!(d && d.attendanceTrends) || (table && table.getAttribute('data-attendance-trends') === '1');
                var colSpan = isAttendanceTrends ? 4 : 5;
                if (!d) {
                    tb.innerHTML = '<tr><td colspan="' + colSpan + '" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
                    return;
                }
                var labels = d.labels || [], n = d.data || [], r = d.renewalData || [], t = d.totalData || [], s = d.submittedData || [];
                var na = d.newAffiliationData || [], ra = d.renewalAffiliationData || [];
                tb.innerHTML = '';
                if (!labels.length) {
                    tb.innerHTML = '<tr><td colspan="' + colSpan + '" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
                    return;
                }
                for (var i = 0; i < labels.length; i++) {
                    var tr = document.createElement('tr');
                    tr.className = 'border-b border-defaultborder dark:border-defaultborder/10';
                    var td0 = document.createElement('td'); td0.textContent = String(labels[i]);
                    var td1 = document.createElement('td'); td1.className = 'text-center'; td1.textContent = String(n[i] != null ? n[i] : 0);
                    var td2 = document.createElement('td'); td2.className = 'text-center'; td2.textContent = String(r[i] != null ? r[i] : 0);
                    tr.appendChild(td0); tr.appendChild(td1); tr.appendChild(td2);
                    if (isAttendanceTrends) {
                        var formatPctCell = function (value) {
                            var n = Number(value);
                            if (!isFinite(n)) n = 0;
                            return n.toFixed(1) + '%';
                        };
                        td1.textContent = formatPctCell(n[i]);
                        td2.textContent = formatPctCell(r[i]);
                        var tdLate = document.createElement('td'); tdLate.className = 'text-center'; tdLate.textContent = formatPctCell(s[i]);
                        tr.appendChild(tdLate);
                    } else if (isQabTrends) {
                        var td3 = document.createElement('td'); td3.className = 'text-center'; td3.textContent = String(na[i] != null ? na[i] : 0);
                        var td4 = document.createElement('td'); td4.className = 'text-center'; td4.textContent = String(ra[i] != null ? ra[i] : 0);
                        tr.appendChild(td3); tr.appendChild(td4);
                    } else {
                        var td3b = document.createElement('td'); td3b.className = 'text-center'; td3b.textContent = String(t[i] != null ? t[i] : 0);
                        var td4b = document.createElement('td'); td4b.className = 'text-center'; td4b.textContent = String(s[i] != null ? s[i] : 0);
                        tr.appendChild(td3b); tr.appendChild(td4b);
                    }
                    tb.appendChild(tr);
                }
            }
            window.fillRegistrationTrendsTable = fillRegistrationTrendsTable;
            function fillVisitStatusBreakdown() {
                var data = window.dashboardData && window.dashboardData.visitStatusBreakdown;
                if (!data) return;
                var labels = Object.keys(data);
                var total = 0;
                var i;
                for (i = 0; i < labels.length; i++) {
                    total += Number(data[labels[i]]) || 0;
                }
                if (total <= 0) total = 1;
                var list = document.getElementById('visit-status-breakdown-list');
                if (!list) return;
                var chartEl = document.querySelector('#visit-status-chart');
                var countsOnly = chartEl && chartEl.getAttribute('data-employees-by-type') === '1';
                var items = list.querySelectorAll('.visit-status-breakdown-item');
                items.forEach(function (li) {
                    var label = li.getAttribute('data-status-label');
                    var count = Number(data[label]) || 0;
                    var pct = (count / total) * 100;
                    var pctEl = li.querySelector('.visit-status-breakdown-pct');
                    var countEl = li.querySelector('.visit-status-breakdown-count');
                    var bar = li.querySelector('.visit-status-progress-bar');
                    if (countsOnly) {
                        if (pctEl) pctEl.textContent = '';
                        if (countEl) countEl.textContent = count.toLocaleString();
                    } else {
                        if (pctEl) pctEl.textContent = pct.toFixed(1) + '%';
                        if (countEl) countEl.textContent = count.toLocaleString();
                    }
                    if (bar) {
                        bar.style.width = (count > 0 ? Math.max(pct, 4) : 0) + '%';
                        bar.setAttribute('aria-valuenow', String(pct));
                    }
                });
            }
            window.fillVisitStatusBreakdown = fillVisitStatusBreakdown;
            function fillFeeCollectionTrendsTable() {
                var d = window.dashboardData && window.dashboardData.feeCollectionTrends;
                var tb = document.getElementById('fee-collection-trends-table-body');
                if (!tb) return;
                if (!d) {
                    tb.innerHTML = '<tr><td colspan="6" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
                    return;
                }
                var labels = d.labels || [];
                var series = d.series || {};
                tb.innerHTML = '';
                if (!labels.length) {
                    tb.innerHTML = '<tr><td colspan="6" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
                    return;
                }
                if (d.organizationChart) {
                    var head = series.head || [];
                    var ho = series.head_office || [];
                    var ro = series.regional_office || [];
                    var so = series.sub_office || [];
                    var ap = series.admin_pool || [];
                    for (var i = 0; i < labels.length; i++) {
                        var tr = document.createElement('tr');
                        tr.className = 'border-b border-defaultborder dark:border-defaultborder/10';
                        var tdRole = document.createElement('td');
                        tdRole.textContent = String(labels[i]);
                        tr.appendChild(tdRole);
                        if (labels[i] === 'Head') {
                            var tdCover = document.createElement('td');
                            tdCover.className = 'text-center';
                            tdCover.colSpan = 4;
                            tdCover.textContent = 'Covers all offices';
                            var tdTotal = document.createElement('td');
                            tdTotal.className = 'text-center';
                            tdTotal.textContent = Number(head[i] != null ? head[i] : 1).toLocaleString();
                            tr.appendChild(tdCover);
                            tr.appendChild(tdTotal);
                        } else {
                            var a = Number(ho[i] != null ? ho[i] : 0);
                            var b = Number(ro[i] != null ? ro[i] : 0);
                            var c = Number(so[i] != null ? so[i] : 0);
                            var e = Number(ap[i] != null ? ap[i] : 0);
                            [a, b, c, e, a + b + c + e].forEach(function (val) {
                                var td = document.createElement('td');
                                td.className = 'text-center';
                                td.textContent = Number(val).toLocaleString();
                                tr.appendChild(td);
                            });
                        }
                        tb.appendChild(tr);
                    }
                    return;
                }
                var total = series.total || [];
                for (var j = 0; j < labels.length; j++) {
                    var tr2 = document.createElement('tr');
                    tr2.className = 'border-b border-defaultborder dark:border-defaultborder/10';
                    var td0 = document.createElement('td');
                    td0.textContent = String(labels[j]);
                    var td1 = document.createElement('td');
                    td1.className = 'text-center';
                    td1.textContent = 'Rs. ' + Number(total[j] != null ? total[j] : 0).toLocaleString();
                    tr2.appendChild(td0);
                    tr2.appendChild(td1);
                    tb.appendChild(tr2);
                }
            }
            window.fillFeeCollectionTrendsTable = fillFeeCollectionTrendsTable;
            function fillQabPerformanceOverviewTable() {
                var d = window.dashboardData && window.dashboardData.qabPerformanceOverview;
                var tb = document.getElementById('qab-performance-overview-table-body');
                var table = document.getElementById('qab-performance-overview-table');
                if (!tb) return;
                if (!d) {
                    tb.innerHTML = '<tr><td colspan="3" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
                    return;
                }
                if (d.leaveTrends) {
                    var labels = d.labels || [];
                    var series = (d.series || []).filter(function (item) {
                        var data = (item && item.data) || [];
                        var total = 0;
                        for (var k = 0; k < data.length; k++) {
                            total += Number(data[k]) || 0;
                        }
                        return total > 0;
                    });
                    var colSpan = Math.max(2, series.length + 2);
                    if (table) {
                        var theadRow = table.querySelector('thead tr');
                        if (theadRow) {
                            var headHtml = '<th scope="col" class="text-start">Month</th>';
                            for (var h = 0; h < series.length; h++) {
                                headHtml += '<th scope="col" class="text-center">' + String(series[h].name || 'Leave') + '</th>';
                            }
                            headHtml += '<th scope="col" class="text-center">Total</th>';
                            theadRow.innerHTML = headHtml;
                        }
                    }
                    tb.innerHTML = '';
                    if (!labels.length || !series.length) {
                        tb.innerHTML = '<tr><td colspan="' + colSpan + '" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
                        return;
                    }
                    for (var i = 0; i < labels.length; i++) {
                        var tr = document.createElement('tr');
                        tr.className = 'border-b border-defaultborder dark:border-defaultborder/10';
                        var tdMonth = document.createElement('td');
                        tdMonth.textContent = String(labels[i]);
                        tr.appendChild(tdMonth);
                        var rowTotal = 0;
                        for (var s = 0; s < series.length; s++) {
                            var val = Number((series[s].data && series[s].data[i] != null) ? series[s].data[i] : 0);
                            rowTotal += val;
                            var td = document.createElement('td');
                            td.className = 'text-center';
                            td.textContent = val.toLocaleString();
                            tr.appendChild(td);
                        }
                        var tdTotal = document.createElement('td');
                        tdTotal.className = 'text-center';
                        tdTotal.textContent = rowTotal.toLocaleString();
                        tr.appendChild(tdTotal);
                        tb.appendChild(tr);
                    }
                    return;
                }
                if (!d.items) {
                    tb.innerHTML = '<tr><td colspan="3" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
                    return;
                }
                var items = d.items || [];
                tb.innerHTML = '';
                if (!items.length) {
                    tb.innerHTML = '<tr><td colspan="3" class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</td></tr>';
                    return;
                }
                for (var j = 0; j < items.length; j++) {
                    var item = items[j] || {};
                    var tr2 = document.createElement('tr');
                    tr2.className = 'border-b border-defaultborder dark:border-defaultborder/10';
                    var td0 = document.createElement('td');
                    td0.textContent = String(item.name || '');
                    var td1 = document.createElement('td');
                    td1.className = 'text-center';
                    td1.textContent = Number(item.totalInstitutes || 0).toLocaleString();
                    var td2 = document.createElement('td');
                    td2.className = 'text-center';
                    td2.textContent = Number(item.feeSubmissionPercent || 0).toFixed(1) + '%';
                    tr2.appendChild(td0);
                    tr2.appendChild(td1);
                    tr2.appendChild(td2);
                    tb.appendChild(tr2);
                }
            }
            window.fillQabPerformanceOverviewTable = fillQabPerformanceOverviewTable;
            var HRMS_BUDGET_BALANCE_MASK = '••••••••';

            function initHrmsBudgetBalanceToggles() {
                document.querySelectorAll('.hrms-budget-balance-toggle').forEach(function (toggle) {
                    var valueId = toggle.id.replace('-toggle', '-value');
                    var valueEl = document.getElementById(valueId);
                    if (!valueEl) return;
                    var storageKey = toggle.getAttribute('data-storage-key') || (toggle.id + '-visible');

                    if (!toggle.dataset.bound) {
                        toggle.dataset.bound = '1';
                        toggle.addEventListener('click', function () {
                            var visible = valueEl.getAttribute('data-visible') !== 'true';
                            applyHrmsBudgetBalanceVisibility(valueEl, toggle, visible, storageKey);
                        });
                    }

                    var savedVisible = false;
                    try {
                        savedVisible = sessionStorage.getItem(storageKey) === '1';
                    } catch (e) {}
                    applyHrmsBudgetBalanceVisibility(valueEl, toggle, savedVisible, storageKey);
                });
            }

            function applyHrmsBudgetBalanceVisibility(valueEl, toggle, visible, storageKey) {
                var actualValue = valueEl.getAttribute('data-value') || HRMS_BUDGET_BALANCE_MASK;
                valueEl.textContent = visible ? actualValue : HRMS_BUDGET_BALANCE_MASK;
                valueEl.setAttribute('data-visible', visible ? 'true' : 'false');
                toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
                toggle.setAttribute('aria-label', visible ? 'Hide remaining amount' : 'Show remaining amount');
                toggle.setAttribute('title', visible ? 'Hide remaining' : 'Show remaining');
                var icon = toggle.querySelector('i');
                if (icon) {
                    icon.classList.toggle('ri-eye-line', !visible);
                    icon.classList.toggle('ri-eye-off-line', visible);
                }
                try {
                    sessionStorage.setItem(storageKey, visible ? '1' : '0');
                } catch (e) {}
            }

            window.initFeesCollectedBalanceToggle = initHrmsBudgetBalanceToggles;
            window.initHrmsBudgetBalanceToggles = initHrmsBudgetBalanceToggles;

            function updateChartAfterFilter(options) {
                options = options || {};
                var skipExcluded = !!options.skipExcluded;

                if (!skipExcluded) {
                    var el = document.querySelector("#registration-trends");
                    if (el && el.dataset.trends) {
                        try {
                            var raw = el.getAttribute('data-trends');
                            if (raw) { window.dashboardData.registrationTrends = JSON.parse(raw); }
                        } catch (e) {}
                    }
                    if (typeof window.initRegistrationTrendsChart === 'function') window.initRegistrationTrendsChart();
                    if (typeof window.fillRegistrationTrendsSummary === 'function') window.fillRegistrationTrendsSummary();
                    if (typeof window.fillRegistrationTrendsTable === 'function') window.fillRegistrationTrendsTable();
                }
                var visitStatusEl = document.querySelector('#visit-status-chart');
                if (visitStatusEl && visitStatusEl.dataset.visitStatus) {
                    try {
                        var visitRaw = visitStatusEl.getAttribute('data-visit-status');
                        if (visitRaw) { window.dashboardData.visitStatusBreakdown = JSON.parse(visitRaw); }
                    } catch (e) {}
                }
                if (typeof window.initVisitStatusChart === 'function') window.initVisitStatusChart();
                if (typeof window.fillVisitStatusBreakdown === 'function') window.fillVisitStatusBreakdown();
                var feeEl = document.querySelector("#fee-collection-trends-chart");
                if (feeEl && feeEl.dataset.trends) {
                    try {
                        var feeRaw = feeEl.getAttribute('data-trends');
                        if (feeRaw) { window.dashboardData.feeCollectionTrends = JSON.parse(feeRaw); }
                    } catch (e) {}
                }
                if (typeof window.initFeeCollectionTrendsChart === 'function') window.initFeeCollectionTrendsChart();
                if (typeof window.fillFeeCollectionTrendsTable === 'function') window.fillFeeCollectionTrendsTable();
                var conversionEl = document.querySelector("#conversion-rate-chart");
                if (conversionEl && conversionEl.dataset.trends) {
                    try {
                        var conversionRaw = conversionEl.getAttribute('data-trends');
                        if (conversionRaw) { window.dashboardData.feeCollectionTrends = JSON.parse(conversionRaw); }
                    } catch (e) {}
                }
                if (typeof window.initConversionRateChart === 'function') window.initConversionRateChart();
                if (!skipExcluded) {
                    var qabEl = document.querySelector("#qab-performance-overview-chart");
                    if (qabEl && qabEl.dataset.overview) {
                        try {
                            var qabRaw = qabEl.getAttribute('data-overview');
                            if (qabRaw) { window.dashboardData.qabPerformanceOverview = JSON.parse(qabRaw); }
                        } catch (e) {}
                    }
                    if (typeof window.initQabPerformanceOverviewChart === 'function') window.initQabPerformanceOverviewChart();
                    if (typeof window.fillQabPerformanceOverviewTable === 'function') window.fillQabPerformanceOverviewTable();
                }
                if (typeof window.updateApplicationTypeDistribution === 'function' && window.dashboardData && window.dashboardData.appTypeDistribution) {
                    window.updateApplicationTypeDistribution(window.dashboardData.appTypeDistribution);
                }
                var institutesWidgetEl = document.querySelector('#monthly-target');
                if (institutesWidgetEl && institutesWidgetEl.dataset.widgetMetrics) {
                    try {
                        window.dashboardData.registrationAdminWidgets = window.dashboardData.registrationAdminWidgets || {};
                        window.dashboardData.registrationAdminWidgets.institutes = JSON.parse(institutesWidgetEl.dataset.widgetMetrics);
                    } catch (e) {}
                }
                var certificatesWidgetEl = document.querySelector('#orders');
                if (certificatesWidgetEl && certificatesWidgetEl.dataset.widgetMetrics) {
                    try {
                        window.dashboardData.registrationAdminWidgets = window.dashboardData.registrationAdminWidgets || {};
                        window.dashboardData.registrationAdminWidgets.certificates = JSON.parse(certificatesWidgetEl.dataset.widgetMetrics);
                    } catch (e) {}
                }
                var feeChallansWidgetEl = document.querySelector('#balanceAnalysis');
                if (feeChallansWidgetEl && feeChallansWidgetEl.dataset.widgetMetrics) {
                    try {
                        window.dashboardData.registrationAdminWidgets = window.dashboardData.registrationAdminWidgets || {};
                        window.dashboardData.registrationAdminWidgets.feeChallans = JSON.parse(feeChallansWidgetEl.dataset.widgetMetrics);
                    } catch (e) {}
                }
                if (typeof window.initRegistrationAdminWidgetCharts === 'function') window.initRegistrationAdminWidgetCharts();
                if (typeof window.scheduleRegistrationDashboardTrendChartsResize === 'function') {
                    window.scheduleRegistrationDashboardTrendChartsResize();
                }
                if (typeof window.initFeesCollectedBalanceToggle === 'function') {
                    window.initFeesCollectedBalanceToggle();
                }
            }
            window.updateChartAfterFilter = updateChartAfterFilter;
            window.reinitDashboardDatePicker = initDatePicker;

            window.finishRegistrationDashboardFilterRefresh = function(done) {
                var callback = typeof done === 'function' ? done : function() {};
                setTimeout(function() {
                    updateChartAfterFilter({ skipExcluded: true });
                    if (typeof window.scheduleRegistrationDashboardTrendChartsResize === 'function') {
                        window.scheduleRegistrationDashboardTrendChartsResize();
                    }
                    setTimeout(callback, 250);
                }, 200);
            };

            if (typeof window.Livewire !== 'undefined') {
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function() { setTimeout(initDatePicker, 200); });
                else setTimeout(initDatePicker, 200);
            } else {
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initDatePicker);
                else initDatePicker();
            }
            fillRegistrationTrendsSummary();
            fillRegistrationTrendsTable();
            fillVisitStatusBreakdown();
            initFeesCollectedBalanceToggle();
        })();
    </script>
    <?php echo app('Illuminate\Foundation\Vite')('resources/assets/js/hrms-dashboard-filter.js'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/assets/js/registration-master-filter.js'); ?>
    <!-- Apex Charts must load before sales-dashboard.js (chart inits use global ApexCharts) -->
    <script src="<?php echo e(asset('build/assets/libs/apexcharts/apexcharts.min.js')); ?>"></script>
    <?php echo app('Illuminate\Foundation\Vite')('resources/assets/js/sales-dashboard.js'); ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.initRegistrationTrendsChart === 'function') {
                window.initRegistrationTrendsChart();
            }
            if (typeof window.fillRegistrationTrendsSummary === 'function') {
                window.fillRegistrationTrendsSummary();
            }
            if (typeof window.fillRegistrationTrendsTable === 'function') {
                window.fillRegistrationTrendsTable();
            }
        });
    </script>

    <!-- Swiper JS -->
    <script src="<?php echo e(asset('build/assets/libs/swiper/swiper-bundle.min.js')); ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swiper !== 'undefined') {
                var qabEl = document.querySelector('.dashboard-qab-key-metrics-swiper');
                if (qabEl) {
                    new Swiper('.dashboard-qab-key-metrics-swiper', {
                        slidesPerView: 1,
                        spaceBetween: 14,
                        breakpoints: {
                            640: { slidesPerView: 2, spaceBetween: 14 },
                            1200: { slidesPerView: 3, spaceBetween: 14 },
                        },
                    });
                } else {
                    var el = document.querySelector('.dashboard-cards-swiper');
                    if (el) {
                        var slideCount = el.querySelectorAll('.swiper-slide').length;
                        new Swiper('.dashboard-cards-swiper', {
                            loop: false,
                            slidesPerView: 1,
                            spaceBetween: 14,
                            autoplay: false,
                            watchOverflow: true,
                            breakpoints: {
                                500: { slidesPerView: Math.min(2, slideCount), spaceBetween: 14 },
                                768: { slidesPerView: Math.min(3, slideCount), spaceBetween: 14 },
                                1024: { slidesPerView: Math.min(3, slideCount), spaceBetween: 14 },
                                1200: { slidesPerView: Math.min(4, slideCount), spaceBetween: 14 },
                                1400: { slidesPerView: Math.min(4, slideCount), spaceBetween: 14 },
                                1600: { slidesPerView: Math.min(4, slideCount), spaceBetween: 14 },
                                1800: { slidesPerView: Math.min(4, slideCount), spaceBetween: 14 },
                            },
                        });
                    }
                }
            }
            var coursesEl = document.querySelector('.nvqf-latest-courses-swiper');
            if (coursesEl && typeof Swiper !== 'undefined') {
                new Swiper('.nvqf-latest-courses-swiper', {
                    loop: true,
                    slidesPerView: 1,
                    spaceBetween: 20,
                    speed: 500,
                    grabCursor: true,
                    autoplay: { delay: 2000, disableOnInteraction: false },
                    pagination: {
                        el: '.nvqf-latest-courses-swiper .swiper-pagination',
                        clickable: true
                    },
                    breakpoints: {
                        480: { slidesPerView: 2, spaceBetween: 20 },
                        768: { slidesPerView: 3, spaceBetween: 20 },
                        1024: { slidesPerView: 3, spaceBetween: 20 },
                        1200: { slidesPerView: 3, spaceBetween: 20 },
                        1400: { slidesPerView: 4, spaceBetween: 20 },
                        1600: { slidesPerView: 4, spaceBetween: 20 },
                    },
                });
            }
        });
    </script>

    <!-- Close colour palette when clicking outside (works even if main dashboard JS loads late) -->
    <script>
    document.addEventListener('click', function(e) {
        var dropdown = document.getElementById('nvqf-color-palette-dropdown');
        var trigger = document.getElementById('nvqf-color-palette-trigger');
        if (!dropdown || dropdown.classList.contains('hidden')) return;
        if (trigger && (e.target === trigger || trigger.contains(e.target))) return;
        if (dropdown.contains(e.target)) return;
        dropdown.classList.add('hidden');
        dropdown.setAttribute('aria-hidden', 'true');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
    });
    </script>

    <!-- NVQS Dashboard JS -->
    <?php echo app('Illuminate\Foundation\Vite')('resources/assets/js/nvqf-dashboard.js'); ?>
<?php $__env->stopPush(); ?>

<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/dashboard/hrms-home-v2.blade.php ENDPATH**/ ?>