import { Chart, Tooltip, Legend } from 'chart.js';
import {
    ChoroplethController,
    GeoFeature,
    ColorScale,
    ProjectionScale,
} from 'chartjs-chart-geo';
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

// Chart.js (ESM) needs explicit registration for plugins like Tooltip/Legend
Chart.register(Tooltip, Legend, ChoroplethController, GeoFeature, ColorScale, ProjectionScale);

(function () {
    "use strict";

    // Global variables
    let dashboardData = {};
    let filteredData = {};
    // Year (and date/stream/QAB) filtered data with all provinces; used for Province Map and map summary when user clicks a province (so GB shows GB data even when Province filter is Punjab).
    let filteredDataAllProvincesForMap = {};
    let chartInstances = {};
    let activeFilters = {
        province: 'all',
        qab: 'all',
        year: 'all',
        stream: 'all',
        date: null
    };
    let filterDebounceTimer = null;
    let isInitialLoad = true;

    // Province Map summary: selected province (null = Pakistan/all). Synced with Province filter when a province is selected.
    let selectedProvinceForMapSummary = null;
    /** When Province filter is a specific province: selected district (null = show province totals). Only used in districts map mode. */
    let selectedDistrictForMapSummary = null;
    /** 'provinces' = show all provinces map; 'districts' = show single province's districts map */
    let mapMode = 'provinces';
    let mapProvinceListCache = [];

    // Map filter dropdown province value (e.g. 'punjab') to dashboard province name (e.g. 'Punjab')
    function mapFilterProvinceToDashboard(value) {
        if (!value || value === 'all') return null;
        const m = { ajk: 'AJK', baluchistan: 'Baluchistan', gb: 'GB', ict: 'ICT', kp: 'KP', fata: 'FATA', punjab: 'Punjab', sindh: 'Sindh' };
        return m[String(value).toLowerCase()] || (value.charAt(0).toUpperCase() + value.slice(1));
    }

    // Demo QABs mapped by province for dependent filter behavior.
    const demoQabsByProvince = {
        ajk: ['AJK-QAB-01', 'AJK-QAB-02'],
        baluchistan: ['BAL-QAB-01', 'BAL-QAB-02', 'BAL-QAB-03'],
        gb: ['GB-QAB-01', 'GB-QAB-02'],
        ict: ['ICT-QAB-01', 'ICT-QAB-02'],
        kp: ['KP-QAB-01', 'KP-QAB-02', 'KP-QAB-03'],
        fata: ['FATA-QAB-01'],
        punjab: ['PUN-QAB-01', 'PUN-QAB-02', 'PUN-QAB-03', 'PUN-QAB-04'],
        sindh: ['SIN-QAB-01', 'SIN-QAB-02', 'SIN-QAB-03']
    };

    // Date range filter limits (2024–2026 per process doc)
    const DASHBOARD_DATE_MIN = '2024-01-01';
    const DASHBOARD_DATE_MAX = '2026-12-31';
    const DASHBOARD_YEARS_DISPLAY = [2024, 2025, 2026];
    let flatpickrInstance = null;

    // Filter yearWiseEnrollment.provinceWise for charts/tables. When selectedYear is a single year (e.g. '2026'), show only that year; otherwise 2024–2026.
    function getYearWiseEnrollment2024To2026(provinceWise, selectedYear) {
        if (!provinceWise || !Array.isArray(provinceWise.years) || !provinceWise.years.length) {
            return { years: [], AJK: [], Baluchistan: [], GB: [], ICT: [], KP: [], FATA: [], Punjab: [], Sindh: [] };
        }
        const years = provinceWise.years;
        const singleYear = selectedYear != null && selectedYear !== '' && selectedYear !== 'all'
            ? Number(selectedYear)
            : null;
        const allowedSet = new Set(singleYear != null ? [singleYear] : DASHBOARD_YEARS_DISPLAY);
        const indices = years.map((y, i) => ({ y: Number(y), i })).filter(({ y }) => allowedSet.has(y));
        if (indices.length === 0) {
            return { years: [], AJK: [], Baluchistan: [], GB: [], ICT: [], KP: [], FATA: [], Punjab: [], Sindh: [] };
        }
        const result = { years: indices.map(({ y }) => y) };
        DASHBOARD_PROVINCE_ORDER.forEach(prov => {
            result[prov] = indices.map(({ i }) => (provinceWise[prov] && provinceWise[prov][i] != null) ? provinceWise[prov][i] : 0);
        });
        return result;
    }

    // Effective year from current filters (date or year dropdown) for chart filtering
    function getEffectiveYearForCharts() {
        const yearFromDate = activeFilters.date ? getYearFromDate(activeFilters.date) : null;
        return yearFromDate || (activeFilters.year !== 'all' ? activeFilters.year : null);
    }

    // Text size control (dashboard-only, persists in localStorage)
    const NVQF_TEXT_SCALE_KEY = 'nvqf-dashboard-text-scale';
    const NVQF_TEXT_SCALE_VALUES = ['90', '100', '112', '125'];

    // Color palette (dashboard-only, persists in localStorage). Presets come from config/dashboard-palette.php via window.nvqfPalettePresets.
    const NVQF_PALETTE_KEY = 'nvqf-dashboard-color-palette';
    const NVQF_CUSTOM_COLORS_KEY = 'nvqf-dashboard-custom-colors';
    const NVQF_PALETTE_PRESETS = (function() {
        const fromConfig = typeof window !== 'undefined' && window.nvqfPalettePresets && typeof window.nvqfPalettePresets === 'object';
        if (fromConfig) return window.nvqfPalettePresets;
        const defaultId = (typeof window !== 'undefined' && window.nvqfDefaultPaletteId) || 'forest';
        return {
            default: {
                id: 'default',
                label: 'Default',
                colors: ['#5c67f7', '#e354d4', '#ff8e6f', '#0ca3e7', '#fe5454', '#10b981', '#f59e0b', '#6366f1']
            },
            ocean: { id: 'ocean', label: 'Ocean', colors: ['#0ea5e9', '#06b6d4', '#0284c7', '#0891b2', '#22d3ee', '#38bdf8', '#7dd3fc', '#bae6fd'] },
            forest: { id: 'forest', label: 'Forest', colors: ['#059669', '#10b981', '#34d399', '#6ee7b7', '#047857', '#064e3b', '#a7f3d0', '#d1fae5'] },
            sunset: { id: 'sunset', label: 'Sunset', colors: ['#f97316', '#fb923c', '#f59e0b', '#fbbf24', '#ef4444', '#f87171', '#fca5a5', '#fecaca'] },
            monochrome: { id: 'monochrome', label: 'Monochrome', colors: ['#374151', '#4b5563', '#6b7280', '#9ca3af', '#d1d5db', '#e5e7eb', '#f3f4f6', '#1f2937'] }
        };
    })();
    const NVQF_DEFAULT_PALETTE_ID = (typeof window !== 'undefined' && window.nvqfDefaultPaletteId) || 'forest';

    function getActivePalette() {
        const defaultId = NVQF_DEFAULT_PALETTE_ID;
        const stored = localStorage.getItem(NVQF_PALETTE_KEY) || defaultId;
        const defaultColors = (NVQF_PALETTE_PRESETS[defaultId] && NVQF_PALETTE_PRESETS[defaultId].colors) ? NVQF_PALETTE_PRESETS[defaultId].colors.slice() : (NVQF_PALETTE_PRESETS.default && NVQF_PALETTE_PRESETS.default.colors) ? NVQF_PALETTE_PRESETS.default.colors.slice() : ['#5c67f7', '#e354d4', '#ff8e6f', '#0ca3e7', '#fe5454', '#10b981', '#f59e0b', '#6366f1'];
        if (stored === 'custom') {
            try {
                const raw = localStorage.getItem(NVQF_CUSTOM_COLORS_KEY);
                const custom = raw ? JSON.parse(raw) : [];
                if (!Array.isArray(custom) || custom.length === 0) return defaultColors;
                const result = custom.slice(0, 8).map(c => /^#[0-9A-Fa-f]{6}$/.test(c) ? c : defaultColors[0]);
                while (result.length < 8) result.push(defaultColors[result.length % defaultColors.length]);
                return result;
            } catch (_) {
                return defaultColors;
            }
        }
        const preset = NVQF_PALETTE_PRESETS[stored];
        return preset && preset.colors ? preset.colors.slice() : defaultColors;
    }

    function hexToRgb(hex) {
        if (!hex || typeof hex !== 'string') return '92, 103, 247';
        const m = hex.match(/^#?([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/);
        if (!m) return '92, 103, 247';
        return [parseInt(m[1], 16), parseInt(m[2], 16), parseInt(m[3], 16)].join(', ');
    }

    function hexToRgba(hex, alpha) {
        const rgb = hexToRgb(hex);
        return 'rgba(' + rgb + ', ' + (typeof alpha === 'number' ? alpha : 1) + ')';
    }

    function applyPaletteToRoot(colors) {
        const root = document.getElementById('nvqf-dashboard-root');
        if (!root || !Array.isArray(colors) || colors.length === 0) return;
        const primary = colors[0];
        const primaryRgb = hexToRgb(primary);
        root.style.setProperty('--nvqf-palette-primary', primary);
        root.style.setProperty('--nvqf-palette-primary-rgb', primaryRgb);
        for (let i = 0; i < 8; i++) {
            root.style.setProperty('--nvqf-palette-' + (i + 1), colors[i] || primary);
            root.style.setProperty('--nvqf-palette-' + (i + 1) + '-rgb', hexToRgb(colors[i] || primary));
        }
    }

    function reapplyChartsPalette() {
        const palette = getActivePalette();
        const paletteSlice = palette.slice(0, 8);
        const updateApex = (key, opts) => {
            const chart = chartInstances[key];
            if (!safeUpdateApexOptions(chart, opts)) {
                if (chart && !isApexChartDomAlive(chart)) {
                    try { chart.destroy(); } catch (_) {}
                    chartInstances[key] = null;
                }
            }
        };
        updateApex('genderChart', { colors: paletteSlice });
        updateApex('ageChart', { colors: paletteSlice });
        updateApex('districtChart', { colors: [palette[0]] });
        updateApex('cbtQualChart', { colors: [palette[5] || palette[0]] });
        updateApex('rplQualChart', { colors: [palette[2] || palette[0]] });
        updateApex('qualificationDemandEnrollmentChart', { colors: paletteSlice.slice(0, 2) });
        updateApex('cbtStatusChart', { colors: [palette[0]] });
        updateApex('rplStatusChart', { colors: [palette[1] || palette[0]] });
        updateApex('modularStatusChart', { colors: [palette[2] || palette[0]] });
        updateApex('intgStatusChart', { colors: [palette[3] || palette[0]] });
        updateApex('enrollmentDistributionChart', { colors: paletteSlice.slice(0, 2) });
        updateApex('provinceInstitutesAssessorsConvenorsChart', { colors: paletteSlice.slice(0, 3) });
        updateApex('provinceMapSummaryChart', { colors: paletteSlice.slice(0, 4) });
        updateApex('iscedDetailedChart', { colors: paletteSlice.slice(0, 1) });
        updateApex('cbtAssessmentStatusChart', { colors: paletteSlice.slice(0, 3) });
        updateApex('cbtCertificateStatusChart', { colors: paletteSlice.slice(0, 2) });
        updateApex('rplAssessmentStatusChart', { colors: paletteSlice.slice(0, 3) });
        updateApex('rplCertificateStatusChart', { colors: paletteSlice.slice(0, 2) });
        updateApex('certificatesOverviewChart', { colors: paletteSlice.slice(0, 2) });
        updateApex('maleCompletionChart', { colors: paletteSlice.slice(0, 2) });
        updateApex('femaleCompletionChart', { colors: paletteSlice.slice(0, 2) });
        updateApex('disabilityCompletionChart', { colors: paletteSlice.slice(0, 2) });
        if (chartInstances.yearWiseEnrollmentChart && typeof chartInstances.yearWiseEnrollmentChart.updateOptions === 'function') {
            safeUpdateApexOptions(chartInstances.yearWiseEnrollmentChart, { colors: paletteSlice.slice(0, 8) });
        }
        if (chartInstances.provinceChoroplethChart) {
            try {
                chartInstances.provinceChoroplethChart.destroy();
                chartInstances.provinceChoroplethChart = null;
                initializeProvinceChoroplethChart();
            } catch (_) {}
        }
        // Qualification Demand vs Enrollment uses per-point fillColor; must re-init to apply new palette
        if (chartInstances.qualificationDemandEnrollmentChart) {
            try {
                chartInstances.qualificationDemandEnrollmentChart.destroy();
                chartInstances.qualificationDemandEnrollmentChart = null;
                initializeQualificationDemandEnrollmentChart();
            } catch (_) {}
        }
    }

    function initNvqfColorPaletteControl() {
        function setCheckmarks(dropdownEl) {
            if (!dropdownEl) return;
            const current = localStorage.getItem(NVQF_PALETTE_KEY) || NVQF_DEFAULT_PALETTE_ID;
            dropdownEl.querySelectorAll('.nvqf-palette-opt').forEach(btn => {
                const id = btn.getAttribute('data-palette-id');
                const icon = btn.querySelector('.nvqf-palette-check');
                if (icon) {
                    icon.classList.toggle('opacity-0', id !== current);
                    icon.classList.toggle('text-primary', id === current);
                }
            });
        }

        // Toggle dropdown when trigger is clicked (capture phase so we run first; defer toggle so UI updates reliably)
        document.addEventListener('click', function(e) {
            const target = e.target;
            const root = target.closest && target.closest('#nvqf-dashboard-root');
            const trigger = document.getElementById('nvqf-color-palette-trigger');
            const dropdown = document.getElementById('nvqf-color-palette-dropdown');
            if (!dropdown) return;

            const triggerClicked = trigger && (target === trigger || trigger.contains(target));
            const insideDropdown = dropdown.contains(target);

            if (triggerClicked) {
                e.preventDefault();
                e.stopPropagation();
                const isHidden = dropdown.classList.contains('hidden');
                setTimeout(function() {
                    dropdown.classList.toggle('hidden', !isHidden);
                    dropdown.setAttribute('aria-hidden', isHidden ? 'false' : 'true');
                    if (trigger) trigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                    if (isHidden) {
                    setCheckmarks(dropdown);
                    const current = localStorage.getItem(NVQF_PALETTE_KEY) || NVQF_DEFAULT_PALETTE_ID;
                    if (current === 'custom') {
                            const custom = getActivePalette();
                            const primaryInput = document.getElementById('nvqf-custom-primary');
                            const secondaryInput = document.getElementById('nvqf-custom-secondary');
                            if (primaryInput && custom[0]) primaryInput.value = custom[0];
                            if (secondaryInput && custom[1]) secondaryInput.value = custom[1];
                        }
                    }
                }, 0);
                return;
            }

            if (insideDropdown) {
                const paletteOpt = target.closest && target.closest('.nvqf-palette-opt');
                if (paletteOpt) {
                    const id = paletteOpt.getAttribute('data-palette-id');
                    if (id) {
                        e.preventDefault();
                        localStorage.setItem(NVQF_PALETTE_KEY, id);
                        if (id !== 'custom') localStorage.removeItem(NVQF_CUSTOM_COLORS_KEY);
                        applyPaletteToRoot(getActivePalette());
                        reapplyChartsPalette();
                        setCheckmarks(dropdown);
                        dropdown.classList.add('hidden');
                        dropdown.setAttribute('aria-hidden', 'true');
                        if (trigger) trigger.setAttribute('aria-expanded', 'false');
                    }
                }
                const applyBtn = target.closest && target.closest('#nvqf-palette-apply-custom');
                if (applyBtn) {
                    e.preventDefault();
                    const primaryInput = document.getElementById('nvqf-custom-primary');
                    const secondaryInput = document.getElementById('nvqf-custom-secondary');
                    const hex = (v) => (v && /^#[0-9A-Fa-f]{6}$/.test(v) ? v : null);
                    const primary = hex(primaryInput && primaryInput.value);
                    const secondary = hex(secondaryInput && secondaryInput.value);
                    const defPreset = NVQF_PALETTE_PRESETS[NVQF_DEFAULT_PALETTE_ID];
                    const defColors = defPreset && defPreset.colors ? defPreset.colors : ['#5c67f7', '#e354d4'];
                    const custom = [primary || defColors[0], secondary || defColors[1]];
                    localStorage.setItem(NVQF_CUSTOM_COLORS_KEY, JSON.stringify(custom));
                    localStorage.setItem(NVQF_PALETTE_KEY, 'custom');
                    applyPaletteToRoot(getActivePalette());
                    reapplyChartsPalette();
                    setCheckmarks(dropdown);
                    dropdown.classList.add('hidden');
                    dropdown.setAttribute('aria-hidden', 'true');
                    if (trigger) trigger.setAttribute('aria-expanded', 'false');
                }
                const resetBtn = target.closest && target.closest('#nvqf-palette-reset');
                if (resetBtn) {
                    e.preventDefault();
                    localStorage.setItem(NVQF_PALETTE_KEY, NVQF_DEFAULT_PALETTE_ID);
                    localStorage.removeItem(NVQF_CUSTOM_COLORS_KEY);
                    applyPaletteToRoot(getActivePalette());
                    reapplyChartsPalette();
                    setCheckmarks(dropdown);
                    dropdown.classList.add('hidden');
                    dropdown.setAttribute('aria-hidden', 'true');
                    if (trigger) trigger.setAttribute('aria-expanded', 'false');
                }
                return;
            }

            dropdown.classList.add('hidden');
            dropdown.setAttribute('aria-hidden', 'true');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }, true);
    }

    function nvqfNotifyLayoutScaled() {
        // Prefer a custom event — synthetic window "resize" crashes Preline HSOverlay
        // (reading length of undefined) during Livewire navigate / early boot.
        setTimeout(function() {
            try {
                window.dispatchEvent(
                    new CustomEvent('nvqf-text-scale-changed', { bubbles: true })
                );
            } catch (_) {}
            try {
                Object.values(chartInstances || {}).forEach(function (chart) {
                    if (!chart) return;
                    if (typeof chart.resize === 'function') chart.resize();
                    else if (typeof chart.update === 'function') chart.update('none');
                });
            } catch (_) {}
        }, 0);
    }

    function initNvqfTextSizeControl() {
        const root = document.getElementById('nvqf-dashboard-root');
        const trigger = document.getElementById('nvqf-text-size-trigger');
        const dropdown = document.getElementById('nvqf-text-size-dropdown');
        if (!root || !trigger || !dropdown) return;

        const saved = localStorage.getItem(NVQF_TEXT_SCALE_KEY) || '100';
        const valid = NVQF_TEXT_SCALE_VALUES.includes(saved) ? saved : '100';
        root.classList.remove('nvqf-text-scale-90', 'nvqf-text-scale-100', 'nvqf-text-scale-112', 'nvqf-text-scale-125');
        root.classList.add('nvqf-text-scale-' + valid);
        document.querySelectorAll('.nvqf-text-size-check').forEach(icon => {
            icon.classList.toggle('opacity-0', icon.getAttribute('data-scale-icon') !== valid);
            icon.classList.toggle('text-primary', icon.getAttribute('data-scale-icon') === valid);
        });
        setTimeout(nvqfNotifyLayoutScaled, 0);

        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const isHidden = dropdown.classList.contains('hidden');
            dropdown.classList.toggle('hidden', !isHidden);
        });
        document.addEventListener('click', function() {
            dropdown.classList.add('hidden');
        });
        dropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });
        document.querySelectorAll('.nvqf-text-size-opt').forEach(btn => {
            btn.addEventListener('click', function() {
                const scale = this.getAttribute('data-scale') || '100';
                root.classList.remove('nvqf-text-scale-90', 'nvqf-text-scale-100', 'nvqf-text-scale-112', 'nvqf-text-scale-125');
                root.classList.add('nvqf-text-scale-' + scale);
                localStorage.setItem(NVQF_TEXT_SCALE_KEY, scale);
                document.querySelectorAll('.nvqf-text-size-check').forEach(icon => {
                    icon.classList.toggle('opacity-0', icon.getAttribute('data-scale-icon') !== scale);
                    icon.classList.toggle('text-primary', icon.getAttribute('data-scale-icon') === scale);
                });
                dropdown.classList.add('hidden');
                setTimeout(nvqfNotifyLayoutScaled, 0);
            });
        });
    }

    // Initialize dashboard when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        initNvqfTextSizeControl();
        applyPaletteToRoot(getActivePalette());
        initNvqfColorPaletteControl();
        // Chart/Table toggles for Attendance / Employees By Office / Leave Trends
        // (do not depend on nvqf demo chart data).
        makeChartTableToggle(
            'registration-trends-view-chart',
            'registration-trends-view-table',
            'registration-trends-chart-view',
            'registration-trends-table-view'
        );
        makeChartTableToggle(
            'fee-collection-trends-view-chart',
            'fee-collection-trends-view-table',
            'fee-collection-trends-chart-view',
            'fee-collection-trends-table-view'
        );
        makeChartTableToggle(
            'qab-performance-overview-view-chart',
            'qab-performance-overview-view-table',
            'qab-performance-overview-chart-view',
            'qab-performance-overview-table-view'
        );
        if (typeof window.nvqfDashboardData !== 'undefined' && window.nvqfDashboardData) {
            dashboardData = window.nvqfDashboardData;
            // Initialize with aggregated data from all years (default)
            filteredData = aggregateAllYears(dashboardData);
            filteredDataAllProvincesForMap = JSON.parse(JSON.stringify(filteredData));

            initializeFilters();
            // Restore card order first, then wait a bit for DOM to settle
            restoreCardOrder();
            // Use requestAnimationFrame to ensure DOM is ready after card reordering
            requestAnimationFrame(() => {
                setTimeout(() => {
                    initializeAllCharts();
                    renderTables();
                    updateSummaryCards();
                    loadFiltersFromUrl();
                    initializeDragAndDrop(); // Initialize drag and drop after everything is loaded
                    initProvinceInstitutesAssessorsViewToggle();
                    initProvinceChoroplethControls();
                    initProvinceMapSummaryControls();
                    initYearWiseEnrollmentViewToggle();
                    initIscedViewToggle();
                    initDistrictTop15ViewToggle();
                    initCbtQualTop15ViewToggle();
                    initRplQualTop15ViewToggle();
                    initAgeDistributionViewToggle();
                    initTableExport();
                    // Mark initial load as complete after a short delay to allow URL filters to apply
                    setTimeout(() => {
                        isInitialLoad = false;
                    }, 500);
                }, 100);
            });
        }
    });

    // Aggregate data from all years
    function aggregateAllYears(data) {
        if (!data.years) {
            // Fallback to old structure
            return JSON.parse(JSON.stringify(data));
        }

        const years = Object.keys(data.years);
        const aggregated = {
            summary: {
                yearWiseEnrollment: { total: 0, trend: new Array(12).fill(0), labels: ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"], changePercent: 0, provinceWise: { years: [], AJK: [], Baluchistan: [], GB: [], ICT: [], KP: [], FATA: [], Punjab: [], Sindh: [] } },
                instituteProvinceWise: { total: 0, changePercent: 0 },
                cbtaTotal: { value: 0, formatted: "$0", changePercent: 0 },
                iscedWiseEnrollment: { total: 0, distribution: [0, 0, 0, 0, 0], labels: ["ISCED 2", "ISCED 3", "ISCED 4", "ISCED 5", "ISCED 6"], detailedCategories: { labels: [], values: [] } },
                cbtAssessment: { total: 0, changePercent: 0, assessmentStatus: { completed: 0, nyc: 0, absent: 0 }, certificateStatus: { issued: 0, pending: 0 } },
                rplAssessment: { total: 0, changePercent: 0, assessmentStatus: { completed: 0, nyc: 0, absent: 0 }, certificateStatus: { issued: 0, pending: 0 } },
                genderCompletion: { male: { completed: 0, nyc: 0 }, female: { completed: 0, nyc: 0 } },
                disabilityCompletion: { completed: 1200, nyc: 300 },
                instructors: { total: 0, male: 0, female: 0, changePercent: 0 },
                dropout: { total: 0, male: 0, female: 0, changePercent: 0 },
                cbtaStatus: { completed: 0, nyc: 0, abandoned: 0 },
                rplStatus: { completed: 0, nyc: 0, abandoned: 0 },
                qabs: { total: 0, changePercent: 0 },
                institutes: { total: 0, changePercent: 0 },
                enrollment: { total: 0, changePercent: 0 },
                assessors: { total: 0, changePercent: 0, byProvince: [] },
                convenors: { total: 0, changePercent: 0, byProvince: [] },
                instituteDistrictWise: {},
                instituteDivisionWise: {},
                qualifications: { total: 0, changePercent: 0 },
                competencies: { total: 0, changePercent: 0 }
            },
            genderWise: [],
            streamWise: [],
            genderDistribution: { male: 0, female: 0, trans: 0, malePercent: 0, femalePercent: 0, transPercent: 0 },
            ageDistribution: { labels: ["15-20", "21-25", "26-30", "31-40", "40+"], values: [0, 0, 0, 0, 0], counts: [0, 0, 0, 0, 0] },
            districtTop15: { labels: [], values: [] },
            cbtQualificationTop15: { labels: [], values: [] },
            rplQualificationTop15: { labels: [], values: [] },
            qualificationDemandVsEnrollmentTop15: { labels: [], enrolled: [], demand: [] },
            statusLast30Days: { labels: [], cbtEnrollment: [], rplEnrollment: [], modularAssessment: [], intgAssessment: [] },
            enrollmentDistribution: { cbta: 0, rpl: 0 },
            assessorsByProvince: [],
            convenorsByProvince: [],
            instituteDistrictWise: {},
            assessorsByDistrict: {},
            convenorsByDistrict: {},
            enrollmentByDistrict: {},
            instituteDivisionWise: {},
            assessorsByDivision: {},
            convenorsByDivision: {},
            enrollmentByDivision: {}
        };

        // Aggregate summary
        years.forEach(year => {
            const yearData = data.years[year];
            aggregated.summary.yearWiseEnrollment.total += yearData.summary.yearWiseEnrollment.total;
            yearData.summary.yearWiseEnrollment.trend.forEach((val, idx) => {
                aggregated.summary.yearWiseEnrollment.trend[idx] += val;
            });
            
            // Aggregate province-wise enrollment by year
            if (yearData.summary.yearWiseEnrollment.provinceWise) {
                const provinceData = yearData.summary.yearWiseEnrollment.provinceWise;
                if (!aggregated.summary.yearWiseEnrollment.provinceWise.years.length) {
                    aggregated.summary.yearWiseEnrollment.provinceWise.years = provinceData.years || [];
                }
                DASHBOARD_PROVINCE_ORDER.forEach(province => {
                    if (provinceData[province] && Array.isArray(provinceData[province])) {
                        if (!aggregated.summary.yearWiseEnrollment.provinceWise[province].length) {
                            aggregated.summary.yearWiseEnrollment.provinceWise[province] = new Array(provinceData[province].length).fill(0);
                        }
                        provinceData[province].forEach((val, idx) => {
                            aggregated.summary.yearWiseEnrollment.provinceWise[province][idx] += val;
                        });
                    }
                });
            }
            
            aggregated.summary.instituteProvinceWise.total += yearData.summary.instituteProvinceWise.total;
            
            // Aggregate institute province breakdown
            if (yearData.summary.instituteProvinceWise.breakdown) {
                if (!aggregated.summary.instituteProvinceWise.breakdown) {
                    aggregated.summary.instituteProvinceWise.breakdown = [];
                }
                yearData.summary.instituteProvinceWise.breakdown.forEach(item => {
                    const existing = aggregated.summary.instituteProvinceWise.breakdown.find(b => b.province === item.province);
                    if (existing) {
                        existing.count += item.count;
                    } else {
                        aggregated.summary.instituteProvinceWise.breakdown.push({ ...item });
                    }
                });
            }

            // Aggregate district-wise (same structure as province-wise: per-province arrays of { district, count })
            if (yearData.summary && yearData.summary.instituteDistrictWise && typeof yearData.summary.instituteDistrictWise === 'object') {
                Object.keys(yearData.summary.instituteDistrictWise).forEach(province => {
                    const arr = yearData.summary.instituteDistrictWise[province];
                    if (!Array.isArray(arr)) return;
                    if (!aggregated.summary.instituteDistrictWise[province]) aggregated.summary.instituteDistrictWise[province] = [];
                    arr.forEach(item => {
                        const key = String(item.district || item.name || '').trim();
                        if (!key) return;
                        const existing = aggregated.summary.instituteDistrictWise[province].find(b => String(b.district || b.name || '').trim() === key);
                        if (existing) existing.count += (item.count || 0);
                        else aggregated.summary.instituteDistrictWise[province].push({ district: key, count: item.count || 0 });
                    });
                });
            }
            ['assessorsByDistrict', 'convenorsByDistrict', 'enrollmentByDistrict'].forEach(field => {
                if (yearData[field] && typeof yearData[field] === 'object') {
                    Object.keys(yearData[field]).forEach(province => {
                        const arr = yearData[field][province];
                        if (!Array.isArray(arr)) return;
                        if (!aggregated[field][province]) aggregated[field][province] = [];
                        arr.forEach(item => {
                            const key = String(item.district || item.name || '').trim();
                            if (!key) return;
                            const existing = aggregated[field][province].find(b => String(b.district || b.name || '').trim() === key);
                            if (existing) existing.count += (item.count || 0);
                            else aggregated[field][province].push({ district: key, count: item.count || 0 });
                        });
                    });
                }
            });
            // Aggregate division-wise (per-province arrays of { division, count })
            if (yearData.summary && yearData.summary.instituteDivisionWise && typeof yearData.summary.instituteDivisionWise === 'object') {
                Object.keys(yearData.summary.instituteDivisionWise).forEach(province => {
                    const arr = yearData.summary.instituteDivisionWise[province];
                    if (!Array.isArray(arr)) return;
                    if (!aggregated.summary.instituteDivisionWise[province]) aggregated.summary.instituteDivisionWise[province] = [];
                    arr.forEach(item => {
                        const key = String(item.division || item.name || '').trim();
                        if (!key) return;
                        const existing = aggregated.summary.instituteDivisionWise[province].find(b => String(b.division || b.name || '').trim() === key);
                        if (existing) existing.count += (item.count || 0);
                        else aggregated.summary.instituteDivisionWise[province].push({ division: key, count: item.count || 0 });
                    });
                });
            }
            ['assessorsByDivision', 'convenorsByDivision', 'enrollmentByDivision'].forEach(field => {
                if (yearData[field] && typeof yearData[field] === 'object') {
                    Object.keys(yearData[field]).forEach(province => {
                        const arr = yearData[field][province];
                        if (!Array.isArray(arr)) return;
                        if (!aggregated[field][province]) aggregated[field][province] = [];
                        arr.forEach(item => {
                            const key = String(item.division || item.name || '').trim();
                            if (!key) return;
                            const existing = aggregated[field][province].find(b => String(b.division || b.name || '').trim() === key);
                            if (existing) existing.count += (item.count || 0);
                            else aggregated[field][province].push({ division: key, count: item.count || 0 });
                        });
                    });
                }
            });
            
            aggregated.summary.cbtaTotal.value += yearData.summary.cbtaTotal.value;
            
            // Aggregate CBT&A gender breakdown
            if (yearData.summary.cbtaTotal.gender) {
                if (!aggregated.summary.cbtaTotal.gender) {
                    aggregated.summary.cbtaTotal.gender = { male: 0, female: 0, trans: 0 };
                }
                aggregated.summary.cbtaTotal.gender.male += yearData.summary.cbtaTotal.gender.male;
                aggregated.summary.cbtaTotal.gender.female += yearData.summary.cbtaTotal.gender.female;
                aggregated.summary.cbtaTotal.gender.trans += yearData.summary.cbtaTotal.gender.trans;
            }
            aggregated.summary.iscedWiseEnrollment.total += yearData.summary.iscedWiseEnrollment.total;
            yearData.summary.iscedWiseEnrollment.distribution.forEach((val, idx) => {
                aggregated.summary.iscedWiseEnrollment.distribution[idx] += val;
            });
            
            // Aggregate ISCED detailed categories
            if (yearData.summary.iscedWiseEnrollment.detailedCategories) {
                if (!aggregated.summary.iscedWiseEnrollment.detailedCategories) {
                    aggregated.summary.iscedWiseEnrollment.detailedCategories = {
                        labels: yearData.summary.iscedWiseEnrollment.detailedCategories.labels,
                        values: new Array(yearData.summary.iscedWiseEnrollment.detailedCategories.values.length).fill(0)
                    };
                }
                yearData.summary.iscedWiseEnrollment.detailedCategories.values.forEach((val, idx) => {
                    aggregated.summary.iscedWiseEnrollment.detailedCategories.values[idx] += val;
                });
            }
            aggregated.summary.cbtAssessment.total += yearData.summary.cbtAssessment.total;
            
            // Aggregate CBT Assessment Status and Certificate Status
            if (yearData.summary.cbtAssessment.assessmentStatus) {
                if (!aggregated.summary.cbtAssessment.assessmentStatus) {
                    aggregated.summary.cbtAssessment.assessmentStatus = { completed: 0, nyc: 0, absent: 0 };
                }
                aggregated.summary.cbtAssessment.assessmentStatus.completed += yearData.summary.cbtAssessment.assessmentStatus.completed;
                aggregated.summary.cbtAssessment.assessmentStatus.nyc += yearData.summary.cbtAssessment.assessmentStatus.nyc;
                aggregated.summary.cbtAssessment.assessmentStatus.absent += yearData.summary.cbtAssessment.assessmentStatus.absent;
            }
            
            if (yearData.summary.cbtAssessment.certificateStatus) {
                if (!aggregated.summary.cbtAssessment.certificateStatus) {
                    aggregated.summary.cbtAssessment.certificateStatus = { issued: 0, pending: 0 };
                }
                aggregated.summary.cbtAssessment.certificateStatus.issued += yearData.summary.cbtAssessment.certificateStatus.issued;
                aggregated.summary.cbtAssessment.certificateStatus.pending += yearData.summary.cbtAssessment.certificateStatus.pending;
            }
            
            aggregated.summary.rplAssessment.total += yearData.summary.rplAssessment.total;
            
            // Aggregate RPL gender breakdown
            if (yearData.summary.rplAssessment.gender) {
                if (!aggregated.summary.rplAssessment.gender) {
                    aggregated.summary.rplAssessment.gender = { male: 0, female: 0, trans: 0 };
                }
                aggregated.summary.rplAssessment.gender.male += yearData.summary.rplAssessment.gender.male;
                aggregated.summary.rplAssessment.gender.female += yearData.summary.rplAssessment.gender.female;
                aggregated.summary.rplAssessment.gender.trans += yearData.summary.rplAssessment.gender.trans;
            }
            
            // Aggregate new fields
            if (yearData.summary.instructors) {
                if (!aggregated.summary.instructors) {
                    aggregated.summary.instructors = { total: 0, male: 0, female: 0, changePercent: 0 };
                }
                aggregated.summary.instructors.total += yearData.summary.instructors.total;
                aggregated.summary.instructors.male += (yearData.summary.instructors.male ?? 0);
                aggregated.summary.instructors.female += (yearData.summary.instructors.female ?? 0);
            }
            
            if (yearData.summary.dropout) {
                if (!aggregated.summary.dropout) {
                    aggregated.summary.dropout = { total: 0, male: 0, female: 0, changePercent: 0 };
                }
                aggregated.summary.dropout.total += yearData.summary.dropout.total;
                aggregated.summary.dropout.male += yearData.summary.dropout.male;
                aggregated.summary.dropout.female += yearData.summary.dropout.female;
            }

            // Aggregate qualification demand vs enrollment (if present)
            if (yearData.qualificationDemandVsEnrollmentTop15) {
                const src = yearData.qualificationDemandVsEnrollmentTop15;
                if (!aggregated.qualificationDemandVsEnrollmentTop15) {
                    aggregated.qualificationDemandVsEnrollmentTop15 = { labels: [], enrolled: [], demand: [] };
                }
                if (!aggregated.qualificationDemandVsEnrollmentTop15.labels.length && Array.isArray(src.labels)) {
                    aggregated.qualificationDemandVsEnrollmentTop15.labels = src.labels.slice();
                    aggregated.qualificationDemandVsEnrollmentTop15.enrolled = new Array(src.labels.length).fill(0);
                    aggregated.qualificationDemandVsEnrollmentTop15.demand = new Array(src.labels.length).fill(0);
                }
                // Sum by index (assumes consistent labels order/length across years)
                (src.enrolled || []).forEach((v, idx) => {
                    aggregated.qualificationDemandVsEnrollmentTop15.enrolled[idx] =
                        (aggregated.qualificationDemandVsEnrollmentTop15.enrolled[idx] || 0) + (Number(v) || 0);
                });
                (src.demand || []).forEach((v, idx) => {
                    aggregated.qualificationDemandVsEnrollmentTop15.demand[idx] =
                        (aggregated.qualificationDemandVsEnrollmentTop15.demand[idx] || 0) + (Number(v) || 0);
                });
            }
            
            if (yearData.summary.cbtaStatus) {
                if (!aggregated.summary.cbtaStatus) {
                    aggregated.summary.cbtaStatus = { completed: 0, nyc: 0, abandoned: 0 };
                }
                aggregated.summary.cbtaStatus.completed += yearData.summary.cbtaStatus.completed;
                aggregated.summary.cbtaStatus.nyc += yearData.summary.cbtaStatus.nyc;
                aggregated.summary.cbtaStatus.abandoned += yearData.summary.cbtaStatus.abandoned;
            }
            
            if (yearData.summary.rplStatus) {
                if (!aggregated.summary.rplStatus) {
                    aggregated.summary.rplStatus = { completed: 0, nyc: 0, abandoned: 0 };
                }
                aggregated.summary.rplStatus.completed += yearData.summary.rplStatus.completed;
                aggregated.summary.rplStatus.nyc += yearData.summary.rplStatus.nyc;
                aggregated.summary.rplStatus.abandoned += yearData.summary.rplStatus.abandoned;
            }
            
            // Aggregate RPL Assessment Status and Certificate Status
            if (yearData.summary.rplAssessment.assessmentStatus) {
                if (!aggregated.summary.rplAssessment.assessmentStatus) {
                    aggregated.summary.rplAssessment.assessmentStatus = { completed: 0, nyc: 0, absent: 0 };
                }
                aggregated.summary.rplAssessment.assessmentStatus.completed += yearData.summary.rplAssessment.assessmentStatus.completed;
                aggregated.summary.rplAssessment.assessmentStatus.nyc += yearData.summary.rplAssessment.assessmentStatus.nyc;
                aggregated.summary.rplAssessment.assessmentStatus.absent += yearData.summary.rplAssessment.assessmentStatus.absent;
            }
            
            if (yearData.summary.rplAssessment.certificateStatus) {
                if (!aggregated.summary.rplAssessment.certificateStatus) {
                    aggregated.summary.rplAssessment.certificateStatus = { issued: 0, pending: 0 };
                }
                aggregated.summary.rplAssessment.certificateStatus.issued += yearData.summary.rplAssessment.certificateStatus.issued;
                aggregated.summary.rplAssessment.certificateStatus.pending += yearData.summary.rplAssessment.certificateStatus.pending;
            }
            
            // Aggregate Gender Completion
            if (yearData.summary.genderCompletion) {
                if (!aggregated.summary.genderCompletion) {
                    aggregated.summary.genderCompletion = { male: { completed: 0, nyc: 0 }, female: { completed: 0, nyc: 0 } };
                }
                if (yearData.summary.genderCompletion.male) {
                    aggregated.summary.genderCompletion.male.completed += yearData.summary.genderCompletion.male.completed;
                    aggregated.summary.genderCompletion.male.nyc += yearData.summary.genderCompletion.male.nyc;
                }
                if (yearData.summary.genderCompletion.female) {
                    aggregated.summary.genderCompletion.female.completed += yearData.summary.genderCompletion.female.completed;
                    aggregated.summary.genderCompletion.female.nyc += yearData.summary.genderCompletion.female.nyc;
                }
            }
            if (yearData.summary.disabilityCompletion) {
                if (!aggregated.summary.disabilityCompletion) {
                    aggregated.summary.disabilityCompletion = { completed: 0, nyc: 0 };
                }
                aggregated.summary.disabilityCompletion.completed += yearData.summary.disabilityCompletion.completed || 0;
                aggregated.summary.disabilityCompletion.nyc += yearData.summary.disabilityCompletion.nyc || 0;
            }
            
            // Aggregate new top cards
            if (yearData.summary.qabs) {
                if (!aggregated.summary.qabs) {
                    aggregated.summary.qabs = { total: 0, changePercent: 0 };
                }
                aggregated.summary.qabs.total += yearData.summary.qabs.total;
            }
            
            if (yearData.summary.institutes) {
                if (!aggregated.summary.institutes) {
                    aggregated.summary.institutes = { total: 0, changePercent: 0 };
                }
                aggregated.summary.institutes.total += yearData.summary.institutes.total;
            }
            
            if (yearData.summary.enrollment) {
                if (!aggregated.summary.enrollment) {
                    aggregated.summary.enrollment = { total: 0, changePercent: 0 };
                }
                aggregated.summary.enrollment.total += yearData.summary.enrollment.total;
            }
            
            if (yearData.summary.assessors) {
                if (!aggregated.summary.assessors) {
                    aggregated.summary.assessors = { total: 0, changePercent: 0, byProvince: [] };
                }
                aggregated.summary.assessors.total += yearData.summary.assessors.total;
                
                // Aggregate assessors by province
                if (yearData.summary.assessors.byProvince) {
                    if (!aggregated.summary.assessors.byProvince.length) {
                        aggregated.summary.assessors.byProvince = yearData.summary.assessors.byProvince.map(item => ({
                            province: item.province,
                            count: 0
                        }));
                    }
                    yearData.summary.assessors.byProvince.forEach(item => {
                        const existing = aggregated.summary.assessors.byProvince.find(p => p.province === item.province);
                        if (existing) {
                            existing.count += item.count;
                        }
                    });
                }
            }

            if (yearData.summary.convenors) {
                if (!aggregated.summary.convenors) {
                    aggregated.summary.convenors = { total: 0, changePercent: 0, byProvince: [] };
                }
                aggregated.summary.convenors.total += yearData.summary.convenors.total || 0;
                if (yearData.summary.convenors.byProvince) {
                    if (!aggregated.summary.convenors.byProvince.length) {
                        aggregated.summary.convenors.byProvince = yearData.summary.convenors.byProvince.map(item => ({
                            province: item.province,
                            count: 0
                        }));
                    }
                    yearData.summary.convenors.byProvince.forEach(item => {
                        const existing = aggregated.summary.convenors.byProvince.find(p => p.province === item.province);
                        if (existing) {
                            existing.count += item.count;
                        }
                    });
                }
            }
            
            if (yearData.summary.qualifications) {
                if (!aggregated.summary.qualifications) {
                    aggregated.summary.qualifications = { total: 0, changePercent: 0 };
                }
                aggregated.summary.qualifications.total += yearData.summary.qualifications.total;
            }
            
            if (yearData.summary.competencies) {
                if (!aggregated.summary.competencies) {
                    aggregated.summary.competencies = { total: 0, changePercent: 0 };
                }
                aggregated.summary.competencies.total += yearData.summary.competencies.total;
            }
        });

        // Format the total value after aggregation
        aggregated.summary.cbtaTotal.formatted = "$" + Math.round(aggregated.summary.cbtaTotal.value / 28.75).toLocaleString();

        // Aggregate gender and stream data by province
        const provinceMap = {};
        years.forEach(year => {
            const yearData = data.years[year];
            yearData.genderWise.forEach(item => {
                if (!provinceMap[item.province]) {
                    provinceMap[item.province] = { province: item.province, male: 0, female: 0, disability: 0, trans: 0, cbta: 0, rpl: 0 };
                }
                provinceMap[item.province].male += item.male;
                provinceMap[item.province].female += item.female;
                provinceMap[item.province].disability += item.disability || 0;
                provinceMap[item.province].trans += item.trans;
            });
            yearData.streamWise.forEach(item => {
                if (!provinceMap[item.province]) {
                    provinceMap[item.province] = { province: item.province, male: 0, female: 0, disability: 0, trans: 0, cbta: 0, rpl: 0 };
                }
                provinceMap[item.province].cbta += item.cbta;
                provinceMap[item.province].rpl += item.rpl;
            });
        });
        aggregated.genderWise = Object.values(provinceMap).map(p => {
            // Use disability from data, or placeholder ~2% of (male + female) when not provided
            const disability = p.disability > 0 ? p.disability : Math.max(0, Math.round((p.male + p.female) * 0.02));
            return { province: p.province, male: p.male, female: p.female, disability: disability, trans: p.trans };
        });
        aggregated.streamWise = Object.values(provinceMap).map(p => ({ province: p.province, cbta: p.cbta, rpl: p.rpl }));

        // Aggregate gender distribution
        aggregated.genderWise.forEach(item => {
            aggregated.genderDistribution.male += item.male;
            aggregated.genderDistribution.female += item.female;
            aggregated.genderDistribution.trans += item.trans;
        });
        const genderTotal = aggregated.genderDistribution.male + aggregated.genderDistribution.female + aggregated.genderDistribution.trans;
        aggregated.genderDistribution.malePercent = genderTotal > 0 ? ((aggregated.genderDistribution.male / genderTotal) * 100).toFixed(1) : 0;
        aggregated.genderDistribution.femalePercent = genderTotal > 0 ? ((aggregated.genderDistribution.female / genderTotal) * 100).toFixed(1) : 0;
        aggregated.genderDistribution.transPercent = genderTotal > 0 ? ((aggregated.genderDistribution.trans / genderTotal) * 100).toFixed(2) : 0;

        // Use latest year's data for charts (2026)
        const latestYear = data.years['2026'] || data.years[years[years.length - 1]];
        aggregated.ageDistribution = JSON.parse(JSON.stringify(latestYear.ageDistribution));
        aggregated.districtTop15 = JSON.parse(JSON.stringify(latestYear.districtTop15));
        aggregated.cbtQualificationTop15 = JSON.parse(JSON.stringify(latestYear.cbtQualificationTop15));
        aggregated.rplQualificationTop15 = JSON.parse(JSON.stringify(latestYear.rplQualificationTop15));
        aggregated.qualificationDemandVsEnrollmentTop15 = JSON.parse(JSON.stringify(latestYear.qualificationDemandVsEnrollmentTop15 || { labels: [], enrolled: [], demand: [] }));
        aggregated.statusLast30Days = JSON.parse(JSON.stringify(latestYear.statusLast30Days));
        
        // Calculate enrollment distribution from streamWise data
        if (aggregated.streamWise && Array.isArray(aggregated.streamWise)) {
            aggregated.enrollmentDistribution = {
                cbta: aggregated.streamWise.reduce((sum, item) => sum + (item.cbta || 0), 0),
                rpl: aggregated.streamWise.reduce((sum, item) => sum + (item.rpl || 0), 0)
            };
        } else {
            aggregated.enrollmentDistribution = { cbta: 0, rpl: 0 };
        }
        
        // Set assessors by province
        if (aggregated.summary.assessors && aggregated.summary.assessors.byProvince) {
            aggregated.assessorsByProvince = aggregated.summary.assessors.byProvince;
        } else {
            aggregated.assessorsByProvince = [];
        }

        // Set convenors by province
        if (aggregated.summary.convenors && aggregated.summary.convenors.byProvince) {
            aggregated.convenorsByProvince = aggregated.summary.convenors.byProvince;
        } else {
            aggregated.convenorsByProvince = [];
        }

        aggregated.filters = data.filters;
        return aggregated;
    }

    // Get year from a single date string (YYYY-MM-DD). Returns year string or null.
    function getYearFromDate(dateStr) {
        if (!dateStr || typeof dateStr !== 'string') return null;
        const d = new Date(dateStr.trim());
        if (isNaN(d.getTime())) return null;
        return String(d.getFullYear());
    }

    // Aggregate data for a subset of years only (used when date range spans multiple years).
    function aggregateYears(data, yearKeys) {
        if (!data.years || !Array.isArray(yearKeys) || yearKeys.length === 0) {
            return aggregateAllYears(data);
        }
        const subset = { ...data, years: {} };
        yearKeys.forEach(y => {
            if (data.years[y]) subset.years[y] = data.years[y];
        });
        if (Object.keys(subset.years).length === 0) return aggregateAllYears(data);
        return aggregateAllYears(subset);
    }

    // Get data for specific year
    function getYearData(data, year) {
        if (!data.years || !data.years[year]) {
            return aggregateAllYears(data);
        }
        const yearData = JSON.parse(JSON.stringify(data.years[year]));
        yearData.filters = data.filters;
        
        // Calculate enrollment distribution from streamWise data
        if (yearData.streamWise && Array.isArray(yearData.streamWise)) {
            yearData.enrollmentDistribution = {
                cbta: yearData.streamWise.reduce((sum, item) => sum + (item.cbta || 0), 0),
                rpl: yearData.streamWise.reduce((sum, item) => sum + (item.rpl || 0), 0)
            };
        } else {
            yearData.enrollmentDistribution = { cbta: 0, rpl: 0 };
        }
        
        // Set assessors by province
        if (yearData.summary.assessors && yearData.summary.assessors.byProvince) {
            yearData.assessorsByProvince = yearData.summary.assessors.byProvince;
        } else {
            yearData.assessorsByProvince = [];
        }

        // Set convenors by province
        if (yearData.summary.convenors && yearData.summary.convenors.byProvince) {
            yearData.convenorsByProvince = yearData.summary.convenors.byProvince;
        } else {
            yearData.convenorsByProvince = [];
        }
        
        return yearData;
    }

    // Initialize filter dropdowns (Year, Province, Stream, QAB use reusable-dropdown; QAB options depend on Province)
    function initializeFilters() {
        const filterBar = document.getElementById('nvqf-filter-bar');
        if (!filterBar) return;

        // Ensure default values so dropdowns render a selection (no reusable component changes needed)
        ['filter-year', 'filter-province', 'filter-stream', 'filter-qab'].forEach((n) => {
            const el = document.querySelector('#nvqf-filter-bar input[name="' + n + '"]');
            if (el && (!el.value || String(el.value).trim() === '')) {
                setFilterInputValue(n, 'all');
            }
        });

        updateQabDropdownOptions(getFilterValue('filter-province'));

        // Reusable-dropdown hidden inputs: on change/input, run filter logic
        filterBar.addEventListener('input', function(ev) {
            const t = ev.target;
            if (t && t.getAttribute && t.getAttribute('name') === 'filter-province') {
                updateQabDropdownOptions(t.value || 'all');
                debounceApplyFilters();
            } else if (t && t.getAttribute && t.getAttribute('name') === 'filter-year') {
                updateDatePickerBounds(t.value || 'all');
                debounceApplyFilters();
            } else if (t && t.getAttribute && t.getAttribute('name') === 'filter-stream') {
                debounceApplyFilters();
            } else if (t && t.getAttribute && t.getAttribute('name') === 'filter-qab') {
                debounceApplyFilters();
            }
        });
        filterBar.addEventListener('change', function(ev) {
            const t = ev.target;
            if (t && t.getAttribute && (t.getAttribute('name') === 'filter-province' || t.getAttribute('name') === 'filter-year' || t.getAttribute('name') === 'filter-stream' || t.getAttribute('name') === 'filter-qab')) {
                if (t.getAttribute('name') === 'filter-province') updateQabDropdownOptions(t.value || 'all');
                if (t.getAttribute('name') === 'filter-year') updateDatePickerBounds(t.value || 'all');
                debounceApplyFilters();
            }
        });
        
        // Date picker (single date): limit 2024–2026, sync Year from selected date
        const dateRangeInput = document.getElementById('filter-daterange');
        if (dateRangeInput && typeof flatpickr !== 'undefined') {
            if (dateRangeInput._flatpickr) {
                dateRangeInput._flatpickr.destroy();
                dateRangeInput._flatpickr = null;
            }
            flatpickrInstance = flatpickr(dateRangeInput, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'M j, Y',
                allowInput: false,
                minDate: DASHBOARD_DATE_MIN,
                maxDate: DASHBOARD_DATE_MAX,
                onChange: function(selectedDates, dateStr) {
                    syncYearFromDate(selectedDates);
                    debounceApplyFilters();
                }
            });
            updateDatePickerBounds(getFilterValue('filter-year'));
        }
        if (dateRangeInput) {
            dateRangeInput.addEventListener('change', debounceApplyFilters);
            dateRangeInput.addEventListener('input', debounceApplyFilters);
        }

        // Button event listeners (optional - filters update in real-time)
        document.getElementById('btn-apply-filter').addEventListener('click', applyFilters);
        document.getElementById('btn-reset-filter').addEventListener('click', resetFilters);
    }

    // Debounce function to prevent too many rapid updates
    function debounceApplyFilters() {
        clearTimeout(filterDebounceTimer);
        filterDebounceTimer = setTimeout(() => {
            applyFilters();
        }, 150); // 150ms delay for smooth real-time updates
    }

    // When Year dropdown changes: limit date picker to that year (or 2024–2026 if All Years); clear range if outside.
    function updateDatePickerBounds(yearValue) {
        if (!flatpickrInstance) return;
        const fp = flatpickrInstance;
        if (yearValue === 'all' || !yearValue) {
            fp.set('minDate', DASHBOARD_DATE_MIN);
            fp.set('maxDate', DASHBOARD_DATE_MAX);
        } else {
            const y = String(yearValue);
            fp.set('minDate', y + '-01-01');
            fp.set('maxDate', y + '-12-31');
        }
        const selected = fp.selectedDates;
        if (selected && selected.length > 0) {
            const minFp = fp.config.minDate;
            const maxFp = fp.config.maxDate;
            const t = selected[0].getTime();
            const minT = minFp ? new Date(minFp).getTime() : null;
            const maxT = maxFp ? new Date(maxFp).getTime() : null;
            if ((minT != null && t < minT) || (maxT != null && t > maxT)) {
                fp.clear();
            }
        }
    }

    // When date changes: set Year dropdown to that date's year.
    function syncYearFromDate(selectedDates) {
        if (!selectedDates || selectedDates.length === 0) return;
        const currentYear = getFilterValue('filter-year');
        const newYear = String(selectedDates[0].getFullYear());
        if (currentYear !== newYear) {
            setFilterInputValue('filter-year', newYear);
            updateDatePickerBounds(newYear);
        }
    }

    function getQabDropdownAlpineData() {
        const wrap = document.getElementById('nvqf-qab-dropdown');
        if (!wrap) return null;
        const el = wrap.querySelector('[x-data]');
        if (!el) return null;
        try {
            return window.Alpine && typeof window.Alpine.$data === 'function' ? window.Alpine.$data(el) : null;
        } catch (_) {
            return null;
        }
    }

    function updateQabDropdownOptions(provinceValue) {
        const alpineData = getQabDropdownAlpineData();
        if (!alpineData) return;

        const previousValue = getFilterValue('filter-qab') || 'all';
        const normalizedProvince = String(provinceValue || 'all').toLowerCase();

        let qabs = [];
        if (normalizedProvince === 'all') {
            qabs = Object.values(demoQabsByProvince).flat();
        } else {
            qabs = demoQabsByProvince[normalizedProvince] || [];
        }
        qabs = [...new Set(qabs)].filter(Boolean).sort();

        const options = [{ id: 'all', name: 'All QABs' }].concat(
            qabs.map(q => ({ id: String(q).toLowerCase(), name: String(q) }))
        );

        qabValueToLabel = {};
        options.forEach(o => { qabValueToLabel[o.id] = o.name; });

        alpineData.options = options;

        const hasPrevious = options.some(o => String(o.id) === String(previousValue));
        setFilterInputValue('filter-qab', hasPrevious ? previousValue : 'all');
    }

    // Filter class implementation
    class NvqfDashboardFilter {
        constructor(data) {
            this.originalData = data;
            this.filteredData = JSON.parse(JSON.stringify(data));
        }

        // Cumulative filter logic (AND): Year → Province → QAB → Stream → Date.
        // All filters apply together; no filter overrides another. Result drives map, graphs, tables, indicators.
        applyFilters(filters) {
            // 1. Year: selected year only, or year from Date if set, or all years
            const yearFromDate = filters.date ? getYearFromDate(filters.date) : null;
            const effectiveYear = yearFromDate || (filters.year !== 'all' ? filters.year : null);
            if (effectiveYear && this.originalData.years && this.originalData.years[effectiveYear]) {
                this.filteredData = getYearData(this.originalData, effectiveYear);
            } else if (filters.year && filters.year !== 'all' && this.originalData.years && this.originalData.years[filters.year]) {
                this.filteredData = getYearData(this.originalData, filters.year);
            } else if (this.originalData.years) {
                this.filteredData = aggregateAllYears(this.originalData);
            } else {
                this.filteredData = JSON.parse(JSON.stringify(this.originalData));
            }
            // Keep an all-provinces copy for the Province Map and map summary (so clicking a province shows that province's data for the selected year)
            this.filteredDataAllProvinces = JSON.parse(JSON.stringify(this.filteredData));

            // 2. Province: restrict to selected province (within the year already applied)
            if (filters.province !== 'all') {
                this.filterByProvince(filters.province);
            }

            // 3. QAB: restrict to selected QAB (within year + province; scales totals by QAB share)
            if (filters.qab !== 'all') {
                this.filterByQab(filters.qab, filters.province);
            }

            // 4. Stream: restrict to CBT&A or RPL (within year + province + QAB)
            if (filters.stream !== 'all') {
                this.filterByStream(filters.stream);
            }

            // 5. Date: already used to derive effectiveYear when set; within-year date filter when backend supports it
            this.recalculateTotals();

            return this.filteredData;
        }

        filterByProvince(province) {
            const provinceLower = province.toLowerCase();
            const provinceMap = {
                'ajk': 'AJK',
                'baluchistan': 'Baluchistan',
                'gb': 'GB',
                'ict': 'ICT',
                'kp': 'KP',
                'fata': 'FATA',
                'punjab': 'Punjab',
                'sindh': 'Sindh'
            };
            const provinceName = provinceMap[provinceLower] || province.charAt(0).toUpperCase() + province.slice(1);

            if (this.filteredData.genderWise && Array.isArray(this.filteredData.genderWise)) {
                this.filteredData.genderWise = this.filteredData.genderWise.filter(
                    item => item.province === provinceName
                );
            }
            if (this.filteredData.streamWise && Array.isArray(this.filteredData.streamWise)) {
                this.filteredData.streamWise = this.filteredData.streamWise.filter(
                    item => item.province === provinceName
                );
            }
            // Summary breakdowns by province
            if (this.filteredData.summary) {
                if (this.filteredData.summary.instituteProvinceWise && this.filteredData.summary.instituteProvinceWise.breakdown) {
                    const breakdown = this.filteredData.summary.instituteProvinceWise.breakdown.filter(
                        item => item.province === provinceName
                    );
                    this.filteredData.summary.instituteProvinceWise.breakdown = breakdown;
                    this.filteredData.summary.instituteProvinceWise.total = breakdown.reduce((s, b) => s + (b.count || 0), 0);
                }
                if (this.filteredData.summary.assessors && this.filteredData.summary.assessors.byProvince) {
                    const byProv = this.filteredData.summary.assessors.byProvince.filter(
                        item => item.province === provinceName
                    );
                    this.filteredData.summary.assessors.byProvince = byProv;
                    this.filteredData.summary.assessors.total = byProv.reduce((s, b) => s + (b.count || 0), 0);
                }
                if (this.filteredData.summary.convenors && this.filteredData.summary.convenors.byProvince) {
                    const byProv = this.filteredData.summary.convenors.byProvince.filter(
                        item => item.province === provinceName
                    );
                    this.filteredData.summary.convenors.byProvince = byProv;
                    this.filteredData.summary.convenors.total = byProv.reduce((s, b) => s + (b.count || 0), 0);
                }
            }
            if (this.filteredData.assessorsByProvince && Array.isArray(this.filteredData.assessorsByProvince)) {
                this.filteredData.assessorsByProvince = this.filteredData.assessorsByProvince.filter(
                    item => item.province === provinceName
                );
            }
            if (this.filteredData.convenorsByProvince && Array.isArray(this.filteredData.convenorsByProvince)) {
                this.filteredData.convenorsByProvince = this.filteredData.convenorsByProvince.filter(
                    item => item.province === provinceName
                );
            }
        }

        filterByQab(qab, provinceFilter) {
            if (!this.filteredData.summary) return;
            const qabNormalized = String(qab).toLowerCase();
            // When province is selected: scale by 1 / (QABs in that province). When "All Provinces": scale by 1 / (total QABs).
            let qabCount = 1;
            if (provinceFilter && provinceFilter !== 'all') {
                const provinceKey = String(provinceFilter).toLowerCase();
                const qabsInProvince = demoQabsByProvince[provinceKey] || [];
                qabCount = Math.max(qabsInProvince.length, 1);
            } else {
                qabCount = Math.max(Object.values(demoQabsByProvince).flat().length, 1);
            }
            const scale = 1 / qabCount;

            // QAB's card: show 1 when a single QAB is selected
            this.filteredData.summary.qabs = this.filteredData.summary.qabs || { total: 0, changePercent: 0 };
            this.filteredData.summary.qabs.total = 1;

            // Scale summary totals so Key Metrics and cards reflect "this QAB's share" within the province
            const s = this.filteredData.summary;
            if (s.institutes) s.institutes.total = Math.round((s.institutes.total || 0) * scale);
            if (s.enrollment) s.enrollment.total = Math.round((s.enrollment.total || 0) * scale);
            if (s.assessors) {
                s.assessors.total = Math.round((s.assessors.total || 0) * scale);
                if (Array.isArray(s.assessors.byProvince)) {
                    s.assessors.byProvince.forEach(p => { p.count = Math.round((p.count || 0) * scale); });
                }
            }
            if (s.convenors) {
                s.convenors.total = Math.round((s.convenors.total || 0) * scale);
                if (Array.isArray(s.convenors.byProvince)) {
                    s.convenors.byProvince.forEach(p => { p.count = Math.round((p.count || 0) * scale); });
                }
            }
            if (s.qualifications) s.qualifications.total = Math.round((s.qualifications.total || 0) * scale);
            if (s.competencies) s.competencies.total = Math.round((s.competencies.total || 0) * scale);
            if (s.instituteProvinceWise) {
                s.instituteProvinceWise.total = Math.round((s.instituteProvinceWise.total || 0) * scale);
                if (Array.isArray(s.instituteProvinceWise.breakdown)) {
                    s.instituteProvinceWise.breakdown.forEach(b => { b.count = Math.round((b.count || 0) * scale); });
                }
            }
            if (s.cbtaTotal && s.cbtaTotal.gender) {
                s.cbtaTotal.value = Math.round((s.cbtaTotal.value || 0) * scale);
                s.cbtaTotal.gender.male = Math.round((s.cbtaTotal.gender.male || 0) * scale);
                s.cbtaTotal.gender.female = Math.round((s.cbtaTotal.gender.female || 0) * scale);
                s.cbtaTotal.gender.trans = Math.round((s.cbtaTotal.gender.trans || 0) * scale);
            }
            if (s.rplAssessment) {
                s.rplAssessment.total = Math.round((s.rplAssessment.total || 0) * scale);
                if (s.rplAssessment.gender) {
                    s.rplAssessment.gender.male = Math.round((s.rplAssessment.gender.male || 0) * scale);
                    s.rplAssessment.gender.female = Math.round((s.rplAssessment.gender.female || 0) * scale);
                    s.rplAssessment.gender.trans = Math.round((s.rplAssessment.gender.trans || 0) * scale);
                }
                if (s.rplAssessment.assessmentStatus) {
                    s.rplAssessment.assessmentStatus.completed = Math.round((s.rplAssessment.assessmentStatus.completed || 0) * scale);
                    s.rplAssessment.assessmentStatus.nyc = Math.round((s.rplAssessment.assessmentStatus.nyc || 0) * scale);
                    s.rplAssessment.assessmentStatus.absent = Math.round((s.rplAssessment.assessmentStatus.absent || 0) * scale);
                }
                if (s.rplAssessment.certificateStatus) {
                    s.rplAssessment.certificateStatus.issued = Math.round((s.rplAssessment.certificateStatus.issued || 0) * scale);
                    s.rplAssessment.certificateStatus.pending = Math.round((s.rplAssessment.certificateStatus.pending || 0) * scale);
                }
            }
            if (s.cbtAssessment) {
                s.cbtAssessment.total = Math.round((s.cbtAssessment.total || 0) * scale);
                if (s.cbtAssessment.assessmentStatus) {
                    s.cbtAssessment.assessmentStatus.completed = Math.round((s.cbtAssessment.assessmentStatus.completed || 0) * scale);
                    s.cbtAssessment.assessmentStatus.nyc = Math.round((s.cbtAssessment.assessmentStatus.nyc || 0) * scale);
                    s.cbtAssessment.assessmentStatus.absent = Math.round((s.cbtAssessment.assessmentStatus.absent || 0) * scale);
                }
                if (s.cbtAssessment.certificateStatus) {
                    s.cbtAssessment.certificateStatus.issued = Math.round((s.cbtAssessment.certificateStatus.issued || 0) * scale);
                    s.cbtAssessment.certificateStatus.pending = Math.round((s.cbtAssessment.certificateStatus.pending || 0) * scale);
                }
            }
            if (s.genderCompletion) {
                if (s.genderCompletion.male) {
                    s.genderCompletion.male.completed = Math.round((s.genderCompletion.male.completed || 0) * scale);
                    s.genderCompletion.male.nyc = Math.round((s.genderCompletion.male.nyc || 0) * scale);
                }
                if (s.genderCompletion.female) {
                    s.genderCompletion.female.completed = Math.round((s.genderCompletion.female.completed || 0) * scale);
                    s.genderCompletion.female.nyc = Math.round((s.genderCompletion.female.nyc || 0) * scale);
                }
            }
            if (s.instructors) {
                s.instructors.total = Math.round((s.instructors.total || 0) * scale);
                s.instructors.male = Math.round((s.instructors.male || 0) * scale);
                s.instructors.female = Math.round((s.instructors.female || 0) * scale);
            }
            if (s.dropout) {
                s.dropout.total = Math.round((s.dropout.total || 0) * scale);
                s.dropout.male = Math.round((s.dropout.male || 0) * scale);
                s.dropout.female = Math.round((s.dropout.female || 0) * scale);
            }
            if (s.cbtaStatus) {
                s.cbtaStatus.completed = Math.round((s.cbtaStatus.completed || 0) * scale);
                s.cbtaStatus.nyc = Math.round((s.cbtaStatus.nyc || 0) * scale);
                s.cbtaStatus.abandoned = Math.round((s.cbtaStatus.abandoned || 0) * scale);
            }
            if (s.rplStatus) {
                s.rplStatus.completed = Math.round((s.rplStatus.completed || 0) * scale);
                s.rplStatus.nyc = Math.round((s.rplStatus.nyc || 0) * scale);
                s.rplStatus.abandoned = Math.round((s.rplStatus.abandoned || 0) * scale);
            }
            if (s.iscedWiseEnrollment) {
                s.iscedWiseEnrollment.total = Math.round((s.iscedWiseEnrollment.total || 0) * scale);
                if (Array.isArray(s.iscedWiseEnrollment.distribution)) {
                    s.iscedWiseEnrollment.distribution = s.iscedWiseEnrollment.distribution.map(v => Math.round((v || 0) * scale));
                }
                if (s.iscedWiseEnrollment.detailedCategories && Array.isArray(s.iscedWiseEnrollment.detailedCategories.values)) {
                    s.iscedWiseEnrollment.detailedCategories.values = s.iscedWiseEnrollment.detailedCategories.values.map(v => Math.round((v || 0) * scale));
                }
            }
            if (s.yearWiseEnrollment) {
                s.yearWiseEnrollment.total = Math.round((s.yearWiseEnrollment.total || 0) * scale);
                if (Array.isArray(s.yearWiseEnrollment.trend)) {
                    s.yearWiseEnrollment.trend = s.yearWiseEnrollment.trend.map(v => Math.round((v || 0) * scale));
                }
                if (s.yearWiseEnrollment.provinceWise) {
                    const pw = s.yearWiseEnrollment.provinceWise;
                    DASHBOARD_PROVINCE_ORDER.forEach(prov => {
                        if (pw[prov] && Array.isArray(pw[prov])) {
                            pw[prov] = pw[prov].map(v => Math.round((v || 0) * scale));
                        }
                    });
                }
            }

            // Scale top-level arrays used by charts/tables
            if (Array.isArray(this.filteredData.genderWise)) {
                this.filteredData.genderWise.forEach(item => {
                    item.male = Math.round((item.male || 0) * scale);
                    item.female = Math.round((item.female || 0) * scale);
                    item.disability = Math.round((item.disability || 0) * scale);
                    item.trans = Math.round((item.trans || 0) * scale);
                });
            }
            if (Array.isArray(this.filteredData.streamWise)) {
                this.filteredData.streamWise.forEach(item => {
                    item.cbta = Math.round((item.cbta || 0) * scale);
                    item.rpl = Math.round((item.rpl || 0) * scale);
                });
            }
            if (Array.isArray(this.filteredData.assessorsByProvince)) {
                this.filteredData.assessorsByProvince.forEach(p => { p.count = Math.round((p.count || 0) * scale); });
            }
            if (Array.isArray(this.filteredData.convenorsByProvince)) {
                this.filteredData.convenorsByProvince.forEach(p => { p.count = Math.round((p.count || 0) * scale); });
            }
            if (this.filteredData.enrollmentDistribution) {
                this.filteredData.enrollmentDistribution.cbta = Math.round((this.filteredData.enrollmentDistribution.cbta || 0) * scale);
                this.filteredData.enrollmentDistribution.rpl = Math.round((this.filteredData.enrollmentDistribution.rpl || 0) * scale);
            }
            if (this.filteredData.ageDistribution && Array.isArray(this.filteredData.ageDistribution.values)) {
                this.filteredData.ageDistribution.values = this.filteredData.ageDistribution.values.map(v => Math.round((v || 0) * scale));
                if (Array.isArray(this.filteredData.ageDistribution.counts)) {
                    this.filteredData.ageDistribution.counts = this.filteredData.ageDistribution.counts.map(v => Math.round((v || 0) * scale));
                }
            }
            if (this.filteredData.districtTop15 && Array.isArray(this.filteredData.districtTop15.values)) {
                this.filteredData.districtTop15.values = this.filteredData.districtTop15.values.map(v => Math.round((v || 0) * scale));
            }
            if (this.filteredData.cbtQualificationTop15 && Array.isArray(this.filteredData.cbtQualificationTop15.values)) {
                this.filteredData.cbtQualificationTop15.values = this.filteredData.cbtQualificationTop15.values.map(v => Math.round((v || 0) * scale));
            }
            if (this.filteredData.rplQualificationTop15 && Array.isArray(this.filteredData.rplQualificationTop15.values)) {
                this.filteredData.rplQualificationTop15.values = this.filteredData.rplQualificationTop15.values.map(v => Math.round((v || 0) * scale));
            }
            if (this.filteredData.qualificationDemandVsEnrollmentTop15) {
                const q = this.filteredData.qualificationDemandVsEnrollmentTop15;
                if (Array.isArray(q.enrolled)) q.enrolled = q.enrolled.map(v => Math.round((v || 0) * scale));
                if (Array.isArray(q.demand)) q.demand = q.demand.map(v => Math.round((v || 0) * scale));
            }
            if (this.filteredData.statusLast30Days) {
                const st = this.filteredData.statusLast30Days;
                if (Array.isArray(st.cbtEnrollment)) st.cbtEnrollment = st.cbtEnrollment.map(v => Math.round((v || 0) * scale));
                if (Array.isArray(st.rplEnrollment)) st.rplEnrollment = st.rplEnrollment.map(v => Math.round((v || 0) * scale));
                if (Array.isArray(st.modularAssessment)) st.modularAssessment = st.modularAssessment.map(v => Math.round((v || 0) * scale));
                if (Array.isArray(st.intgAssessment)) st.intgAssessment = st.intgAssessment.map(v => Math.round((v || 0) * scale));
            }
        }

        filterByStream(stream) {
            // Filter stream-wise data
            if (stream === 'cbta') {
                this.filteredData.streamWise = this.filteredData.streamWise.map(item => ({
                    ...item,
                    rpl: 0
                }));
            } else if (stream === 'rpl') {
                this.filteredData.streamWise = this.filteredData.streamWise.map(item => ({
                    ...item,
                    cbta: 0
                }));
            }
        }

        recalculateTotals() {
            // Recalculate gender distribution from genderWise (after Year + Province + QAB filters)
            const genderWise = this.filteredData.genderWise;
            if (Array.isArray(genderWise) && genderWise.length > 0) {
                const genderTotals = genderWise.reduce((acc, item) => {
                    acc.male += item.male || 0;
                    acc.female += item.female || 0;
                    acc.trans += item.trans || 0;
                    return acc;
                }, { male: 0, female: 0, trans: 0 });
                const total = genderTotals.male + genderTotals.female + genderTotals.trans;
                this.filteredData.genderDistribution = {
                    male: genderTotals.male,
                    female: genderTotals.female,
                    trans: genderTotals.trans,
                    malePercent: total > 0 ? (genderTotals.male / total * 100).toFixed(1) : 0,
                    femalePercent: total > 0 ? (genderTotals.female / total * 100).toFixed(1) : 0,
                    transPercent: total > 0 ? (genderTotals.trans / total * 100).toFixed(2) : 0
                };
            } else {
                this.filteredData.genderDistribution = {
                    male: 0, female: 0, trans: 0,
                    malePercent: 0, femalePercent: 0, transPercent: 0
                };
            }

            // Recalculate enrollment from streamWise (so Stream filter applies to enrollment card and charts)
            const streamWise = this.filteredData.streamWise;
            if (Array.isArray(streamWise)) {
                const cbta = streamWise.reduce((s, i) => s + (Number(i.cbta) || 0), 0);
                const rpl = streamWise.reduce((s, i) => s + (Number(i.rpl) || 0), 0);
                this.filteredData.enrollmentDistribution = { cbta, rpl };
                if (this.filteredData.summary && this.filteredData.summary.enrollment) {
                    this.filteredData.summary.enrollment.total = cbta + rpl;
                }
            }
        }
    }

    // Show full-screen filter loading overlay (whole screen, centered "Updating dashboard...")
    function showFilterLoadingOverlay() {
        const overlay = document.getElementById('filter-loading-overlay');
        if (overlay) {
            overlay.classList.remove('hidden');
            overlay.style.display = 'flex';
            overlay.style.visibility = 'visible';
        }
    }

    // Hide full-screen filter loading overlay
    function hideFilterLoadingOverlay() {
        const overlay = document.getElementById('filter-loading-overlay');
        if (overlay) {
            overlay.classList.add('hidden');
            overlay.style.display = '';
            overlay.style.visibility = '';
        }
    }

    let qabValueToLabel = { all: 'All QABs' };

    // Get filter value: from hidden input (reusable dropdown).
    function getFilterValue(name) {
        const el = document.querySelector('#nvqf-filter-bar input[name="' + name + '"]');
        return el ? (el.value || 'all') : 'all';
    }

    // Set filter value on reusable-dropdown hidden input and sync Alpine display (dispatch input).
    function setFilterInputValue(name, value) {
        const el = document.querySelector('#nvqf-filter-bar input[name="' + name + '"]');
        if (!el) return;
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    // Update the visible filter summary: show only applied filters (e.g. if only year is set, show "Year: 2024"; if year + province, show both).
    function updateFilterSummary() {
        const els = document.querySelectorAll('.nvqf-filter-summary-text');
        if (!els.length) return;
        const yearVal = getFilterValue('filter-year');
        const provinceVal = getFilterValue('filter-province');
        const qabVal = getFilterValue('filter-qab');
        const streamVal = getFilterValue('filter-stream');
        const dateInput = document.getElementById('filter-daterange');
        const dateLabel = (dateInput && dateInput.value && dateInput.value.trim()) ? dateInput.value.trim() : '';
        const provinceLabelMap = { ajk: 'AJK', baluchistan: 'Baluchistan', gb: 'GB', ict: 'ICT', kp: 'KP', fata: 'FATA', punjab: 'Punjab', sindh: 'Sindh' };
        const streamLabelMap = { all: 'All Streams', cbta: 'CBT&A', rpl: 'RPL' };
        const parts = [];
        if (yearVal && yearVal !== 'all') parts.push('Year: ' + yearVal);
        if (provinceVal && provinceVal !== 'all') parts.push('Province: ' + (provinceLabelMap[provinceVal] || provinceVal));
        if (qabVal && qabVal !== 'all') parts.push('QAB: ' + (qabValueToLabel[qabVal] || qabVal));
        if (streamVal && streamVal !== 'all') parts.push('Stream: ' + (streamLabelMap[streamVal] || streamVal));
        if (dateLabel) parts.push('Date: ' + dateLabel);
        const text = parts.length ? parts.join(' · ') : 'No filters applied';
        els.forEach(function(el) { el.textContent = text; });
    }

    // Apply filters
    // Applies all filters cumulatively (AND). Any filter change refreshes the entire dashboard (map, graphs, tables, indicators).
    function applyFilters() {
        const dateRangeInput = document.getElementById('filter-daterange');
        const filterBar = document.getElementById('nvqf-filter-bar');

        if (!filterBar || !dateRangeInput) {
            return; // Elements not ready yet
        }

        // Show full-screen loader when user changes filters (skip on initial load)
        if (!isInitialLoad) {
            if (typeof onComplete === 'function') onComplete();
            showFilterLoadingOverlay();
        }

        activeFilters.year = getFilterValue('filter-year');
        activeFilters.province = getFilterValue('filter-province');
        activeFilters.qab = getFilterValue('filter-qab');
        activeFilters.stream = getFilterValue('filter-stream');
        activeFilters.date = dateRangeInput.value || null;

        // Defer work so the overlay has time to paint (double rAF = one frame to show overlay, then do work)
        function doFilterWork() {
            const filter = new NvqfDashboardFilter(dashboardData);
            filteredData = filter.applyFilters(activeFilters);
            filteredDataAllProvincesForMap = filter.filteredDataAllProvinces || filteredData;

            // Sync Province Map summary with Province filter: show selected province's bar chart/table like when clicking the map
            selectedProvinceForMapSummary = mapFilterProvinceToDashboard(activeFilters.province);
            selectedDistrictForMapSummary = null;
            ensureMapChoroplethForCurrentFilter();
            updateProvinceMapSummaryHeading();
            const showAllBtn = document.getElementById('province-map-summary-show-all');
            if (showAllBtn) showAllBtn.classList.toggle('hidden', !((mapMode === 'provinces' && selectedProvinceForMapSummary) || (mapMode === 'districts' && selectedDistrictForMapSummary)));

            updateAllCharts();
            renderTables();
            updateSummaryCards();
            saveFiltersToUrl();
            updateFilterSummary();

            hideFilterLoadingOverlay();
            if (typeof onComplete === 'function') onComplete();
        }

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                doFilterWork();
            });
        });
    }

    // Reset filters
    function resetFilters() {
        showFilterLoadingOverlay();

        setFilterInputValue('filter-province', 'all');
        setFilterInputValue('filter-year', 'all');
        setFilterInputValue('filter-stream', 'all');
        setFilterInputValue('filter-qab', 'all');
        updateQabDropdownOptions('all');
        const dateRangeEl = document.getElementById('filter-daterange');
        if (dateRangeEl) {
            if (dateRangeEl._flatpickr) {
                dateRangeEl._flatpickr.clear();
            } else if (flatpickrInstance) {
                flatpickrInstance.clear();
            } else {
                dateRangeEl.value = '';
            }
        }
        updateDatePickerBounds('all');

        activeFilters = {
            province: 'all',
            qab: 'all',
            year: 'all',
            stream: 'all',
            date: null
        };
        selectedProvinceForMapSummary = null;
        selectedDistrictForMapSummary = null;

        // Reset to aggregated data from all years
        filteredData = aggregateAllYears(dashboardData);
        filteredDataAllProvincesForMap = JSON.parse(JSON.stringify(filteredData));
        ensureMapChoroplethForCurrentFilter();
        updateAllCharts();
        renderTables();
        updateSummaryCards();
        saveFiltersToUrl();
        updateFilterSummary();

        hideFilterLoadingOverlay();
    }

    // Save filters to URL (optionally date)
    function saveFiltersToUrl() {
        const params = new URLSearchParams();
        if (activeFilters.province !== 'all') params.set('province', activeFilters.province);
        if (activeFilters.qab !== 'all') params.set('qab', activeFilters.qab);
        if (activeFilters.year !== 'all') params.set('year', activeFilters.year);
        if (activeFilters.stream !== 'all') params.set('stream', activeFilters.stream);
        if (activeFilters.date) params.set('date', activeFilters.date);
        const newUrl = `${window.location.pathname}?${params.toString()}`;
        window.history.pushState({}, '', newUrl);
    }

    // Load filters from URL
    function loadFiltersFromUrl() {
        const params = new URLSearchParams(window.location.search);
        if (params.has('province')) {
            setFilterInputValue('filter-province', params.get('province'));
            activeFilters.province = params.get('province');
        }
        updateQabDropdownOptions(activeFilters.province || 'all');
        if (params.has('qab')) {
            const desired = params.get('qab');
            const hasDesired = desired && qabValueToLabel && Object.prototype.hasOwnProperty.call(qabValueToLabel, desired);
            setFilterInputValue('filter-qab', hasDesired ? desired : 'all');
            activeFilters.qab = hasDesired ? desired : 'all';
        }
        if (params.has('year')) {
            const yearVal = params.get('year');
            setFilterInputValue('filter-year', yearVal);
            activeFilters.year = yearVal;
            updateDatePickerBounds(yearVal);
        }
        if (params.has('stream')) {
            setFilterInputValue('filter-stream', params.get('stream'));
            activeFilters.stream = params.get('stream');
        }
        if (params.has('date') && flatpickrInstance) {
            const dateStr = params.get('date');
            const d = new Date(dateStr);
            if (!isNaN(d.getTime())) {
                flatpickrInstance.setDate(dateStr, true);
                activeFilters.date = dateStr;
            }
        }

        if (params.has('province') || params.has('qab') || params.has('year') || params.has('stream') || params.has('date')) {
            applyFilters();
        }
    }

    // Initialize all charts
    // Helper function to safely initialize charts with error handling
    function safeChartInit(initFunction, chartName) {
        try {
            initFunction();
        } catch (error) {
            console.warn(`Failed to initialize ${chartName || 'chart'}:`, error);
        }
    }

    // Helper function to validate and clean series data for charts
    function validateSeriesData(data) {
        if (!Array.isArray(data)) {
            return [];
        }
        return data.map(val => {
            const num = parseFloat(val);
            return isNaN(num) || !isFinite(num) ? 0 : num;
        }).filter(val => val >= 0);
    }

    // Sanitize series data for ApexCharts (preserves length; invalid/undefined become 0 to avoid PathArray errors)
    function sanitizeSeriesData(arr) {
        if (!Array.isArray(arr)) return [0];
        return arr.map(v => {
            const n = parseFloat(v);
            return (typeof n === 'number' && !isNaN(n) && isFinite(n)) ? n : 0;
        });
    }

    /** Apex chart container must still be in the document before updateOptions/render (avoids "Element not found"). */
    function isApexChartDomAlive(chart) {
        if (!chart || typeof chart.updateOptions !== 'function') return false;
        const el = chart.el;
        if (!el || !document.body) return false;
        if (typeof el.isConnected === 'boolean' && !el.isConnected) return false;
        return document.body.contains(el);
    }

    function safeUpdateApexOptions(chart, opts) {
        if (!isApexChartDomAlive(chart)) return false;
        try {
            chart.updateOptions(opts);
            return true;
        } catch (_) {
            return false;
        }
    }

    /** Run Apex updateSeries/render/etc. only when chart DOM is still mounted (avoids querySelectorAll on undefined). */
    function safeApexRun(chart, fn) {
        if (!chart || typeof fn !== 'function') return false;
        if (!isApexChartDomAlive(chart)) return false;
        try {
            fn(chart);
            return true;
        } catch (_) {
            return false;
        }
    }

    function formatTrendBadge(pct) {
        if (pct == null || pct === undefined || isNaN(pct)) return '';
        const n = parseFloat(pct);
        const sign = n > 0 ? '\u2191' : n < 0 ? '\u2193' : '';
        return sign + ' ' + Math.abs(n).toFixed(1) + '%';
    }

    // Helper function to validate pie chart data
    function validatePieChartData(series, labels) {
        if (!Array.isArray(series) || !Array.isArray(labels)) {
            return { series: [], labels: [] };
        }
        
        const validated = series.map((val, idx) => {
            const num = parseFloat(val);
            const isValid = !isNaN(num) && isFinite(num) && num >= 0;
            return {
                value: isValid ? num : 0,
                label: labels[idx] || `Item ${idx + 1}`,
                valid: isValid
            };
        }).filter(item => item.value > 0 || item.valid);
        
        return {
            series: validated.map(item => item.value),
            labels: validated.map(item => item.label)
        };
    }

    function initializeAllCharts() {
        safeChartInit(initializeYearWiseEnrollmentChart, 'Year Wise Enrollment');
        safeChartInit(initializeEnrollmentDistributionChart, 'Enrollment Distribution');
        safeChartInit(initializeGenderDistributionChart, 'Gender Distribution');
        safeChartInit(initializeProvinceInstitutesAssessorsConvenorsChart, 'Province Institutes Assessors Convenors');
        safeChartInit(initializeAgeDistributionChart, 'Age Distribution');
        safeChartInit(initializeDistrictTop15Chart, 'District Top 15');
        safeChartInit(initializeCbtQualificationTop15Chart, 'CBT Qualification Top 15');
        safeChartInit(initializeRplQualificationTop15Chart, 'RPL Qualification Top 15');
        safeChartInit(initializeQualificationDemandEnrollmentChart, 'Qualification Demand vs Enrollment');
        safeChartInit(initializeCbtEnrollmentStatusChart, 'CBT Enrollment Status');
        safeChartInit(initializeRplEnrollmentStatusChart, 'RPL Enrollment Status');
        safeChartInit(initializeModularAssessmentStatusChart, 'Modular Assessment Status');
        safeChartInit(initializeIntgAssessmentStatusChart, 'Intg Assessment Status');
        safeChartInit(initializeIscedDetailedChart, 'ISCED Detailed');
        safeChartInit(initializeCbtAssessmentCharts, 'CBT Assessment');
        safeChartInit(initializeRplAssessmentCharts, 'RPL Assessment');
        safeChartInit(initializeCertificatesOverviewChart, 'Certificates Overview');
        safeChartInit(initializeGenderCompletionCharts, 'Gender Completion');
        safeChartInit(initializeSparklineCharts, 'Sparkline Charts');
    }

    // Year Wise Enrollment: same line chart; when province selected, series = districts (year-wise derived from province share)
    function getYearWiseEnrollmentDistrictView() {
        const provinceName = mapFilterProvinceToDashboard(activeFilters.province);
        if (!provinceName) return null;
        const arr = filteredData.enrollmentByDistrict && filteredData.enrollmentByDistrict[provinceName];
        return Array.isArray(arr) && arr.length > 0 ? { provinceName, districts: arr } : null;
    }

    // Build year-wise data for districts: same years as province, values = province year-wise * (district share)
    function getYearWiseEnrollmentDataForDistricts(provinceName, districtList) {
        const raw = filteredData.summary?.yearWiseEnrollment?.provinceWise || {};
        const effectiveYear = getEffectiveYearForCharts();
        const provinceData = getYearWiseEnrollment2024To2026(raw, effectiveYear);
        const years = provinceData.years || [];
        if (!years.length) return { years: [], series: [] };
        const provinceTotals = years.map((_, i) => (provinceData[provinceName] && provinceData[provinceName][i] != null) ? Number(provinceData[provinceName][i]) : 0);
        const districtTotalSum = districtList.reduce((s, d) => s + Number(d.count || 0), 0);
        if (districtTotalSum <= 0) return { years, series: districtList.map(d => ({ name: d.district || d.name || '', data: years.map(() => 0) })) };
        const series = districtList.map(d => {
            const name = d.district || d.name || '';
            const share = Number(d.count || 0) / districtTotalSum;
            const data = provinceTotals.map(provVal => Math.round(provVal * share));
            return { name, data: sanitizeSeriesData(data) };
        });
        return { years, series };
    }

    function initializeYearWiseEnrollmentChart() {
        const chartElement = document.querySelector("#year-wise-enrollment-chart");
        if (!chartElement) return;

        const districtView = getYearWiseEnrollmentDistrictView();
        let data;
        let series;
        let colors;

        if (districtView) {
            const chartData = getYearWiseEnrollmentDataForDistricts(districtView.provinceName, districtView.districts);
            data = { years: chartData.years };
            series = chartData.series.filter(s => s.data.length > 0);
            colors = getActivePalette().slice(0, Math.max(series.length, 8));
        } else {
            const raw = filteredData.summary?.yearWiseEnrollment?.provinceWise || {};
            const effectiveYear = getEffectiveYearForCharts();
            data = getYearWiseEnrollment2024To2026(raw, effectiveYear);
            if (!data.years || !data.years.length) return;
            series = DASHBOARD_PROVINCE_ORDER.map(province => ({
                name: province,
                data: sanitizeSeriesData(data[province] || [])
            })).filter(s => s.data.length > 0);
            colors = getActivePalette().slice(0, 8);
        }

        if (!data.years || !data.years.length || !series.length) return;

        const options = {
            chart: {
                type: 'line',
                height: 300,
                toolbar: { show: false },
                dropShadow: { enabled: true, enabledOnSeries: undefined, top: 10, left: 0, blur: 1, color: ["rgba(0, 0, 0, 0.1)"], opacity: 0.3 }
            },
            series: series,
            colors: colors,
            stroke: { width: [2, 2, 2, 2, 2, 2, 2], curve: 'smooth' },
            grid: { show: true, borderColor: 'rgba(119, 119, 142, 0.1)', strokeDashArray: 4 },
            dataLabels: { enabled: false },
            legend: { show: true, position: 'top', horizontalAlign: 'center', fontWeight: 600, fontSize: '11px', labels: { colors: '#74767c' }, markers: { strokeWidth: 0, size: 4, shape: 'circle', radius: 12 } },
            xaxis: {
                categories: data.years,
                axisBorder: { show: true, color: 'rgba(119, 119, 142, 0.05)' },
                axisTicks: { show: true, borderType: 'solid', color: 'rgba(119, 119, 142, 0.05)', width: 6 },
                labels: { style: { colors: '#8c9097', fontSize: '11px', fontWeight: 600 } }
            },
            yaxis: {
                title: { text: 'Enrollment', style: { color: '#adb5be', fontSize: '14px', fontFamily: 'poppins, sans-serif', fontWeight: 600 } },
                labels: { style: { colors: '#8c9097', fontSize: '11px', fontWeight: 600 }, formatter: function(val) { return val.toLocaleString(); } }
            },
            tooltip: { shared: true, intersect: false, y: { formatter: function(val) { return val.toLocaleString() + ' enrollments'; } } }
        };

        try {
            if (chartInstances.yearWiseEnrollmentChart) chartInstances.yearWiseEnrollmentChart.destroy();
            chartInstances.yearWiseEnrollmentChart = new ApexCharts(chartElement, options);
            chartInstances.yearWiseEnrollmentChart.render();
        } catch (error) {
            console.warn('Failed to initialize Year Wise Enrollment chart:', error);
        }
    }

    // Gender Distribution Donut Chart
    function initializeGenderDistributionChart() {
        const chartEl = document.querySelector("#gender-distribution-chart");
        if (!chartEl) return;
        const data = filteredData.genderDistribution || {};
        const options = {
            series: [parseFloat(data.malePercent) || 0, parseFloat(data.femalePercent) || 0, parseFloat(data.transPercent) || 0],
            chart: {
                type: 'donut',
                height: 280,
            },
            labels: ['Male', 'Female', 'Trans'],
            colors: getActivePalette().slice(0, 8),
            legend: {
                position: 'bottom',
                fontSize: '12px',
                markers: {
                    size: 4
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return val.toFixed(1) + '%';
                },
                dropShadow: {
                    enabled: false
                }
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                formatter: function(w) {
                                    const total = (data.male || 0) + (data.female || 0) + (data.trans || 0);
                                    return total.toLocaleString();
                                }
                            }
                        }
                    }
                }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: { height: 250 },
                    legend: { position: 'bottom' }
                }
            }]
        };

        chartInstances.genderChart = new ApexCharts(chartEl, options);
        chartInstances.genderChart.render();
    }

    // Age Distribution Pie Chart
    function initializeAgeDistributionChart() {
        const data = filteredData.ageDistribution || { labels: [], values: [] };
        const options = {
            series: sanitizeSeriesData(data.values || []),
            chart: {
                height: 280,
                type: 'pie',
            },
            colors: getActivePalette().slice(0, 8),
            labels: data.labels,
            legend: {
                position: 'bottom',
                fontSize: '12px',
                markers: {
                    size: 4
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return val.toFixed(1) + '%';
                },
                dropShadow: {
                    enabled: false
                }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: { height: 250 },
                    legend: { position: 'bottom' }
                }
            }]
        };

        const ageEl = document.querySelector("#age-distribution-chart");
        if (!ageEl) return;
        if (chartInstances.ageChart) {
            try { chartInstances.ageChart.destroy(); } catch (_) {}
            chartInstances.ageChart = null;
        }
        chartInstances.ageChart = new ApexCharts(ageEl, options);
        chartInstances.ageChart.render();
    }

    // District Top 15 Horizontal Bar Chart
    function initializeDistrictTop15Chart() {
        const data = filteredData.districtTop15 || { labels: [], values: [] };
        const options = {
            series: [{
                name: 'Enrollment',
                data: sanitizeSeriesData(data.values || [])
            }],
            chart: {
                type: 'bar',
                height: 400,
                toolbar: {
                    show: false
                }
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true,
                    barHeight: '70%',
                    distributed: false
                }
            },
            colors: [getActivePalette()[0]],
            grid: {
                borderColor: '#e0e6ed',
                strokeDashArray: 3,
                padding: { top: 10, right: 50, bottom: 0, left: 10 }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return typeof val === 'number' ? val.toLocaleString() : val;
                },
                style: {
                    fontSize: '10px',
                    colors: ['#111827'],
                    fontWeight: 600
                },
                offsetX: 10
            },
            stroke: {
                show: true,
                width: 1,
                colors: ['#ffffff']
            },
            xaxis: {
                categories: data.labels,
                labels: {
                    style: {
                        colors: '#8c9097',
                        fontSize: '11px',
                        fontWeight: 600
                    },
                    formatter: function(val) {
                        return val.toLocaleString();
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        colors: '#8c9097',
                        fontSize: '11px',
                        fontWeight: 600
                    }
                }
            },
            tooltip: {
                y: {
                    formatter: function(val) {
                        return val.toLocaleString() + ' enrollments';
                    }
                }
            }
        };

        const districtEl = document.querySelector("#district-top15-chart");
        if (!districtEl) return;
        if (chartInstances.districtChart) {
            try { chartInstances.districtChart.destroy(); } catch (_) {}
            chartInstances.districtChart = null;
        }
        chartInstances.districtChart = new ApexCharts(districtEl, options);
        chartInstances.districtChart.render();
    }

    // CBT Qualification Top 15 Horizontal Bar Chart
    function initializeCbtQualificationTop15Chart() {
        const data = filteredData.cbtQualificationTop15 || { labels: [], values: [] };
        const options = {
            series: [{
                name: 'Enrollment',
                data: sanitizeSeriesData(data.values || [])
            }],
            chart: {
                type: 'bar',
                height: 400,
                toolbar: {
                    show: false
                }
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true,
                    barHeight: '70%'
                }
            },
            colors: [getActivePalette()[5] || getActivePalette()[0]],
            grid: {
                borderColor: '#e0e6ed',
                strokeDashArray: 3,
                padding: { top: 10, right: 50, bottom: 0, left: 10 }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return typeof val === 'number' ? val.toLocaleString() : val;
                },
                style: {
                    fontSize: '10px',
                    colors: ['#111827'],
                    fontWeight: 600
                },
                offsetX: 10
            },
            stroke: {
                show: true,
                width: 1,
                colors: ['#ffffff']
            },
            xaxis: {
                categories: data.labels,
                labels: {
                    style: {
                        colors: '#8c9097',
                        fontSize: '11px',
                        fontWeight: 600
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        colors: '#8c9097',
                        fontSize: '11px',
                        fontWeight: 600
                    },
                    formatter: function(val) {
                        return typeof val === 'number' ? val.toLocaleString() : val;
                    }
                }
            },
            tooltip: {
                y: {
                    formatter: function(val) {
                        return val.toLocaleString() + ' enrollments';
                    }
                }
            }
        };

        const cbtQualEl = document.querySelector("#cbt-qualification-top15-chart");
        if (!cbtQualEl) return;
        if (chartInstances.cbtQualChart) {
            try { chartInstances.cbtQualChart.destroy(); } catch (_) {}
            chartInstances.cbtQualChart = null;
        }
        chartInstances.cbtQualChart = new ApexCharts(cbtQualEl, options);
        chartInstances.cbtQualChart.render();
    }

    // RPL Qualification Top 15 Horizontal Bar Chart
    function initializeRplQualificationTop15Chart() {
        const data = filteredData.rplQualificationTop15 || { labels: [], values: [] };
        const options = {
            series: [{
                name: 'Enrollment',
                data: sanitizeSeriesData(data.values || [])
            }],
            chart: {
                type: 'bar',
                height: 400,
                toolbar: {
                    show: false
                }
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true,
                    barHeight: '70%'
                }
            },
            colors: [getActivePalette()[2] || getActivePalette()[0]],
            grid: {
                borderColor: '#e0e6ed',
                strokeDashArray: 3,
                padding: { top: 10, right: 50, bottom: 0, left: 10 }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return typeof val === 'number' ? val.toLocaleString() : val;
                },
                style: {
                    fontSize: '10px',
                    colors: ['#111827'],
                    fontWeight: 600
                },
                offsetX: 10
            },
            stroke: {
                show: true,
                width: 1,
                colors: ['#ffffff']
            },
            xaxis: {
                categories: data.labels,
                labels: {
                    style: {
                        colors: '#8c9097',
                        fontSize: '11px',
                        fontWeight: 600
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        colors: '#8c9097',
                        fontSize: '11px',
                        fontWeight: 600
                    }
                }
            },
            tooltip: {
                y: {
                    formatter: function(val) {
                        return val.toLocaleString() + ' enrollments';
                    }
                }
            }
        };

        const rplQualEl = document.querySelector("#rpl-qualification-top15-chart");
        if (!rplQualEl) return;
        if (chartInstances.rplQualChart) {
            try { chartInstances.rplQualChart.destroy(); } catch (_) {}
            chartInstances.rplQualChart = null;
        }
        chartInstances.rplQualChart = new ApexCharts(rplQualEl, options);
        chartInstances.rplQualChart.render();
    }

    // Qualification Demand vs Enrollment (Vertical diverging bar chart)
    function initializeQualificationDemandEnrollmentChart() {
        const chartEl = document.querySelector("#qualification-demand-enrollment-chart");
        const emptyEl = document.getElementById('qualification-demand-enrollment-empty');
        if (!chartEl) return;

        const data = filteredData.qualificationDemandVsEnrollmentTop15 || { labels: [], enrolled: [], demand: [] };
        const labels = data.labels || [];
        const enrolled = sanitizeSeriesData(data.enrolled || []);
        const demandAbs = sanitizeSeriesData(data.demand || []).map(v => Math.abs(v));
        const demandNeg = demandAbs.map(v => -v);
        const palette = getActivePalette();

        if (!labels.length) {
            if (emptyEl) emptyEl.classList.remove('hidden');
            return;
        }
        if (emptyEl) emptyEl.classList.add('hidden');

        // Per-qualification coloring from palette:
        // - Enrollment bars use palette[1]; oversupply uses palette[4] or palette[2]
        const enrolledColor = palette[1] || '#0ea5e9';
        const oversupplyColor = palette[4] || palette[2] || palette[1] || '#ef4444';
        const enrolledSeriesData = labels.map((label, i) => ({
            x: label,
            y: enrolled[i] ?? 0,
            fillColor: (enrolled[i] ?? 0) > (demandAbs[i] ?? 0) ? oversupplyColor : enrolledColor
        }));
        const demandSeriesData = labels.map((label, i) => ({
            x: label,
            y: demandNeg[i] ?? 0
        }));

        const options = {
            series: [
                { name: 'Industry Demand', data: demandSeriesData },
                { name: 'Enrolled', data: enrolledSeriesData },
            ],
            chart: {
                type: 'bar',
                height: 420,
                toolbar: { show: false }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    borderRadius: 4
                }
            },
            colors: getActivePalette().slice(0, 2),
            dataLabels: { enabled: false },
            stroke: { show: true, width: 1, colors: ['transparent'] },
            grid: {
                borderColor: '#e0e6ed',
                strokeDashArray: 3,
                padding: { top: 10, right: 10, bottom: 0, left: 10 }
            },
            xaxis: {
                categories: labels,
                labels: {
                    rotate: -45,
                    trim: true,
                    style: { colors: '#8c9097', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                labels: {
                    style: { colors: '#8c9097', fontSize: '11px', fontWeight: 600 },
                    formatter: function(val) {
                        // keep sign on axis (negative below 0), but format magnitude nicely
                        const n = typeof val === 'number' ? val : parseFloat(val);
                        if (isNaN(n)) return val;
                        return n.toLocaleString();
                    }
                },
                title: {
                    text: 'Demand (−) vs Enrollment (+)',
                    style: { fontSize: '12px', fontWeight: 600, color: '#8c9097' }
                }
            },
            annotations: {
                yaxis: [{
                    y: 0,
                    borderColor: '#9ca3af',
                    strokeDashArray: 2
                }]
            },
            tooltip: {
                shared: true,
                intersect: false,
                custom: function({ series, dataPointIndex, w }) {
                    const pal = getActivePalette();
                    const demandColor = pal[0] || '#f97316';
                    const enrolledColorNormal = pal[1] || '#0ea5e9';
                    const oversupplyColor = pal[4] || pal[2] || pal[1] || '#ef4444';
                    const shortageColor = pal[2] || pal[3] || '#16a34a';
                    const balancedColor = '#6b7280';

                    const label = (w?.globals?.labels?.[dataPointIndex]) || (w?.globals?.categoryLabels?.[dataPointIndex]) || '';
                    const demandRaw = (w?.globals?.series?.[0]?.[dataPointIndex]) ?? 0; // negative
                    const enrolledRaw = (w?.globals?.series?.[1]?.[dataPointIndex]) ?? 0; // positive
                    const demand = Math.abs(demandRaw);
                    const enrolledVal = Math.abs(enrolledRaw);
                    const oversupply = demand > 0 && enrolledVal > demand;
                    const enrolledColor = oversupply ? oversupplyColor : enrolledColorNormal;
                    const gap = enrolledVal - demand; // + = oversupply, - = shortage

                    let statusHtml = '';
                    if (demand > 0) {
                        if (gap > 0) statusHtml = `<div style="margin-top:6px;font-weight:600;color:${oversupplyColor}">Oversupply +${gap.toLocaleString()}</div>`;
                        else if (gap < 0) statusHtml = `<div style="margin-top:6px;font-weight:600;color:${shortageColor}">Shortage ${gap.toLocaleString()}</div>`;
                        else statusHtml = `<div style="margin-top:6px;font-weight:600;color:${balancedColor}">Balanced</div>`;
                    }

                    return `
                      <div style="padding:10px 12px;min-width:220px">
                        <div style="font-weight:700;margin-bottom:6px">${label}</div>
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
                          <div style="display:flex;align-items:center;gap:8px">
                            <span style="width:10px;height:10px;border-radius:3px;background:${demandColor};display:inline-block"></span>
                            <span>Industry Demand</span>
                          </div>
                          <span style="font-weight:700">${demand.toLocaleString()}</span>
                        </div>
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:4px">
                          <div style="display:flex;align-items:center;gap:8px">
                            <span style="width:10px;height:10px;border-radius:3px;background:${enrolledColor};display:inline-block"></span>
                            <span>Enrolled</span>
                          </div>
                          <span style="font-weight:700">${enrolledVal.toLocaleString()}</span>
                        </div>
                        ${statusHtml}
                      </div>
                    `;
                }
            },
            legend: {
                show: true,
                position: 'top',
                horizontalAlign: 'left',
                fontSize: '12px',
                fontWeight: 600
            }
        };

        chartInstances.qualificationDemandEnrollmentChart = new ApexCharts(chartEl, options);
        chartInstances.qualificationDemandEnrollmentChart.render();
    }

    // CBT Enrollment Status Area Chart (30 Days)
    function initializeCbtEnrollmentStatusChart() {
        const data = filteredData.statusLast30Days || { labels: [], cbtEnrollment: [] };
        const primary = getActivePalette()[0];
        const options = {
            series: [{
                data: data.cbtEnrollment
            }],
            chart: {
                type: 'area',
                height: 50,
                sparkline: {
                    enabled: true
                },
                dropShadow: {
                    enabled: true,
                    enabledOnSeries: undefined,
                    top: 0,
                    left: 0,
                    blur: 3,
                    color: hexToRgba(primary, 0.4),
                    opacity: 0.4
                }
            },
            stroke: {
                curve: 'straight',
                width: 1
            },
            fill: {
                type: 'gradient',
                gradient: {
                    opacityFrom: 0.5,
                    opacityTo: 0.2,
                    stops: [0, 60],
                    colorStops: [
                        [
                            {
                                offset: 0,
                                color: hexToRgba(primary, 0.1),
                                opacity: 0.3
                            },
                            {
                                offset: 60,
                                color: hexToRgba(primary, 0.1),
                                opacity: 0.3
                            }
                        ]
                    ]
                }
            },
            colors: [primary],
            tooltip: {
                fixed: {
                    enabled: false
                },
                x: {
                    show: false
                },
                y: {
                    title: {
                        formatter: function (seriesName) {
                            return "";
                        }
                    }
                }
            }
        };

        const cbtStatusEl = document.querySelector("#cbt-enrollment-status-chart");
        if (!cbtStatusEl) return;
        if (chartInstances.cbtStatusChart) {
            try { chartInstances.cbtStatusChart.destroy(); } catch (_) {}
            chartInstances.cbtStatusChart = null;
        }
        chartInstances.cbtStatusChart = new ApexCharts(cbtStatusEl, options);
        chartInstances.cbtStatusChart.render();
    }

    // RPL Enrollment Status Area Chart (30 Days)
    function initializeRplEnrollmentStatusChart() {
        const data = filteredData.statusLast30Days || { labels: [], rplEnrollment: [] };
        const palette = getActivePalette();
        const color = palette[1] || palette[0];
        const options = {
            series: [{
                data: sanitizeSeriesData(data.rplEnrollment || [])
            }],
            chart: {
                type: 'area',
                height: 50,
                sparkline: {
                    enabled: true
                },
                dropShadow: {
                    enabled: true,
                    enabledOnSeries: undefined,
                    top: 0,
                    left: 0,
                    blur: 3,
                    color: hexToRgba(color, 0.4),
                    opacity: 0.4
                }
            },
            stroke: {
                curve: 'straight',
                width: 1
            },
            fill: {
                type: 'gradient',
                gradient: {
                    opacityFrom: 0.5,
                    opacityTo: 0.2,
                    stops: [0, 60],
                    colorStops: [
                        [
                            {
                                offset: 0,
                                color: hexToRgba(color, 0.1),
                                opacity: 0.3
                            },
                            {
                                offset: 60,
                                color: hexToRgba(color, 0.1),
                                opacity: 0.3
                            }
                        ]
                    ]
                }
            },
            colors: [color],
            tooltip: {
                fixed: {
                    enabled: false
                },
                x: {
                    show: false
                },
                y: {
                    title: {
                        formatter: function (seriesName) {
                            return "";
                        }
                    }
                }
            }
        };

        const rplStatusEl = document.querySelector("#rpl-enrollment-status-chart");
        if (!rplStatusEl) return;
        if (chartInstances.rplStatusChart) {
            try { chartInstances.rplStatusChart.destroy(); } catch (_) {}
            chartInstances.rplStatusChart = null;
        }
        chartInstances.rplStatusChart = new ApexCharts(rplStatusEl, options);
        chartInstances.rplStatusChart.render();
    }

    // Modular Assessment Status Area Chart (30 Days)
    function initializeModularAssessmentStatusChart() {
        const data = filteredData.statusLast30Days || { labels: [], modularAssessment: [] };
        const palette = getActivePalette();
        const color = palette[2] || palette[0];
        const options = {
            series: [{
                data: sanitizeSeriesData(data.modularAssessment || [])
            }],
            chart: {
                type: 'area',
                height: 50,
                sparkline: {
                    enabled: true
                },
                dropShadow: {
                    enabled: true,
                    enabledOnSeries: undefined,
                    top: 0,
                    left: 0,
                    blur: 3,
                    color: hexToRgba(color, 0.4),
                    opacity: 0.4
                }
            },
            stroke: {
                curve: 'straight',
                width: 1
            },
            fill: {
                type: 'gradient',
                gradient: {
                    opacityFrom: 0.5,
                    opacityTo: 0.2,
                    stops: [0, 60],
                    colorStops: [
                        [
                            {
                                offset: 0,
                                color: hexToRgba(color, 0.1),
                                opacity: 0.3
                            },
                            {
                                offset: 60,
                                color: hexToRgba(color, 0.1),
                                opacity: 0.3
                            }
                        ]
                    ]
                }
            },
            colors: [color],
            tooltip: {
                fixed: {
                    enabled: false
                },
                x: {
                    show: false
                },
                y: {
                    title: {
                        formatter: function (seriesName) {
                            return "";
                        }
                    }
                }
            }
        };

        const modularStatusEl = document.querySelector("#modular-assessment-status-chart");
        if (!modularStatusEl) return;
        if (chartInstances.modularStatusChart) {
            try { chartInstances.modularStatusChart.destroy(); } catch (_) {}
            chartInstances.modularStatusChart = null;
        }
        chartInstances.modularStatusChart = new ApexCharts(modularStatusEl, options);
        chartInstances.modularStatusChart.render();
    }

    // Intg Assessment Status Area Chart (30 Days)
    function initializeIntgAssessmentStatusChart() {
        const data = filteredData.statusLast30Days || { labels: [], intgAssessment: [] };
        const palette = getActivePalette();
        const color = palette[3] || palette[0];
        const options = {
            series: [{
                data: sanitizeSeriesData(data.intgAssessment || [])
            }],
            chart: {
                type: 'area',
                height: 50,
                sparkline: {
                    enabled: true
                },
                dropShadow: {
                    enabled: true,
                    enabledOnSeries: undefined,
                    top: 0,
                    left: 0,
                    blur: 3,
                    color: hexToRgba(color, 0.4),
                    opacity: 0.4
                }
            },
            stroke: {
                curve: 'straight',
                width: 1
            },
            fill: {
                type: 'gradient',
                gradient: {
                    opacityFrom: 0.5,
                    opacityTo: 0.2,
                    stops: [0, 60],
                    colorStops: [
                        [
                            {
                                offset: 0,
                                color: hexToRgba(color, 0.1),
                                opacity: 0.3
                            },
                            {
                                offset: 60,
                                color: hexToRgba(color, 0.1),
                                opacity: 0.3
                            }
                        ]
                    ]
                }
            },
            colors: [color],
            tooltip: {
                fixed: {
                    enabled: false
                },
                x: {
                    show: false
                },
                y: {
                    title: {
                        formatter: function (seriesName) {
                            return "";
                        }
                    }
                }
            }
        };

        const intgStatusEl = document.querySelector("#intg-assessment-status-chart");
        if (!intgStatusEl) return;
        if (chartInstances.intgStatusChart) {
            try { chartInstances.intgStatusChart.destroy(); } catch (_) {}
            chartInstances.intgStatusChart = null;
        }
        chartInstances.intgStatusChart = new ApexCharts(intgStatusEl, options);
        chartInstances.intgStatusChart.render();
    }

    // Enrollment Distribution Donut Chart (CBT&A vs RPL)
    function initializeEnrollmentDistributionChart() {
        const data = filteredData.enrollmentDistribution || { cbta: 0, rpl: 0 };
        const cbta = parseFloat(data.cbta) || 0;
        const rpl = parseFloat(data.rpl) || 0;
        const total = cbta + rpl;
        
        if (total === 0) return;
        
        const enrollmentChartElement = document.querySelector("#enrollment-distribution-chart");
        if (!enrollmentChartElement) return;
        
        const validated = validatePieChartData([cbta, rpl], ['CBT&A', 'RPL']);
        if (validated.series.length === 0) return;
        
        try {
            const options = {
            series: validated.series,
            chart: {
                type: 'donut',
                height: 300,
                toolbar: { show: false }
            },
            labels: ['CBT&A', 'RPL'],
            colors: getActivePalette().slice(0, 2),
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            name: {
                                show: true,
                                fontSize: '14px',
                                fontWeight: 600,
                                color: '#304758'
                            },
                            value: {
                                show: true,
                                fontSize: '20px',
                                fontWeight: 700,
                                color: '#304758',
                                formatter: function(val) {
                                    return val.toLocaleString();
                                }
                            },
                            total: {
                                show: true,
                                label: 'Enrollment',
                                fontSize: '14px',
                                fontWeight: 600,
                                color: '#304758',
                                formatter: function() {
                                    return total.toLocaleString();
                                }
                            }
                        }
                    }
                }
            },
            legend: {
                show: false
            },
            tooltip: {
                y: {
                    formatter: function(val) {
                        const percent = total > 0 ? ((val / total) * 100).toFixed(1) : 0;
                        return val.toLocaleString() + ' (' + percent + '%)';
                    }
                }
            },
            dataLabels: {
                enabled: false
            }
        };
        
            if (chartInstances.enrollmentDistributionChart) {
                chartInstances.enrollmentDistributionChart.destroy();
            }
            chartInstances.enrollmentDistributionChart = new ApexCharts(enrollmentChartElement, options);
            chartInstances.enrollmentDistributionChart.render();
        } catch (error) {
            console.warn('Failed to initialize Enrollment Distribution chart:', error);
        }
        
        // Update title
        const titleElement = document.getElementById('enrollment-distribution-title');
        if (titleElement) {
            titleElement.textContent = `CBT&A(${data.cbta.toLocaleString()}) / RPL(${data.rpl.toLocaleString()})`;
        }
    }

    // Grouped bar chart: Institutes, Assessors & Convenors by Province (same style as apex-bar-charts Grouped Bar)
    function initializeProvinceInstitutesAssessorsConvenorsChart() {
        const instituteBreakdown = filteredData.summary?.instituteProvinceWise?.breakdown || [];
        const assessorsData = filteredData.assessorsByProvince || [];
        const convenorsData = filteredData.convenorsByProvince || [];

        const allProvinces = [...new Set([
            ...instituteBreakdown.map(i => i.province),
            ...assessorsData.map(i => i.province),
            ...convenorsData.map(i => i.province)
        ])].sort();

        const instituteByProvince = Object.fromEntries(instituteBreakdown.map(i => [i.province, i.count]));
        const assessorByProvince = Object.fromEntries(assessorsData.map(i => [i.province, i.count]));
        const convenorByProvince = Object.fromEntries(convenorsData.map(i => [i.province, i.count]));

        const instituteSeries = allProvinces.map(p => instituteByProvince[p] ?? 0);
        const assessorSeries = allProvinces.map(p => assessorByProvince[p] ?? 0);
        const convenorSeries = allProvinces.map(p => convenorByProvince[p] ?? 0);

        const options = {
            series: [
                { name: 'Institutes', data: sanitizeSeriesData(instituteSeries) },
                { name: 'Assessors', data: sanitizeSeriesData(assessorSeries) },
                { name: 'Convenors', data: sanitizeSeriesData(convenorSeries) }
            ],
            chart: {
                type: 'bar',
                height: 500,
                toolbar: { show: false }
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true,
                    barHeight: '70%',
                    dataLabels: {
                        position: 'top'
                    }
                }
            },
            grid: {
                borderColor: '#f2f5f7',
                strokeDashArray: 3,
                padding: { top: 10, right: 10, bottom: 0, left: 10 }
            },
            colors: getActivePalette().slice(0, 3),
            legend: { show: false },
            dataLabels: {
                enabled: true,
                offsetX: 10,
                formatter: function(val) {
                    return typeof val === 'number' && val > 0 ? val.toLocaleString() : '';
                },
                style: {
                    fontSize: '10px',
                    colors: ['#374151']
                }
            },
            stroke: {
                show: true,
                width: 1,
                colors: ['#fff']
            },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: function(val, opts) {
                        const names = { 0: 'Institutes', 1: 'Assessors', 2: 'Convenors' };
                        const name = names[opts.seriesIndex] || 'count';
                        return val.toLocaleString() + ' ' + name;
                    }
                }
            },
            xaxis: {
                categories: allProvinces,
                labels: {
                    show: true,
                    style: {
                        colors: '#8c9097',
                        fontSize: '11px',
                        fontWeight: 600,
                        cssClass: 'apexcharts-xaxis-label'
                    }
                }
            },
            yaxis: {
                labels: {
                    show: true,
                    style: {
                        colors: '#8c9097',
                        fontSize: '11px',
                        fontWeight: 600,
                        cssClass: 'apexcharts-yaxis-label'
                    }
                }
            },
            legend: {
                show: true,
                position: 'top',
                horizontalAlign: 'left',
                offsetX: 40,
                fontSize: '12px',
                fontWeight: 600
            }
        };

        const chartElement = document.querySelector("#province-institutes-assessors-convenors-chart");
        if (chartElement) {
            chartInstances.provinceInstitutesAssessorsConvenorsChart = new ApexCharts(chartElement, options);
            chartInstances.provinceInstitutesAssessorsConvenorsChart.render();
        }
    }

    // ISCED Detailed Horizontal Bar Chart
    function initializeIscedDetailedChart() {
        const data = filteredData.summary?.iscedWiseEnrollment?.detailedCategories || { labels: [], values: [] };
        
        const options = {
            series: [{
                name: 'Enrollment',
                data: sanitizeSeriesData(data.values || [])
            }],
            chart: {
                type: 'bar',
                height: 500,
                toolbar: { show: false }
            },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true,
                    barHeight: '70%'
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return val.toLocaleString();
                },
                style: {
                    fontSize: '10px',
                    colors: ['#374151']
                },
                offsetX: 10
            },
            xaxis: {
                categories: data.labels || [],
                labels: {
                    style: {
                        colors: '#8c9097',
                        fontSize: '10px',
                        fontWeight: 600
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        fontSize: '11px'
                    },
                    formatter: function(val) {
                        return typeof val === 'number' ? val.toLocaleString() : val;
                    }
                },
                title: {
                    text: 'Enrollment',
                    style: {
                        fontSize: '12px'
                    }
                }
            },
            colors: getActivePalette().slice(0, 1),
            tooltip: {
                y: {
                    formatter: function(val) {
                        return val.toLocaleString() + ' enrollments';
                    }
                }
            },
            grid: {
                borderColor: '#e0e6ed',
                strokeDashArray: 3,
                padding: {
                    top: 10,
                    right: 10,
                    bottom: 0,
                    left: 10
                }
            }
        };

        const chartElement = document.querySelector("#isced-detailed-chart");
        if (chartElement) {
            chartInstances.iscedDetailedChart = new ApexCharts(chartElement, options);
            chartInstances.iscedDetailedChart.render();
        }
    }

    // CBT Assessment Charts (Assessment Status & Certificate Status)
    function initializeCbtAssessmentCharts() {
        const data = filteredData.summary?.cbtAssessment || {};
        
        // Assessment Status Pie Chart (NYC and Absent only; Completed indicator removed)
        if (data.assessmentStatus) {
            const nyc = data.assessmentStatus.nyc || 0;
            const absent = data.assessmentStatus.absent || 0;
            const assessmentSeries = [nyc, absent];
            const assessmentOptions = {
                series: assessmentSeries,
                chart: {
                    type: 'pie',
                    height: 240
                },
                labels: ['NYC', 'Absent'],
                colors: getActivePalette().slice(0, 2),
                legend: {
                    position: 'bottom',
                    fontSize: '11px'
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return val.toFixed(1) + '%';
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return val.toLocaleString();
                        }
                    }
                }
            };

            const assessmentChartElement = document.querySelector("#cbt-assessment-status-chart");
            if (assessmentChartElement) {
                try {
                    if (chartInstances.cbtAssessmentStatusChart) {
                        chartInstances.cbtAssessmentStatusChart.destroy();
                    }
                    chartInstances.cbtAssessmentStatusChart = new ApexCharts(assessmentChartElement, assessmentOptions);
                    chartInstances.cbtAssessmentStatusChart.render();
                } catch (error) {
                    console.warn('Failed to initialize CBT Assessment Status chart:', error);
                }
            }
        }

        // Certificate Status Pie Chart
        if (data.certificateStatus) {
            const certAssigned = data.certificateStatus.assigned || 0;
            const certTotal = data.certificateStatus.issued + data.certificateStatus.pending + certAssigned;
            const issuedPercent = certTotal > 0 ? (data.certificateStatus.issued / certTotal) * 100 : 0;
            const pendingPercent = certTotal > 0 ? (data.certificateStatus.pending / certTotal) * 100 : 0;
            const assignedPercent = certTotal > 0 ? (certAssigned / certTotal) * 100 : 0;
            const certOptions = {
                series: [
                    issuedPercent,
                    pendingPercent,
                    assignedPercent
                ],
                chart: {
                    type: 'pie',
                    height: 240
                },
                labels: ['Issued', 'Pending', 'Assigned'],
                colors: getActivePalette().slice(0, 3),
                legend: {
                    position: 'bottom',
                    fontSize: '11px'
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return val.toFixed(1) + '%';
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return val.toLocaleString();
                        }
                    }
                }
            };

            const certChartElement = document.querySelector("#cbt-certificate-status-chart");
            if (certChartElement) {
                try {
                    if (chartInstances.cbtCertificateStatusChart) {
                        chartInstances.cbtCertificateStatusChart.destroy();
                    }
                    chartInstances.cbtCertificateStatusChart = new ApexCharts(certChartElement, certOptions);
                    chartInstances.cbtCertificateStatusChart.render();
                } catch (error) {
                    console.warn('Failed to initialize CBT Certificate Status chart:', error);
                }
            }
        }
    }

    // RPL Assessment Charts (Assessment Status & Certificate Status)
    function initializeRplAssessmentCharts() {
        const data = filteredData.summary?.rplAssessment || {};
        
        // Assessment Status Pie Chart (NYC and Absent only; Completed indicator removed)
        if (data.assessmentStatus) {
            const nyc = data.assessmentStatus.nyc || 0;
            const absent = data.assessmentStatus.absent || 0;
            const assessmentSeries = [nyc, absent];
            const assessmentOptions = {
                series: assessmentSeries,
                chart: {
                    type: 'pie',
                    height: 240
                },
                labels: ['NYC', 'Absent'],
                colors: getActivePalette().slice(0, 2),
                legend: {
                    position: 'bottom',
                    fontSize: '11px'
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return val.toFixed(1) + '%';
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return val.toLocaleString();
                        }
                    }
                }
            };

            const assessmentChartElement = document.querySelector("#rpl-assessment-status-chart");
            if (assessmentChartElement) {
                try {
                    if (chartInstances.rplAssessmentStatusChart) {
                        chartInstances.rplAssessmentStatusChart.destroy();
                    }
                    chartInstances.rplAssessmentStatusChart = new ApexCharts(assessmentChartElement, assessmentOptions);
                    chartInstances.rplAssessmentStatusChart.render();
                } catch (error) {
                    console.warn('Failed to initialize RPL Assessment Status chart:', error);
                }
            }
        }

        // Certificate Status Pie Chart
        if (data.certificateStatus) {
            const certAssigned = data.certificateStatus.assigned || 0;
            const certTotal = data.certificateStatus.issued + data.certificateStatus.pending + certAssigned;
            const issuedPercent = certTotal > 0 ? (data.certificateStatus.issued / certTotal) * 100 : 0;
            const pendingPercent = certTotal > 0 ? (data.certificateStatus.pending / certTotal) * 100 : 0;
            const assignedPercent = certTotal > 0 ? (certAssigned / certTotal) * 100 : 0;
            const certOptions = {
                series: [
                    issuedPercent,
                    pendingPercent,
                    assignedPercent
                ],
                chart: {
                    type: 'pie',
                    height: 240
                },
                labels: ['Issued', 'Pending', 'Assigned'],
                colors: getActivePalette().slice(0, 3),
                legend: {
                    position: 'bottom',
                    fontSize: '11px'
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return val.toFixed(1) + '%';
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return val.toLocaleString();
                        }
                    }
                }
            };

            const certChartElement = document.querySelector("#rpl-certificate-status-chart");
            if (certChartElement) {
                try {
                    if (chartInstances.rplCertificateStatusChart) {
                        chartInstances.rplCertificateStatusChart.destroy();
                    }
                    chartInstances.rplCertificateStatusChart = new ApexCharts(certChartElement, certOptions);
                    chartInstances.rplCertificateStatusChart.render();
                } catch (error) {
                    console.warn('Failed to initialize RPL Certificate Status chart:', error);
                }
            }
        }
    }

    // Certificates Overview (CBT + RPL combined): Issued vs Pending
    function initializeCertificatesOverviewChart() {
        const cbtCert = filteredData.summary?.cbtAssessment?.certificateStatus || { issued: 0, pending: 0 };
        const rplCert = filteredData.summary?.rplAssessment?.certificateStatus || { issued: 0, pending: 0 };
        const issued = (cbtCert.issued || 0) + (rplCert.issued || 0);
        const pending = (cbtCert.pending || 0) + (rplCert.pending || 0);
        const total = issued + pending;
        const issuedPercent = total > 0 ? (issued / total) * 100 : 0;
        const pendingPercent = total > 0 ? (pending / total) * 100 : 0;

        const options = {
            series: [issuedPercent, pendingPercent],
            chart: {
                type: 'pie',
                height: 240
            },
            labels: ['Issued', 'Pending'],
            colors: getActivePalette().slice(0, 2),
            legend: {
                position: 'bottom',
                fontSize: '11px'
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return val.toFixed(1) + '%';
                }
            },
            tooltip: {
                y: {
                    formatter: function(val, opts) {
                        const num = opts.seriesIndex === 0 ? issued : pending;
                        return num.toLocaleString() + ' (' + val.toFixed(1) + '%)';
                    }
                }
            }
        };

        const el = document.querySelector("#certificates-overview-chart");
        if (el) {
            try {
                if (chartInstances.certificatesOverviewChart) {
                    chartInstances.certificatesOverviewChart.destroy();
                }
                chartInstances.certificatesOverviewChart = new ApexCharts(el, options);
                chartInstances.certificatesOverviewChart.render();
            } catch (error) {
                console.warn('Failed to initialize Certificates Overview chart:', error);
            }
        }
    }

    // Gender Completion Charts (Male% and Female%)
    function initializeGenderCompletionCharts() {
        const data = filteredData.summary?.genderCompletion || {};
        
        // Male% Pie Chart
        if (data.male) {
            const completed = parseFloat(data.male.completed) || 0;
            const nyc = parseFloat(data.male.nyc) || 0;
            const maleTotal = completed + nyc;
            
            if (maleTotal === 0) return;
            
            const maleCompletedPercent = (completed / maleTotal) * 100;
            const maleNycPercent = (nyc / maleTotal) * 100;
            
            const validated = validatePieChartData([maleCompletedPercent, maleNycPercent], ['Completed', 'NYC']);
            if (validated.series.length === 0) return;
            
            const maleOptions = {
                series: validated.series,
                chart: {
                    type: 'pie',
                    height: 250
                },
                labels: validated.labels,
                colors: getActivePalette().slice(0, 2),
                legend: {
                    position: 'bottom',
                    fontSize: '12px'
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return val.toFixed(1) + '%';
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return val.toLocaleString();
                        }
                    }
                }
            };

            const maleChartElement = document.querySelector("#male-completion-chart");
            if (maleChartElement) {
                try {
                    if (chartInstances.maleCompletionChart) {
                        chartInstances.maleCompletionChart.destroy();
                    }
                    chartInstances.maleCompletionChart = new ApexCharts(maleChartElement, maleOptions);
                    chartInstances.maleCompletionChart.render();
                } catch (error) {
                    console.warn('Failed to initialize Male Completion chart:', error);
                }
            }
        }

        // Female% Pie Chart
        if (data.female) {
            const completed = parseFloat(data.female.completed) || 0;
            const nyc = parseFloat(data.female.nyc) || 0;
            const femaleTotal = completed + nyc;
            
            if (femaleTotal === 0) return;
            
            const femaleCompletedPercent = (completed / femaleTotal) * 100;
            const femaleNycPercent = (nyc / femaleTotal) * 100;
            
            const validated = validatePieChartData([femaleCompletedPercent, femaleNycPercent], ['Completed', 'NYC']);
            if (validated.series.length === 0) return;
            
            const femaleOptions = {
                series: validated.series,
                chart: {
                    type: 'pie',
                    height: 250
                },
                labels: validated.labels,
                colors: getActivePalette().slice(0, 2),
                legend: {
                    position: 'bottom',
                    fontSize: '12px'
                },
                dataLabels: {
                    enabled: true,
                    formatter: function(val) {
                        return val.toFixed(1) + '%';
                    }
                },
                tooltip: {
                    y: {
                        formatter: function(val) {
                            return val.toLocaleString();
                        }
                    }
                }
            };

            const femaleChartElement = document.querySelector("#female-completion-chart");
            if (femaleChartElement) {
                try {
                    if (chartInstances.femaleCompletionChart) {
                        chartInstances.femaleCompletionChart.destroy();
                    }
                    chartInstances.femaleCompletionChart = new ApexCharts(femaleChartElement, femaleOptions);
                    chartInstances.femaleCompletionChart.render();
                } catch (error) {
                    console.warn('Failed to initialize Female Completion chart:', error);
                }
            }
        }

        // Disability% Pie Chart (same structure as Male%/Female%: Completed vs NYC)
        const disabilityData = filteredData.summary?.disabilityCompletion || { completed: 1200, nyc: 300 };
        const dCompleted = parseFloat(disabilityData.completed) || 0;
        const dNyc = parseFloat(disabilityData.nyc) || 0;
        const disabilityTotal = dCompleted + dNyc;

        if (disabilityTotal > 0) {
            const disabilityCompletedPercent = (dCompleted / disabilityTotal) * 100;
            const disabilityNycPercent = (dNyc / disabilityTotal) * 100;

            const dValidated = validatePieChartData([disabilityCompletedPercent, disabilityNycPercent], ['Completed', 'NYC']);
            if (dValidated.series.length > 0) {
                const disabilityOptions = {
                    series: dValidated.series,
                    chart: {
                        type: 'pie',
                        height: 250
                    },
                    labels: dValidated.labels,
                    colors: getActivePalette().slice(0, 2),
                    legend: {
                        position: 'bottom',
                        fontSize: '12px'
                    },
                    dataLabels: {
                        enabled: true,
                        formatter: function(val) {
                            return val.toFixed(1) + '%';
                        }
                    },
                    tooltip: {
                        y: {
                            formatter: function(val) {
                                return val.toLocaleString();
                            }
                        }
                    }
                };

                const disabilityChartElement = document.querySelector("#disability-chart");
                if (disabilityChartElement) {
                    try {
                        if (chartInstances.disabilityCompletionChart) {
                            chartInstances.disabilityCompletionChart.destroy();
                        }
                        chartInstances.disabilityCompletionChart = new ApexCharts(disabilityChartElement, disabilityOptions);
                        chartInstances.disabilityCompletionChart.render();
                    } catch (error) {
                        console.warn('Failed to initialize Disability Completion chart:', error);
                    }
                }
            }
        }
    }

    // Initialize Sparkline Charts for Summary Cards
    function initializeSparklineCharts() {
        const summary = filteredData.summary || {};
        
        // Year Wise Enrollment is now a full multi-line chart, not a sparkline

        // ISCED Wise Sparkline - only initialize if element exists
        const iscedSparklineElement = document.querySelector("#sparkline-isced");
        if (iscedSparklineElement && summary.iscedWiseEnrollment && summary.iscedWiseEnrollment.distribution) {
            try {
                const iscedOptions = {
                    series: [{
                        data: sanitizeSeriesData(summary.iscedWiseEnrollment.distribution)
                    }],
                    chart: {
                        type: 'bar',
                        height: 40,
                        sparkline: { enabled: true },
                        toolbar: { show: false }
                    },
                    colors: [getActivePalette()[0]],
                    tooltip: { enabled: false }
                };
                const iscedSparkline = new ApexCharts(iscedSparklineElement, iscedOptions);
                iscedSparkline.render();
            } catch (error) {
                console.warn('Failed to initialize ISCED sparkline chart:', error);
            }
        }
    }

    // Update all charts
    function updateAllCharts() {
        const data = filteredData;
        try {

        // Update Year Wise Enrollment Chart (re-init so chart type switches correctly: bar for district view, line for province view)
        if (document.querySelector("#year-wise-enrollment-chart")) {
            initializeYearWiseEnrollmentChart();
        }

        // Update Enrollment Distribution Chart
        if (chartInstances.enrollmentDistributionChart && data.enrollmentDistribution) {
            const distData = data.enrollmentDistribution;
            const total = distData.cbta + distData.rpl;
            
            if (total > 0) {
                safeApexRun(chartInstances.enrollmentDistributionChart, (c) => { c.updateSeries([distData.cbta, distData.rpl]); });
            }
            
            // Update title
            const titleElement = document.getElementById('enrollment-distribution-title');
            if (titleElement) {
                titleElement.textContent = `CBT&A(${distData.cbta.toLocaleString()}) / RPL(${distData.rpl.toLocaleString()})`;
            }
        }

        // Update Gender Distribution Chart (guard: chart and container must exist to avoid ApexCharts querySelectorAll on undefined)
        try {
            const genderChart = chartInstances.genderChart;
            if (genderChart && data.genderDistribution && document.querySelector("#gender-distribution-chart")) {
                const g = data.genderDistribution;
                const malePct = parseFloat(g.malePercent) || 0;
                const femalePct = parseFloat(g.femalePercent) || 0;
                const transPct = parseFloat(g.transPercent) || 0;
                safeApexRun(genderChart, (c) => { c.updateSeries([malePct, femalePct, transPct]); });
            }
        } catch (err) {
            console.warn('Gender chart update skipped:', err);
        }

        // Update Province Institutes / Assessors / Convenors grouped chart
        if (chartInstances.provinceInstitutesAssessorsConvenorsChart) {
            const instituteBreakdown = data.summary?.instituteProvinceWise?.breakdown || [];
            const assessorsData = data.assessorsByProvince || [];
            const convenorsData = data.convenorsByProvince || [];
            const allProvinces = [...new Set([
                ...instituteBreakdown.map(i => i.province),
                ...assessorsData.map(i => i.province),
                ...convenorsData.map(i => i.province)
            ])].sort();
            const instituteByProvince = Object.fromEntries(instituteBreakdown.map(i => [i.province, i.count]));
            const assessorByProvince = Object.fromEntries(assessorsData.map(i => [i.province, i.count]));
            const convenorByProvince = Object.fromEntries(convenorsData.map(i => [i.province, i.count]));
            safeApexRun(chartInstances.provinceInstitutesAssessorsConvenorsChart, (c) => {
            c.updateSeries([
                { name: 'Institutes', data: sanitizeSeriesData(allProvinces.map(p => instituteByProvince[p] ?? 0)) },
                { name: 'Assessors', data: sanitizeSeriesData(allProvinces.map(p => assessorByProvince[p] ?? 0)) },
                { name: 'Convenors', data: sanitizeSeriesData(allProvinces.map(p => convenorByProvince[p] ?? 0)) }
            ]);
            c.updateOptions({
                xaxis: { categories: allProvinces }
            });
        });
        }

        // Update Province/District Choropleth Map (mode set by filter)
        updateMapChoroplethChart();

        // Update Province Map Summary (Institutes / Assessors / Convenors chart & table)
        updateProvinceMapSummaryChart();
        renderProvinceMapSummaryTable();

        // Update ISCED Detailed Chart
        if (chartInstances.iscedDetailedChart && data.summary?.iscedWiseEnrollment?.detailedCategories) {
            const iscedData = data.summary.iscedWiseEnrollment.detailedCategories;
            safeApexRun(chartInstances.iscedDetailedChart, (c) => { c.updateSeries([{
                data: sanitizeSeriesData(iscedData.values || [])
            }]); });
            safeApexRun(chartInstances.iscedDetailedChart, (c) => { c.updateOptions({
                xaxis: {
                    categories: iscedData.labels
                }
            }); });
        }

        // Update CBT Assessment Charts
        if (data.summary?.cbtAssessment) {
            if (chartInstances.cbtAssessmentStatusChart && data.summary.cbtAssessment.assessmentStatus) {
                const assessmentData = data.summary.cbtAssessment.assessmentStatus;
                safeApexRun(chartInstances.cbtAssessmentStatusChart, (c) => { c.updateSeries([
                    assessmentData.nyc || 0,
                    assessmentData.absent || 0
                ]); });
            }
            if (chartInstances.cbtCertificateStatusChart && data.summary.cbtAssessment.certificateStatus) {
                const certData = data.summary.cbtAssessment.certificateStatus;
                safeApexRun(chartInstances.cbtCertificateStatusChart, (c) => { c.updateSeries([
                    certData.issued,
                    certData.pending
                ]); });
            }
        }

        // Update RPL Assessment Charts
        if (data.summary?.rplAssessment) {
            if (chartInstances.rplAssessmentStatusChart && data.summary.rplAssessment.assessmentStatus) {
                const assessmentData = data.summary.rplAssessment.assessmentStatus;
                safeApexRun(chartInstances.rplAssessmentStatusChart, (c) => { c.updateSeries([
                    assessmentData.nyc || 0,
                    assessmentData.absent || 0
                ]); });
            }
            if (chartInstances.rplCertificateStatusChart && data.summary.rplAssessment.certificateStatus) {
                const certData = data.summary.rplAssessment.certificateStatus;
                const certTotal = certData.issued + certData.pending;
                const issuedPercent = certTotal > 0 ? (certData.issued / certTotal) * 100 : 0;
                const pendingPercent = certTotal > 0 ? (certData.pending / certTotal) * 100 : 0;
                safeApexRun(chartInstances.rplCertificateStatusChart, (c) => { c.updateSeries([
                    issuedPercent,
                    pendingPercent
                ]); });
            }
        }

        // Update Certificates Overview (CBT + RPL combined)
        if (chartInstances.certificatesOverviewChart) {
            const cbtCert = data.summary?.cbtAssessment?.certificateStatus || { issued: 0, pending: 0 };
            const rplCert = data.summary?.rplAssessment?.certificateStatus || { issued: 0, pending: 0 };
            const issued = (cbtCert.issued || 0) + (rplCert.issued || 0);
            const pending = (cbtCert.pending || 0) + (rplCert.pending || 0);
            const total = issued + pending;
            const issuedPercent = total > 0 ? (issued / total) * 100 : 0;
            const pendingPercent = total > 0 ? (pending / total) * 100 : 0;
            safeApexRun(chartInstances.certificatesOverviewChart, (c) => { c.updateSeries([
                issuedPercent,
                pendingPercent
            ]); });
        }

        // Update Gender Completion Charts
        if (data.summary?.genderCompletion) {
            if (chartInstances.maleCompletionChart && data.summary.genderCompletion.male) {
                const maleData = data.summary.genderCompletion.male;
                const maleTotal = maleData.completed + maleData.nyc;
                const maleCompletedPercent = maleTotal > 0 ? (maleData.completed / maleTotal) * 100 : 0;
                const maleNycPercent = maleTotal > 0 ? (maleData.nyc / maleTotal) * 100 : 0;
                safeApexRun(chartInstances.maleCompletionChart, (c) => { c.updateSeries([
                    maleCompletedPercent,
                    maleNycPercent
                ]); });
            }
            if (chartInstances.femaleCompletionChart && data.summary.genderCompletion.female) {
                const femaleData = data.summary.genderCompletion.female;
                const femaleTotal = femaleData.completed + femaleData.nyc;
                const femaleCompletedPercent = femaleTotal > 0 ? (femaleData.completed / femaleTotal) * 100 : 0;
                const femaleNycPercent = femaleTotal > 0 ? (femaleData.nyc / femaleTotal) * 100 : 0;
                safeApexRun(chartInstances.femaleCompletionChart, (c) => { c.updateSeries([
                    femaleCompletedPercent,
                    femaleNycPercent
                ]); });
            }
        }

        // Update Disability% Chart
        if (chartInstances.disabilityCompletionChart && data.summary?.disabilityCompletion) {
            const dData = data.summary.disabilityCompletion;
            const dTotal = (dData.completed || 0) + (dData.nyc || 0);
            if (dTotal > 0) {
                const dCompletedPercent = (dData.completed / dTotal) * 100;
                const dNycPercent = (dData.nyc / dTotal) * 100;
                safeApexRun(chartInstances.disabilityCompletionChart, (c) => { c.updateSeries([dCompletedPercent, dNycPercent]); });
            }
        }

        // Update Age Chart
        if (chartInstances.ageChart && data.ageDistribution) {
            safeApexRun(chartInstances.ageChart, (c) => { c.updateSeries(sanitizeSeriesData(data.ageDistribution.values || [])); });
        }

        // Update District Chart
        if (chartInstances.districtChart && data.districtTop15) {
            safeApexRun(chartInstances.districtChart, (c) => { c.updateSeries([{
                data: sanitizeSeriesData(data.districtTop15.values || [])
            }]); });
            safeApexRun(chartInstances.districtChart, (c) => { c.updateOptions({
                xaxis: { categories: data.districtTop15.labels }
            }); });
        }

        // Update CBT Qualification Chart
        if (chartInstances.cbtQualChart && data.cbtQualificationTop15) {
            safeApexRun(chartInstances.cbtQualChart, (c) => { c.updateSeries([{
                data: sanitizeSeriesData(data.cbtQualificationTop15.values || [])
            }]); });
            safeApexRun(chartInstances.cbtQualChart, (c) => { c.updateOptions({
                xaxis: { categories: data.cbtQualificationTop15.labels }
            }); });
        }

        // Update RPL Qualification Chart
        if (chartInstances.rplQualChart && data.rplQualificationTop15) {
            safeApexRun(chartInstances.rplQualChart, (c) => { c.updateSeries([{
                data: sanitizeSeriesData(data.rplQualificationTop15.values || [])
            }]); });
            safeApexRun(chartInstances.rplQualChart, (c) => { c.updateOptions({
                xaxis: { categories: data.rplQualificationTop15.labels }
            }); });
        }

        // Update Qualification Demand vs Enrollment chart
        if (chartInstances.qualificationDemandEnrollmentChart) {
            const q = data.qualificationDemandVsEnrollmentTop15 || { labels: [], enrolled: [], demand: [] };
            const labels = q.labels || [];
            const enrolled = sanitizeSeriesData(q.enrolled || []);
            const demandAbs = sanitizeSeriesData(q.demand || []).map(v => Math.abs(v));
            const demandNeg = demandAbs.map(v => -v);
            const emptyEl = document.getElementById('qualification-demand-enrollment-empty');

            if (!labels.length) {
                if (emptyEl) emptyEl.classList.remove('hidden');
            } else {
                if (emptyEl) emptyEl.classList.add('hidden');
                const enrolledSeriesData = labels.map((label, i) => ({
                    x: label,
                    y: enrolled[i] ?? 0,
                    fillColor: (enrolled[i] ?? 0) > (demandAbs[i] ?? 0) ? '#ef4444' : '#0ea5e9'
                }));
                const demandSeriesData = labels.map((label, i) => ({
                    x: label,
                    y: (demandNeg[i] ?? 0)
                }));
                safeApexRun(chartInstances.qualificationDemandEnrollmentChart, (c) => { c.updateSeries([
                    { name: 'Industry Demand', data: demandSeriesData },
                    { name: 'Enrolled', data: enrolledSeriesData },
                ]); });
                safeApexRun(chartInstances.qualificationDemandEnrollmentChart, (c) => { c.updateOptions({
                    xaxis: { categories: labels }
                }); });
            }
        }

        // Update Status Charts
        if (data.statusLast30Days) {
            if (chartInstances.cbtStatusChart) {
                safeApexRun(chartInstances.cbtStatusChart, (c) => { c.updateSeries([{
                    data: sanitizeSeriesData(data.statusLast30Days.cbtEnrollment || [])
                }]); });
            }
            if (chartInstances.rplStatusChart) {
                safeApexRun(chartInstances.rplStatusChart, (c) => { c.updateSeries([{
                    data: sanitizeSeriesData(data.statusLast30Days.rplEnrollment || [])
                }]); });
            }
            if (chartInstances.modularStatusChart) {
                safeApexRun(chartInstances.modularStatusChart, (c) => { c.updateSeries([{
                    data: sanitizeSeriesData(data.statusLast30Days.modularAssessment || [])
                }]); });
            }
            if (chartInstances.intgStatusChart) {
                safeApexRun(chartInstances.intgStatusChart, (c) => { c.updateSeries([{
                    data: sanitizeSeriesData(data.statusLast30Days.intgAssessment || [])
                }]); });
            }
        }

        } catch (e) {
            console.warn('updateAllCharts:', e);
        }
    }

    // Render tables
    function renderTables() {
        renderGenderWiseTable();
        renderStreamWiseTable();
        renderProvinceInstitutesAssessorsConvenorsTable();
        renderProvinceMapSummaryTable();
        renderYearWiseEnrollmentTable();
        renderIscedDetailedTable();
        renderDistrictTop15Table();
        renderCbtQualificationTop15Table();
        renderRplQualificationTop15Table();
        renderAgeDistributionTable();
    }

    // Render Year Wise Enrollment table (district view when province selected, else year-wise by province)
    function renderYearWiseEnrollmentTable() {
        const table = document.getElementById('year-wise-enrollment-table');
        const tbody = document.getElementById('year-wise-enrollment-table-body');
        if (!table || !tbody) return;

        const districtView = getYearWiseEnrollmentDistrictView();

        if (districtView) {
            const thead = table.querySelector('thead');
            if (thead) {
                thead.innerHTML = '<tr class="border-b border-defaultborder dark:border-defaultborder/10">' +
                    '<th scope="col">District</th><th scope="col" class="text-end">Enrollment</th></tr>';
            }
            tbody.innerHTML = '';
            districtView.districts.forEach(d => {
                const name = d.district || d.name || '';
                const count = Number(d.count || 0);
                const row = document.createElement('tr');
                row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
                row.innerHTML = `<td class="text-start">${name}</td><td class="text-end">${count.toLocaleString()}</td>`;
                tbody.appendChild(row);
            });
            return;
        }

        const raw = filteredData.summary?.yearWiseEnrollment?.provinceWise || {};
        const effectiveYear = getEffectiveYearForCharts();
        const data = getYearWiseEnrollment2024To2026(raw, effectiveYear);
        const years = data.years || [];

        const thead = table.querySelector('thead');
        if (thead) {
            thead.innerHTML = '<tr class="border-b border-defaultborder dark:border-defaultborder/10">' +
                '<th scope="col">Year</th>' +
                DASHBOARD_PROVINCE_ORDER.map(p => `<th scope="col" class="text-end">${p}</th>`).join('') +
                '<th scope="col" class="text-end">Total</th></tr>';
        }
        tbody.innerHTML = '';

        years.forEach((year, i) => {
            let rowTotal = 0;
            const cells = DASHBOARD_PROVINCE_ORDER.map(province => {
                const val = (data[province] && data[province][i] != null) ? Number(data[province][i]) : 0;
                rowTotal += val;
                return `<td class="text-end">${val.toLocaleString()}</td>`;
            }).join('');
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `<td>${year}</td>${cells}<td class="text-end">${rowTotal.toLocaleString()}</td>`;
            tbody.appendChild(row);
        });
    }

    // Render Institutes, Assessors & Convenors by Province table (same data as chart)
    function renderProvinceInstitutesAssessorsConvenorsTable() {
        const tbody = document.getElementById('province-institutes-assessors-convenors-table-body');
        if (!tbody) return;

        const instituteBreakdown = filteredData.summary?.instituteProvinceWise?.breakdown || [];
        const assessorsData = filteredData.assessorsByProvince || [];
        const convenorsData = filteredData.convenorsByProvince || [];

        const allProvinces = [...new Set([
            ...instituteBreakdown.map(i => i.province),
            ...assessorsData.map(i => i.province),
            ...convenorsData.map(i => i.province)
        ])].sort();

        const instituteByProvince = Object.fromEntries(instituteBreakdown.map(i => [i.province, i.count]));
        const assessorByProvince = Object.fromEntries(assessorsData.map(i => [i.province, i.count]));
        const convenorByProvince = Object.fromEntries(convenorsData.map(i => [i.province, i.count]));

        tbody.innerHTML = '';

        allProvinces.forEach(province => {
            const institutes = instituteByProvince[province] ?? 0;
            const assessors = assessorByProvince[province] ?? 0;
            const convenors = convenorByProvince[province] ?? 0;
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `
                <td class="text-start">${province}</td>
                <td class="text-end">${Number(institutes).toLocaleString()}</td>
                <td class="text-end">${Number(assessors).toLocaleString()}</td>
                <td class="text-end">${Number(convenors).toLocaleString()}</td>
            `;
            tbody.appendChild(row);
        });
    }

    // Render ISCED Wise Enrollment table (labels + values)
    function renderIscedDetailedTable() {
        const tbody = document.getElementById('isced-table-body');
        if (!tbody) return;
        const data = filteredData.summary?.iscedWiseEnrollment?.detailedCategories || { labels: [], values: [] };
        const labels = data.labels || [];
        const values = data.values || [];
        tbody.innerHTML = '';
        labels.forEach((label, i) => {
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `<td class="text-start">${label}</td><td class="text-end">${Number(values[i] ?? 0).toLocaleString()}</td>`;
            tbody.appendChild(row);
        });
    }

    // Render District Top 15 table
    function renderDistrictTop15Table() {
        const tbody = document.getElementById('district-top15-table-body');
        if (!tbody) return;
        const data = filteredData.districtTop15 || { labels: [], values: [] };
        const labels = data.labels || [];
        const values = data.values || [];
        tbody.innerHTML = '';
        labels.forEach((label, i) => {
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `<td class="text-start">${label}</td><td class="text-end">${Number(values[i] ?? 0).toLocaleString()}</td>`;
            tbody.appendChild(row);
        });
    }

    // Render CBT Qualification Top 15 table
    function renderCbtQualificationTop15Table() {
        const tbody = document.getElementById('cbt-qualification-top15-table-body');
        if (!tbody) return;
        const data = filteredData.cbtQualificationTop15 || { labels: [], values: [] };
        const labels = data.labels || [];
        const values = data.values || [];
        tbody.innerHTML = '';
        labels.forEach((label, i) => {
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `<td class="text-start">${label}</td><td class="text-end">${Number(values[i] ?? 0).toLocaleString()}</td>`;
            tbody.appendChild(row);
        });
    }

    // Render RPL Qualification Top 15 table
    function renderRplQualificationTop15Table() {
        const tbody = document.getElementById('rpl-qualification-top15-table-body');
        if (!tbody) return;
        const data = filteredData.rplQualificationTop15 || { labels: [], values: [] };
        const labels = data.labels || [];
        const values = data.values || [];
        tbody.innerHTML = '';
        labels.forEach((label, i) => {
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `<td class="text-start">${label}</td><td class="text-end">${Number(values[i] ?? 0).toLocaleString()}</td>`;
            tbody.appendChild(row);
        });
    }

    // Render Age Distribution table
    function renderAgeDistributionTable() {
        const tbody = document.getElementById('age-distribution-table-body');
        if (!tbody) return;
        const data = filteredData.ageDistribution || { labels: [], values: [], counts: [] };
        const labels = data.labels || [];
        const counts = data.counts || [];
        tbody.innerHTML = '';
        labels.forEach((label, i) => {
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `<td class="text-start">${label}</td><td class="text-end">${Number(counts[i] ?? 0).toLocaleString()}</td>`;
            tbody.appendChild(row);
        });
    }

    // Province name mapping: dashboard codes -> GADM GeoJSON NAME_1
    const PROVINCE_NAME_TO_GADM = {
        'AJK': 'AzadKashmir',
        'Baluchistan': 'Balochistan',
        'FATA': 'FederallyAdministeredTribalAr',
        'GB': 'Gilgit-Baltistan',
        'ICT': 'Islamabad',
        'KP': 'Khyber-Pakhtunkhwa',
        'Punjab': 'Punjab',
        'Sindh': 'Sindh',
        'OccupiedKashmir': 'OccupiedKashmir'
    };

    // Same order as Year Wise Enrollment (and other province charts) so one color per province across the dashboard; Occupied Kashmir last for map-only display
    const DASHBOARD_PROVINCE_ORDER = ['AJK', 'Baluchistan', 'GB', 'ICT', 'KP', 'FATA', 'Punjab', 'Sindh', 'OccupiedKashmir'];

    // GADM NAME_1 -> display label on map (abbreviation)
    const GADM_TO_LABEL = {
        'AzadKashmir': 'AJK',
        'Balochistan': 'Balochistan',
        'FederallyAdministeredTribalAr': 'FATA',
        'Gilgit-Baltistan': 'GB',
        'Islamabad': 'ICT',
        'Khyber-Pakhtunkhwa': 'KP',
        'Punjab': 'Punjab',
        'Sindh': 'Sindh',
        'OccupiedKashmir': 'Occ. Kashmir'
    };

    // Full province names for map tooltip
    const PROVINCE_FULL_NAMES = {
        'AJK': 'Azad Kashmir',
        'Baluchistan': 'Balochistan',
        'FATA': 'Federally Administered Tribal Areas',
        'GB': 'Gilgit Baltistan',
        'ICT': 'Islamabad',
        'KP': 'Khyber Pakhtunkhwa',
        'Punjab': 'Punjab',
        'Sindh': 'Sindh',
        'OccupiedKashmir': 'Occupied Kashmir',
        'AzadKashmir': 'Azad Kashmir',
        'Balochistan': 'Balochistan',
        'FederallyAdministeredTribalAr': 'Federally Administered Tribal Areas',
        'Gilgit-Baltistan': 'Gilgit Baltistan',
        'Islamabad': 'Islamabad',
        'Khyber-Pakhtunkhwa': 'Khyber Pakhtunkhwa'
    };

    function getFullProvinceName(name) {
        if (!name) return '';
        if (PROVINCE_FULL_NAMES[name]) return PROVINCE_FULL_NAMES[name];
        // Fallback: split camel case and replace separators
        return String(name)
            .replace(/-/g, ' ')
            .replace(/([a-z])([A-Z])/g, '$1 $2')
            .trim();
    }

    const provinceMapLabelsPlugin = {
        id: 'provinceMapLabels',
        afterDatasetsDraw(chart) {
            if (chart.config.type !== 'choropleth') return;
            const meta = chart.getDatasetMeta(0);
            if (!meta || !meta.data) return;
            const ctx = chart.ctx;
            ctx.save();
            meta.data.forEach((el, i) => {
                const raw = chart.data.datasets[0].data[i];
                const feature = raw?.feature;
                const name1 = (feature?.properties?.NAME_1) || '';
                const name3 = (feature?.properties?.NAME_3) || '';
                const name2 = (feature?.properties?.NAME_2) || (feature?.properties?.district) || '';
                // District/division view: show NAME_3 (division) when present, else NAME_2 (district); province view: show province abbreviation
                const label = (name3 && String(name3).trim()) ? String(name3).trim() : (name2 && String(name2).trim()) ? String(name2).trim() : (GADM_TO_LABEL[name1] || name1);
                const pt = el.getCenterPoint();
                ctx.font = '11px sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = 'rgba(0,0,0,0.75)';
                ctx.strokeStyle = 'rgba(255,255,255,0.9)';
                ctx.lineWidth = 2;
                ctx.strokeText(label, pt.x, pt.y);
                ctx.fillText(label, pt.x, pt.y);
            });
            ctx.restore();
        }
    };

    Chart.register(provinceMapLabelsPlugin);

    let pakistanGeoJsonCache = null;
    let pakistanDistrictsGeoJsonCache = null;

    async function fetchPakistanProvincesGeoJson() {
        if (pakistanGeoJsonCache) return pakistanGeoJsonCache;
        const mapView = document.getElementById('province-institutes-assessors-convenors-map-view');
        const mainUrl = mapView?.getAttribute('data-geo-url') || '/assets/data/pakistan-provinces.json';
        const occupiedUrl = mapView?.getAttribute('data-occupied-kashmir-url') ||
            (mainUrl.replace(/[^/]+$/, '') + 'occupied-kashmir.json').replace(/\/\/+/g, '/');
        pakistanGeoJsonCache = fetch(mainUrl).then(r => r.json()).then(geoJson => {
            return fetch(occupiedUrl).then(r => r.json()).then(occupied => {
                if (occupied && occupied.features && Array.isArray(occupied.features)) {
                    const combined = { ...geoJson, features: [...(geoJson.features || []), ...occupied.features] };
                    return combined;
                }
                return geoJson;
            }).catch(() => geoJson);
        });
        return pakistanGeoJsonCache;
    }

    /** Fetch full Pakistan district-level GeoJSON (GADM level 2: features have NAME_1, NAME_2). */
    async function fetchPakistanDistrictsGeoJson() {
        if (pakistanDistrictsGeoJsonCache) return pakistanDistrictsGeoJsonCache;
        const mapView = document.getElementById('province-institutes-assessors-convenors-map-view');
        const url = mapView?.getAttribute('data-district-geo-url') || '';
        if (!url) return Promise.resolve({ type: 'FeatureCollection', features: [] });
        pakistanDistrictsGeoJsonCache = fetch(url).then(r => r.json()).catch(err => {
            console.warn('Province map: district GeoJSON not loaded, staying in province view.', err);
            return { type: 'FeatureCollection', features: [] };
        });
        return pakistanDistrictsGeoJsonCache;
    }

    /** Get map mode from current Province filter. */
    function getMapMode() {
        const p = activeFilters.province;
        return (!p || p === 'all') ? 'provinces' : 'districts';
    }

    /** Returns a palette of at least n colors by repeating the active palette (for map choropleth so each province/district has a distinct color). */
    function getPaletteForChoropleth(n) {
        const base = getActivePalette();
        if (!base.length) return ['#5c67f7'];
        const out = [];
        for (let i = 0; i < n; i++) out.push(base[i % base.length]);
        return out;
    }

    /** Approximate area of a GeoJSON feature (degree² proxy) for draw-order sorting. Smaller districts drawn last so they are on top and clickable. */
    function approximateFeatureArea(feature) {
        const g = feature && feature.geometry;
        if (!g || g.type !== 'MultiPolygon' || !g.coordinates || !g.coordinates.length) return 0;
        let total = 0;
        for (const polygon of g.coordinates) {
            const ring = polygon && polygon[0];
            if (!ring || ring.length < 3) continue;
            for (let i = 0; i < ring.length; i++) {
                const j = (i + 1) % ring.length;
                total += ring[i][0] * ring[j][1] - ring[j][0] * ring[i][1];
            }
        }
        return Math.abs(total) / 2;
    }

    /** Centroid of one polygon ring (exterior ring: ring[0]). GeoJSON coords are [longitude, latitude]. Returns { longitude, latitude } or null. */
    function polygonRingCentroid(ring) {
        if (!ring || ring.length < 3) return null;
        let area = 0;
        let cx = 0;
        let cy = 0;
        for (let i = 0; i < ring.length; i++) {
            const j = (i + 1) % ring.length;
            const cross = ring[i][0] * ring[j][1] - ring[j][0] * ring[i][1];
            area += cross;
            cx += (ring[i][0] + ring[j][0]) * cross;
            cy += (ring[i][1] + ring[j][1]) * cross;
        }
        area = area / 2;
        if (Math.abs(area) < 1e-10) return null;
        return { longitude: cx / (6 * area), latitude: cy / (6 * area) };
    }

    /** Label center for a MultiPolygon feature: centroid of the polygon part with largest area (so label sits in the main part). Returns { latitude, longitude } for chart-geo. */
    function getFeatureLabelCenter(feature) {
        const g = feature && feature.geometry;
        if (!g || g.type !== 'MultiPolygon' || !g.coordinates || !g.coordinates.length) return null;
        let best = null;
        let bestArea = 0;
        for (const polygon of g.coordinates) {
            const ring = polygon && polygon[0];
            if (!ring || ring.length < 3) continue;
            let area = 0;
            for (let i = 0; i < ring.length; i++) {
                const j = (i + 1) % ring.length;
                area += ring[i][0] * ring[j][1] - ring[j][0] * ring[i][1];
            }
            area = Math.abs(area) / 2;
            if (area > bestArea) {
                bestArea = area;
                best = polygonRingCentroid(ring);
            }
        }
        if (!best) return null;
        return { latitude: best.latitude, longitude: best.longitude };
    }

    /** Filter district GeoJSON features by province (GADM NAME_1). Sorted by area descending so small districts (e.g. RannofKutch) are drawn last and remain clickable. */
    function getDistrictFeaturesForProvince(geoJson, provinceDashboardName) {
        if (!geoJson || !geoJson.features || !Array.isArray(geoJson.features)) return [];
        const gadmName1 = PROVINCE_NAME_TO_GADM[provinceDashboardName];
        if (!gadmName1) return [];
        const filtered = geoJson.features.filter(f => (f.properties && f.properties.NAME_1) === gadmName1);
        filtered.sort((a, b) => approximateFeatureArea(b) - approximateFeatureArea(a));
        return filtered;
    }

    /** Destroy current map choropleth (province or district) so we can re-init for the other mode. */
    function destroyMapChoropleth() {
        if (chartInstances.provinceChoroplethChart) {
            try { chartInstances.provinceChoroplethChart.destroy(); } catch (_) {}
            chartInstances.provinceChoroplethChart = null;
        }
    }

    // Build list of dashboard province names that exist in the map GeoJSON (used for summary chart/table).
    function getMapProvinceList(geoJson) {
        if (!geoJson || !geoJson.features || !geoJson.features.length) {
            return mapProvinceListCache.length ? mapProvinceListCache : Object.keys(PROVINCE_NAME_TO_GADM).sort();
        }
        const gadmToDashboard = {};
        Object.keys(PROVINCE_NAME_TO_GADM).forEach(k => { gadmToDashboard[PROVINCE_NAME_TO_GADM[k]] = k; });
        const list = [];
        geoJson.features.forEach(f => {
            const name1 = (f.properties && f.properties.NAME_1) || '';
            const dashboard = gadmToDashboard[name1];
            if (dashboard && !list.includes(dashboard)) list.push(dashboard);
        });
        mapProvinceListCache = list.sort();
        return mapProvinceListCache;
    }

    function getMapProvinceListCached() {
        return mapProvinceListCache.length ? mapProvinceListCache : Object.keys(PROVINCE_NAME_TO_GADM).sort();
    }

    function getProvinceChoroplethData(metric) {
        const dataForMap = filteredDataAllProvincesForMap && Object.keys(filteredDataAllProvincesForMap).length ? filteredDataAllProvincesForMap : filteredData;
        const instituteBreakdown = dataForMap.summary?.instituteProvinceWise?.breakdown || [];
        const assessorsData = dataForMap.assessorsByProvince || [];
        const convenorsData = dataForMap.convenorsByProvince || [];
        const instituteByProvince = Object.fromEntries(instituteBreakdown.map(i => [i.province, i.count]));
        const assessorByProvince = Object.fromEntries(assessorsData.map(i => [i.province, i.count]));
        const convenorByProvince = Object.fromEntries(convenorsData.map(i => [i.province, i.count]));
        const valueByProvince = metric === 'assessors' ? assessorByProvince
            : metric === 'convenors' ? convenorByProvince
            : instituteByProvince;
        return { valueByProvince };
    }

    /** District/division-level counts for choropleth. When features have NAME_3 (level 3), uses instituteDivisionWise etc.; otherwise district-wise. */
    function getDistrictChoroplethData(metric, provinceDashboardName, features) {
        const data = filteredData;
        const useDivision = features && features.length > 0 && (features[0].properties && features[0].properties.NAME_3);
        const keyField = useDivision ? 'division' : 'district';
        const inst = useDivision
            ? (data.summary?.instituteDivisionWise && data.summary.instituteDivisionWise[provinceDashboardName]) || []
            : (data.summary?.instituteDistrictWise && data.summary.instituteDistrictWise[provinceDashboardName]) || [];
        const ass = useDivision
            ? (data.assessorsByDivision && data.assessorsByDivision[provinceDashboardName]) || []
            : (data.assessorsByDistrict && data.assessorsByDistrict[provinceDashboardName]) || [];
        const conv = useDivision
            ? (data.convenorsByDivision && data.convenorsByDivision[provinceDashboardName]) || []
            : (data.convenorsByDistrict && data.convenorsByDistrict[provinceDashboardName]) || [];
        const toMap = (arr) => Object.fromEntries((arr || []).map(i => [String(i[keyField] || i.district || i.name || '').trim(), Number(i.count || 0)]));
        const instituteByDistrict = toMap(inst);
        const assessorByDistrict = toMap(ass);
        const convenorByDistrict = toMap(conv);
        const valueByDistrict = metric === 'assessors' ? assessorByDistrict
            : metric === 'convenors' ? convenorByDistrict
            : instituteByDistrict;
        return { valueByDistrict };
    }

    /** Ensure the map shows either all provinces or single-province districts based on Province filter; (re)inits choropleth. */
    function ensureMapChoroplethForCurrentFilter() {
        const mode = getMapMode();
        destroyMapChoropleth();

        if (mode === 'provinces') {
            mapMode = 'provinces';
            selectedDistrictForMapSummary = null;
            initializeProvinceChoroplethChart();
            return;
        }

        mapMode = 'districts';
        selectedDistrictForMapSummary = null;
        const provinceName = selectedProvinceForMapSummary;
        if (!provinceName) {
            mapMode = 'provinces';
            initializeProvinceChoroplethChart();
            return;
        }

        fetchPakistanDistrictsGeoJson().then(geoJson => {
            const features = getDistrictFeaturesForProvince(geoJson, provinceName);
            if (!features || features.length === 0) {
                mapMode = 'provinces';
                initializeProvinceChoroplethChart();
                return;
            }
            initializeDistrictChoroplethChart(features, provinceName);
        }).catch(() => {
            mapMode = 'provinces';
            initializeProvinceChoroplethChart();
        });
    }

    function initializeProvinceChoroplethChart() {
        const canvas = document.getElementById('province-choropleth-canvas');
        const mapView = document.getElementById('province-institutes-assessors-convenors-map-view');
        if (!canvas || !mapView) return;
        if (chartInstances.provinceChoroplethChart) return; // already initialized

        mapMode = 'provinces';
        fetchPakistanProvincesGeoJson().then(geoJson => {
            const features = geoJson.features || [];
            getMapProvinceList(geoJson);
            const metricSelect = document.getElementById('province-map-metric');
            const metric = (metricSelect && metricSelect.value) || 'institutes';
            const { valueByProvince } = getProvinceChoroplethData(metric);

            const gadmToDashboard = {};
            Object.keys(PROVINCE_NAME_TO_GADM).forEach(k => { gadmToDashboard[PROVINCE_NAME_TO_GADM[k]] = k; });

            // Use same province order as Year Wise Enrollment so same province = same color across dashboard; one color per province.
            const numProvinces = DASHBOARD_PROVINCE_ORDER.length;
            const palette = getPaletteForChoropleth(numProvinces);

            const baluchistanColorIndex = Math.max(0, DASHBOARD_PROVINCE_ORDER.indexOf('Baluchistan'));
            const choroplethData = features.map(f => {
                const name1 = (f.properties && f.properties.NAME_1) || '';
                const dashboardProvince = gadmToDashboard[name1];
                let colorIndex = dashboardProvince ? Math.max(0, DASHBOARD_PROVINCE_ORDER.indexOf(dashboardProvince)) : 0;
                if (dashboardProvince === 'ICT' || dashboardProvince === 'OccupiedKashmir') colorIndex = baluchistanColorIndex;
                const metricValue = dashboardProvince ? (valueByProvince[dashboardProvince] ?? 0) : 0;
                return { feature: f, value: colorIndex, y: colorIndex, metricValue: Number(metricValue) };
            });

            const labels = features.map(f => (f.properties && f.properties.NAME_1) || '');

            chartInstances.provinceChoroplethChart = new Chart(canvas, {
                type: 'choropleth',
                data: {
                    labels,
                    datasets: [{
                        label: metric === 'assessors' ? 'Assessors' : metric === 'convenors' ? 'Convenors' : 'Institutes',
                        data: choroplethData,
                        // IMPORTANT: outline bounds; without this it fits the whole world (Sphere) and looks tiny
                        outline: features
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    showOutline: true,
                    showGraticule: false,
                    onClick: (ev, activeEls, chart) => {
                        if (!activeEls || activeEls.length === 0) return;
                        const idx = activeEls[0].index;
                        const raw = chart.data.datasets[0].data[idx];
                        const name1 = (raw?.feature?.properties?.NAME_1) || '';
                        const gadmToD = {};
                        Object.keys(PROVINCE_NAME_TO_GADM).forEach(k => { gadmToD[PROVINCE_NAME_TO_GADM[k]] = k; });
                        const dashboardProvince = gadmToD[name1];
                        if (!dashboardProvince) return;
                        selectedProvinceForMapSummary = selectedProvinceForMapSummary === dashboardProvince ? null : dashboardProvince;
                        updateProvinceMapSummaryHeading();
                        updateProvinceMapSummaryChart();
                        renderProvinceMapSummaryTable();
                        const showAllBtn = document.getElementById('province-map-summary-show-all');
                        if (showAllBtn) showAllBtn.classList.toggle('hidden', !((mapMode === 'provinces' && selectedProvinceForMapSummary) || (mapMode === 'districts' && selectedDistrictForMapSummary)));
                    },
                    interaction: {
                        mode: 'nearest',
                        intersect: true
                    },
                    scales: {
                        xy: {
                            projection: 'geoMercator'
                        },
                        color: {
                            axis: 'y',
                            quantize: 0,
                            ticks: { display: false },
                            legend: { display: false },
                            interpolate: (v) => {
                                const n = Math.max(numProvinces, 1);
                                const i = v >= 1 ? n - 1 : Math.min(Math.floor(v * n), n - 1);
                                return palette[i % palette.length] || palette[0] || '#5c67f7';
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: true,
                            mode: 'nearest',
                            intersect: true,
                            displayColors: false,
                            titleAlign: 'center',
                            bodyAlign: 'center',
                            titleMarginBottom: 0,
                            padding: 10,
                            callbacks: {
                                title: (items) => {
                                    const item = items && items[0];
                                    const raw = item && item.raw;
                                    const featureName = raw?.feature?.properties?.NAME_1 || item?.label || '';
                                    return featureName ? getFullProvinceName(String(featureName)) : '';
                                },
                                label: () => [],  // show only name (title), no "Institutes: X" line
                            }
                        }
                    }
                }
            });
            updateProvinceMapSummaryChart();
            renderProvinceMapSummaryTable();
        }).catch(err => console.warn('Province choropleth: failed to load GeoJSON', err));
    }

    function updateProvinceChoroplethChart() {
        if (!chartInstances.provinceChoroplethChart) return;
        const metricSelect = document.getElementById('province-map-metric');
        const metric = (metricSelect && metricSelect.value) || 'institutes';
        const { valueByProvince } = getProvinceChoroplethData(metric);
        const gadmToDashboard = {};
        Object.keys(PROVINCE_NAME_TO_GADM).forEach(k => { gadmToDashboard[PROVINCE_NAME_TO_GADM[k]] = k; });

        const chart = chartInstances.provinceChoroplethChart;
        // Preserve province index (value) for consistent colors; only update metricValue for tooltip
        chart.data.datasets[0].data = chart.data.datasets[0].data.map(d => {
            const name1 = (d.feature.properties && d.feature.properties.NAME_1) || '';
            const dashboardProvince = gadmToDashboard[name1];
            const metricValue = dashboardProvince ? (valueByProvince[dashboardProvince] ?? 0) : 0;
            return { feature: d.feature, value: d.value, metricValue: Number(metricValue) };
        });
        chart.data.datasets[0].label = metric === 'assessors' ? 'Assessors' : metric === 'convenors' ? 'Convenors' : 'Institutes';
        chart.update('none');
    }

    function initializeDistrictChoroplethChart(features, provinceDashboardName) {
        const canvas = document.getElementById('province-choropleth-canvas');
        const mapView = document.getElementById('province-institutes-assessors-convenors-map-view');
        if (!canvas || !mapView || !features || !features.length) return;

        const metricSelect = document.getElementById('province-map-metric');
        const metric = (metricSelect && metricSelect.value) || 'institutes';
        const { valueByDistrict } = getDistrictChoroplethData(metric, provinceDashboardName, features);
        const numDistricts = features.length;
        const palette = getPaletteForChoropleth(numDistricts);
        const useDivision = features.length > 0 && (features[0].properties && features[0].properties.NAME_3);
        const areaKey = (f) => String((f.properties && f.properties.NAME_3) || (f.properties && f.properties.NAME_2) || (f.properties && f.properties.district) || '').trim();

        const choroplethData = features.map((f, idx) => {
            const districtKey = areaKey(f);
            const metricValue = valueByDistrict[districtKey] ?? 0;
            const colorIndex = idx;
            const center = getFeatureLabelCenter(f);
            const item = { feature: f, value: colorIndex, y: colorIndex, metricValue: Number(metricValue) };
            if (center) item.center = center;
            return item;
        });
        // Bahawalpur: use same color as Sargodha (when both exist by NAME_2 or NAME_3)
        const areaName = (d) => String((d.feature.properties && d.feature.properties.NAME_3) || (d.feature.properties && d.feature.properties.NAME_2) || '').trim();
        const idxSargodha = choroplethData.findIndex(d => areaName(d) === 'Sargodha');
        const idxBahawalpur = choroplethData.findIndex(d => areaName(d) === 'Bahawalpur');
        if (idxSargodha >= 0 && idxBahawalpur >= 0 && idxSargodha !== idxBahawalpur) {
            const sargodhaColorIndex = choroplethData[idxSargodha].value;
            choroplethData[idxBahawalpur].value = choroplethData[idxBahawalpur].y = sargodhaColorIndex;
        }
        // Sindh: RannofKutch uses same color as a Karachi division (KarachiCentral or first Karachi*)
        if (provinceDashboardName === 'Sindh') {
            const idxKarachi = choroplethData.findIndex(d => /^Karachi/.test(areaName(d)) || areaName(d) === 'Karachi');
            const idxRannofKutch = choroplethData.findIndex(d => areaName(d) === 'RannofKutch');
            if (idxKarachi >= 0 && idxRannofKutch >= 0 && idxKarachi !== idxRannofKutch) {
                const karachiColorIndex = choroplethData[idxKarachi].value;
                choroplethData[idxRannofKutch].value = choroplethData[idxRannofKutch].y = karachiColorIndex;
            }
        }
        const labels = features.map(f => areaKey(f) || (f.properties && f.properties.NAME_2) || (f.properties && f.properties.district) || '');

        chartInstances.provinceChoroplethChart = new Chart(canvas, {
            type: 'choropleth',
            data: {
                labels,
                datasets: [{
                    label: metric === 'assessors' ? 'Assessors' : metric === 'convenors' ? 'Convenors' : 'Institutes',
                    data: choroplethData,
                    outline: features
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                showOutline: true,
                showGraticule: false,
                onClick: (ev, activeEls, chart) => {
                    if (!activeEls || activeEls.length === 0) return;
                    const idx = activeEls[0].index;
                    const raw = chart.data.datasets[0].data[idx];
                    const districtKey = String((raw?.feature?.properties?.NAME_3) || (raw?.feature?.properties?.NAME_2) || (raw?.feature?.properties?.district) || '').trim();
                    if (!districtKey) return;
                    selectedDistrictForMapSummary = selectedDistrictForMapSummary === districtKey ? null : districtKey;
                    updateProvinceMapSummaryHeading();
                    updateProvinceMapSummaryChart();
                    renderProvinceMapSummaryTable();
                    const showAllBtn = document.getElementById('province-map-summary-show-all');
                    if (showAllBtn) showAllBtn.classList.toggle('hidden', !((mapMode === 'provinces' && selectedProvinceForMapSummary) || (mapMode === 'districts' && selectedDistrictForMapSummary)));
                },
                interaction: { mode: 'nearest', intersect: false },
                scales: {
                    xy: { projection: 'geoMercator' },
                    color: {
                        axis: 'y',
                        quantize: 0,
                        ticks: { display: false },
                        legend: { display: false },
                        interpolate: (v) => {
                            const n = Math.max(numDistricts, 1);
                            const i = v >= 1 ? n - 1 : Math.min(Math.floor(v * n), n - 1);
                            return palette[i % palette.length] || palette[0] || '#5c67f7';
                        }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        enabled: true,
                        mode: 'nearest',
                        intersect: false,
                        displayColors: false,
                        callbacks: {
                            title: (items) => {
                                const item = items && items[0];
                                const raw = item && item.raw;
                                return (raw?.feature?.properties?.NAME_3) || (raw?.feature?.properties?.NAME_2) || (raw?.feature?.properties?.district) || item?.label || '';
                            },
                            label: () => [],  // show only name (title), no "Institutes: X" line
                        }
                    }
                }
            }
        });
        updateProvinceMapSummaryChart();
        renderProvinceMapSummaryTable();
    }

    function updateDistrictChoroplethChart() {
        if (!chartInstances.provinceChoroplethChart || mapMode !== 'districts') return;
        const chart = chartInstances.provinceChoroplethChart;
        const provinceName = selectedProvinceForMapSummary;
        if (!provinceName) return;
        const metricSelect = document.getElementById('province-map-metric');
        const metric = (metricSelect && metricSelect.value) || 'institutes';
        const features = chart.data.datasets[0].data.map(d => d.feature);
        const { valueByDistrict } = getDistrictChoroplethData(metric, provinceName, features);
        const areaKeyFromFeature = (f) => String((f.properties && f.properties.NAME_3) || (f.properties && f.properties.NAME_2) || (f.properties && f.properties.district) || '').trim();
        chart.data.datasets[0].data = chart.data.datasets[0].data.map((d, idx) => {
            const districtKey = areaKeyFromFeature(d.feature);
            const metricValue = valueByDistrict[districtKey] ?? 0;
            const colorIndex = d.value != null ? d.value : idx;
            const out = { feature: d.feature, value: colorIndex, y: colorIndex, metricValue: Number(metricValue) };
            if (d.center) out.center = d.center;
            return out;
        });
        chart.data.datasets[0].label = metric === 'assessors' ? 'Assessors' : metric === 'convenors' ? 'Convenors' : 'Institutes';
        chart.update('none');
    }

    function updateMapChoroplethChart() {
        if (mapMode === 'districts') updateDistrictChoroplethChart();
        else updateProvinceChoroplethChart();
    }

    /** Unified summary values and label for map summary (provinces or districts mode). */
    function getMapSummaryValues() {
        const dataForMap = filteredDataAllProvincesForMap && Object.keys(filteredDataAllProvincesForMap).length ? filteredDataAllProvincesForMap : filteredData;
        const mapProvinces = getMapProvinceListCached();

        if (mapMode === 'districts' && selectedProvinceForMapSummary) {
            const provinceName = selectedProvinceForMapSummary;
            const byKey = (arr, key) => Object.fromEntries((arr || []).map(i => [String(i[key] || i.district || i.name || '').trim(), Number(i.count || 0)]));
            const instDist = (dataForMap.summary?.instituteDistrictWise && dataForMap.summary.instituteDistrictWise[provinceName]) || [];
            const instDiv = (dataForMap.summary?.instituteDivisionWise && dataForMap.summary.instituteDivisionWise[provinceName]) || [];
            const instituteByDistrict = { ...byKey(instDist, 'district'), ...byKey(instDiv, 'division') };
            const assDist = (dataForMap.assessorsByDistrict && dataForMap.assessorsByDistrict[provinceName]) || [];
            const assDiv = (dataForMap.assessorsByDivision && dataForMap.assessorsByDivision[provinceName]) || [];
            const assessorByDistrict = { ...byKey(assDist, 'district'), ...byKey(assDiv, 'division') };
            const convDist = (dataForMap.convenorsByDistrict && dataForMap.convenorsByDistrict[provinceName]) || [];
            const convDiv = (dataForMap.convenorsByDivision && dataForMap.convenorsByDivision[provinceName]) || [];
            const convenorByDistrict = { ...byKey(convDist, 'district'), ...byKey(convDiv, 'division') };
            const enrDist = (dataForMap.enrollmentByDistrict && dataForMap.enrollmentByDistrict[provinceName]) || [];
            const enrDiv = (dataForMap.enrollmentByDivision && dataForMap.enrollmentByDivision[provinceName]) || [];
            const enrollmentByDistrict = { ...byKey(enrDist, 'district'), ...byKey(enrDiv, 'division') };

            if (selectedDistrictForMapSummary) {
                const d = selectedDistrictForMapSummary;
                const hasData = (instituteByDistrict[d] ?? 0) || (assessorByDistrict[d] ?? 0) || (convenorByDistrict[d] ?? 0) || (enrollmentByDistrict[d] ?? 0);
                return {
                    enrollments: enrollmentByDistrict[d] ?? 0,
                    institutes: instituteByDistrict[d] ?? 0,
                    assessors: assessorByDistrict[d] ?? 0,
                    convenors: convenorByDistrict[d] ?? 0,
                    hasData: !!hasData,
                    label: d
                };
            }
            // No district selected: use province-level data (same as table) so bar chart shows province totals
            const instituteBreakdown = dataForMap.summary?.instituteProvinceWise?.breakdown || [];
            const assessorsData = dataForMap.assessorsByProvince || [];
            const convenorsData = dataForMap.convenorsByProvince || [];
            const streamWiseData = dataForMap.streamWise || [];
            const filterByMap = (arr) => arr.filter(i => mapProvinces.includes(i.province));
            const inst = filterByMap(instituteBreakdown);
            const ass = filterByMap(assessorsData);
            const conv = filterByMap(convenorsData);
            const stream = filterByMap(streamWiseData);
            const enrollmentByProvince = Object.fromEntries(stream.map(i => [i.province, (Number(i.cbta) || 0) + (Number(i.rpl) || 0)]));
            const instituteByProvince = Object.fromEntries(inst.map(i => [i.province, i.count]));
            const assessorByProvince = Object.fromEntries(ass.map(i => [i.province, i.count]));
            const convenorByProvince = Object.fromEntries(conv.map(i => [i.province, i.count]));
            const hasData = inst.some(i => i.province === provinceName) || ass.some(i => i.province === provinceName) || conv.some(i => i.province === provinceName) || stream.some(i => i.province === provinceName);
            return {
                enrollments: enrollmentByProvince[provinceName] ?? 0,
                institutes: instituteByProvince[provinceName] ?? 0,
                assessors: assessorByProvince[provinceName] ?? 0,
                convenors: convenorByProvince[provinceName] ?? 0,
                hasData,
                label: getFullProvinceName(provinceName)
            };
        }

        // Provinces mode
        const instituteBreakdown = dataForMap.summary?.instituteProvinceWise?.breakdown || [];
        const assessorsData = dataForMap.assessorsByProvince || [];
        const convenorsData = dataForMap.convenorsByProvince || [];
        const streamWiseData = dataForMap.streamWise || [];
        const filterByMap = (arr) => arr.filter(i => mapProvinces.includes(i.province));
        const inst = filterByMap(instituteBreakdown);
        const ass = filterByMap(assessorsData);
        const conv = filterByMap(convenorsData);
        const stream = filterByMap(streamWiseData);
        const enrollmentByProvince = Object.fromEntries(stream.map(i => [i.province, (Number(i.cbta) || 0) + (Number(i.rpl) || 0)]));
        const instituteByProvince = Object.fromEntries(inst.map(i => [i.province, i.count]));
        const assessorByProvince = Object.fromEntries(ass.map(i => [i.province, i.count]));
        const convenorByProvince = Object.fromEntries(conv.map(i => [i.province, i.count]));

        if (selectedProvinceForMapSummary) {
            const p = selectedProvinceForMapSummary;
            const hasData = inst.some(i => i.province === p) || ass.some(i => i.province === p) || conv.some(i => i.province === p) || stream.some(i => i.province === p);
            return {
                enrollments: enrollmentByProvince[p] ?? 0,
                institutes: instituteByProvince[p] ?? 0,
                assessors: assessorByProvince[p] ?? 0,
                convenors: convenorByProvince[p] ?? 0,
                hasData,
                label: getFullProvinceName(p)
            };
        }
        const sum = (byProvince) => mapProvinces.reduce((acc, p) => acc + (byProvince[p] ?? 0), 0);
        return {
            enrollments: sum(enrollmentByProvince),
            institutes: sum(instituteByProvince),
            assessors: sum(assessorByProvince),
            convenors: sum(convenorByProvince),
            hasData: true,
            label: 'Pakistan'
        };
    }

    // Province Map summary: values for Enrollments, Institutes, Assessors, Convenors (uses all-provinces data so clicking any province shows that province for the selected year)
    function getProvinceMapSummaryValues() {
        const v = getMapSummaryValues();
        return { enrollments: v.enrollments, institutes: v.institutes, assessors: v.assessors, convenors: v.convenors, hasData: v.hasData };
    }

    function updateProvinceMapSummaryEmptyState(summaryValues) {
        const chartEl = document.getElementById('province-map-summary-chart');
        const emptyEl = document.getElementById('province-map-summary-empty');
        if (!chartEl || !emptyEl) return;
        const hasSelection = selectedProvinceForMapSummary || selectedDistrictForMapSummary;
        const isEmpty = !!hasSelection && !summaryValues?.hasData;
        chartEl.classList.toggle('hidden', isEmpty);
        emptyEl.classList.toggle('hidden', !isEmpty);
    }

    function updateProvinceMapSummaryHeading() {
        const el = document.getElementById('province-map-summary-heading');
        if (!el) return;
        el.textContent = getMapSummaryValues().label;
    }

    function initializeProvinceMapSummaryChart() {
        const container = document.getElementById('province-map-summary-chart');
        if (!container) return;
        if (chartInstances.provinceMapSummaryChart) return;
        const v = getProvinceMapSummaryValues();
        updateProvinceMapSummaryEmptyState(v);
        const options = {
            series: [{
                name: 'Total',
                data: [v.enrollments, v.institutes, v.assessors, v.convenors]
            }],
            chart: { type: 'bar', height: 380, toolbar: { show: false } },
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    horizontal: true,
                    barHeight: '52%',
                    distributed: true
                }
            },
            colors: getActivePalette().slice(0, 4),
            dataLabels: {
                enabled: true,
                formatter: function(val) { return typeof val === 'number' ? val.toLocaleString() : val; },
                style: { fontSize: '10px', colors: ['#000000'], fontWeight: 600 },
                offsetX: 4,
                dropShadow: {
                    enabled: false,
                    top: 0,
                    left: 0,
                    blur: 2,
                    color: '#111827',
                    opacity: 0.8
                }
            },
            xaxis: {
                categories: ['Enrollments', 'Institutes', 'Assessors', 'Convenors'],
                labels: { style: { colors: '#8c9097', fontSize: '11px', fontWeight: 600 }, formatter: function(val) { return typeof val === 'number' ? val.toLocaleString() : val; } }
            },
            yaxis: {
                labels: {
                    maxWidth: 160,
                    style: { fontSize: '11px', fontWeight: 600, colors: '#1f2937' }
                }
            },
            grid: { borderColor: '#e0e6ed', strokeDashArray: 3, padding: { top: 10, right: 50, bottom: 0, left: 24 } },
            tooltip: {
                shared: false,
                intersect: true,
                y: {
                    title: {
                        formatter: function() {
                            return 'Total: ';
                        }
                    },
                    formatter: function(val) {
                        return typeof val === 'number' ? val.toLocaleString() : val;
                    }
                }
            }
        };
        chartInstances.provinceMapSummaryChart = new ApexCharts(container, options);
        chartInstances.provinceMapSummaryChart.render();
    }

    function updateProvinceMapSummaryChart() {
        if (!chartInstances.provinceMapSummaryChart) return;
        const v = getMapSummaryValues();
        updateProvinceMapSummaryEmptyState(v);
        safeApexRun(chartInstances.provinceMapSummaryChart, (c) => { c.updateSeries([{
            name: 'Total',
            data: sanitizeSeriesData([v.enrollments, v.institutes, v.assessors, v.convenors])
        }]); });
    }

    function renderProvinceMapSummaryTable() {
        const tbody = document.getElementById('province-map-summary-table-body');
        const firstHeader = document.getElementById('province-map-summary-table-first-header');
        if (!tbody) return;

        if (mapMode === 'districts' && selectedProvinceForMapSummary) {
            const provinceName = selectedProvinceForMapSummary;
            // When no district selected: show one row for the province (same as clicking province in all-provinces view)
            if (!selectedDistrictForMapSummary) {
                if (firstHeader) firstHeader.textContent = 'Province';
                const dataForMap = filteredDataAllProvincesForMap && Object.keys(filteredDataAllProvincesForMap).length ? filteredDataAllProvincesForMap : filteredData;
                const mapProvinces = getMapProvinceListCached();
                const instituteBreakdown = dataForMap.summary?.instituteProvinceWise?.breakdown || [];
                const assessorsData = dataForMap.assessorsByProvince || [];
                const convenorsData = dataForMap.convenorsByProvince || [];
                const streamWiseData = dataForMap.streamWise || [];
                const filterByMap = (arr) => arr.filter(i => mapProvinces.includes(i.province));
                const instituteByProvince = Object.fromEntries(filterByMap(instituteBreakdown).map(i => [i.province, i.count]));
                const assessorByProvince = Object.fromEntries(filterByMap(assessorsData).map(i => [i.province, i.count]));
                const convenorByProvince = Object.fromEntries(filterByMap(convenorsData).map(i => [i.province, i.count]));
                const enrollmentByProvince = Object.fromEntries(
                    filterByMap(streamWiseData).map(i => [i.province, (Number(i.cbta) || 0) + (Number(i.rpl) || 0)])
                );
                const enr = enrollmentByProvince[provinceName] ?? 0;
                const inst = instituteByProvince[provinceName] ?? 0;
                const ass = assessorByProvince[provinceName] ?? 0;
                const conv = convenorByProvince[provinceName] ?? 0;
                tbody.innerHTML = '';
                const tr = document.createElement('tr');
                tr.className = 'border-b border-defaultborder dark:border-defaultborder/10';
                tr.innerHTML = `<td>${provinceName}</td><td class="text-center">${Number(enr).toLocaleString()}</td><td class="text-center">${Number(inst).toLocaleString()}</td><td class="text-center">${Number(ass).toLocaleString()}</td><td class="text-center">${Number(conv).toLocaleString()}</td>`;
                tbody.appendChild(tr);
                return;
            }
            // District/division selected: show area name and data (merge division + district sources)
            if (firstHeader) firstHeader.textContent = 'Division';
            const dataForMap = filteredDataAllProvincesForMap && Object.keys(filteredDataAllProvincesForMap).length ? filteredDataAllProvincesForMap : filteredData;
            const byKey = (arr, key) => Object.fromEntries((arr || []).map(i => [String(i[key] || i.district || i.name || '').trim(), Number(i.count || 0)]));
            const enrollmentByDistrict = { ...byKey(dataForMap.enrollmentByDistrict && dataForMap.enrollmentByDistrict[provinceName], 'district'), ...byKey(dataForMap.enrollmentByDivision && dataForMap.enrollmentByDivision[provinceName], 'division') };
            const instituteByDistrict = { ...byKey(dataForMap.summary?.instituteDistrictWise && dataForMap.summary.instituteDistrictWise[provinceName], 'district'), ...byKey(dataForMap.summary?.instituteDivisionWise && dataForMap.summary.instituteDivisionWise[provinceName], 'division') };
            const assessorByDistrict = { ...byKey(dataForMap.assessorsByDistrict && dataForMap.assessorsByDistrict[provinceName], 'district'), ...byKey(dataForMap.assessorsByDivision && dataForMap.assessorsByDivision[provinceName], 'division') };
            const convenorByDistrict = { ...byKey(dataForMap.convenorsByDistrict && dataForMap.convenorsByDistrict[provinceName], 'district'), ...byKey(dataForMap.convenorsByDivision && dataForMap.convenorsByDivision[provinceName], 'division') };
            const d = selectedDistrictForMapSummary;
            tbody.innerHTML = '';
            const tr = document.createElement('tr');
            tr.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            tr.innerHTML = `<td>${d}</td><td class="text-center">${Number(enrollmentByDistrict[d] ?? 0).toLocaleString()}</td><td class="text-center">${Number(instituteByDistrict[d] ?? 0).toLocaleString()}</td><td class="text-center">${Number(assessorByDistrict[d] ?? 0).toLocaleString()}</td><td class="text-center">${Number(convenorByDistrict[d] ?? 0).toLocaleString()}</td>`;
            tbody.appendChild(tr);
            return;
        }

        if (firstHeader) firstHeader.textContent = 'Province';
        const dataForMap = filteredDataAllProvincesForMap && Object.keys(filteredDataAllProvincesForMap).length ? filteredDataAllProvincesForMap : filteredData;
        const mapProvinces = getMapProvinceListCached();
        const instituteBreakdown = dataForMap.summary?.instituteProvinceWise?.breakdown || [];
        const assessorsData = dataForMap.assessorsByProvince || [];
        const convenorsData = dataForMap.convenorsByProvince || [];
        const streamWiseData = dataForMap.streamWise || [];
        const filterByMap = (arr) => arr.filter(i => mapProvinces.includes(i.province));
        const instituteByProvince = Object.fromEntries(filterByMap(instituteBreakdown).map(i => [i.province, i.count]));
        const assessorByProvince = Object.fromEntries(filterByMap(assessorsData).map(i => [i.province, i.count]));
        const convenorByProvince = Object.fromEntries(filterByMap(convenorsData).map(i => [i.province, i.count]));
        const enrollmentByProvince = Object.fromEntries(
            filterByMap(streamWiseData).map(i => [i.province, (Number(i.cbta) || 0) + (Number(i.rpl) || 0)])
        );
        if (selectedProvinceForMapSummary) {
            const hasData = filterByMap(instituteBreakdown).some(i => i.province === selectedProvinceForMapSummary)
                || filterByMap(assessorsData).some(i => i.province === selectedProvinceForMapSummary)
                || filterByMap(convenorsData).some(i => i.province === selectedProvinceForMapSummary)
                || filterByMap(streamWiseData).some(i => i.province === selectedProvinceForMapSummary);
            if (!hasData) {
                tbody.innerHTML = '<tr class="border-b border-defaultborder dark:border-defaultborder/10"><td colspan="5" class="text-center text-textmuted dark:text-textmuted/50">No data available for selected province.</td></tr>';
                return;
            }
        }
        const rows = selectedProvinceForMapSummary ? [selectedProvinceForMapSummary] : mapProvinces;
        tbody.innerHTML = '';
        rows.forEach(province => {
            const enr = enrollmentByProvince[province] ?? 0;
            const inst = instituteByProvince[province] ?? 0;
            const ass = assessorByProvince[province] ?? 0;
            const conv = convenorByProvince[province] ?? 0;
            const tr = document.createElement('tr');
            tr.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            tr.innerHTML = `<td>${province}</td><td class="text-center">${Number(enr).toLocaleString()}</td><td class="text-center">${Number(inst).toLocaleString()}</td><td class="text-center">${Number(ass).toLocaleString()}</td><td class="text-center">${Number(conv).toLocaleString()}</td>`;
            tbody.appendChild(tr);
        });
    }

    function initProvinceMapSummaryControls() {
        const showAllBtn = document.getElementById('province-map-summary-show-all');
        if (showAllBtn) {
            showAllBtn.addEventListener('click', () => {
                if (mapMode === 'districts' && selectedDistrictForMapSummary) {
                    selectedDistrictForMapSummary = null;
                } else {
                    selectedProvinceForMapSummary = null;
                }
                updateProvinceMapSummaryHeading();
                updateProvinceMapSummaryChart();
                renderProvinceMapSummaryTable();
                showAllBtn.classList.toggle('hidden', !((mapMode === 'provinces' && selectedProvinceForMapSummary) || (mapMode === 'districts' && selectedDistrictForMapSummary)));
            });
        }
        makeChartTableToggle('province-map-summary-view-chart', 'province-map-summary-view-table', 'province-map-summary-chart-view', 'province-map-summary-table-view');
        initializeProvinceMapSummaryChart();
        renderProvinceMapSummaryTable();
    }

    function initProvinceChoroplethControls() {
        // Initialize immediately (map is standalone and always visible)
        initializeProvinceChoroplethChart();

        const metricSelect = document.getElementById('province-map-metric');
        if (metricSelect) {
            metricSelect.addEventListener('change', () => {
                if (!chartInstances.provinceChoroplethChart) {
                    if (mapMode === 'districts') ensureMapChoroplethForCurrentFilter();
                    else initializeProvinceChoroplethChart();
                } else {
                    updateMapChoroplethChart();
                }
            });
        }
    }

    // Chart/Table view toggle for Institutes, Assessors & Convenors by Province
    function initProvinceInstitutesAssessorsViewToggle() {
        const chartBtn = document.getElementById('province-institutes-assessors-view-chart');
        const tableBtn = document.getElementById('province-institutes-assessors-view-table');
        const chartView = document.getElementById('province-institutes-assessors-convenors-chart-view');
        const tableView = document.getElementById('province-institutes-assessors-convenors-table-view');
        if (!chartBtn || !tableBtn || !chartView || !tableView) return;

        function showChart() {
            chartView.classList.remove('hidden');
            tableView.classList.add('hidden');
            chartBtn.classList.remove('ti-btn-light');
            chartBtn.classList.add('ti-btn-primary');
            chartBtn.setAttribute('aria-pressed', 'true');
            tableBtn.classList.remove('ti-btn-primary');
            tableBtn.classList.add('ti-btn-light');
            tableBtn.setAttribute('aria-pressed', 'false');
        }
        function showTable() {
            chartView.classList.add('hidden');
            tableView.classList.remove('hidden');
            tableBtn.classList.remove('ti-btn-light');
            tableBtn.classList.add('ti-btn-primary');
            tableBtn.setAttribute('aria-pressed', 'true');
            chartBtn.classList.remove('ti-btn-primary');
            chartBtn.classList.add('ti-btn-light');
            chartBtn.setAttribute('aria-pressed', 'false');
        }

        chartBtn.addEventListener('click', showChart);
        tableBtn.addEventListener('click', showTable);
    }

    function makeChartTableToggle(chartBtnId, tableBtnId, chartViewId, tableViewId) {
        const chartBtn = document.getElementById(chartBtnId);
        const tableBtn = document.getElementById(tableBtnId);
        const chartView = document.getElementById(chartViewId);
        const tableView = document.getElementById(tableViewId);
        if (!chartBtn || !tableBtn || !chartView || !tableView) return;
        function showChart() {
            chartView.classList.remove('hidden');
            tableView.classList.add('hidden');
            chartBtn.classList.remove('ti-btn-light');
            chartBtn.classList.add('ti-btn-primary');
            chartBtn.setAttribute('aria-pressed', 'true');
            tableBtn.classList.remove('ti-btn-primary');
            tableBtn.classList.add('ti-btn-light');
            tableBtn.setAttribute('aria-pressed', 'false');
        }
        function showTable() {
            chartView.classList.add('hidden');
            tableView.classList.remove('hidden');
            tableBtn.classList.remove('ti-btn-light');
            tableBtn.classList.add('ti-btn-primary');
            tableBtn.setAttribute('aria-pressed', 'true');
            chartBtn.classList.remove('ti-btn-primary');
            chartBtn.classList.add('ti-btn-light');
            chartBtn.setAttribute('aria-pressed', 'false');
        }
        chartBtn.addEventListener('click', showChart);
        tableBtn.addEventListener('click', showTable);
    }

    function initIscedViewToggle() {
        makeChartTableToggle('isced-view-chart', 'isced-view-table', 'isced-chart-view', 'isced-table-view');
    }
    function initDistrictTop15ViewToggle() {
        makeChartTableToggle('district-top15-view-chart', 'district-top15-view-table', 'district-top15-chart-view', 'district-top15-table-view');
    }
    function initCbtQualTop15ViewToggle() {
        makeChartTableToggle('cbt-qual-top15-view-chart', 'cbt-qual-top15-view-table', 'cbt-qual-top15-chart-view', 'cbt-qual-top15-table-view');
    }
    function initRplQualTop15ViewToggle() {
        makeChartTableToggle('rpl-qual-top15-view-chart', 'rpl-qual-top15-view-table', 'rpl-qual-top15-chart-view', 'rpl-qual-top15-table-view');
    }
    function initAgeDistributionViewToggle() {
        makeChartTableToggle('age-distribution-view-chart', 'age-distribution-view-table', 'age-distribution-chart-view', 'age-distribution-table-view');
    }

    // Export table to CSV or Excel (CSV with .xls for Excel compatibility)
    function exportTableAsCsv(tableEl, filename, format) {
        if (!tableEl || !tableEl.rows || tableEl.rows.length === 0) return;
        const extension = (format === 'xls') ? 'xls' : 'csv';
        const rows = [];
        for (let i = 0; i < tableEl.rows.length; i++) {
            const row = tableEl.rows[i];
            const cells = [];
            for (let j = 0; j < row.cells.length; j++) {
                const text = (row.cells[j].textContent || '').trim().replace(/"/g, '""');
                cells.push('"' + text + '"');
            }
            rows.push(cells.join(','));
        }
        const csv = '\uFEFF' + rows.join('\r\n');
        const blob = new Blob([csv], { type: format === 'xls' ? 'application/vnd.ms-excel;charset=utf-8' : 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = (filename || 'export') + '.' + extension;
        a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    function initTableExport() {
        document.querySelectorAll('.nvqf-export-table').forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const tableId = this.getAttribute('data-table-id');
                const filename = this.getAttribute('data-filename');
                const format = this.getAttribute('data-format') || 'csv';
                const table = document.getElementById(tableId);
                if (table) exportTableAsCsv(table, filename, format);
            });
        });
    }

    // Chart/Table view toggle for Year Wise Enrollment
    function initYearWiseEnrollmentViewToggle() {
        const chartBtn = document.getElementById('year-wise-enrollment-view-chart');
        const tableBtn = document.getElementById('year-wise-enrollment-view-table');
        const chartView = document.getElementById('year-wise-enrollment-chart-view');
        const tableView = document.getElementById('year-wise-enrollment-table-view');
        if (!chartBtn || !tableBtn || !chartView || !tableView) return;

        function showChart() {
            chartView.classList.remove('hidden');
            tableView.classList.add('hidden');
            chartBtn.classList.remove('ti-btn-light');
            chartBtn.classList.add('ti-btn-primary');
            chartBtn.setAttribute('aria-pressed', 'true');
            tableBtn.classList.remove('ti-btn-primary');
            tableBtn.classList.add('ti-btn-light');
            tableBtn.setAttribute('aria-pressed', 'false');
        }
        function showTable() {
            chartView.classList.add('hidden');
            tableView.classList.remove('hidden');
            tableBtn.classList.remove('ti-btn-light');
            tableBtn.classList.add('ti-btn-primary');
            tableBtn.setAttribute('aria-pressed', 'true');
            chartBtn.classList.remove('ti-btn-primary');
            chartBtn.classList.add('ti-btn-light');
            chartBtn.setAttribute('aria-pressed', 'false');
        }

        chartBtn.addEventListener('click', showChart);
        tableBtn.addEventListener('click', showTable);
    }

    // Render Gender Wise Table
    function renderGenderWiseTable() {
        const tbody = document.getElementById('gender-wise-table-body');
        if (!tbody) return;

        const data = filteredData.genderWise || [];
        tbody.innerHTML = '';

        data.forEach(item => {
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `
                <td class="text-start">${item.province}</td>
                <td class="text-center">${(item.male != null ? item.male : 0).toLocaleString()}</td>
                <td class="text-center">${(item.female != null ? item.female : 0).toLocaleString()}</td>
                <td class="text-center">${(item.disability != null ? item.disability : 0).toLocaleString()}</td>
                <td class="text-center">${(item.trans != null ? item.trans : 0).toLocaleString()}</td>
            `;
            tbody.appendChild(row);
        });
    }

    // Render Stream Wise Table
    function renderStreamWiseTable() {
        const tbody = document.getElementById('stream-wise-table-body');
        if (!tbody) return;

        const data = filteredData.streamWise || [];
        tbody.innerHTML = '';

        data.forEach(item => {
            const row = document.createElement('tr');
            row.className = 'border-b border-defaultborder dark:border-defaultborder/10';
            row.innerHTML = `
                <td class="text-start">${item.province}</td>
                <td class="text-start">${item.cbta.toLocaleString()}</td>
                <td class="text-start">${item.rpl.toLocaleString()}</td>
            `;
            tbody.appendChild(row);
        });
    }

    // Update summary cards (always run on filter so every card reflects filteredData)
    function updateSummaryCards() {
        const summary = filteredData.summary || {};

        // Year Wise Enrollment - Now a chart, not a card

        // Institute Province Wise - Update chart and total
        const instituteTotal = document.getElementById('institute-province-total');
        if (instituteTotal && summary.instituteProvinceWise) {
            instituteTotal.textContent = summary.instituteProvinceWise.total.toLocaleString();
        }
        const assessorsTotalEl = document.getElementById('assessors-province-total');
        if (assessorsTotalEl && summary.assessors) {
            assessorsTotalEl.textContent = summary.assessors.total.toLocaleString();
        }
        const convenorsTotalEl = document.getElementById('convenors-province-total');
        if (convenorsTotalEl && summary.convenors) {
            convenorsTotalEl.textContent = summary.convenors.total.toLocaleString();
        }
        
        // Update Province Institutes / Assessors / Convenors chart
        if (chartInstances.provinceInstitutesAssessorsConvenorsChart) {
            const instituteBreakdown = summary.instituteProvinceWise?.breakdown || [];
            const assessorsData = filteredData.assessorsByProvince || [];
            const convenorsData = filteredData.convenorsByProvince || [];
            const allProvinces = [...new Set([
                ...instituteBreakdown.map(i => i.province),
                ...assessorsData.map(i => i.province),
                ...convenorsData.map(i => i.province)
            ])].sort();
            const instituteByProvince = Object.fromEntries(instituteBreakdown.map(i => [i.province, i.count]));
            const assessorByProvince = Object.fromEntries(assessorsData.map(i => [i.province, i.count]));
            const convenorByProvince = Object.fromEntries(convenorsData.map(i => [i.province, i.count]));
            safeApexRun(chartInstances.provinceInstitutesAssessorsConvenorsChart, (c) => {
                c.updateSeries([
                    { name: 'Institutes', data: sanitizeSeriesData(allProvinces.map(p => instituteByProvince[p] ?? 0)) },
                    { name: 'Assessors', data: sanitizeSeriesData(allProvinces.map(p => assessorByProvince[p] ?? 0)) },
                    { name: 'Convenors', data: sanitizeSeriesData(allProvinces.map(p => convenorByProvince[p] ?? 0)) }
                ]);
                c.updateOptions({
                    xaxis: { categories: allProvinces }
                });
            });
        }

        // CBT&A - Update with gender breakdown
        updateCbtaCard(summary.cbtaTotal);

        // ISCED, CBT Assessment, and RPL Assessment are now charts, not cards - handled in updateAllCharts()

        // Update additional cards
        updateAdditionalCards();
        
        // Update top summary cards
        updateTopSummaryCards();
    }

    // Update top summary cards (QAB's, Institutes, Enrollment, Assessors, Qualifications, Competencies)
    // Also updates carousel summary cards (carousel-card-*) so they stay in sync with filters
    function updateTopSummaryCards() {
        const summary = filteredData.summary || {};
        
        const setCardValue = (mainId, carouselId, value) => {
            const val = value != null ? value : 0;
            const formatted = typeof val === 'number' ? val.toLocaleString() : String(val);
            const mainEl = document.getElementById(mainId);
            const carouselEl = document.getElementById(carouselId);
            if (mainEl) mainEl.textContent = formatted;
            if (carouselEl) carouselEl.textContent = formatted;
        };
        
        setCardValue('card-qabs', 'carousel-card-qabs', summary.qabs?.total);
        setCardValue('card-institutes', 'carousel-card-institutes', summary.institutes?.total);
        setCardValue('card-enrollment', 'carousel-card-enrollment', summary.enrollment?.total);
        setCardValue('card-assessors', 'carousel-card-assessors', summary.assessors?.total);
        setCardValue('card-convenors', 'carousel-card-convenors', summary.convenors?.total);
        setCardValue('card-qualifications', 'carousel-card-qualifications', summary.qualifications?.total);
        setCardValue('card-competencies', 'carousel-card-competencies', summary.competencies?.total);
    }

    // Update CBT&A Card with Gender Breakdown
    function updateCbtaCard(cbtaData) {
        if (!cbtaData) return;
        
        const totalEl = document.getElementById('cbta-total');
        const maleEl = document.getElementById('cbta-male');
        const femaleEl = document.getElementById('cbta-female');
        const transEl = document.getElementById('cbta-trans');
        const maleProgress = document.getElementById('cbta-male-progress');
        const femaleProgress = document.getElementById('cbta-female-progress');
        
        if (totalEl) {
            const total = cbtaData.gender ? 
                (cbtaData.gender.male + cbtaData.gender.female + cbtaData.gender.trans) : 
                cbtaData.value;
            totalEl.textContent = total.toLocaleString();
        }
        
        if (cbtaData.gender) {
            const total = cbtaData.gender.male + cbtaData.gender.female + cbtaData.gender.trans;
            const malePercent = total > 0 ? (cbtaData.gender.male / total) * 100 : 0;
            const femalePercent = total > 0 ? (cbtaData.gender.female / total) * 100 : 0;
            
            if (maleEl) maleEl.textContent = cbtaData.gender.male.toLocaleString();
            if (femaleEl) femaleEl.textContent = cbtaData.gender.female.toLocaleString();
            if (transEl) transEl.textContent = cbtaData.gender.trans.toLocaleString();
            if (maleProgress) maleProgress.style.width = malePercent + '%';
            if (femaleProgress) femaleProgress.style.width = femalePercent + '%';
        }
    }

    // Update RPL Card with Gender Breakdown
    function updateRplCard(rplData) {
        if (!rplData) return;
        
        const totalEl = document.getElementById('rpl-total');
        const maleEl = document.getElementById('rpl-male');
        const femaleEl = document.getElementById('rpl-female');
        const transEl = document.getElementById('rpl-trans');
        const maleProgress = document.getElementById('rpl-male-progress');
        const femaleProgress = document.getElementById('rpl-female-progress');
        
        if (totalEl) {
            const total = rplData.gender ? 
                (rplData.gender.male + rplData.gender.female + rplData.gender.trans) : 
                rplData.total;
            totalEl.textContent = total.toLocaleString();
        }
        
        if (rplData.gender) {
            const total = rplData.gender.male + rplData.gender.female + rplData.gender.trans;
            const malePercent = total > 0 ? (rplData.gender.male / total) * 100 : 0;
            const femalePercent = total > 0 ? (rplData.gender.female / total) * 100 : 0;
            
            if (maleEl) maleEl.textContent = rplData.gender.male.toLocaleString();
            if (femaleEl) femaleEl.textContent = rplData.gender.female.toLocaleString();
            if (transEl) transEl.textContent = rplData.gender.trans.toLocaleString();
            if (maleProgress) maleProgress.style.width = malePercent + '%';
            if (femaleProgress) femaleProgress.style.width = femalePercent + '%';
        }
    }

    // Update additional cards (Instructors, Dropout, Status cards)
    function updateAdditionalCards() {
        const summary = filteredData.summary || {};
        
        // Instructors
        const instructorsCard = document.getElementById('card-instructors');
        const instructorsTrend = document.getElementById('instructors-trend');
        const instructorsMale = document.getElementById('instructors-male');
        const instructorsFemale = document.getElementById('instructors-female');
        const instructorsMalePct = document.getElementById('instructors-male-pct');
        const instructorsFemalePct = document.getElementById('instructors-female-pct');
        if (instructorsCard && summary.instructors) {
            instructorsCard.textContent = summary.instructors.total.toLocaleString();
        }
        if (summary.instructors) {
            const total = summary.instructors.total || 0;
            const male = summary.instructors.male ?? 0;
            const female = summary.instructors.female ?? 0;
            if (instructorsMale) instructorsMale.textContent = male.toLocaleString();
            if (instructorsFemale) instructorsFemale.textContent = female.toLocaleString();
            if (total > 0 && instructorsMalePct) instructorsMalePct.textContent = '(' + Math.round((male / total) * 100) + '%)';
            if (total > 0 && instructorsFemalePct) instructorsFemalePct.textContent = '(' + Math.round((female / total) * 100) + '%)';
        }
        if (instructorsTrend && summary.instructors) {
            const pct = summary.instructors.changePercent;
            const badge = formatTrendBadge(pct);
            instructorsTrend.textContent = badge;
            instructorsTrend.className = 'absolute top-3 right-3 text-xs font-medium px-2 py-0.5 rounded-full ' + (pct > 0 ? 'bg-success/90' : pct < 0 ? 'bg-danger/90' : 'bg-white/20') + ' text-white';
            instructorsTrend.style.display = (typeof pct === 'number' && !isNaN(pct) && pct !== 0) ? '' : 'none';
        }
        
        // Dropout
        const dropoutCard = document.getElementById('card-dropout');
        const dropoutMale = document.getElementById('dropout-male');
        const dropoutFemale = document.getElementById('dropout-female');
        const dropoutMalePct = document.getElementById('dropout-male-pct');
        const dropoutFemalePct = document.getElementById('dropout-female-pct');
        const dropoutRate = document.getElementById('dropout-rate');
        const dropoutTrend = document.getElementById('dropout-trend');
        if (summary.dropout) {
            if (dropoutCard) dropoutCard.textContent = summary.dropout.total.toLocaleString();
            if (dropoutMale) dropoutMale.textContent = (summary.dropout.male ?? 0).toLocaleString();
            if (dropoutFemale) dropoutFemale.textContent = (summary.dropout.female ?? 0).toLocaleString();
            const total = summary.dropout.total || 0;
            const male = summary.dropout.male ?? 0;
            const female = summary.dropout.female ?? 0;
            if (total > 0 && dropoutMalePct) dropoutMalePct.textContent = '(' + Math.round((male / total) * 100) + '%)';
            if (total > 0 && dropoutFemalePct) dropoutFemalePct.textContent = '(' + Math.round((female / total) * 100) + '%)';
            const enrollmentTotal = summary.enrollment?.total || 0;
            if (dropoutRate && enrollmentTotal > 0) {
                const rate = ((total / enrollmentTotal) * 100).toFixed(1);
                dropoutRate.textContent = '(' + rate + '% of enrollment)';
            } else if (dropoutRate) dropoutRate.textContent = '';
            const pct = summary.dropout.changePercent;
            if (dropoutTrend) {
                dropoutTrend.textContent = formatTrendBadge(pct);
                dropoutTrend.className = 'absolute top-3 right-3 text-xs font-medium px-2 py-0.5 rounded-full ' + (pct > 0 ? 'bg-danger/90' : pct < 0 ? 'bg-success/90' : 'bg-white/20') + ' text-white';
                dropoutTrend.style.display = (typeof pct === 'number' && !isNaN(pct) && pct !== 0) ? '' : 'none';
            }
        }
        
        // CBT&A Status
        if (summary.cbtaStatus) {
            const cbtaCompleted = document.getElementById('cbta-completed');
            const cbtaNyc = document.getElementById('cbta-nyc');
            const cbtaAbandoned = document.getElementById('cbta-abandoned');
            if (cbtaCompleted) cbtaCompleted.textContent = summary.cbtaStatus.completed.toLocaleString();
            if (cbtaNyc) cbtaNyc.textContent = summary.cbtaStatus.nyc.toLocaleString();
            if (cbtaAbandoned) cbtaAbandoned.textContent = summary.cbtaStatus.abandoned.toLocaleString();
        }
        
        // RPL Status
        if (summary.rplStatus) {
            const rplCompleted = document.getElementById('rpl-completed');
            const rplNyc = document.getElementById('rpl-nyc');
            const rplAbandoned = document.getElementById('rpl-abandoned');
            if (rplCompleted) rplCompleted.textContent = summary.rplStatus.completed.toLocaleString();
            if (rplNyc) rplNyc.textContent = summary.rplStatus.nyc.toLocaleString();
            if (rplAbandoned) rplAbandoned.textContent = summary.rplStatus.abandoned.toLocaleString();
        }
    }

    // ==================== Drag and Drop Functionality ====================

    let sortableInstances = {};

    // Initialize drag and drop for all dashboard rows
    function initializeDragAndDrop() {
        const rows = document.querySelectorAll('.dashboard-row');
        
        rows.forEach(row => {
            const rowId = row.getAttribute('data-row-id');
            if (!rowId) return;

            // Check if Sortable is available
            if (typeof Sortable === 'undefined') {
                console.warn('SortableJS is not loaded');
                return;
            }

            sortableInstances[rowId] = new Sortable(row, {
                animation: 200,
                handle: '.card-drag-handle', // Only allow dragging by handle
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                dragClass: 'sortable-drag',
                forceFallback: true, // Better mobile support
                fallbackTolerance: 3,
                onEnd: function(evt) {
                    // Save card order to localStorage
                    saveCardOrder();
                    // Reinitialize charts that might have been affected
                    reinitializeChartsAfterDrag(evt.item);
                }
            });
        });
    }

    // Save card order to localStorage
    function saveCardOrder() {
        const cardOrder = {};
        const rows = document.querySelectorAll('.dashboard-row');
        
        rows.forEach(row => {
            const rowId = row.getAttribute('data-row-id');
            if (!rowId) return;
            
            const cards = Array.from(row.querySelectorAll('.dashboard-card'));
            cardOrder[rowId] = cards.map(card => card.getAttribute('data-card-id'));
        });
        
        try {
            localStorage.setItem('nvqf-dashboard-card-order', JSON.stringify(cardOrder));
        } catch (e) {
            console.warn('Failed to save card order to localStorage:', e);
        }
    }

    // Restore card order from localStorage
    function restoreCardOrder() {
        try {
            const savedOrder = localStorage.getItem('nvqf-dashboard-card-order');
            if (!savedOrder) return;
            
            const cardOrder = JSON.parse(savedOrder);
            const rows = document.querySelectorAll('.dashboard-row');
            
            rows.forEach(row => {
                const rowId = row.getAttribute('data-row-id');
                if (!rowId || !cardOrder[rowId]) return;
                
                const orderedCardIds = cardOrder[rowId];
                const cards = Array.from(row.querySelectorAll('.dashboard-card'));
                
                // Create a map of card elements by their ID
                const cardMap = {};
                cards.forEach(card => {
                    const cardId = card.getAttribute('data-card-id');
                    if (cardId) {
                        cardMap[cardId] = card;
                    }
                });
                
                // Reorder cards according to saved order
                orderedCardIds.forEach(cardId => {
                    const card = cardMap[cardId];
                    if (card && card.parentNode === row) {
                        row.appendChild(card);
                    }
                });
            });
            
            // Force a reflow to ensure DOM is updated
            void document.body.offsetHeight;
        } catch (e) {
            console.warn('Failed to restore card order from localStorage:', e);
        }
    }

    // Reinitialize charts after drag (if needed)
    function reinitializeChartsAfterDrag(draggedCard) {
        // Check if the dragged card contains any charts
        const chartContainers = draggedCard.querySelectorAll('[id$="-chart"]');
        
        if (chartContainers.length > 0) {
            // Small delay to ensure DOM is updated
            setTimeout(() => {
                Object.values(chartInstances).forEach(chart => {
                    if (!chart) return;
                    try {
                        if (typeof chart.resize === 'function') chart.resize();
                        else if (typeof chart.update === 'function') chart.update('none');
                    } catch (_) {}
                });
            }, 100);
        }
    }

    // Reset card order to default (remove from localStorage)
    function resetCardOrder() {
        try {
            localStorage.removeItem('nvqf-dashboard-card-order');
            location.reload(); // Reload to restore default order
        } catch (e) {
            console.warn('Failed to reset card order:', e);
        }
    }

    // Expose reset function globally for debugging
    window.resetDashboardCardOrder = resetCardOrder;

})();

