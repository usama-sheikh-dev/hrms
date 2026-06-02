@push('styles')
    @vite('resources/assets/scss/pages/nvqf-dashboard.scss')
    <link rel="stylesheet" href="{{ asset('build/assets/libs/swiper/swiper-bundle.min.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@endpush

    <!-- Start::app-content -->
    <div class="main-content app-content mt-3">
        <div class="container-fluid nvqf-dashboard nvqf-ref-ui" id="nvqf-dashboard-root">
            @php
                $userRole = $this->getUserRole();
                $isConvenorOrAssessor = in_array($userRole, ['INST_REG_CONVENOR', 'INST_REG_ASSESSOR'], true);
                $visitStats = $userRole === 'INST_REG_CONVENOR' ? $this->getVisitStats() : [];
                $assessorVisitStats = $userRole === 'INST_REG_ASSESSOR' ? $this->getAssessorVisitStats() : [];
                $provinceData = [];
                $registrationTrends = [];
                $visitStatus = [];
                $appTypeDistribution = [];
                $regionalDistribution = [];
                $dashboardPalettePresets = config('dashboard-palette.presets', []);
                $dashboardPaletteDefaultId = config('dashboard-palette.default_palette_id', 'forest');
                $dashboardPaletteForJs = collect($dashboardPalettePresets)->mapWithKeys(function ($preset, $id) {
                    return [$id => ['id' => $id, 'label' => $preset['name'] ?? $id, 'colors' => $preset['colors'] ?? []]];
                })->all();
                $defaultColors = $dashboardPalettePresets[$dashboardPaletteDefaultId]['colors'] ?? ['#5c67f7', '#e354d4'];
            @endphp
            <script>
            window.nvqfPalettePresets = @json($dashboardPaletteForJs);
            window.nvqfDefaultPaletteId = @json($dashboardPaletteDefaultId);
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
                #nvqf-dashboard-root #registration-trends-table tbody td.text-center {
                    text-align: center !important;
                }
                /* Center: Qualification Demand vs Enrollment numeric columns */
                #nvqf-dashboard-root #qualification-demand-enrollment-table thead th.text-center,
                #nvqf-dashboard-root #qualification-demand-enrollment-table tbody td.text-center {
                    text-align: center !important;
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
            {{-- Colour palette (dashboard-only): hidden; DOM kept for JS --}}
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
                        @foreach($dashboardPalettePresets as $paletteId => $palette)
                        <button type="button" class="nvqf-palette-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-palette-id="{{ $paletteId }}">
                            <span>{{ $palette['name'] ?? $paletteId }}</span>
                            <i class="ri-check-line nvqf-palette-check {{ $paletteId === $dashboardPaletteDefaultId ? 'text-primary' : 'opacity-0' }}" data-palette-id="{{ $paletteId }}"></i>
                        </button>
                        @endforeach
                    </div>
                </div>
            </div>

            @include('filament.resources.dashboard.partials.institute-pending-visit-recommendations-alert')

            @if($isConvenorOrAssessor)
                @php
                    $visitCarouselMom = $userRole === 'INST_REG_CONVENOR'
                        ? $this->getConvenorVisitCarouselMonthOverMonthTrendPct()
                        : $this->getAssessorVisitCarouselMonthOverMonthTrendPct();
                @endphp
                @include('filament.resources.dashboard.partials.convenor-assessor-nvqf-kpi', ['visitCarouselMom' => $visitCarouselMom])
            @endif

            @unless($isConvenorOrAssessor)
            <!-- Filter Bar -->
            @php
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
            @endphp
            <div class="box mb-4 hidden nvqf-ref-topbar" id="nvqf-dashboard-filters-box" aria-hidden="true">
                <div class="box-body py-3">
                    <div class="grid grid-cols-12 gap-3 gap-y-3 items-end nvqf-ref-filter-row" id="nvqf-filter-bar">

                        <!-- Year Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <x-reusable-dropdown
                                label="Year"
                                :options="$yearFilterOptions"
                                name="filter-year"
                                placeholder="All Years"
                                searchPlaceholder="Search years..."
                                colSpan=""
                            />
                        </div>

                        <!-- Province Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <x-reusable-dropdown
                                label="Province"
                                :options="$provinceFilterOptions"
                                name="filter-province"
                                placeholder="All Provinces"
                                searchPlaceholder="Search provinces..."
                                colSpan=""
                            />
                        </div>

                        <!-- QAB Filter (province-dependent options; updated by JS) -->
                        <div class="xl:col-span-2 col-span-6" id="nvqf-qab-dropdown">
                            <x-reusable-dropdown
                                label="QAB"
                                :options="$qabFilterOptions"
                                name="filter-qab"
                                placeholder="All QABs"
                                searchPlaceholder="Search QABs..."
                                colSpan=""
                            />
                        </div>
                        
                        <!-- Stream Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <x-reusable-dropdown
                                label="Stream"
                                :options="$streamFilterOptions"
                                name="filter-stream"
                                placeholder="All Streams"
                                searchPlaceholder="Search..."
                                colSpan=""
                            />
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
                            <button id="btn-reset-filter" class="ti-btn ti-btn-light">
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

            <!-- Section: Key Metrics (Overview) - all data from getKeyMetrics() -->
            @php
                $keyMetrics = $this->getKeyMetrics();
                $regDashboardUserRole = $keyMetrics['regDashboardUserRole'] ?? null;
                $regDashboardIsAdmin = $keyMetrics['regDashboardIsAdmin'] ?? false;
                $isInstituteUser = $keyMetrics['isInstituteUser'] ?? false;
                $instituteKeyMetrics = $keyMetrics['instituteKeyMetrics'] ?? [];
                $coreMetrics = $keyMetrics['coreMetrics'] ?? [];
                $visitStatus = $keyMetrics['visitStatus'] ?? [];
                $appTypeDistribution = $keyMetrics['appTypeDistribution'] ?? [];
                $registrationTrends = $keyMetrics['registrationTrends'] ?? [];
                $regionalDistribution = $keyMetrics['regionalDistribution'] ?? [];
                $recentApplications = $keyMetrics['recentApplications'] ?? collect();
                $pendingApplications = $keyMetrics['pendingApplications'] ?? collect();
                $districtWiseApplications = $keyMetrics['districtWiseApplications'] ?? [];
                $totalAppChange = $keyMetrics['totalAppChange'] ?? 0;
                $revenueChange = $keyMetrics['revenueChange'] ?? 0;
                $completedChange = $keyMetrics['completedChange'] ?? 0;
                $mom = $keyMetrics['carouselMomTrendPct'] ?? [];
                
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
            @endphp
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
                    @if($isInstituteUser)
                        @php
                            $ik = $instituteKeyMetrics;
                            $cctvOk = !empty($ik['cctvInstalled']);
                            $fireOk = !empty($ik['fireSafety']);
                        @endphp
                        <div class="grid grid-cols-12 gap-x-6 mb-0">
                            <div class="xl:col-span-12 col-span-12">
                                <div class="swiper swiper-basic dashboard-cards-swiper">
                                    <div class="swiper-wrapper">
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="5">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'qualifications-book', 'colorClass' => 'text-white'])</div>
                                                            @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'qualifications', 'mom' => $mom])
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-white" data-id="carousel-card-qualifications">{{ number_format($ik['qualifications'] ?? 0) }}</h4>
                                                        <p class="text-white/80 text-sm mb-0">Qualifications</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="6">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'competencies-list', 'colorClass' => 'text-white'])</div>
                                                            @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'competencies', 'mom' => $mom])
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-white" data-id="carousel-card-competencies">{{ number_format($ik['competencies'] ?? 0) }}</h4>
                                                        <p class="text-white/80 text-sm mb-0">Competencies</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="3">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'enrollment-user', 'colorClass' => 'text-white'])</div>
                                                            @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'enrollment', 'mom' => $mom])
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-white" data-id="carousel-card-enrollment">{{ number_format($ik['enrollment'] ?? 0) }}</h4>
                                                        <p class="text-white/80 text-sm mb-0">Enrollment</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="2" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'teacher'])</div>
                                                            @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'teachers', 'mom' => $mom])
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70">{{ number_format($ik['teachers'] ?? 0) }}</h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Teachers</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card nvqf-ref-kpi rounded-lg p-4 flex flex-col items-stretch text-left" data-palette-index="1" data-palette-tint="true">
                                                        <div class="nvqf-ref-kpi-top flex w-full items-start justify-between gap-2">
                                                            <div class="nvqf-ref-kpi-icon-wrap">@include('filament.resources.dashboard.partials.nvqf-kpi-icon', ['name' => 'staff-team'])</div>
                                                            @include('filament.resources.dashboard.partials.kpi-trend-chip', ['key' => 'staffMembers', 'mom' => $mom])
                                                        </div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70">{{ number_format($ik['staffMembers'] ?? 0) }}</h4>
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
                                                <h4 class="font-medium mb-0">{{ number_format($ik['classrooms'] ?? 0) }}</h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">Rooms in use</div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="avatar avatar-md avatar-rounded nvqf-palette-bg-2">
                                                    <i class="ti ti-building text-[1.25rem] text-white"></i>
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
                                                <h4 class="font-medium mb-0">{{ number_format($ik['labsWorkshops'] ?? 0) }}</h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">Lab &amp; workshop spaces</div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="avatar avatar-md avatar-rounded nvqf-palette-bg-3">
                                                    <i class="ti ti-flask-2 text-[1.25rem] text-white"></i>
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
                                                <h4 class="font-medium mb-0">{{ $cctvOk ? 'Yes' : 'No' }}</h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="avatar avatar-md avatar-rounded nvqf-palette-bg-1">
                                                    <i class="ti ti-video text-[1.25rem] text-white"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            @if($cctvOk)
                                                <span class="text-success">System installed</span>
                                            @else
                                                <span class="text-danger">No installed CCTV system</span>
                                            @endif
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
                                                <h4 class="font-medium mb-0">{{ $fireOk ? 'Yes' : 'No' }}</h4>
                                                <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                            </div>
                                            <div class="leading-none">
                                                <span class="avatar avatar-md avatar-rounded nvqf-palette-bg-4">
                                                    <i class="ti ti-flame text-[1.25rem] text-white"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                            @if($fireOk)
                                                <span class="text-success">Fire safety in place</span>
                                            @else
                                                <span class="text-danger">No fire safety</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                    <div class="grid grid-cols-12 gap-x-6 mb-0">
                        <div class="xl:col-span-12 col-span-12">
                            <div class="swiper swiper-basic dashboard-cards-swiper">
                                <div class="swiper-wrapper">
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="1" data-palette-tint="true">
                                                        <div class="mb-3"><i class="ri-building-3-line text-4xl nvqf-palette-icon"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-qabs">{{ number_format($keyMetrics['qabs'] ?? 0) }}</h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">QAB's</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="2" data-palette-tint="true">
                                                        <div class="mb-3"><i class="ri-building-line text-4xl nvqf-palette-icon"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-institutes">{{ number_format($keyMetrics['institutes'] ?? 0) }}</h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Institutes</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="3">
                                                        <div class="mb-3"><i class="ri-user-line text-white text-4xl"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-white" data-id="carousel-card-enrollment">{{ number_format($keyMetrics['enrollment'] ?? 0) }}</h4>
                                                        <p class="text-white/80 text-sm mb-0">Enrollment</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="4" data-palette-tint="true">
                                                        <div class="mb-3"><i class="ri-id-card-line text-4xl nvqf-palette-icon"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-assessors">{{ number_format($keyMetrics['assessors'] ?? 0) }}</h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Assessors</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="4" data-palette-tint="true">
                                                        <div class="mb-3"><i class="ri-team-line text-4xl nvqf-palette-icon"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-convenors">{{ number_format($keyMetrics['convenors'] ?? 0) }}</h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Convenors</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="5">
                                                        <div class="mb-3"><i class="ri-book-open-line text-white text-4xl"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-white" data-id="carousel-card-qualifications">{{ number_format($keyMetrics['qualifications'] ?? 0) }}</h4>
                                                        <p class="text-white/80 text-sm mb-0">Qualifications</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="6">
                                                        <div class="mb-3"><i class="ri-file-list-3-line text-white text-4xl"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-white" data-id="carousel-card-competencies">{{ number_format($keyMetrics['competencies'] ?? 0) }}</h4>
                                                        <p class="text-white/80 text-sm mb-0">Competencies</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="1" data-palette-tint="true">
                                                        <div class="mb-3"><i class="ri-government-line text-4xl nvqf-palette-icon"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-government">{{ number_format($keyMetrics['instituteTypeGovernment'] ?? 0) }}</h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Government</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="box overflow-hidden">
                                                <div class="box-body p-0">
                                                    <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="2" data-palette-tint="true">
                                                        <div class="mb-3"><i class="ri-building-2-line text-4xl nvqf-palette-icon"></i></div>
                                                        <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" data-id="carousel-card-private">{{ number_format($keyMetrics['instituteTypePrivate'] ?? 0) }}</h4>
                                                        <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Private</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if(!$isInstituteUser)
                    <!-- Section: Registration KPIs (admin only: Filter, Reset, Total Applications, Active Visit, Fees, Completed) -->
                    <!-- KPI Cards Row -->
                    <div class="grid grid-cols-12 gap-x-6 mb-0">
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="flex items-center gap-1 mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Total Applications</span>
                                                <x-info-tooltip dataSource="institute_applications table" dateFilter="created_at (application creation date)" parameters="Counts all applications (New Institute Registration + Renewal) within selected date range" placement="bottom" />
                                            </div>
                                            <h4 class="font-medium mb-0">{{ number_format($coreMetrics['total_applications']) }}</h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                New: {{ number_format($coreMetrics['new_registrations']) }} | Renewal: {{ number_format($coreMetrics['renewals']) }}
                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="avatar avatar-md avatar-rounded nvqf-palette-bg-1">
                                                <i class="ti ti-file-text text-[1.25rem] text-white"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        @if($totalAppChange >= 0)
                                            Increased By <span class="text-success">{{ number_format(abs($totalAppChange), 2) }}%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        @else
                                            Decreased By <span class="text-danger">{{ number_format(abs($totalAppChange), 2) }}%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="flex items-center gap-1 mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Active Visit</span>
                                                <x-info-tooltip dataSource="institute_visits table" dateFilter="visit_date" parameters="Counts all visits grouped by status (Recommended, Not Recommended, Pending, In Progress, Visited) within selected date range" placement="bottom" />
                                            </div>
                                            <h4 class="font-medium mb-0">{{ number_format(array_sum($visitStatus)) }}</h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">
                                                Recommended: {{ number_format($visitStatus['Recommended'] ?? 0) }}
                                            </div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="avatar avatar-md avatar-rounded nvqf-palette-bg-2">
                                                <i class="ti ti-clipboard-check text-[1.25rem] text-white"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        @php
                                            $totalVisits = array_sum($visitStatus);
                                            $recommendedPercent = $totalVisits > 0 ? (($visitStatus['Recommended'] ?? 0) / $totalVisits) * 100 : 0;
                                        @endphp
                                        <span class="text-success">{{ number_format($recommendedPercent, 1) }}% Recommended</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="flex items-center gap-1 mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Total Fees Collected</span>
                                                <x-info-tooltip dataSource="deposit_slips table" dateFilter="date_of_deposit (fee deposit date)" parameters="Sum of amount_paid where is_fee_submitted = 1 within selected date range" placement="bottom" />
                                            </div>
                                            <h4 class="font-medium mb-0">Rs. {{ number_format($coreMetrics['total_revenue'], 2) }}</h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="avatar avatar-md avatar-rounded nvqf-palette-bg-3">
                                                <span class="font-semibold text-[1.1rem] text-white">PKR</span>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        @if($revenueChange >= 0)
                                            Increased By <span class="text-success">{{ number_format(abs($revenueChange), 2) }}%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        @else
                                            Decreased By <span class="text-danger">{{ number_format(abs($revenueChange), 2) }}%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xxl:col-span-3 xl:col-span-6 lg:col-span-6 col-span-12">
                            <div class="box overflow-hidden main-content-card">
                                <div class="box-body">
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <div class="flex items-center gap-1 mb-1">
                                                <span class="text-textmuted dark:text-textmuted/50 block">Completed Applications</span>
                                                <x-info-tooltip dataSource="institute_applications table" dateFilter="created_at (application creation date)" parameters="Count where status = 1 (Completed) within selected date range" placement="bottom" />
                                            </div>
                                            <h4 class="font-medium mb-0">{{ number_format($coreMetrics['completed_applications']) }}</h4>
                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mt-1">&nbsp;</div>
                                        </div>
                                        <div class="leading-none">
                                            <span class="avatar avatar-md avatar-rounded nvqf-palette-bg-4">
                                                <i class="ti ti-circle-check text-[1.25rem] text-white"></i>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-textmuted dark:text-textmuted/50 text-[13px]">
                                        @if($completedChange >= 0)
                                            Increased By <span class="text-success">{{ number_format(abs($completedChange), 2) }}%<i class="ti ti-arrow-narrow-up text-[16px]"></i></span>
                                        @else
                                            Decreased By <span class="text-danger">{{ number_format(abs($completedChange), 2) }}%<i class="ti ti-arrow-narrow-down text-[16px]"></i></span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Row-2: Institute Registration Trends + Application Type Distribution + Institute Type Distribution (TTC vs TVET) - demo data -->
                    <div class="grid grid-cols-12 gap-x-6 mb-0">
                        <div class="xxl:col-span-8 xl:col-span-6 col-span-12">
                            <div class="box">
                                <div class="box-header justify-between">
                                    <div class="box-title flex items-center gap-2">
                                        Institute Registration Trends
                                        <x-info-tooltip dataSource="institute_applications table" dateFilter="created_at (application creation date)" parameters="Time-based aggregation (monthly/weekly/daily) within selected date range" notes="Shows institute registration counts over time periods" />
                                    </div>
                                    <div class="ti-dropdown hs-dropdown">
                                        <ul class="ti-dropdown-menu hs-dropdown-menu hidden" role="menu" data-popper-placement="bottom-end">
                                            <li><a class="ti-dropdown-item" href="javascript:void(0);" onclick="updateChartPeriod('monthly')">This Month</a></li>
                                            <li><a class="ti-dropdown-item" href="javascript:void(0);" onclick="updateChartPeriod('weekly')">This Week</a></li>
                                            <li><a class="ti-dropdown-item" href="javascript:void(0);" onclick="updateChartPeriod('daily')">Daily</a></li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="box-body">
                                    <div id="registration-trends" class="registration-trends-chart-tall" data-trends='@json($registrationTrends ?? [])' style="min-height: 480px;"></div>
                                </div>
                            </div>
                        </div>
                        <div class="xl:col-span-4 col-span-12 flex flex-col gap-3">
                            <!-- Application Type Distribution -->
                            <div class="box overflow-hidden mb-0">
                                <div class="box-header justify-between pb-1x">
                                    <div class="box-title flex items-center gap-2">
                                        Application Type Distribution
                                        <x-info-tooltip dataSource="institute_applications + application_types tables" dateFilter="created_at (application creation date)" parameters="Groups by application type. Shows all applications regardless of fee status" notes="Different from Applications By District which uses deposit date" />
                                    </div>
                                </div>
                                <div class="box-body p-0">
                                    <div class="p-4 pb-0">
                                        @php
                                            $totalApps = array_sum($appTypeDistribution ?? []);
                                            $appTypePercentages = [];
                                            foreach ($appTypeDistribution ?? [] as $type => $count) {
                                                $appTypePercentages[$type] = $totalApps > 0 ? ($count / $totalApps) * 100 : 0;
                                            }
                                        @endphp
                                        <div class="progress-stacked progress-sm mb-3 flex gap-1">
                                            @php $paletteBars = ['nvqf-palette-bg-1', 'nvqf-palette-bg-2', 'nvqf-palette-bg-3', 'nvqf-palette-bg-4', 'nvqf-palette-bg-1']; $i = 0; @endphp
                                            @foreach($appTypePercentages as $type => $percent)
                                                <div class="progress-bar {{ $paletteBars[$i % count($paletteBars)] }} {{ $i == 0 ? '' : '!rounded-none' }} {{ $i == count($appTypePercentages) - 1 ? '!rounded-tr-md !rounded-br-md' : '' }}" style="width: {{ $percent }}%" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                @php $i++; @endphp
                                            @endforeach
                                        </div>
                                        <div class="flex items-center justify-between mb-2">
                                            <div>Total Applications</div>
                                            <div class="h6 mb-0"><span class="text-success me-2 text-[11px]">{{ number_format($totalApps) }}</span></div>
                                        </div>
                                    </div>
                                    <div class="table-responsive top-categories">
                                        <table class="table text-nowrap">
                                            <tbody>
                                                @php $i = 0; @endphp
                                                @foreach($appTypeDistribution ?? [] as $type => $count)
                                                    @php
                                                        $percent = $totalApps > 0 ? ($count / $totalApps) * 100 : 0;
                                                        $isLast = $i == count($appTypeDistribution) - 1;
                                                    @endphp
                                                    <tr class="{{ !$isLast ? 'border-b border-defaultborder dark:border-defaultborder/10' : '' }}">
                                                        <td><span class="font-medium">{{ $type }}</span></td>
                                                        <td><span class="font-medium">{{ number_format($count) }}</span></td>
                                                        <td class="text-center"><span class="text-textmuted dark:text-textmuted/50 text-xs">{{ number_format($percent, 1) }}%</span></td>
                                                        <td class="!text-end"><span class="badge nvqf-palette-bg-2">{{ number_format($percent, 1) }}% <i class="ti ti-trending-up"></i></span></td>
                                                    </tr>
                                                    @php $i++; @endphp
                                                @endforeach
                                                @if(empty($appTypeDistribution))
                                                    <tr><td colspan="4" class="text-center text-textmuted dark:text-textmuted/50">No data available</td></tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <!-- Institute Type Distribution (under Application Type Distribution on desktop) -->
                            <div class="box overflow-hidden">
                                <div class="box-header justify-between pb-1">
                                    <div class="box-title flex items-center gap-2">
                                        Institute Type Distribution
                                    </div>
                                </div>
                                <div class="box-body p-0">
                                    @php
                                        $instituteTypeDistribution = [
                                            'TTC (BEOE Institutes)' => 5,
                                            'TVET Training Institutes' => 15,
                                        ];
                                        $totalInstituteTypes = array_sum($instituteTypeDistribution);
                                        $instituteTypePercentages = [];
                                        foreach ($instituteTypeDistribution as $type => $count) {
                                            $instituteTypePercentages[$type] = $totalInstituteTypes > 0 ? ($count / $totalInstituteTypes) * 100 : 0;
                                        }
                                    @endphp
                                    <div class="p-4 pb-0">
                                        <div class="progress-stacked progress-sm mb-3 flex gap-1">
                                            @php $paletteBars = ['nvqf-palette-bg-1', 'nvqf-palette-bg-2']; $idx = 0; @endphp
                                            @foreach($instituteTypePercentages as $type => $percent)
                                                <div class="progress-bar {{ $paletteBars[$idx % count($paletteBars)] }} {{ $idx == 0 ? '' : '!rounded-none' }} {{ $idx == count($instituteTypePercentages) - 1 ? '!rounded-tr-md !rounded-br-md' : '' }}" style="width: {{ $percent }}%" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                @php $idx++; @endphp
                                            @endforeach
                                        </div>
                                        <div class="flex items-center justify-between mb-2">
                                            <div>Total</div>
                                            <div class="h6 mb-0"><span class="text-success me-2 text-[11px]">{{ number_format($totalInstituteTypes) }}</span></div>
                                        </div>
                                    </div>
                                    <div class="table-responsive top-categories">
                                        <table class="table text-nowrap">
                                            <tbody>
                                                @foreach($instituteTypeDistribution as $type => $count)
                                                    @php
                                                        $percent = $totalInstituteTypes > 0 ? ($count / $totalInstituteTypes) * 100 : 0;
                                                        $isLast = $type === array_key_last($instituteTypeDistribution);
                                                    @endphp
                                                    <tr class="{{ !$isLast ? 'border-b border-defaultborder dark:border-defaultborder/10' : '' }}">
                                                        <td><span class="font-medium">{{ $type }}</span></td>
                                                        <td><span class="font-medium">{{ number_format($count) }}</span></td>
                                                        <td class="text-center"><span class="text-textmuted dark:text-textmuted/50 text-xs">{{ number_format($percent, 1) }}%</span></td>
                                                        <td class="!text-end"><span class="badge nvqf-palette-bg-2">{{ number_format($percent, 1) }}% <i class="ti ti-trending-up"></i></span></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Row-4: Recent Applications, Pending Applications, Applications By District -->
                    <div class="grid grid-cols-12 gap-x-6 mb-0">
                        <div class="xl:col-span-4 col-span-12">
                            <div class="box overflow-hidden">
                                <div class="box-header justify-between">
                                    <div class="box-title flex items-center gap-2">
                                        Recent Applications
                                        <x-info-tooltip dataSource="institute_applications table" dateFilter="None (shows latest 5)" parameters="Displays 5 most recent applications with relationships loaded" notes="Not filtered by date range" />
                                    </div>
                                    @if (\Illuminate\Support\Facades\Route::has('filament.admin.pages.applications'))
                                        <a href="{{ route('filament.admin.pages.applications') }}" class="ti-btn ti-btn-light btn-wave text-textmuted dark:text-textmuted/50 ti-btn-sm">More<i class="ti ti-arrow-narrow-right ms-1"></i></a>
                                    @endif
                                </div>
                                <div class="box-body p-0">
                                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                        <table class="ti-custom-table text-nowrap">
                                            <thead class="sticky top-0 bg-white dark:bg-bodybg z-10">
                                                <tr><th>Institute</th><th>Type</th><th>Status</th></tr>
                                            </thead>
                                            <tbody>
                                                @forelse($recentApplications ?? [] as $app)
                                                    @php
                                                        $appTypeNames = [1 => 'New Registration', 2 => 'Renewal', 3 => 'Affiliation', 4 => 'RPL Assessment'];
                                                        $statusNames = [0 => 'Pending', 1 => 'Completed'];
                                                        $statusColors = [0 => 'nvqf-palette-bg-1', 1 => 'nvqf-palette-bg-2'];
                                                    @endphp
                                                    <tr>
                                                        <td>
                                                            <div class="flex items-center gap-2">
                                                                <span class="avatar avatar-sm nvqf-palette-bg-1"><i class="ti ti-building text-white text-[1rem]"></i></span>
                                                                <span class="font-medium">{{ Str::limit($app['institute_name'], 20) }}</span>
                                                            </div>
                                                        </td>
                                                        <td><span class="text-xs">{{ $appTypeNames[$app['application_type']] ?? 'N/A' }}</span></td>
                                                        <td><span class="badge {{ $statusColors[$app['status']] ?? 'nvqf-palette-bg-4' }}">{{ $statusNames[$app['status']] ?? 'Unknown' }}</span></td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="3" class="text-center text-textmuted dark:text-textmuted/50 py-4">No recent applications</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xl:col-span-4 col-span-12">
                            <div class="box overflow-hidden">
                                <div class="box-header justify-between">
                                    <div class="box-title flex items-center gap-2">
                                        Pending Applications
                                        <x-info-tooltip dataSource="institute_applications table" dateFilter="None" parameters="Status = 0 (Pending) OR approved for visit but no visit assigned" notes="Shows applications needing attention, not filtered by date range" />
                                    </div>
                                    @if (\Illuminate\Support\Facades\Route::has('filament.admin.pages.applications'))
                                        <a href="{{ route('filament.admin.pages.applications', ['tableSearch' => '', 'status' => 0]) }}" class="ti-btn ti-btn-light btn-wave px-2 py-[0.26rem] text-textmuted dark:text-textmuted/50 waves-effect waves-light">More<i class="ti ti-arrow-narrow-right ms-1"></i></a>
                                    @endif
                                </div>
                                <div class="box-body p-0">
                                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                        <table class="ti-custom-table text-nowrap">
                                            <thead class="sticky top-0 bg-white dark:bg-bodybg z-10 border !border-defaultborder dark:!border-defaultborder/10">
                                                <tr class="border !border-defaultborder dark:!border-defaultborder/10"><th>Institute</th><th>Type</th><th>Status</th></tr>
                                            </thead>
                                            <tbody>
                                                @forelse($pendingApplications ?? [] as $app)
                                                    @php
                                                        $appTypeNames = [1 => 'New Registration', 2 => 'Renewal', 3 => 'Affiliation', 4 => 'RPL Assessment'];
                                                        $statusText = ($app['status'] ?? 0) == 0 ? 'Pending' : (($app['is_approved_for_visit'] ?? 0) == 1 ? 'Approved for Visit' : 'In Progress');
                                                        $statusColor = ($app['status'] ?? 0) == 0 ? 'nvqf-palette-bg-1' : 'nvqf-palette-bg-3';
                                                    @endphp
                                                    <tr class="border !border-defaultborder dark:!border-defaultborder/10">
                                                        <td>
                                                            <div class="flex items-center gap-2">
                                                                <span class="avatar avatar-sm nvqf-palette-bg-1"><i class="ti ti-building text-white text-[1rem]"></i></span>
                                                                <div>
                                                                    <span class="block font-medium text-xs">{{ Str::limit($app['institute_name'] ?? '', 20) }}</span>
                                                                    <span class="block text-[10px] text-textmuted dark:text-textmuted/50">{{ Str::limit($app['user_name'] ?? '', 15) }}</span>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td><span class="text-xs">{{ $appTypeNames[$app['application_type']] ?? 'N/A' }}</span></td>
                                                        <td><span class="badge {{ $statusColor }} text-xs">{{ $statusText }}</span></td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="3" class="text-center text-textmuted dark:text-textmuted/50 py-4">No pending applications</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xl:col-span-4 col-span-12">
                            <div class="box">
                                <div class="box-header justify-between">
                                    <div class="box-title flex items-center gap-2">
                                        Applications By District
                                        <x-info-tooltip dataSource="institute_applications + deposit_slips + districts tables" dateFilter="deposit_slips.date_of_deposit (NOT created_at)" parameters="Only includes applications where is_fee_submitted = 1, grouped by district" notes="Uses deposit date, not application creation date. Only shows fee-submitted applications" />
                                    </div>
                                    @if (\Illuminate\Support\Facades\Route::has('filament.admin.pages.dashboard-details'))
                                        <a href="{{ route('filament.admin.pages.dashboard-details', array_filter(['type' => 'district-wise', 'from_date' => $this->fromDate, 'to_date' => $this->toDate])) }}" class="ti-btn ti-btn-light btn-wave px-2 py-[0.26rem] text-textmuted dark:text-textmuted/50 waves-effect waves-light">View All</a>
                                    @endif
                                </div>
                                <div class="box-body">
                                    <ul class="list-none sales-country-list">
                                        @php
                                            $districtWiseApplications = $districtWiseApplications ?? [];
                                            $totalAllDistricts = array_sum(array_column($districtWiseApplications, 'total'));
                                            $districtPaletteBars = ['nvqf-palette-bg-1', 'nvqf-palette-bg-2', 'nvqf-palette-bg-3', 'nvqf-palette-bg-4', 'nvqf-palette-bg-1', 'nvqf-palette-bg-2', 'nvqf-palette-bg-3'];
                                        @endphp
                                        @forelse(array_slice($districtWiseApplications, 0, 7) as $index => $district)
                                            @php
                                                $newReg = $district['new_registration'];
                                                $renewal = $district['renewal'];
                                                $total = $district['total'];
                                                $percentage = $totalAllDistricts > 0 ? round(($total / $totalAllDistricts) * 100, 1) : 0;
                                                $colorIndex = $index % count($districtPaletteBars);
                                            @endphp
                                            <li>
                                                <div class="flex items-start gap-4">
                                                    <div class="leading-none">
                                                        <span class="avatar avatar-sm p-1 bg-light border dark:border-defaultborder/10"><i class="ti ti-map-pin nvqf-palette-text-1 text-[1rem]"></i></span>
                                                    </div>
                                                    <div class="flex-auto w-full">
                                                        <div class="flex items-center justify-between mb-2">
                                                            <span class="block font-medium mb-0 leading-none">{{ $district['district_name'] }}</span>
                                                            <span class="text-[14px] font-medium block leading-none">{{ number_format($total) }}</span>
                                                        </div>
                                                        <div class="mb-1">
                                                            <div class="text-xs text-textmuted dark:text-textmuted/50 mb-1">New: {{ number_format($newReg) }} | Renewal: {{ number_format($renewal) }}</div>
                                                        </div>
                                                        <div class="progress progress-md p-1" role="progressbar" aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100">
                                                            <div class="progress-bar {{ $districtPaletteBars[$colorIndex] }} !rounded-s-full" style="width: {{ $percentage }}%"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                        @empty
                                            <li><div class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</div></li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Section: Enrollment & Qualifications -->
            <div class="dashboard-section nvqf-ref-section mb-6" data-section="enrollment">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-line-chart-line text-primary"></i>
                            Enrollment &amp; Qualifications
                        </h3>
                        <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">Year-wise enrollment, institutes by province, CBT&A, ISCED, enrollment distribution, and top qualifications.</p>
                </div>
                <div class="dashboard-section-content">
            <!-- Enrollment overview and Bar charts side by side (Institute User: only left column) -->
            <div class="grid grid-cols-12 gap-x-6 mb-4" data-row-id="row-1">
                <!-- Enrollment overview -->
                <div class="{{ $isInstituteUser ? 'xxl:col-span-12' : 'xxl:col-span-6' }} xl:col-span-6 lg:col-span-6 md:col-span-12 col-span-12">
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
                                            <i class="ri-men-line nvqf-palette-text-1"></i>
                                            <span class="text-sm font-medium">Male</span>
                                        </div>
                                        <span class="text-sm font-medium" id="cbta-male">265,253</span>
                                    </div>
                                    <div class="progress progress-sm" role="progressbar">
                                        <div class="progress-bar nvqf-palette-bg-1" id="cbta-male-progress" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="flex items-center justify-between mb-1">
                                        <div class="flex items-center gap-2">
                                            <i class="ri-women-line nvqf-palette-text-2"></i>
                                            <span class="text-sm font-medium">Female</span>
                                        </div>
                                        <span class="text-sm font-medium" id="cbta-female">251,799</span>
                                    </div>
                                    <div class="progress progress-sm" role="progressbar">
                                        <div class="progress-bar nvqf-palette-bg-2" id="cbta-female-progress" style="width: 0%"></div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="nvqf-palette-tint-3 rounded p-1">
                                        <i class="ri-group-line nvqf-palette-text-3"></i>
                                    </div>
                                    <span class="text-sm font-medium" id="cbta-trans">47</span>
                                </div>
                            </div>
                            @if(!$isInstituteUser)
                            <div class="cedefop-bar-block" data-card-id="card-enrollment-distribution">
                                <h4 class="cedefop-bar-block-title" id="enrollment-distribution-title">CBT&A(0) / RPL(0)</h4>
                                <div id="enrollment-distribution-chart" style="min-height: 260px;"></div>
                                <div class="flex justify-center gap-4 mt-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-4 h-4 nvqf-palette-swatch-1 rounded"></div>
                                        <span class="text-sm font-medium">CBT&A</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="w-4 h-4 nvqf-palette-swatch-2 rounded"></div>
                                        <span class="text-sm font-medium">RPL</span>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if(!$isInstituteUser)
                <!-- Bar charts -->
                <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 md:col-span-12 col-span-12">
                    <div class="box overflow-hidden cedefop-bar-stack h-full">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                <i class="ri-bar-chart-horizontal-line text-primary"></i>
                                Bar charts
                            </div>
                            <p class="text-sm text-textmuted dark:text-textmuted/50 mb-0">Institute, ISCED, assessors, district and qualification breakdowns.</p>
                        </div>
                        <div class="box-body cedefop-bar-stack-body">
                            <div class="cedefop-bar-block">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <h4 class="cedefop-bar-block-title mb-0">Institutes, Assessors &amp; Convenors by Province</h4>
                                    <div class="flex gap-1">
                                        <button type="button" id="province-institutes-assessors-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                                            <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
                                        </button>
                                        <button type="button" id="province-institutes-assessors-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                                            <i class="ri-table-line me-1"></i> Table
                                        </button>
                                    </div>
                                </div>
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
                                                    <th scope="col" class="text-end">Institutes</th>
                                                    <th scope="col" class="text-end">Assessors</th>
                                                    <th scope="col" class="text-end">Convenors</th>
                                                </tr>
                                            </thead>
                                            <tbody id="province-institutes-assessors-convenors-table-body">
                                                @foreach($allProvinceNames as $province)
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <td class="text-start">{{ $province }}</td>
                                                    <td class="text-end">{{ number_format($instituteByProvince[$province] ?? 0) }}</td>
                                                    <td class="text-end">{{ number_format($assessorByProvince[$province] ?? 0) }}</td>
                                                    <td class="text-end">{{ number_format($convenorByProvince[$province] ?? 0) }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="flex flex-wrap justify-center gap-x-6 gap-y-1 mt-2 text-textmuted dark:text-textmuted/50 text-sm">
                                    <span>Institutes Total: <span id="institute-province-total" class="font-medium">{{ number_format($provinceInstitutesTotal) }}</span></span>
                                    <span>Assessors Total: <span id="assessors-province-total" class="font-medium">{{ number_format($provinceAssessorsTotal) }}</span></span>
                                    <span>Convenors Total: <span id="convenors-province-total" class="font-medium">{{ number_format($provinceConvenorsTotal) }}</span></span>
                                </div>
                            </div>
                            <div class="cedefop-bar-block">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <h4 class="cedefop-bar-block-title mb-0">ISCED Wise Enrollment</h4>
                                    <div class="flex gap-1">
                                        <button type="button" id="isced-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">Chart</button>
                                        <button type="button" id="isced-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">Table</button>
                                    </div>
                                </div>
                                <div id="isced-chart-view" class="isced-view">
                                    <div id="isced-detailed-chart" class="cedefop-bar-chart" style="min-height: 280px;"></div>
                                </div>
                                <div id="isced-table-view" class="isced-view hidden">
                                    <div class="flex justify-end mb-2">
                                        <div class="ti-dropdown hs-dropdown">
                                            <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">Export <i class="ri-arrow-down-s-line"></i></a>
                                            <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                                <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="isced-table" data-filename="isced-wise-enrollment" data-format="csv">CSV</a></li>
                                                <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="isced-table" data-filename="isced-wise-enrollment" data-format="xls">Excel</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table id="isced-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                            <thead>
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <th scope="col" class="text-start">Category</th>
                                                    <th scope="col" class="text-end">Enrollment</th>
                                                </tr>
                                            </thead>
                                            <tbody id="isced-table-body"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            </div>

            @if(!$isInstituteUser)
            <!-- Province Map (left) + Summary Chart/Table (right) - side by side, no overlap -->
            <div class="grid grid-cols-12 mb-4">
                <div class="xxl:col-span-8 col-span-12">
                    <div class="box overflow-hidden nvqf-no-zoom h-full province-map-box">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                <i class="ri-map-2-line text-primary"></i>
                                Province Map
                            </div>
                        </div>
                        <div class="box-body p-0" id="province-institutes-assessors-convenors-map-view" data-geo-url="{{ asset('assets/data/pakistan-provinces.json') }}" data-occupied-kashmir-url="{{ asset('assets/data/occupied-kashmir.json') }}" data-district-geo-url="{{ asset('assets/data/' . config('nvqf-dashboard.district_geo_file', 'pakistan-districts-major-divisions.json')) }}">
                            <div style="height: 530px !important;">
                                <canvas id="province-choropleth-canvas" style="width: 100%; height: 100%;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box h-full province-map-summary-box" style="box-shadow: none !important;">
                        <div class="box-header justify-between flex-wrap gap-2">
                            <h4 class="box-title mb-0" id="province-map-summary-heading">Pakistan</h4>
                            <div class="flex gap-1 items-center flex-wrap">
                                <button type="button" id="province-map-summary-show-all" class="ti-btn ti-btn-soft-primary ti-btn-sm hidden" title="Show all provinces">Show all</button>
                                <button type="button" id="province-map-summary-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true">Chart</button>
                                <button type="button" id="province-map-summary-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false">Table</button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div id="province-map-summary-chart-view" class="province-map-summary-view">
                                <div id="province-map-summary-chart" style="min-height: 380px;"></div>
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
                                    <table id="province-map-summary-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                                        <thead>
                                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                <th scope="col" id="province-map-summary-table-first-header">Province</th>
                                                <th scope="col" class="text-center">Enrollments</th>
                                                <th scope="col" class="text-center">Institutes</th>
                                                <th scope="col" class="text-center">Assessors</th>
                                                <th scope="col" class="text-center">Convenors</th>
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

            <!-- Qualification Demand vs Enrollment (Full Width) -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <div class="col-span-12">
                    <div class="box overflow-hidden">
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                <i class="ri-bar-chart-box-line text-primary"></i>
                                Industry Demand vs Enrollment (Top Qualifications)
                            </div>
                            <p class="text-sm text-textmuted dark:text-textmuted/50 mb-0">
                                Positive bars = current enrollment. Negative bars = industry demand (shown below zero for comparison).
                            </p>
                        </div>
                        <div class="box-body">
                            <div id="qualification-demand-enrollment-chart" style="min-height: 420px;"></div>
                            <div class="flex flex-wrap justify-center gap-x-6 gap-y-2 mt-3 text-textmuted dark:text-textmuted/50 text-sm">
                                <span class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-sm nvqf-palette-swatch-1"></span>
                                    Industry Demand (shown as negative)
                                </span>
                                <span class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-sm nvqf-palette-swatch-2"></span>
                                    Enrolled (OK / Shortage)
                                </span>
                                <span class="flex items-center gap-2">
                                    <span class="w-3 h-3 rounded-sm nvqf-palette-swatch-5"></span>
                                    Enrolled (Oversupply: enrolled &gt; demand)
                                </span>
                            </div>
                            <div id="qualification-demand-enrollment-empty" class="hidden text-center text-textmuted dark:text-textmuted/50 text-sm py-6">
                                No industry demand data available for the selected filters.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top 15: independent cards -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">District Wise Enrollment (Top 15)</div>
                            <div class="flex gap-1">
                                <button type="button" id="district-top15-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true">Chart</button>
                                <button type="button" id="district-top15-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false">Table</button>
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
                            <div class="flex gap-1">
                                <button type="button" id="cbt-qual-top15-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true">Chart</button>
                                <button type="button" id="cbt-qual-top15-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false">Table</button>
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
                            <div class="flex gap-1">
                                <button type="button" id="rpl-qual-top15-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true">Chart</button>
                                <button type="button" id="rpl-qual-top15-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false">Table</button>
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
                </div>
            </div>
            @endif

            @if($isInstituteUser)
            <!-- Section: Assessments (Institute User only: Certificates, Recent/Pending/District, Coming/Completed, CBT&A vs RPL) -->
            <div class="dashboard-section nvqf-ref-section mb-6" data-section="assessments">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-file-check-line text-primary"></i>
                            Assessments
                        </h3>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">Your applications and assessment summary.</p>
                </div>
                <div class="dashboard-section-content">
                    <!-- Recent Applications, Pending Applications, Applications By District -->
                    <div class="grid grid-cols-12 gap-x-6 mb-4">
                        <div class="xl:col-span-4 col-span-12">
                            <div class="box overflow-hidden">
                                <div class="box-header">
                                    <div class="box-title">Coming Assessments</div>
                                </div>
                                <div class="box-body p-0">
                                    <div class="table-responsive">
                                        <table class="ti-custom-table text-nowrap">
                                            <thead>
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <th scope="col" class="text-start">Name of Qualification</th>
                                                    <th scope="col" class="text-end">Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($instituteKeyMetrics['comingAssessments'] ?? [] as $row)
                                                    <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                        <td class="text-start">
                                                            <div class="flex items-center gap-2">
                                                                <span class="avatar avatar-sm nvqf-palette-bg-1"><i class="ri-book-open-line text-white text-[1rem]"></i></span>
                                                                <span class="font-medium">{{ $row['name'] ?? '—' }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="text-end">{{ $row['date'] ?? '—' }}</td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="2" class="text-center text-textmuted dark:text-textmuted/50 py-4">No coming assessments</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xl:col-span-4 col-span-12">
                            <div class="box overflow-hidden">
                                <div class="box-header">
                                    <div class="box-title">Completed Assessments</div>
                                </div>
                                <div class="box-body p-0">
                                    <div class="table-responsive">
                                        <table class="ti-custom-table text-nowrap">
                                            <thead>
                                                <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                    <th scope="col" class="text-start">Name of Qualification</th>
                                                    <th scope="col" class="text-end">Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($instituteKeyMetrics['completedAssessments'] ?? [] as $row)
                                                    <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                                        <td class="text-start">
                                                            <div class="flex items-center gap-2">
                                                                <span class="avatar avatar-sm nvqf-palette-bg-2"><i class="ri-book-open-line text-white text-[1rem]"></i></span>
                                                                <span class="font-medium">{{ $row['name'] ?? '—' }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="text-end">{{ $row['date'] ?? '—' }}</td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="2" class="text-center text-textmuted dark:text-textmuted/50 py-4">No completed assessments</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="xl:col-span-4 col-span-12">
                            <div class="box overflow-hidden">
                                <div class="box-header">
                                    <div class="box-title">CBT&A vs RPL Assessments</div>
                                </div>
                                <div class="box-body">
                                    @php $cbtaRpl = $instituteKeyMetrics['cbtaVsRpl'] ?? ['CBT&A' => 0, 'RPL' => 0]; @endphp
                                    <div class="flex flex-col gap-3">
                                        <div class="flex items-center justify-between p-3 rounded-lg nvqf-palette-bg-1">
                                            <span class="font-medium text-white">CBT&A</span>
                                            <span class="font-semibold text-white text-xl">{{ number_format($cbtaRpl['CBT&A'] ?? 0) }}</span>
                                        </div>
                                        <div class="flex items-center justify-between p-3 rounded-lg nvqf-palette-bg-2">
                                            <span class="font-medium text-white">RPL</span>
                                            <span class="font-semibold text-white text-xl">{{ number_format($cbtaRpl['RPL'] ?? 0) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            @if(!$isInstituteUser)
            <!-- Section: Assessments -->
            <div class="dashboard-section nvqf-ref-section mb-6" data-section="assessments">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-file-check-line text-primary"></i>
                            Assessments
                        </h3>
                        <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">CBT and RPL assessment status, certificates, completion status, and 30-day enrollment and assessment trends.</p>
                </div>
                <div class="dashboard-section-content">
            <!-- CBT Assessment & RPL Assessment Row (admin only; Institute User sees only Certificates Overview) -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 dashboard-row" data-row-id="row-2">
                
                <!-- Card 2: CBT Assessment Pie Charts -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-cbt-assessment">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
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
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                RPL Assessment
                                <i class="ri-sword-line text-textmuted"></i>
                            </div>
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
                <div class="{{ $isInstituteUser ? 'xxl:col-span-12' : 'xxl:col-span-4' }} xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-certificates-overview">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                Certificates Overview
                                <i class="ri-award-line text-textmuted"></i>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="text-center mb-2 text-sm font-medium">Issued vs Pending (CBT + RPL)</div>
                            <div id="certificates-overview-chart" style="min-height: 200px;"></div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            @if(!$isInstituteUser)
            <!-- Additional Statistics Cards Row (Instructors, Dropout, CBT&A Status, RPL Status) - Row 4 -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 dashboard-row" data-row-id="row-4">
                <!-- Card: Instructors -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-instructors-stat">
                    <div class="box overflow-hidden h-full relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0 h-full">
                            <div class="nvqf-palette-bg-1 rounded-lg p-4 h-full min-h-[120px] flex flex-col justify-between relative">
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

                <!-- Card: Dropout -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-dropout-stat">
                    <div class="box overflow-hidden h-full relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0 h-full">
                            <div class="nvqf-palette-bg-2 rounded-lg p-4 h-full min-h-[120px] flex flex-col justify-between relative overflow-hidden">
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

                <!-- Card: CBT&A Status -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-cbta-status">
                    <div class="box overflow-hidden h-full relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>

                        <!-- Card Title -->
                        <div class="px-4 py-3 border-b border-defaultborder dark:border-defaultborder/10">
                            <h6 class="font-semibold text-base">CBT&A Status</h6>
                        </div>

                        <div class="box-body p-0 h-full">
                            <div class="p-4 h-full min-h-[120px] flex flex-col justify-center">
                                <div class="flex flex-col gap-2">
                                    <div class="nvqf-palette-bg-2 rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-close-circle-line text-white"></i>
                                        <span class="text-white font-medium">
                                            NYC: <span id="cbta-nyc">5,890</span>
                                        </span>
                                    </div>
                                    <div class="nvqf-palette-bg-3 rounded-lg px-3 py-2 flex items-center gap-2">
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
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-rpl-status">
                    <div class="box overflow-hidden h-full relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>

                        <!-- Card Title -->
                        <div class="px-4 py-3 border-b border-defaultborder dark:border-defaultborder/10">
                            <h6 class="font-semibold text-base">RPL Status</h6>
                        </div>

                        <div class="box-body p-0 h-full">
                            <div class="p-4 h-full min-h-[120px] flex flex-col justify-center">
                                <div class="flex flex-col gap-2">
                                    <div class="nvqf-palette-bg-2 rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-close-circle-line text-white"></i>
                                        <span class="text-white font-medium">
                                            NYC: <span id="rpl-nyc">4,322</span>
                                        </span>
                                    </div>
                                    <div class="nvqf-palette-bg-3 rounded-lg px-3 py-2 flex items-center gap-2">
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
            @endif

            <!-- Charts Row 3: Status 30 Days Area Charts (admin only) -->
            @if(!$isInstituteUser)
            <div class="grid grid-cols-12 gap-x-6 mb-4">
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
                            <div class="box-title">Enrollment RPL Status (last 30 days)</div>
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
            @endif
                </div>
            </div>

            @if(!$isInstituteUser)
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
                            <div class="flex gap-1">
                                <button type="button" id="age-distribution-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true">Chart</button>
                                <button type="button" id="age-distribution-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false">Table</button>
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
            @endif

            <!-- Section: Courses -->
            <div class="dashboard-section nvqf-ref-section mb-6" data-section="courses">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-book-open-line text-primary"></i>
                            Courses
                        </h3>
                        <span class="nvqf-filter-summary-text hidden text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">Latest courses and learning offerings.</p>
                </div>
                <div class="dashboard-section-content">
                    <div class="box overflow-hidden">
                        <div class="box-header justify-between">
                            <div class="box-title">Latest Courses</div>
                            <div>
                                <button type="button" class="ti-btn ti-btn-sm ti-btn-light">View All</button>
                            </div>
                        </div>
                        <div class="box-body pt-1 overflow-hidden">
                            <div class="swiper nvqf-latest-courses-swiper swiper-basic">
                                <div class="swiper-wrapper">
                                    @php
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
                                    @endphp
                                    @foreach($courses as $course)
                                    <div class="swiper-slide">
                                        <div class="box mb-0 border border-defaultborder dark:border-defaultborder/10 shadow-none h-full">
                                            <div class="box-body p-0">
                                                <div class="relative">
                                                    <img src="{{ asset($course['image'] ?? 'build/assets/images/media/media-78.png') }}" alt="{{ $course['title'] ?? 'Course' }}" class="img-fluid card-img-top w-full object-cover" style="height: 140px;">
                                                    <div class="p-4">
                                                        <div class="min-w-fit text-[11px] text-defaulttextcolor dark:text-defaulttextcolor/90 inline-flex">
                                                            <span><i class="ri-star-fill text-warning"></i> {{ $course['rating'] ?? '4.2' }}</span>
                                                        </div>
                                                        <div class="flex flex-col gap-1 mt-1">
                                                            <div>
                                                                <h6 class="font-medium text-[14px] mb-0">{{ $course['title'] ?? 'Course' }}</h6>
                                                                <a href="javascript:void(0)" class="text-primary text-xs">Read More</a>
                                                            </div>
                                                            <span class="text-textmuted dark:text-textmuted/50 text-xs flex items-center gap-1 mt-1">
                                                                <i class="ri-calendar-line"></i>
                                                                {{ !empty($course['date']) ? \Carbon\Carbon::parse($course['date'])->format('M d, Y') : '—' }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                                <div class="swiper-pagination mt-3">                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @endunless

            <!-- Footer -->
            <!-- <div class="mt-4 mb-4">
                <footer class="text-center py-4 border-t border-defaultborder dark:border-defaultborder/10">
                    <p class="text-textmuted dark:text-textmuted/50 mb-0">
                        Copyright © {{ date('Y') }}, NVQS Registry All rights reserved. 
                        <a href="/admin/login" class="text-primary hover:underline">User Login</a>
                    </p>
                </footer>
            </div> -->

        </div>
    </div>
    <!-- End::app-content -->

@push('scripts')
    <!-- Embed JSON Data -->
    <script>
        window.nvqfDashboardData = @json($dashboardData ?? []);
        window.registrationProvinceData = @json($provinceData ?? []);
        (function() {
            var d = window.registrationProvinceData;
            var nvqf = window.nvqfDashboardData;
            if (!d) return;
            var zeroBreakdown = { total: 0, breakdown: [] };
            var zeroByProvince = { total: 0, byProvince: [] };
            if (nvqf && nvqf.years) {
                var years = Object.keys(nvqf.years);
                years.forEach(function(yr, i) {
                    var y = nvqf.years[yr];
                    if (!y) return;
                    y.summary = y.summary || {};
                    if (i === 0) {
                        y.summary.instituteProvinceWise = d.instituteProvinceWise || zeroBreakdown;
                        y.summary.assessors = d.assessors || zeroByProvince;
                        y.summary.convenors = d.convenors || zeroByProvince;
                        y.assessorsByProvince = d.assessorsByProvince || [];
                        y.convenorsByProvince = d.convenorsByProvince || [];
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
                nvqf.summary.assessors = d.assessors || zeroByProvince;
                nvqf.summary.convenors = d.convenors || zeroByProvince;
                nvqf.assessorsByProvince = d.assessorsByProvince || [];
                nvqf.convenorsByProvince = d.convenorsByProvince || [];
            }
        })();
    </script>

    <!-- Registration Dashboard: chart data, date picker, and Registration Trends chart -->
    <script>
        if (!window.dashboardData) { window.dashboardData = {}; }
        window.dashboardData.registrationTrends = @json($registrationTrends ?? []);
        window.dashboardData.visitStatus = @json($visitStatus ?? []);
        window.dashboardData.appTypeDistribution = @json($appTypeDistribution ?? []);
        window.dashboardData.regionalDistribution = @json($regionalDistribution ?? []);
        function updateChartPeriod(period) { console.log('Updating chart period to:', period); }
        (function() {
            let datePicker = null;
            let componentId = @js($this->getId());
            let initialFromDate = @js($this->fromDate);
            let initialToDate = @js($this->toDate);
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
            function updateChartAfterFilter() {
                var el = document.querySelector("#registration-trends");
                if (!el) return;
                if (el.dataset.trends) {
                    try {
                        var raw = el.getAttribute('data-trends');
                        if (raw) { window.dashboardData.registrationTrends = JSON.parse(raw); }
                    } catch (e) {}
                }
                if (typeof window.initRegistrationTrendsChart === 'function') window.initRegistrationTrendsChart();
            }
            window.reinitDashboardDatePicker = initDatePicker;
            window.addEventListener('dashboard-filter-applied', function() { setTimeout(updateChartAfterFilter, 300); });
            window.addEventListener('dashboard-filter-reset', function() {
                setTimeout(function() {
                    if (typeof window.reinitDashboardDatePicker === 'function') window.reinitDashboardDatePicker();
                    updateChartAfterFilter();
                }, 300);
            });
            if (typeof window.Livewire !== 'undefined') {
                window.Livewire.hook('morph.updated', function() {
                    setTimeout(updateChartAfterFilter, 200);
                });
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function() { setTimeout(initDatePicker, 200); });
                else setTimeout(initDatePicker, 200);
            } else {
                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initDatePicker);
                else initDatePicker();
            }
        })();
    </script>
    @vite('resources/assets/js/sales-dashboard.js')
    
    <!-- Apex Charts JS -->
    <script src="{{ asset('build/assets/libs/apexcharts/apexcharts.min.js') }}"></script>

    <!-- SortableJS for Drag and Drop -->
    <script src="{{ asset('build/assets/libs/sortablejs/sortable.min.js') }}"></script>

    <!-- Swiper JS -->
    <script src="{{ asset('build/assets/libs/swiper/swiper-bundle.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var el = document.querySelector('.dashboard-cards-swiper');
            if (el && typeof Swiper !== 'undefined') {
                new Swiper('.dashboard-cards-swiper', {
                    loop: true,
                    slidesPerView: 1,
                    spaceBetween: 20,
                    autoplay: { delay: 2000, disableOnInteraction: false },
                    breakpoints: {
                        500: { slidesPerView: 2, spaceBetween: 20 },
                        768: { slidesPerView: 3, spaceBetween: 20 },
                        1024: { slidesPerView: 3, spaceBetween: 20 },
                        1200: { slidesPerView: 3, spaceBetween: 20 },
                        1400: { slidesPerView: 4, spaceBetween: 20 },
                        1600: { slidesPerView: 5, spaceBetween: 20 },
                        1800: { slidesPerView: 5, spaceBetween: 20 },
                    },
                });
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

    <!-- Banner typing effect -->
    <script>
    (function() {
        var lines = [
            { el: 'nvqf-banner-title', text: 'Welcome to NVQS Registration and Assessment System' },
            { el: 'nvqf-banner-subtitle', text: @json(config('app.tagline', 'Human Resources Management System')) }
        ];
        var typeSpeed = 40, eraseSpeed = 20, pauseAfterType = 2000, pauseAfterErase = 400;

        function typeText(el, text, cb) {
            var i = 0;
            el.textContent = '';
            (function step() {
                if (i <= text.length) { el.textContent = text.slice(0, i) + (i < text.length ? '|' : ''); i++; setTimeout(step, typeSpeed); }
                else { el.textContent = text; if (cb) cb(); }
            })();
        }

        function eraseText(el, cb) {
            var t = el.textContent, i = t.length;
            (function step() {
                if (i >= 0) { el.textContent = t.slice(0, i) + (i > 0 ? '|' : ''); i--; setTimeout(step, eraseSpeed); }
                else { el.textContent = ''; if (cb) cb(); }
            })();
        }

        function runCycle() {
            var titleEl = document.getElementById(lines[0].el);
            var subEl = document.getElementById(lines[1].el);
            if (!titleEl || !subEl) return;

            typeText(titleEl, lines[0].text, function() {
                typeText(subEl, lines[1].text, function() {
                    setTimeout(function() {
                        eraseText(subEl, function() {
                            setTimeout(function() {
                                eraseText(titleEl, function() {
                                    setTimeout(runCycle, pauseAfterErase);
                                });
                            }, pauseAfterErase);
                        });
                    }, pauseAfterType);
                });
            });
        }

        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', runCycle); }
        else { runCycle(); }
    })();
    </script>

    <!-- NVQS Dashboard JS -->
    @vite('resources/assets/js/nvqf-dashboard.js')
@endpush

