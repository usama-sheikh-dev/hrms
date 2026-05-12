@push('styles')
    @vite('resources/assets/scss/pages/nvqf-dashboard.scss')
    <link rel="stylesheet" href="{{ asset('build/assets/libs/swiper/swiper-bundle.min.css') }}">
@endpush

    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid nvqf-dashboard" id="nvqf-dashboard-root">
            @php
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
                    border-top-right-radius: 0 !important;
                    border-top-left-radius: 0 !important;
                }
                #nvqf-dashboard-root .province-map-box {
                    border-bottom-right-radius: 0 !important;
                    border-bottom-left-radius: 0 !important;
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
                /* Align numeric table headers with right-aligned body cells (override .ti-custom-table th text-start) */
                #nvqf-dashboard-root #province-institutes-assessors-convenors-table thead th.text-end,
                #nvqf-dashboard-root #isced-table thead th.text-end,
                #nvqf-dashboard-root #district-top15-table thead th.text-end,
                #nvqf-dashboard-root #cbt-qualification-top15-table thead th.text-end,
                #nvqf-dashboard-root #rpl-qualification-top15-table thead th.text-end,
                #nvqf-dashboard-root #age-distribution-table thead th.text-end {
                    text-align: right;
                }
            </style>

            <!-- Start::page-header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 overflow-visible">
                <div>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item">
                            <a href="javascript:void(0);">
                                Dashboards
                            </a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">NVQS Registry</li>
                    </ol>
                </div>
                <div class="flex items-center gap-2">
                {{-- Colour palette (dashboard-only) - hidden so users cannot change palette --}}
                <div class="relative nvqf-color-palette-control overflow-visible hidden">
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
                        <!-- <div class="px-3 py-2 border-t border-defaultborder dark:border-defaultborder/20 mt-1">
                            <span class="text-xs font-medium text-textmuted dark:text-textmuted/70 block mb-2">Custom colours</span>
                            <div class="flex gap-2 items-center mb-2">
                                <label class="text-xs text-defaulttextcolor dark:text-defaulttextcolor/80">Primary</label>
                                <input type="color" id="nvqf-custom-primary" class="h-8 w-10 rounded border border-defaultborder dark:border-defaultborder/20 cursor-pointer" value="{{ $defaultColors[0] ?? '#5c67f7' }}" title="Primary">
                            </div>
                            <div class="flex gap-2 items-center mb-2">
                                <label class="text-xs text-defaulttextcolor dark:text-defaulttextcolor/80">Secondary</label>
                                <input type="color" id="nvqf-custom-secondary" class="h-8 w-10 rounded border border-defaultborder dark:border-defaultborder/20 cursor-pointer" value="{{ $defaultColors[1] ?? '#e354d4' }}" title="Secondary">
                            </div>
                            <button type="button" id="nvqf-palette-apply-custom" class="ti-btn ti-btn-primary ti-btn-sm w-full">Apply custom</button>
                        </div>
                        <div class="px-3 py-2 border-t border-defaultborder dark:border-defaultborder/20">
                            <button type="button" id="nvqf-palette-reset" class="ti-btn ti-btn-light ti-btn-sm w-full text-sm">Reset to default</button>
                        </div> -->
                    </div>
                </div>
                {{-- Text size control (dashboard-only) --}}
                <div class="relative nvqf-text-size-control">
                    <button type="button"
                            id="nvqf-text-size-trigger"
                            class="ti-btn ti-btn-soft-primary ti-btn-sm gap-1"
                            aria-label="Adjust text size"
                            title="Text size">
                        <i class="ri-font-size text-lg"></i>
                        <span class="hidden sm:inline">Text size</span>
                        <i class="ri-arrow-down-s-line text-sm"></i>
                    </button>
                    <div id="nvqf-text-size-dropdown"
                         class="absolute right-0 top-full mt-1 z-50 min-w-[180px] rounded-lg border border-defaultborder dark:border-defaultborder/20 bg-body shadow-lg py-2 hidden">
                        <div class="px-3 py-2 border-b border-defaultborder dark:border-defaultborder/20">
                            <span class="text-sm font-medium text-defaulttextcolor dark:text-defaulttextcolor/90">Display size</span>
                        </div>
                        <button type="button" class="nvqf-text-size-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-scale="90">
                            <span>Small</span>
                            <i class="ri-check-line nvqf-text-size-check opacity-0" data-scale-icon="90"></i>
                        </button>
                        <button type="button" class="nvqf-text-size-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-scale="100">
                            <span>Default</span>
                            <i class="ri-check-line nvqf-text-size-check text-primary" data-scale-icon="100"></i>
                        </button>
                        <button type="button" class="nvqf-text-size-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-scale="112">
                            <span>Large</span>
                            <i class="ri-check-line nvqf-text-size-check opacity-0" data-scale-icon="112"></i>
                        </button>
                        <button type="button" class="nvqf-text-size-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-scale="125">
                            <span>Extra large</span>
                            <i class="ri-check-line nvqf-text-size-check opacity-0" data-scale-icon="125"></i>
                        </button>
                    </div>
                </div>
                </div>
            </div>
            <!-- End::page-header -->

            @include('filament.resources.dashboard.partials.institute-pending-visit-recommendations-alert')

            <!-- Welcome Banner -->
            <div class="box main-dashboard-banner overflow-hidden mb-4">
                <div class="box-body p-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h4 class="mb-2 font-medium text-white" id="nvqf-banner-title"></h4>
                            <p class="mb-0 text-white" id="nvqf-banner-subtitle"></p>
                        </div>
                        <div class="flex-shrink-0 hidden sm:flex items-center justify-center rounded-full" style="width: 90px; height: 90px; background: rgb(251, 251, 251); backdrop-filter: blur(4px);">
                            <img src="{{ asset('images/navttclogo.png') }}" alt="NAVTTC Logo" style="height: 70px; width: auto;" class="object-contain">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Institute user only: certificate status (recommended = awaiting printing, certificate_printed = done) --}}
            @php
                $userRole = $this->getUserRole();
                $myCertificateStatus = $this->getMyCertificateStatusForNvqf();
                $certificateStatusValue = $myCertificateStatus['status'] ?? '';
                $showInstituteCertificateStatus = ($userRole === 'INST_REG_INST_USER' && $myCertificateStatus !== null && in_array($certificateStatusValue, ['recommended', 'certificate_printed'], true));
                $certificateIsPrinted = ($certificateStatusValue === 'certificate_printed');
            @endphp
            @if($showInstituteCertificateStatus)
                <div class="box mb-4 border-2 {{ $certificateIsPrinted ? 'border-success bg-success/10' : 'border-info bg-info/10' }}">
                    <div class="box-header flex items-center gap-2">
                        <i class="ri-award-line text-xl {{ $certificateIsPrinted ? 'text-success' : 'text-info' }}"></i>
                        <span class="box-title font-semibold">Your Certificate Status</span>
                    </div>
                    <div class="box-body">
                        <p class="mb-0 text-defaulttextcolor dark:text-defaulttextcolor/90">{{ $myCertificateStatus['message'] ?? 'Your visit is Recommended, awaiting certificate printing.' }}</p>
                        @if(!$certificateIsPrinted)
                            <p class="mb-0 mt-2 text-sm text-textmuted dark:text-textmuted/50">Certificate will be available once printed. This status is visible only to your institute.</p>
                        @endif
                    </div>
                </div>
            @endif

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
                ];
                // QAB options are province-dependent; JS will populate/update options at runtime.
                $qabFilterOptions = [['id' => 'all', 'name' => 'All QABs']];
            @endphp
            <div class="box mb-4">
                <div class="box-body">
                    <div class="grid grid-cols-12 gap-4 items-end" id="nvqf-filter-bar">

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

            <!-- Section: Key Metrics (Overview) -->
            @php
                $keyMetrics = $this->getKeyMetrics();
            @endphp
            <div class="dashboard-section mb-6" data-section="overview">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-dashboard-3-line text-primary"></i>
                            Key Metrics
                        </h3>
                        <span class="nvqf-filter-summary-text text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">QABs, institutes, enrollment, assessors, convenors, qualifications, and competencies at a glance.</p>
                </div>
                <div class="dashboard-section-content">
            <!-- Summary Cards Carousel (values from database via getKeyMetrics(); NVQS JS may override from nvqfDashboardData when filters apply) -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <div class="xl:col-span-12 col-span-12">
                    <div class="swiper swiper-basic dashboard-cards-swiper">
                        <div class="swiper-wrapper">
                            <div class="swiper-slide">
                                <div class="box overflow-hidden">
                                    <div class="box-body p-0">
                                        <div class="nvqf-palette-card rounded-lg p-4 flex flex-col items-center justify-center text-center" data-palette-index="1" data-palette-tint="true">
                                            <div class="mb-3"><i class="ri-building-3-line text-4xl nvqf-palette-icon"></i></div>
                                            <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" id="carousel-card-qabs">{{ number_format($keyMetrics['qabs'] ?? 0) }}</h4>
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
                                            <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" id="carousel-card-institutes">{{ number_format($keyMetrics['institutes'] ?? 0) }}</h4>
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
                                            <h4 class="font-semibold text-2xl mb-1 text-white" id="carousel-card-enrollment">{{ number_format($keyMetrics['enrollment'] ?? 0) }}</h4>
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
                                            <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" id="carousel-card-assessors">{{ number_format($keyMetrics['assessors'] ?? 0) }}</h4>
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
                                            <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" id="carousel-card-convenors">{{ number_format($keyMetrics['convenors'] ?? 0) }}</h4>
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
                                            <h4 class="font-semibold text-2xl mb-1 text-white" id="carousel-card-qualifications">{{ number_format($keyMetrics['qualifications'] ?? 0) }}</h4>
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
                                            <h4 class="font-semibold text-2xl mb-1 text-white" id="carousel-card-competencies">{{ number_format($keyMetrics['competencies'] ?? 0) }}</h4>
                                            <p class="text-white/80 text-sm mb-0">Competencies</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
                </div>
            </div>

            <!-- Section: Enrollment & Qualifications -->
            <div class="dashboard-section mb-6" data-section="enrollment">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-line-chart-line text-primary"></i>
                            Enrollment &amp; Qualifications
                        </h3>
                        <span class="nvqf-filter-summary-text text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">Year-wise enrollment, institutes by province, CBT&A, ISCED, enrollment distribution, and top qualifications.</p>
                </div>
                <div class="dashboard-section-content">
            <!-- Enrollment overview and Bar charts side by side -->
            <div class="grid grid-cols-12 gap-x-6 mb-4" data-row-id="row-1">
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
                        </div>
                    </div>
                </div>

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
                                                <!-- Populated by JavaScript -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="flex flex-wrap justify-center gap-x-6 gap-y-1 mt-2 text-textmuted dark:text-textmuted/50 text-sm">
                                    <span>Institutes Total: <span id="institute-province-total" class="font-medium">2,454</span></span>
                                    <span>Assessors Total: <span id="assessors-province-total" class="font-medium">3,199</span></span>
                                    <span>Convenors Total: <span id="convenors-province-total" class="font-medium">480</span></span>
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
            </div>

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

            <!-- Section: Assessments -->
            <div class="dashboard-section mb-6" data-section="assessments">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-file-check-line text-primary"></i>
                            Assessments
                        </h3>
                        <span class="nvqf-filter-summary-text text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">CBT and RPL assessment status, certificates, completion status, and 30-day enrollment and assessment trends.</p>
                </div>
                <div class="dashboard-section-content">
            <!-- CBT Assessment & RPL Assessment Row -->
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

                <!-- Card: Certificates Overview (CBT + RPL combined) -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-certificates-overview">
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
                                    <div class="nvqf-palette-bg-1 rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-checkbox-circle-line text-white"></i>
                                        <span class="text-white font-medium">
                                            <span id="cbta-completed">348,873</span>
                                        </span>
                                    </div>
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
                                    <div class="nvqf-palette-bg-1 rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-checkbox-circle-line text-white"></i>
                                        <span class="text-white font-medium">
                                            Cmp: <span id="rpl-completed">91,906</span>
                                        </span>
                                    </div>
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

            <!-- Charts Row 3: Status 30 Days Area Charts -->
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
                </div>
            </div>

            <!-- Section: Demographics -->
            <div class="dashboard-section mb-6" data-section="demographics">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-user-line text-primary"></i>
                            Demographics
                        </h3>
                        <span class="nvqf-filter-summary-text text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
                    </div>
                    <p class="dashboard-section-subtitle text-sm text-textmuted dark:text-textmuted/50 mt-1">Gender and age distribution, and enrollment by province and stream.</p>
                </div>
                <div class="dashboard-section-content">
            <!-- Charts Row 1: Male%, Female%, and Age Distribution -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 items-stretch">
                <!-- Male% Pie Chart -->
                <div class="xxl:col-span-4 col-span-12 flex">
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
                <div class="xxl:col-span-4 col-span-12 flex">
                    <div class="box flex flex-col flex-1 w-full">
                        <div class="box-header justify-between">
                            <div class="box-title">Female%</div>
                        </div>
                        <div class="box-body flex-1 flex flex-col min-h-[250px]">
                            <div id="female-completion-chart" class="flex-1 min-h-[250px]"></div>
                        </div>
                    </div>
                </div>

                <!-- Age Distribution Pie -->
                <div class="xxl:col-span-4 col-span-12 flex">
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
                                        <col style="width: 35%;">
                                        <col style="width: 22%;">
                                        <col style="width: 22%;">
                                        <col style="width: 21%;">
                                    </colgroup>
                                    <thead>
                                        <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                            <th scope="col" class="text-start">Province</th>
                                            <th scope="col" class="text-center">Male</th>
                                            <th scope="col" class="text-center">Female</th>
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

            <!-- Section: Courses -->
            <div class="dashboard-section mb-6" data-section="courses">
                <div class="dashboard-section-header mb-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <h3 class="dashboard-section-title font-semibold text-lg text-defaulttextcolor dark:text-defaulttextcolor/90 flex items-center gap-2 mb-0">
                            <i class="ri-book-open-line text-primary"></i>
                            Courses
                        </h3>
                        <span class="nvqf-filter-summary-text text-sm text-textmuted dark:text-textmuted/70" role="status" aria-live="polite">Year: All Years · Province: All · QAB: All · Stream: All · Date: —</span>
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
                                <div class="swiper-pagination mt-3"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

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
    </script>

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
            { el: 'nvqf-banner-title', text: 'Welcome to NVQS Institute Registration and Assessment System' },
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

