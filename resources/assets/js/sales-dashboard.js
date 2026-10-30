(function () {
  "use strict";

  function rgbaFromRgb(rgb, alpha) {
    return "rgba(" + rgb + ", " + alpha + ")";
  }

  function buildSalesOverviewGradientStops(rgb, baseAlpha, peakOpacity, midOpacity) {
    var base = rgbaFromRgb(rgb, baseAlpha);
    return [
      { offset: 0, color: base, opacity: peakOpacity },
      { offset: 50, color: base, opacity: midOpacity },
      { offset: 100, color: rgbaFromRgb(rgb, 0), opacity: 0 },
    ];
  }

  function normalizePaletteRgb(value, fallback) {
    if (!value || typeof value !== "string") return fallback;
    var trimmed = value.trim();
    if (/^\d+\s*,\s*\d+\s*,\s*\d+$/.test(trimmed)) {
      return trimmed.replace(/\s+/g, " ");
    }
    return fallback;
  }

  function registrationTrendsLegendDotHtml() {
    return '<span class="registration-trends-legend-dot"></span>';
  }

  function getNvqfTrendChartLayout(chartElement) {
    var chartHeight = 290;
    var root = document.getElementById("nvqf-dashboard-root");
    var isNvqfDashboard = !!(root && chartElement && root.contains(chartElement));
    if (isNvqfDashboard) {
      chartHeight = 330;
    }
    return { chartHeight: chartHeight, isNvqfDashboard: isNvqfDashboard };
  }

  var REGISTRATION_DASHBOARD_TREND_CHART_SELECTORS = [
    "#registration-trends",
    "#fee-collection-trends-chart",
    "#qab-performance-overview-chart",
  ];

  var isResizingRegistrationDashboardTrendCharts = false;
  window.__hrmsChartScrollPauseUntil = 0;

  function hrmsTrendChartsScrollPaused() {
    return Date.now() < (window.__hrmsChartScrollPauseUntil || 0);
  }

  function resizeRegistrationDashboardTrendCharts() {
    // chart.resize() can re-enter ResizeObserver synchronously and freeze the tab.
    if (isResizingRegistrationDashboardTrendCharts) return;
    if (hrmsTrendChartsScrollPaused()) return;
    isResizingRegistrationDashboardTrendCharts = true;
    try {
      var charts = [
        window.registrationTrendsChart,
        window.feeCollectionTrendsChart,
        window.qabPerformanceOverviewChart,
      ];
      charts.forEach(function (chart) {
        if (!chart || typeof chart.resize !== "function") return;
        try {
          chart.resize();
        } catch (e) {}
      });
    } finally {
      window.requestAnimationFrame(function () {
        isResizingRegistrationDashboardTrendCharts = false;
      });
    }
  }

  function scheduleRegistrationDashboardTrendChartsResize() {
    bindRegistrationDashboardTrendChartsResize();
    if (hrmsTrendChartsScrollPaused()) return;
    // One rAF pass only — repeated timeouts caused scroll freezes on Attendance/Leave.
    window.requestAnimationFrame(function () {
      resizeRegistrationDashboardTrendCharts();
    });
  }

  function bindRegistrationDashboardTrendChartsResize() {
    if (window.__registrationDashboardTrendChartsResizeBound) return;
    window.__registrationDashboardTrendChartsResizeBound = true;

    var resizeTimer;
    window.addEventListener("resize", function () {
      window.clearTimeout(resizeTimer);
      resizeTimer = window.setTimeout(resizeRegistrationDashboardTrendCharts, 200);
    });

    // Pause chart.resize while the user scrolls (capture so nested overflow scrolls count).
    window.addEventListener(
      "scroll",
      function () {
        window.__hrmsChartScrollPauseUntil = Date.now() + 280;
      },
      { capture: true, passive: true },
    );

    window.addEventListener("load", function () {
      scheduleRegistrationDashboardTrendChartsResize();
    });

    if (document.documentElement) {
      var layoutTimer;
      var layoutObserver = new MutationObserver(function () {
        if (hrmsTrendChartsScrollPaused()) return;
        window.clearTimeout(layoutTimer);
        layoutTimer = window.setTimeout(scheduleRegistrationDashboardTrendChartsResize, 200);
      });
      layoutObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ["data-toggled", "data-nav-layout", "class"],
      });
    }

    if (typeof ResizeObserver !== "undefined") {
      REGISTRATION_DASHBOARD_TREND_CHART_SELECTORS.forEach(function (selector) {
        var el = document.querySelector(selector);
        if (!el) return;
        var ro = new ResizeObserver(function () {
          if (isResizingRegistrationDashboardTrendCharts) return;
          if (hrmsTrendChartsScrollPaused()) return;
          window.clearTimeout(el.__hrmsChartResizeTimer);
          el.__hrmsChartResizeTimer = window.setTimeout(resizeRegistrationDashboardTrendCharts, 200);
        });
        // Observe the chart host only — parent observation caused resize loops on scroll.
        ro.observe(el);
      });
    }
  }

  function renderRegistrationDashboardTrendChart(chart) {
    if (!chart || typeof chart.render !== "function") return;
    var result = chart.render();
    // Avoid cascading resize storms right after render.
    if (result && typeof result.then === "function") {
      result.then(function () {
        scheduleRegistrationDashboardTrendChartsResize();
      });
    } else {
      scheduleRegistrationDashboardTrendChartsResize();
    }
  }

  window.resizeRegistrationDashboardTrendCharts = resizeRegistrationDashboardTrendCharts;
  window.scheduleRegistrationDashboardTrendChartsResize =
    scheduleRegistrationDashboardTrendChartsResize;

  function buildNvqfTrendChartLegendOptions(seriesCount, extra) {
    extra = extra || {};
    var markers = [];
    for (var i = 0; i < seriesCount; i++) {
      markers.push(registrationTrendsLegendDotHtml);
    }
    return {
      show: true,
      showForSingleSeries: true,
      showForNullSeries: true,
      position: extra.position || "top",
      horizontalAlign: extra.horizontalAlign || "center",
      offsetX: 0,
      offsetY: extra.offsetY != null ? extra.offsetY : 8,
      fontWeight: 600,
      fontSize: extra.fontSize || "11px",
      itemMargin: extra.itemMargin || { horizontal: 10, vertical: 2 },
      labels: { colors: "#74767c" },
      markers: {
        size: 4,
        strokeWidth: 0,
        offsetX: 0,
        offsetY: 0,
        customHTML: markers,
      },
    };
  }

  function isRegistrationTrendsQabMode(chartElement, registrationTrendsData) {
    if (window.nvqfQabManagerDashboard === true) return true;
    if (registrationTrendsData && registrationTrendsData.qabTrends) return true;
    if (chartElement && chartElement.getAttribute("data-qab-trends") === "1") return true;
    var summaryEl = document.getElementById("registration-trends-summary");
    if (summaryEl && summaryEl.getAttribute("data-qab-trends") === "1") return true;
    var tableEl = document.getElementById("registration-trends-table");
    if (tableEl && tableEl.getAttribute("data-qab-trends") === "1") return true;
    return false;
  }

  function padTrendSeriesArray(values, length) {
    var arr = values && Array.isArray(values) ? values.slice() : [];
    while (arr.length < length) arr.push(0);
    return arr.slice(0, length);
  }

  function buildNvqfTrendChartXaxisOptions(categories, extra) {
    var opts = {
      type: "category",
      categories: categories || [],
      axisBorder: {
        color: "rgba(119, 119, 142, 0.05)",
        offsetX: 0,
        offsetY: 0,
      },
      axisTicks: {
        show: false,
        borderType: "solid",
        color: "rgba(119, 119, 142, 0.05)",
        width: 6,
        offsetX: 0,
        offsetY: 0,
      },
      labels: {
        rotate: -90,
        style: {
          colors: "#8c9097",
          fontSize: "11px",
          fontWeight: 600,
          cssClass: "apexcharts-xaxis-label",
        },
      },
      tooltip: {
        enabled: true,
      },
    };
    if (extra && extra.labels) {
      Object.assign(opts.labels, extra.labels);
    }
    if (extra && extra.tooltip) {
      Object.assign(opts.tooltip, extra.tooltip);
    }
    return opts;
  }

  /**
   * Institute Registration Trends — Sales Overview area style; Renewals fixed amber; Total as dashed line overlay.
   */
  function getRegistrationTrendsVisualOptions(isNvqfDashboard) {
    var cNew = "92, 103, 247";
    var cRenew = "245, 158, 11";
    var cTotal = "255, 142, 111";
    var cSubmitted = "236, 72, 153";

    if (isNvqfDashboard) {
      var root = document.getElementById("nvqf-dashboard-root");
      var r = root ? getComputedStyle(root) : null;
      var pick = function (name, fallback) {
        var v = r && r.getPropertyValue(name).trim();
        return normalizePaletteRgb(v, fallback);
      };
      cNew = pick("--nvqf-palette-1-rgb", cNew);
      // Yellow slot varies by palette preset — prefer palette-4 (#F59E0B in default), then explicit amber.
      cRenew = pick("--nvqf-palette-4-rgb", pick("--nvqf-palette-7-rgb", cRenew));
      cTotal = pick("--nvqf-palette-3-rgb", cTotal);
      cSubmitted = pick("--nvqf-palette-5-rgb", cSubmitted);
    }

    return {
      cNew: cNew,
      cRenew: cRenew,
      cTotal: cTotal,
      cSubmitted: cSubmitted,
      colors: [
        "rgb(" + cTotal + ")",
        "rgb(" + cNew + ")",
        rgbaFromRgb(cRenew, 0.9),
        rgbaFromRgb(cSubmitted, 0.9),
      ],
      fill: {
        type: ["solid", "gradient", "gradient", "gradient"],
        opacity: [0, 1, 1, 1],
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.45,
          opacityTo: 0.12,
          stops: [0, 90, 100],
          colorStops: [
            [],
            buildSalesOverviewGradientStops(cNew, 1, 0.35, 0.22),
            buildSalesOverviewGradientStops(cRenew, 1, 0.58, 0.42),
            buildSalesOverviewGradientStops(cSubmitted, 1, 0.5, 0.32),
          ],
        },
      },
      stroke: {
        curve: ["smooth", "smooth", "smooth", "smooth"],
        width: [2, 2, 2, 2],
        lineCap: "round",
        dashArray: [4, 0, 0, 0],
      },
      grid: {
        borderColor: "#f1f1f1",
        strokeDashArray: 3,
      },
      legend: buildNvqfTrendChartLegendOptions(4),
      yaxis: {
        axisBorder: {
          show: true,
          color: "rgba(119, 119, 142, 0.05)",
          offsetX: 0,
          offsetY: 0,
        },
        axisTicks: {
          show: true,
          borderType: "solid",
          color: "rgba(119, 119, 142, 0.05)",
          width: 6,
          offsetX: 0,
          offsetY: 0,
        },
        labels: {
          style: {
            colors: "#8c9097",
            fontSize: "11px",
            fontWeight: 600,
          },
        },
      },
    };
  }

  function getQabApplicationTrendsVisualOptions(isNvqfDashboard) {
    var base = getRegistrationTrendsVisualOptions(isNvqfDashboard);
    var cNewAff = base.cTotal;
    var cRenewAff = "16, 185, 129";

    if (isNvqfDashboard) {
      var root = document.getElementById("nvqf-dashboard-root");
      var r = root ? getComputedStyle(root) : null;
      var pick = function (name, fallback) {
        var v = r && r.getPropertyValue(name).trim();
        return normalizePaletteRgb(v, fallback);
      };
      cNewAff = pick("--nvqf-palette-2-rgb", cNewAff);
      cRenewAff = pick("--nvqf-palette-6-rgb", cRenewAff);
    }

    var seriesColors = [
      "rgb(" + base.cNew + ")",
      rgbaFromRgb(base.cRenew, 0.9),
      rgbaFromRgb(cNewAff, 0.9),
      rgbaFromRgb(cRenewAff, 0.9),
    ];
    var gradientStops = [
      buildSalesOverviewGradientStops(base.cNew, 1, 0.35, 0.22),
      buildSalesOverviewGradientStops(base.cRenew, 1, 0.58, 0.42),
      buildSalesOverviewGradientStops(cNewAff, 1, 0.45, 0.28),
      buildSalesOverviewGradientStops(cRenewAff, 1, 0.5, 0.32),
    ];

    return {
      cNew: base.cNew,
      cRenew: base.cRenew,
      cNewAff: cNewAff,
      cRenewAff: cRenewAff,
      colors: seriesColors,
      fill: {
        type: ["gradient", "gradient", "gradient", "gradient"],
        opacity: [1, 1, 1, 1],
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.45,
          opacityTo: 0.12,
          stops: [0, 90, 100],
          colorStops: gradientStops,
        },
      },
      stroke: {
        curve: ["smooth", "smooth", "smooth", "smooth"],
        width: [2, 2, 2, 2],
        lineCap: "round",
        dashArray: [0, 0, 0, 0],
      },
      legend: buildNvqfTrendChartLegendOptions(4, {
        fontSize: "10px",
        offsetY: 4,
        itemMargin: { horizontal: 8, vertical: 3 },
      }),
      grid: Object.assign({}, base.grid, {
        padding: { top: 8, right: 8, bottom: 0, left: 8 },
      }),
      yaxis: base.yaxis,
    };
  }

  function buildRegistrationTrendAreaSeries(name, data, colorRgb) {
    return {
      name: name,
      type: "area",
      data: data,
      color: "rgb(" + colorRgb + ")",
    };
  }

// Function to initialize/update Registration Trends chart
window.initRegistrationTrendsChart = function() {
  var chartElement = document.querySelector("#registration-trends");
  if (!chartElement) {
    return;
  }
  
  // Prefer last applied filter cache, then data-trends attribute, then dashboardData.
  var registrationTrendsData = null;
  if (window.__hrmsMasterFilterCharts && window.__hrmsMasterFilterCharts.registrationTrends) {
    registrationTrendsData = window.__hrmsMasterFilterCharts.registrationTrends;
  }
  if (!registrationTrendsData || typeof registrationTrendsData !== "object") {
    try {
      var rawTrends = chartElement.getAttribute("data-trends");
      if (rawTrends) {
        registrationTrendsData = JSON.parse(rawTrends);
      }
    } catch (e) {
      registrationTrendsData = null;
    }
  }
  if (!registrationTrendsData || typeof registrationTrendsData !== "object") {
    registrationTrendsData = (window.dashboardData && window.dashboardData.registrationTrends) || {
      labels: [],
      data: [],
    };
  } else {
    window.dashboardData = window.dashboardData || {};
    window.dashboardData.registrationTrends = registrationTrendsData;
    try {
      chartElement.setAttribute("data-trends", JSON.stringify(registrationTrendsData));
    } catch (e) {}
  }
  var isQabTrends = isRegistrationTrendsQabMode(chartElement, registrationTrendsData);
  var isAttendanceTrends =
    registrationTrendsData.attendanceTrends === true ||
    chartElement.getAttribute("data-attendance-trends") === "1";

  var layout = getNvqfTrendChartLayout(chartElement);
  var chartHeight = layout.chartHeight + (isQabTrends ? 40 : 0);
  var vis = isQabTrends
    ? getQabApplicationTrendsVisualOptions(layout.isNvqfDashboard)
    : getRegistrationTrendsVisualOptions(layout.isNvqfDashboard);

  // Prepare series data
  var registrationSeries = [];
  var trendLabels = registrationTrendsData.labels || [];
  var trendLen = trendLabels.length;

  if (isQabTrends) {
    registrationSeries.push(buildRegistrationTrendAreaSeries(
      "New Registrations",
      padTrendSeriesArray(registrationTrendsData.data, trendLen),
      vis.cNew
    ));
    registrationSeries.push(buildRegistrationTrendAreaSeries(
      "Renewal Registrations",
      padTrendSeriesArray(registrationTrendsData.renewalData, trendLen),
      vis.cRenew
    ));
    registrationSeries.push(buildRegistrationTrendAreaSeries(
      "New Affiliations",
      padTrendSeriesArray(registrationTrendsData.newAffiliationData, trendLen),
      vis.cNewAff
    ));
    registrationSeries.push(buildRegistrationTrendAreaSeries(
      "Renewal Affiliations",
      padTrendSeriesArray(registrationTrendsData.renewalAffiliationData, trendLen),
      vis.cRenewAff
    ));
  } else {
    var totalData = [];
    if (registrationTrendsData.totalData && Array.isArray(registrationTrendsData.totalData)) {
      totalData = registrationTrendsData.totalData;
    } else if (registrationTrendsData.data && Array.isArray(registrationTrendsData.data)) {
      totalData = registrationTrendsData.data.map(function (val, idx) {
        var renewal = registrationTrendsData.renewalData && registrationTrendsData.renewalData[idx]
          ? registrationTrendsData.renewalData[idx]
          : 0;
        return val + renewal;
      });
    }

    registrationSeries.push({
      name: "Total Applications",
      type: "line",
      data: totalData,
    });

    registrationSeries.push({
      name: "New Registrations",
      type: "area",
      data: (registrationTrendsData.data && Array.isArray(registrationTrendsData.data))
        ? registrationTrendsData.data
        : (registrationTrendsData.data || []),
      fill: {
        type: "gradient",
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.45,
          opacityTo: 0.12,
          stops: [0, 90, 100],
          colorStops: buildSalesOverviewGradientStops(vis.cNew, 1, 0.35, 0.22),
        },
      },
    });

    registrationSeries.push({
      name: "Renewals",
      type: "area",
      data: (registrationTrendsData.renewalData && Array.isArray(registrationTrendsData.renewalData))
        ? registrationTrendsData.renewalData
        : [],
      fill: {
        type: "gradient",
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.72,
          opacityTo: 0.28,
          stops: [0, 85, 100],
          colorStops: buildSalesOverviewGradientStops(vis.cRenew, 1, 0.58, 0.42),
        },
      },
    });

    registrationSeries.push({
      name: "Submitted Applications",
      type: "area",
      data: (registrationTrendsData.submittedData && Array.isArray(registrationTrendsData.submittedData))
        ? registrationTrendsData.submittedData
        : [],
      fill: {
        type: "gradient",
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.55,
          opacityTo: 0.22,
          stops: [0, 88, 100],
          colorStops: buildSalesOverviewGradientStops(vis.cSubmitted, 1, 0.5, 0.32),
        },
      },
    });

    registrationSeries[0].color = "rgb(" + vis.cTotal + ")";
    registrationSeries[1].color = "rgb(" + vis.cNew + ")";
    registrationSeries[2].color = "rgb(" + vis.cRenew + ")";
    registrationSeries[3].color = "rgb(" + vis.cSubmitted + ")";

    if (isAttendanceTrends) {
      // Same overlapping smooth area style as Application Trends — only labels change.
      registrationSeries[0].name = "Attendance Rate";
      registrationSeries[1].name = "Present %";
      registrationSeries[2].name = "Absent %";
      registrationSeries[3].name = "Late %";
      // Drop opaque per-series fills so large Absent counts don't look like stacked bars.
      for (var si = 1; si < registrationSeries.length; si++) {
        delete registrationSeries[si].fill;
      }
    }
  }

  var attendanceYaxis = isAttendanceTrends
    ? Object.assign({}, vis.yaxis, {
        min: 0,
        max: 100,
        tickAmount: 5,
        labels: Object.assign({}, (vis.yaxis && vis.yaxis.labels) || {}, {
          formatter: function (val) {
            var n = Number(val);
            if (!isFinite(n)) n = 0;
            return n.toFixed(0) + "%";
          },
        }),
      })
    : vis.yaxis;

  var options = {
    chart: {
      height: chartHeight,
      type: "line",
      stacked: false,
      toolbar: {
        show: false,
      },
      redrawOnParentResize: false,
      redrawOnWindowResize: false,
      animations: {
        enabled: false,
      },
      dropShadow: {
        enabled: false,
        enabledOnSeries: undefined,
        top: 0,
        left: 0,
        blur: 4,
        color: "#000",
        opacity: 0.3,
      },
      fontFamily: "Helvetica, Arial, sans-serif",
    },
    grid: vis.grid,
    dataLabels: {
      enabled: false,
    },
    stroke: vis.stroke,
    markers: { size: 0, shape: "circle", hover: { size: 0 } },
    legend: vis.legend,
    series: registrationSeries,
    // Attendance: light washes under lines (Application Trends look), not solid stacked blocks.
    fill: isAttendanceTrends
      ? {
          type: ["solid", "gradient", "gradient", "gradient"],
          opacity: [0, 0.22, 0.22, 0.22],
          gradient: {
            shadeIntensity: 1,
            opacityFrom: 0.22,
            opacityTo: 0.04,
            stops: [0, 90, 100],
            colorStops: [
              [],
              buildSalesOverviewGradientStops(vis.cNew, 0.85, 0.18, 0.05),
              buildSalesOverviewGradientStops(vis.cRenew, 0.85, 0.18, 0.05),
              buildSalesOverviewGradientStops(vis.cSubmitted, 0.85, 0.18, 0.05),
            ],
          },
        }
      : vis.fill,
    colors: vis.colors,
    yaxis: attendanceYaxis,
    xaxis: buildNvqfTrendChartXaxisOptions(registrationTrendsData.labels || []),
    tooltip: {
      shared: true,
      intersect: false,
      theme: "light",
      y: isAttendanceTrends
        ? {
            formatter: function (val) {
              var n = Number(val);
              if (!isFinite(n)) n = 0;
              return n.toFixed(1) + "%";
            },
          }
        : undefined,
    },
  };

  // If chart already exists, recreate when chart type/series mix changed (line+bar → area)
  if (window.registrationTrendsChart) {
    try {
      window.registrationTrendsChart.destroy();
    } catch (e) {
      console.error("Error destroying registration trends chart:", e);
    }
    window.registrationTrendsChart = null;
  }

  window.registrationTrendsChart = new ApexCharts(chartElement, options);
  renderRegistrationDashboardTrendChart(window.registrationTrendsChart);
};

// Initialize chart on load
if (document.querySelector("#registration-trends")) {
  window.initRegistrationTrendsChart();
}
/* Registration Trends */

  function getNvqfPaletteRgb(index, fallback) {
    var root = document.getElementById("nvqf-dashboard-root");
    var r = root ? getComputedStyle(root) : null;
    if (!r) return fallback;
    var v = r.getPropertyValue("--nvqf-palette-" + index + "-rgb").trim();
    return v || fallback;
  }

  /**
   * Employees widget (#monthly-target): Admin Pool = palette-4 (yellow),
   * Posted Employee = palette-3 (green). Series order is [adminPool, posted].
   */
  var NVQF_INSTITUTE_TYPE_PALETTE_FALLBACK_RGB = {
    AdminPool: "245, 158, 11",
    Posted: "16, 185, 129",
  };

  function getNvqfPaletteColor(slot, fallbackRgb) {
    return "rgb(" + getNvqfPaletteRgb(slot, fallbackRgb) + ")";
  }

  function getInstitutesChartColors() {
    return [
      getNvqfPaletteColor(4, NVQF_INSTITUTE_TYPE_PALETTE_FALLBACK_RGB.AdminPool),
      getNvqfPaletteColor(3, NVQF_INSTITUTE_TYPE_PALETTE_FALLBACK_RGB.Posted),
    ];
  }

  /** Certificates + Fee Challans: blue = palette-1, pink = palette-5, yellow = palette-4. */
  var NVQF_WIDGET_PALETTE_FALLBACK_RGB = {
    blue: "47, 71, 152",
    pink: "236, 72, 153",
    yellow: "245, 158, 11",
  };

  function getCertificatesChartColors() {
    return [
      getNvqfPaletteColor(1, NVQF_WIDGET_PALETTE_FALLBACK_RGB.blue),
      getNvqfPaletteColor(5, NVQF_WIDGET_PALETTE_FALLBACK_RGB.pink),
      getNvqfPaletteColor(4, NVQF_WIDGET_PALETTE_FALLBACK_RGB.yellow),
    ];
  }

  function getFeeChallansChartColors() {
    return [
      getNvqfPaletteColor(1, NVQF_WIDGET_PALETTE_FALLBACK_RGB.blue),
      getNvqfPaletteColor(4, NVQF_WIDGET_PALETTE_FALLBACK_RGB.yellow),
    ];
  }

  window.getInstitutesChartColors = getInstitutesChartColors;
  window.getCertificatesChartColors = getCertificatesChartColors;
  window.getFeeChallansChartColors = getFeeChallansChartColors;

  function formatDashboardCurrency(val) {
    var n = typeof val === "number" ? val : parseFloat(val);
    if (isNaN(n)) return "Rs. 0";
    return "Rs. " + n.toLocaleString();
  }

  // Fee Collection monthly bars: cycle palette slots 1 → 3 → 4 → 5, then repeat.
  // Never use slot 2 (medium blue), 6–7 (red), or 8 (near-black).
  var FEE_COLLECTION_BAR_PALETTE_SLOTS = [1, 3, 4, 5];

  var FEE_COLLECTION_BAR_SLOT_FALLBACK_RGB = {
    1: "47, 71, 152", // #2F4798
    3: "16, 185, 129", // #10B981
    4: "245, 158, 11", // #F59E0B
    5: "236, 72, 153", // #EC4899
  };

  function getFeeCollectionBarColors(barCount) {
    var colors = [];
    var slotCount = FEE_COLLECTION_BAR_PALETTE_SLOTS.length;
    for (var i = 0; i < barCount; i++) {
      var slot = FEE_COLLECTION_BAR_PALETTE_SLOTS[i % slotCount];
      var fallback = FEE_COLLECTION_BAR_SLOT_FALLBACK_RGB[slot] || "47, 71, 152";
      colors.push("rgb(" + getNvqfPaletteRgb(slot, fallback) + ")");
    }
    return colors;
  }

  function buildFeeCollectionChartSeries(feeData) {
    var series = feeData && feeData.series ? feeData.series : {};
    if (feeData && feeData.organizationChart) {
      return [
        { name: "Head", data: series.head || [] },
        { name: "Head Office", data: series.head_office || [] },
        { name: "Regional Office", data: series.regional_office || [] },
        { name: "Sub Office", data: series.sub_office || [] },
      ];
    }
    var chartSeries = [];
    if (series.registration && series.registration.length) {
      chartSeries.push({ name: "Registration Fee Collection", data: series.registration });
    }
    if (series.affiliation && series.affiliation.length) {
      chartSeries.push({ name: "Affiliation Fee Collection", data: series.affiliation });
    }
    chartSeries.push({
      name: "Total Fee Collection",
      data: series.total || [],
    });
    return chartSeries;
  }

  function getOrganizationChartColors() {
    // Head bar uses Head Office color; legend only lists office types.
    return [
      "rgb(" + getNvqfPaletteRgb(1, "92, 103, 247") + ")",
      "rgb(" + getNvqfPaletteRgb(1, "92, 103, 247") + ")",
      "rgb(" + getNvqfPaletteRgb(4, "245, 158, 11") + ")",
      "rgb(" + getNvqfPaletteRgb(3, "16, 185, 129") + ")",
    ];
  }

  function buildOrganizationChartTooltip(labels, chartSeries, colors) {
    return function (opts) {
      var dataPointIndex = opts.dataPointIndex;
      var category = labels[dataPointIndex] || "";
      var html =
        '<div class="apexcharts-tooltip-title" style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">' +
        category +
        "</div>";

      chartSeries.forEach(function (item, seriesIndex) {
        var raw = item.data && item.data[dataPointIndex];
        if (raw == null || raw === "") return;
        var val = typeof raw === "object" && raw !== null ? raw.y : raw;
        if (val == null || isNaN(Number(val))) return;
        var color = (colors && colors[seriesIndex]) || "#5c67f7";
        html +=
          '<div class="apexcharts-tooltip-series-group apexcharts-active" style="order: 1; display: flex; align-items: center;">' +
          '<span class="apexcharts-tooltip-marker" style="background-color: ' +
          color +
          ';"></span>' +
          '<div class="apexcharts-tooltip-text" style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">' +
          '<div class="apexcharts-tooltip-y-group">' +
          '<span class="apexcharts-tooltip-text-y-label">' +
          item.name +
          ": </span>" +
          '<span class="apexcharts-tooltip-text-y-value">' +
          Number(val).toLocaleString() +
          "</span></div></div></div>";
      });

      return html;
    };
  }

  function getFeeCollectionChartColors(chartSeries, barCount) {
    if (chartSeries.length === 1) {
      return getFeeCollectionBarColors(barCount || 0);
    }
    var colors = [];
    if (chartSeries.length > 1) {
      colors.push("rgb(" + getNvqfPaletteRgb(1, "92, 103, 247") + ")");
    }
    if (chartSeries.length > 2) {
      colors.push("rgb(" + getNvqfPaletteRgb(4, "245, 158, 11") + ")");
    }
    colors.push("rgba(" + getNvqfPaletteRgb(3, "255, 142, 111") + ", 0.92)");
    return colors;
  }

  window.getFeeCollectionBarColors = getFeeCollectionBarColors;

  function buildFeeCollectionDistributedTooltip(labels, seriesName, barColors) {
    return function (opts) {
      var dataPointIndex = opts.dataPointIndex;
      var seriesIndex = opts.seriesIndex;
      var label =
        labels[dataPointIndex] ||
        (opts.w.globals.categoryLabels && opts.w.globals.categoryLabels[dataPointIndex]) ||
        "";
      var raw = opts.series[seriesIndex][dataPointIndex];
      var val = typeof raw === "object" && raw !== null ? raw.y : raw;
      var point = opts.w.config.series[seriesIndex].data[dataPointIndex];
      var color =
        (point && point.fillColor) ||
        (barColors && barColors[dataPointIndex]) ||
        (opts.w.globals.colors && opts.w.globals.colors[dataPointIndex]) ||
        opts.w.globals.colors[seriesIndex];

      return (
        '<div class="apexcharts-tooltip-title" style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">' +
        label +
        '</div><div class="apexcharts-tooltip-series-group apexcharts-active" style="order: 1; display: flex;"><span class="apexcharts-tooltip-marker" style="background-color: ' +
        color +
        ';"></span><div class="apexcharts-tooltip-text" style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;"><div class="apexcharts-tooltip-y-group"><span class="apexcharts-tooltip-text-y-label">' +
        seriesName +
        ': </span><span class="apexcharts-tooltip-text-y-value">' +
        formatDashboardCurrency(val) +
        "</span></div></div></div>"
      );
    };
  }

  function buildFeeCollectionTrendsChartOptions(feeData, chartElement) {
    var isOrganizationChart = !!(feeData && feeData.organizationChart) ||
      (chartElement && chartElement.getAttribute("data-organization-chart") === "1");
    var chartSeries = buildFeeCollectionChartSeries(feeData);
    var labels = feeData.labels || [];
    var totalSeries = chartSeries[chartSeries.length - 1];
    var totalData = totalSeries && totalSeries.data ? totalSeries.data : [];
    var barCount = totalData.length || labels.length;
    var isDistributedBars = chartSeries.length === 1;
    var barColors = isDistributedBars ? getFeeCollectionBarColors(barCount) : [];
    var colors = isOrganizationChart
      ? getOrganizationChartColors()
      : (isDistributedBars
        ? barColors
        : getFeeCollectionChartColors(chartSeries, barCount));
    var layout = getNvqfTrendChartLayout(chartElement);
    var chartHeight = layout.chartHeight || 360;
    var series = isDistributedBars
      ? chartSeries
      : chartSeries.map(function (item) {
          return {
            name: item.name,
            type: "column",
            data: item.data || [],
          };
        });
    var strokeWidth = series.map(function () {
      return 0;
    });
    var xaxis = buildNvqfTrendChartXaxisOptions(labels, {
      labels: {
        trim: true,
        hideOverlappingLabels: true,
        maxHeight: 140,
        rotate: isOrganizationChart ? -25 : undefined,
      },
      tooltip: {
        enabled: true,
        formatter: function (val) {
          return val;
        },
      },
    });
    xaxis.axisBorder = {
      show: true,
      color: "rgba(167, 180, 201 ,0.2)",
      offsetX: 0,
      offsetY: 0,
    };
    xaxis.axisTicks = {
      show: true,
      borderType: "solid",
      color: "rgba(167, 180, 201 ,0.2)",
      width: 6,
      offsetX: 0,
      offsetY: 0,
    };
    xaxis.crosshairs = {
      fill: {
        type: "solid",
        color: "#E8EAED",
      },
    };

    var chartConfig = {
      type: isDistributedBars ? "bar" : "line",
      height: chartHeight,
      toolbar: { show: false },
      fontFamily: "Helvetica, Arial, sans-serif",
      animations: {
        enabled: true,
        easing: "easeinout",
        speed: 450,
        dynamicAnimation: {
          enabled: true,
          speed: 350,
        },
      },
    };

    var formatYValue = isOrganizationChart
      ? function (val) {
          var n = typeof val === "number" ? val : parseFloat(val);
          if (isNaN(n)) return "0";
          return Math.round(n).toLocaleString();
        }
      : function (val) {
          return formatDashboardCurrency(val);
        };

    var baseOptions = {
      series: series,
      chart: chartConfig,
      plotOptions: {
        bar: {
          horizontal: false,
          columnWidth: chartSeries.length > 1 ? "55%" : "42%",
          borderRadius: 8,
          borderRadiusApplication: "end",
          distributed: isDistributedBars,
        },
      },
      colors: colors,
      dataLabels: { enabled: false },
      grid: {
        borderColor: "rgba(167, 180, 201 ,0.2)",
        strokeDashArray: 4,
        padding: { top: 10, right: 10, bottom: 4, left: 10 },
      },
      xaxis: xaxis,
      yaxis: {
        labels: {
          style: { colors: "#8c9097", fontSize: "11px", fontWeight: 600 },
          formatter: function (val) {
            var n = typeof val === "number" ? val : parseFloat(val);
            if (isNaN(n)) return val;
            if (isOrganizationChart) {
              return Math.round(n).toLocaleString();
            }
            if (n >= 1000000) return (n / 1000000).toFixed(1) + "M";
            if (n >= 1000) return (n / 1000).toFixed(0) + "K";
            return n.toLocaleString();
          },
        },
        title: {
          text: isOrganizationChart ? "Employees" : "Fees Collected (PKR)",
          style: { fontSize: "12px", fontWeight: 600, color: "#8c9097" },
        },
        forceNiceScale: isOrganizationChart,
        decimalsInFloat: isOrganizationChart ? 0 : undefined,
      },
      legend: {
        show: chartSeries.length > 1,
        position: "top",
        horizontalAlign: "center",
        fontSize: "11px",
        fontWeight: 600,
        labels: { colors: "#74767c" },
        offsetY: 0,
        // One Head on the x-axis — do not list "Head" next to "Head Office".
        customLegendItems: isOrganizationChart
          ? ["Head Office", "Regional Office", "Sub Office"]
          : undefined,
        markers: {
          width: 8,
          height: 8,
          radius: 12,
          strokeWidth: 0,
          fillColors: isOrganizationChart
            ? getOrganizationChartColors().slice(1)
            : undefined,
        },
      },
      tooltip: isOrganizationChart
        ? {
            enabled: true,
            shared: true,
            intersect: false,
            theme: "light",
            custom: buildOrganizationChartTooltip(labels, chartSeries, colors),
          }
        : isDistributedBars
        ? {
            enabled: true,
            shared: false,
            intersect: true,
            theme: "light",
            custom: buildFeeCollectionDistributedTooltip(labels, chartSeries[0].name, barColors),
          }
        : {
            shared: chartSeries.length > 1,
            intersect: false,
            theme: "light",
            x: {
              show: true,
              formatter: function (val) {
                return val;
              },
            },
            y: {
              formatter: formatYValue,
            },
          },
      responsive: [
        {
          breakpoint: 1400,
          options: {
            plotOptions: {
              bar: {
                columnWidth: isDistributedBars ? "52%" : "48%",
              },
            },
          },
        },
        {
          breakpoint: 768,
          options: {
            chart: { height: Math.max(300, chartHeight - 16) },
            plotOptions: {
              bar: {
                columnWidth: isDistributedBars ? "58%" : "50%",
              },
            },
            xaxis: {
              labels: {
                rotate: -90,
                style: { fontSize: "10px", fontWeight: 600 },
              },
            },
          },
        },
      ],
    };

    if (isDistributedBars) {
      baseOptions.stroke = { show: true, width: 1, colors: ["transparent"] };
    } else {
      baseOptions.stroke = {
        width: strokeWidth,
        curve: strokeWidth.map(function () {
          return "straight";
        }),
      };
      baseOptions.markers = {
        size: strokeWidth.map(function () {
          return 0;
        }),
        hover: { size: 0, sizeOffset: 0 },
      };
      baseOptions.fill = { opacity: 1 };
    }

    return baseOptions;
  }

  function feeCollectionTrendsHasData(feeData) {
    var series = (feeData && feeData.series) || {};
    if (feeData && feeData.organizationChart) {
      var officeKeys = ["head", "head_office", "regional_office", "sub_office"];
      return officeKeys.some(function (key) {
        var arr = series[key];
        return Array.isArray(arr) && arr.some(function (value) {
          return value != null && Number(value) > 0;
        });
      });
    }
    var arrays = [series.total, series.registration, series.affiliation].filter(
      function (arr) {
        return Array.isArray(arr);
      },
    );

    return arrays.some(function (arr) {
      return arr.some(function (value) {
        return Number(value) > 0;
      });
    });
  }

  window.initFeeCollectionTrendsChart = function () {
    var chartElement = document.querySelector("#fee-collection-trends-chart");
    if (!chartElement) return;

    var feeData = window.dashboardData?.feeCollectionTrends || { labels: [], series: { total: [] } };
    if (chartElement.dataset.trends) {
      try {
        feeData = JSON.parse(chartElement.getAttribute("data-trends"));
      } catch (e) {}
    }

    if (window.feeCollectionTrendsChart) {
      try {
        window.feeCollectionTrendsChart.destroy();
      } catch (e) {
        console.error("Error destroying fee collection trends chart:", e);
      }
      window.feeCollectionTrendsChart = null;
    }

    if (!feeCollectionTrendsHasData(feeData)) {
      var emptyLayout = getNvqfTrendChartLayout(chartElement);
      renderChartEmptyState(chartElement, emptyLayout.chartHeight || 330);
      return;
    }

    var options = buildFeeCollectionTrendsChartOptions(feeData, chartElement);

    chartElement.innerHTML = "";
    window.feeCollectionTrendsChart = new ApexCharts(chartElement, options);
    renderRegistrationDashboardTrendChart(window.feeCollectionTrendsChart);
  };

  if (document.querySelector("#fee-collection-trends-chart")) {
    window.initFeeCollectionTrendsChart();
  }
  if (typeof window.fillFeeCollectionTrendsTable === "function") {
    window.fillFeeCollectionTrendsTable();
  }
/* Fee Collection Trends */

  function getQabPerformanceOverviewChartColors(isNvqfDashboard) {
    var columnRgb = "16, 185, 129";
    var lineRgb = "92, 103, 247";
    if (isNvqfDashboard) {
      columnRgb = getNvqfPaletteRgb(3, columnRgb);
      lineRgb = getNvqfPaletteRgb(1, lineRgb);
    }
    return {
      column: "rgb(" + columnRgb + ")",
      line: "rgb(" + lineRgb + ")",
    };
  }

  function getAudienceStatisticsChartColors(isNvqfDashboard) {
    var columnRgb = "92, 103, 247";
    var lineRgb = "227, 84, 212";
    if (isNvqfDashboard) {
      columnRgb = getNvqfPaletteRgb(1, columnRgb);
      lineRgb = getNvqfPaletteRgb(2, lineRgb);
    }
    return {
      column: "rgb(" + columnRgb + ")",
      line: "rgb(" + lineRgb + ")",
    };
  }

  function buildAudienceStatisticsChartOptions(params) {
    var colors = params.colors;
    return {
      series: params.series,
      chart: {
        type: "line",
        height: params.height || 330,
        toolbar: { show: false },
        dropShadow: {
          enabled: true,
          enabledOnSeries: [1],
          top: 7,
          left: 0,
          blur: 1,
          color: colors.line,
          opacity: 0.05,
        },
        fontFamily: "Helvetica, Arial, sans-serif",
      },
      plotOptions: {
        bar: {
          horizontal: false,
          columnWidth: params.columnWidth || "28%",
          borderRadius: 6,
        },
      },
      grid: {
        borderColor: "rgba(167, 180, 201 ,0.2)",
      },
      colors: [colors.column, colors.line],
      stroke: {
        width: [0, 2],
        curve: ["smooth", "straight"],
        dashArray: [0, 4],
      },
      markers: {
        size: [0, 0],
        hover: { size: 0, sizeOffset: 0 },
      },
      dataLabels: { enabled: false },
      fill: { opacity: 1 },
      legend: {
        show: true,
        position: "top",
        horizontalAlign: "center",
        labels: { colors: "#74767c" },
      },
      yaxis: params.yaxis,
      xaxis: {
        type: "category",
        categories: params.categories || [],
        axisBorder: {
          show: true,
          color: "rgba(167, 180, 201 ,0.2)",
          offsetX: 0,
          offsetY: 0,
        },
        axisTicks: {
          show: true,
          borderType: "solid",
          color: "rgba(167, 180, 201 ,0.2)",
          width: 6,
          offsetX: 0,
          offsetY: 0,
        },
        labels: {
          rotate: -90,
          trim: params.xTrim !== false,
          style: {
            colors: "#8c9097",
            fontSize: "11px",
            fontWeight: 600,
            cssClass: "apexcharts-xaxis-label",
          },
        },
        tooltip: params.xaxisTooltip || { enabled: true },
      },
      tooltip: params.tooltip,
      noData: params.noData,
    };
  }

  function getLeaveTrendsChartColors(count) {
    // Distinct colors for every leave type (no repeating palette slots).
    var uniqueRgb = [
      "47, 71, 152",    // Casual — navy
      "245, 158, 11",   // Sick — amber
      "16, 185, 129",   // Annual — emerald
      "236, 72, 153",   // Emergency — pink
      "92, 103, 247",   // Full Pay — indigo
      "239, 68, 68",    // Half Pay — red
      "14, 165, 233",   // EOL — sky
      "168, 85, 247",   // R&R — violet
      "234, 179, 8",    // Not Due — yellow
      "249, 115, 22",   // Maternity — orange
      "20, 184, 166",   // Paternity — teal
      "217, 70, 239",   // Ex-Pakistan — fuchsia
      "100, 116, 139",  // Disability — slate
      "59, 130, 246",   // spare — blue
      "132, 204, 22",   // spare — lime
      "190, 24, 93",    // spare — rose
    ];
    var colors = [];
    for (var i = 0; i < count; i++) {
      colors.push("rgb(" + uniqueRgb[i % uniqueRgb.length] + ")");
    }
    return colors;
  }

  function leaveTrendsHasData(leaveData) {
    var series = (leaveData && leaveData.series) || [];
    return series.length > 0;
  }

  function filterLeaveTrendsSeries(series) {
    // Kept for callers that want "only types with activity"; Leave Trends chart
    // now shows the full catalog (including zeros).
    return (series || []).filter(function (item) {
      var data = (item && item.data) || [];
      var total = 0;
      for (var i = 0; i < data.length; i++) {
        total += Number(data[i]) || 0;
      }
      return total > 0;
    });
  }

  /**
   * Compact Leave Trends x-axis labels so 12 months fit the card (no scrollbar).
   * Uses short year: "Jan '26". Full "Mon YYYY" stays in the tooltip.
   */
  function formatLeaveTrendAxisLabels(labels) {
    return (labels || []).map(function (label) {
      var text = String(label || "").trim();
      var monthYear = text.match(/^([A-Za-z]{3})\s+(20\d{2})$/);
      if (!monthYear) {
        return text;
      }

      return monthYear[1] + " '" + monthYear[2].slice(2);
    });
  }

  /**
   * Leave Trends / QAB Performance Overview chart.
   * HRMS Leave Trends is shared across Admin, Director, AD-I, and AD-II via the same
   * #qab-performance-overview-chart node — keep behaviour here, not in role forks.
   */
  window.initQabPerformanceOverviewChart = function () {
    if (typeof ApexCharts === "undefined") return;

    var chartElement = document.querySelector("#qab-performance-overview-chart");
    if (!chartElement) return;

    var overviewData = window.dashboardData && window.dashboardData.qabPerformanceOverview;
    if (!overviewData) {
      try {
        var overviewRaw = chartElement.getAttribute("data-overview");
        if (overviewRaw) {
          overviewData = JSON.parse(overviewRaw);
        }
      } catch (e) {
        overviewData = null;
      }
    }
    overviewData = overviewData || {};

    if (window.qabPerformanceOverviewChart) {
      try {
        window.qabPerformanceOverviewChart.destroy();
      } catch (e) {}
      window.qabPerformanceOverviewChart = null;
    }

    var isLeaveTrends =
      overviewData.leaveTrends === true ||
      chartElement.getAttribute("data-leave-trends") === "1";

    if (isLeaveTrends) {
      var leaveLabelsRaw = overviewData.labels || [];
      var leaveLabels = formatLeaveTrendAxisLabels(leaveLabelsRaw);
      // Show every leave type from the catalog (zeros included), not only types with requests.
      var leaveSeriesRaw = overviewData.series || [];
      if (!leaveSeriesRaw.length) {
        renderChartEmptyState(chartElement, 360);
        return;
      }

      chartElement.innerHTML = "";
      chartElement.classList.add("leave-trends-chart");

      var layout = getNvqfTrendChartLayout(chartElement);
      var baseHeight = layout.chartHeight || 360;
      var leaveColors = getLeaveTrendsChartColors(leaveSeriesRaw.length);
      var leaveSeries = leaveSeriesRaw.map(function (item) {
        return {
          name: item.name,
          type: "column",
          data: item.data || [],
        };
      });

      var categoryCount = Math.max(leaveLabels.length, 1);
      var seriesCount = leaveSeries.length;
      var legendNeedsScroll = seriesCount > 5;

      // Always fit the card width — never expand / never horizontal scroll.
      var rotateLabels = categoryCount > 4;
      var chartHeight =
        baseHeight + (legendNeedsScroll ? 48 : 0) + (rotateLabels ? 28 : 8);

      // chart.type "line" + series type "column" — same as Employees By Office so
      // ApexCharts draws circular legend markers (bar-type charts force squares).
      var leaveOptions = {
        series: leaveSeries,
        chart: {
          type: "line",
          height: chartHeight,
          width: "100%",
          parentHeightOffset: 0,
          toolbar: { show: false },
          fontFamily: "Helvetica, Arial, sans-serif",
          redrawOnParentResize: false,
          redrawOnWindowResize: false,
          animations: {
            enabled: false,
          },
        },
        plotOptions: {
          bar: {
            horizontal: false,
            columnWidth: seriesCount > 4 ? "78%" : categoryCount >= 10 ? "70%" : "55%",
            borderRadius: 4,
            borderRadiusApplication: "end",
          },
        },
        colors: leaveColors,
        dataLabels: { enabled: false },
        stroke: {
          width: leaveSeries.map(function () {
            return 0;
          }),
        },
        grid: {
          borderColor: "rgba(167, 180, 201 ,0.2)",
          strokeDashArray: 4,
          padding: {
            top: 8,
            right: 4,
            bottom: rotateLabels ? 8 : 4,
            left: 4,
          },
        },
        xaxis: buildNvqfTrendChartXaxisOptions(leaveLabels, {
          labels: {
            rotate: rotateLabels ? -45 : 0,
            rotateAlways: rotateLabels,
            trim: false,
            hideOverlappingLabels: false,
            maxHeight: rotateLabels ? 72 : 36,
            style: {
              colors: "#8c9097",
              fontSize: categoryCount >= 10 ? "9px" : "10px",
              fontWeight: 600,
              cssClass: "apexcharts-xaxis-label",
            },
          },
        }),
        yaxis: {
          labels: {
            style: { colors: "#8c9097", fontSize: "11px", fontWeight: 600 },
            formatter: function (val) {
              var n = typeof val === "number" ? val : parseFloat(val);
              return isNaN(n) ? val : Math.round(n).toLocaleString();
            },
          },
          title: {
            text: "Leave Requests",
            style: { fontSize: "12px", fontWeight: 600, color: "#8c9097" },
          },
          forceNiceScale: true,
          decimalsInFloat: 0,
        },
        legend: {
          show: true,
          position: "top",
          horizontalAlign: "center",
          fontSize: "11px",
          fontWeight: 600,
          labels: { colors: "#74767c" },
          offsetY: 0,
          markers: {
            width: 8,
            height: 8,
            radius: 12,
            strokeWidth: 0,
          },
          itemMargin: { horizontal: 5, vertical: 4 },
          height: legendNeedsScroll ? 72 : undefined,
        },
        tooltip: {
          enabled: true,
          shared: true,
          intersect: false,
          followCursor: false,
          theme: "light",
          style: { fontSize: "12px" },
          onDatasetHover: { highlightDataSeries: true },
          custom: function (opts) {
            var dataPointIndex =
              opts && typeof opts.dataPointIndex === "number"
                ? opts.dataPointIndex
                : -1;
            var series = (opts && opts.series) || [];
            var w = opts && opts.w;
            var title =
              dataPointIndex >= 0 && leaveLabelsRaw[dataPointIndex]
                ? String(leaveLabelsRaw[dataPointIndex])
                : leaveLabels[dataPointIndex] || "";

            var rows = [];
            for (var i = 0; i < series.length; i++) {
              var raw = series[i] && series[i][dataPointIndex];
              var n = typeof raw === "number" ? raw : parseFloat(raw);
              if (isNaN(n) || n === 0) {
                continue;
              }
              var name =
                (w &&
                  w.globals &&
                  w.globals.seriesNames &&
                  w.globals.seriesNames[i]) ||
                (leaveSeries[i] && leaveSeries[i].name) ||
                "";
              var color =
                (w &&
                  w.globals &&
                  w.globals.colors &&
                  w.globals.colors[i]) ||
                leaveColors[i] ||
                "#64748b";
              rows.push(
                '<div class="apexcharts-tooltip-series-group apexcharts-active" style="order: 1; display: flex; align-items: center;">' +
                  '<span class="apexcharts-tooltip-marker" style="background-color: ' +
                  color +
                  ';"></span>' +
                  '<div class="apexcharts-tooltip-text" style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">' +
                  '<div class="apexcharts-tooltip-y-group">' +
                  '<span class="apexcharts-tooltip-text-y-label">' +
                  name +
                  ": </span>" +
                  '<span class="apexcharts-tooltip-text-y-value">' +
                  Math.round(n).toLocaleString() +
                  "</span>" +
                  "</div></div></div>"
              );
            }

            if (!rows.length) {
              return "";
            }

            return (
              '<div class="apexcharts-tooltip-title" style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">' +
              title +
              "</div>" +
              rows.join("")
            );
          },
        },
      };

      var scrollHost = document.getElementById("qab-performance-overview-chart-view");
      if (scrollHost) {
        scrollHost.classList.add("leave-trends-chart-scroll");
        scrollHost.classList.remove("leave-trends-chart-scroll--x");
      }

      window.qabPerformanceOverviewChart = new ApexCharts(chartElement, leaveOptions);
      renderRegistrationDashboardTrendChart(window.qabPerformanceOverviewChart);
      return;
    }

    var items = overviewData.items || [];
    if (!items.length) {
      renderChartEmptyState(chartElement, 330);
      return;
    }

    chartElement.innerHTML = "";

    var layoutQab = getNvqfTrendChartLayout(chartElement);
    var chartHeightQab = layoutQab.chartHeight;
    var audienceColors = getQabPerformanceOverviewChartColors(layoutQab.isNvqfDashboard);

    var labels = items.map(function (item) { return item.shortName || item.name; });
    var percentages = items.map(function (item) { return item.feeSubmissionPercent || 0; });
    var instituteCounts = items.map(function (item) { return item.totalInstitutes || 0; });
    var maxInstitutes = Math.max.apply(null, instituteCounts.concat([1]));

    var qabSeries = [
      {
        name: "Fee Submission %",
        type: "column",
        data: percentages,
        color: audienceColors.column,
      },
      {
        name: "Institutes",
        type: "line",
        data: instituteCounts,
        color: audienceColors.line,
      },
    ];

    var options = buildAudienceStatisticsChartOptions({
      height: chartHeightQab,
      colors: audienceColors,
      series: qabSeries,
      categories: labels,
      xaxisTooltip: {
        enabled: true,
        formatter: function (val, opts) {
          var idx = opts && opts.dataPointIndex;
          if (idx != null && items[idx] && items[idx].name) {
            return items[idx].name;
          }
          return val;
        },
      },
      yaxis: [
        {
          min: 0,
          max: 100,
          tickAmount: 5,
          labels: {
            style: {
              colors: "#8c9097",
              fontSize: "11px",
              fontWeight: 600,
              cssClass: "apexcharts-xaxis-label",
            },
            formatter: function (val) {
              return Math.round(val) + "%";
            },
          },
          title: {
            text: "Fee Submission (%)",
            style: { fontSize: "12px", fontWeight: 600, color: "#8c9097" },
          },
        },
        {
          opposite: true,
          min: 0,
          max: maxInstitutes,
          labels: {
            style: {
              colors: "#8c9097",
              fontSize: "11px",
              fontWeight: 600,
              cssClass: "apexcharts-xaxis-label",
            },
            formatter: function (val) {
              return Math.round(val).toLocaleString();
            },
          },
          title: {
            text: "Institutes",
            style: { fontSize: "12px", fontWeight: 600, color: "#8c9097" },
          },
        },
      ],
      tooltip: {
        shared: true,
        intersect: false,
        theme: "light",
        x: {
          show: true,
          formatter: function (val, opts) {
            var item = items[opts.dataPointIndex];
            return item && item.name ? item.name : val;
          },
        },
        y: {
          formatter: function (val, opts) {
            if (opts.seriesIndex === 0) {
              var n = typeof val === "number" ? val : parseFloat(val);
              return (isNaN(n) ? "0.0" : n.toFixed(1)) + "%";
            }
            return Number(val).toLocaleString();
          },
        },
      },
      noData: {
        text: "No data available",
        align: "center",
        verticalAlign: "middle",
        style: { color: "#8c9097", fontSize: "14px" },
      },
    });

    window.qabPerformanceOverviewChart = new ApexCharts(chartElement, options);
    renderRegistrationDashboardTrendChart(window.qabPerformanceOverviewChart);
  };

  if (document.querySelector("#qab-performance-overview-chart")) {
    window.initQabPerformanceOverviewChart();
  }
  if (typeof window.fillQabPerformanceOverviewTable === "function") {
    window.fillQabPerformanceOverviewTable();
  }
/* Leave Trends / QAB Performance Overview */

  var VISIT_STATUS_LABELS = [
    "Awaiting Approval",
    "Pending",
    "In Process",
    "Visited",
    "Recommended",
    "Not Recommended",
  ];

  var VISIT_STATUS_PALETTE_SLOTS = {
    "Awaiting Approval": 1,
    Pending: 2,
    "In Process": 4,
    Recommended: 3,
    "Not Recommended": 6,
    Visited: 5,
  };

  var VISIT_STATUS_EMPTY_DATA = {
    "Awaiting Approval": 0,
    Pending: 0,
    "In Process": 0,
    Recommended: 0,
    "Not Recommended": 0,
    Visited: 0,
  };

  function getVisitStatusBreakdownData() {
    var data = window.dashboardData && window.dashboardData.visitStatusBreakdown;
    if (!data || typeof data !== "object") {
      return Object.assign({}, VISIT_STATUS_EMPTY_DATA);
    }
    var out = {};
    var keys = Object.keys(data);
    // Dynamic labels (Employees By Type) or fixed Visit Status labels.
    if (keys.length && !VISIT_STATUS_LABELS.every(function (label) { return Object.prototype.hasOwnProperty.call(data, label); })) {
      keys.forEach(function (label) {
        out[label] = Number(data[label]) || 0;
      });
      return out;
    }
    VISIT_STATUS_LABELS.forEach(function (label) {
      out[label] = Number(data[label]) || 0;
    });
    return out;
  }

  function getVisitStatusBreakdownLabels(breakdown) {
    var chartEl = document.querySelector("#visit-status-chart");
    if (chartEl && chartEl.getAttribute("data-employees-by-type") === "1") {
      return Object.keys(breakdown || {});
    }
    return VISIT_STATUS_LABELS.slice();
  }

  function getDashboardApplicationsTotal() {
    var total = window.dashboardData && window.dashboardData.applicationsTotal;
    if (total == null || isNaN(Number(total))) {
      return null;
    }
    return Number(total);
  }

  var VISIT_STATUS_PALETTE_FALLBACK_RGB = {
    1: "47, 71, 152",
    2: "75, 98, 190",
    3: "16, 185, 129",
    4: "245, 158, 11",
    5: "236, 72, 153",
    6: "239, 68, 68",
  };

  function getVisitStatusPaletteSlotForLabel(label, index) {
    if (VISIT_STATUS_PALETTE_SLOTS[label]) {
      return VISIT_STATUS_PALETTE_SLOTS[label];
    }
    return (index % 6) + 1;
  }

  function getVisitStatusChartColors(labels) {
    return (labels || VISIT_STATUS_LABELS).map(function (label, index) {
      var slot = getVisitStatusPaletteSlotForLabel(label, index);
      var fallback = VISIT_STATUS_PALETTE_FALLBACK_RGB[slot] || "92, 103, 247";
      return "rgb(" + getNvqfPaletteRgb(slot, fallback) + ")";
    });
  }

  var VISIT_STATUS_CHART_HEIGHT = 240;

  function renderChartEmptyState(element, minHeight) {
    if (!element) return;
    element.innerHTML =
      '<div class="flex items-center justify-center text-textmuted dark:text-textmuted/50" style="min-height:' +
      (minHeight || VISIT_STATUS_CHART_HEIGHT) +
      'px">No data available</div>';
  }

  window.initVisitStatusChart = function () {
    if (typeof ApexCharts === "undefined") return;

    var chartElement = document.querySelector("#visit-status-chart");
    if (!chartElement) return;

    var breakdown = getVisitStatusBreakdownData();
    var labels = getVisitStatusBreakdownLabels(breakdown);
    var values = labels.map(function (label) { return breakdown[label] || 0; });
    var breakdownTotal = values.reduce(function (sum, val) { return sum + val; }, 0);
    var isEmployeesByType = chartElement.getAttribute("data-employees-by-type") === "1";
    var centerTotal = isEmployeesByType ? breakdownTotal : getDashboardApplicationsTotal();
    if (centerTotal == null) {
      centerTotal = breakdownTotal;
    }
    var chartLabels = [];
    var chartValues = [];
    var chartColors = [];
    var labelColors = getVisitStatusChartColors(labels);
    labels.forEach(function (label, idx) {
      if (values[idx] > 0) {
        chartLabels.push(label);
        chartValues.push(values[idx]);
        chartColors.push(labelColors[idx]);
      }
    });

    if (window.visitStatusChart) {
      try {
        window.visitStatusChart.destroy();
      } catch (e) {}
      window.visitStatusChart = null;
    }

    if (breakdownTotal <= 0) {
      renderChartEmptyState(chartElement, VISIT_STATUS_CHART_HEIGHT);
      return;
    }

    chartElement.innerHTML = "";

    var options = {
      series: chartValues,
      labels: chartLabels,
      colors: chartColors,
      chart: {
        height: VISIT_STATUS_CHART_HEIGHT,
        type: "donut",
        toolbar: { show: false },
      },
      dataLabels: { enabled: false },
      legend: { show: false },
      plotOptions: {
        pie: {
          expandOnClick: false,
          donut: {
            size: "75%",
            background: "transparent",
            labels: {
              show: true,
              // Match Employees / Gender / Sanctioned Strength center typography
              name: {
                show: true,
                fontSize: "16px",
                fontWeight: 600,
                color: "#373d3f",
                offsetY: -2,
              },
              value: {
                show: true,
                fontSize: "14px",
                fontWeight: 400,
                color: "#373d3f",
                offsetY: 6,
                formatter: function (val) {
                  if (isEmployeesByType) {
                    return Number(val).toLocaleString();
                  }
                  if (!breakdownTotal) return "0%";
                  var pct = (Number(val) / breakdownTotal) * 100;
                  return pct.toFixed(1) + "%";
                },
              },
              total: {
                show: true,
                showAlways: true,
                label: "Total",
                fontSize: "16px",
                fontWeight: 600,
                color: "#373d3f",
                formatter: function () {
                  return Number(centerTotal || 0).toLocaleString();
                },
              },
            },
          },
        },
      },
      tooltip: {
        enabled: true,
        custom: function (ctx) {
          var seriesIndex = ctx.seriesIndex;
          if (seriesIndex == null || seriesIndex < 0) return "";
          var label = (ctx.w && ctx.w.globals && ctx.w.globals.labels[seriesIndex]) || "";
          var value = ctx.series[seriesIndex];
          var color = (ctx.w && ctx.w.globals && ctx.w.globals.colors[seriesIndex]) || "#5c67f7";
          return (
            '<div class="visit-status-slice-tooltip" style="background:' + color + ";color:#fff;padding:8px 12px;border-radius:6px;font-size:12px;font-weight:500;line-height:1.4;box-shadow:0 4px 12px rgba(15,23,42,0.18);\">" +
            label + ": " + Number(value).toLocaleString() +
            "</div>"
          );
        },
      },
    };

    window.visitStatusChart = new ApexCharts(chartElement, options);
    window.visitStatusChart.render();
  };

  if (document.querySelector("#visit-status-chart")) {
    window.initVisitStatusChart();
  }
  /* Visit Status */

  var GRADE_DISTRIBUTION_PALETTE_SLOTS = {
    A: 3,
    B: 1,
    C: 4,
    D: 5,
    E: 2,
    F: 6,
  };

  var GRADE_DISTRIBUTION_GRADES = ["A", "B", "C", "D", "E", "F"];

  function normalizeRegistrationGradeDistributionData(items) {
    var map = {};
    (items || []).forEach(function (item) {
      if (!item || item.grade == null || item.grade === "") return;
      map[String(item.grade).toUpperCase()] = item;
    });
    return GRADE_DISTRIBUTION_GRADES.map(function (grade) {
      var item = map[grade];
      if (!item) {
        return { grade: grade, count: 0, percent: 0 };
      }
      return {
        grade: grade,
        count: Number(item.count) || 0,
        percent:
          item.percent != null && !isNaN(Number(item.percent))
            ? Number(item.percent)
            : 0,
      };
    });
  }

  function getRegistrationGradeDistributionData() {
    var data =
      window.dashboardData &&
      window.dashboardData.registrationGradeDistributionDemo;
    if (Array.isArray(data)) {
      return normalizeRegistrationGradeDistributionData(data);
    }

    var chartElement = document.querySelector(
      "#registration-grade-distribution-chart",
    );
    if (!chartElement) return [];

    try {
      var raw = chartElement.getAttribute("data-grade-distribution");
      if (!raw) return normalizeRegistrationGradeDistributionData([]);
      var parsed = JSON.parse(raw);
      return Array.isArray(parsed)
        ? normalizeRegistrationGradeDistributionData(parsed)
        : normalizeRegistrationGradeDistributionData([]);
    } catch (e) {
      return normalizeRegistrationGradeDistributionData([]);
    }
  }

  function getRegistrationGradeDistributionChartColors(items) {
    return (items || []).map(function (item, index) {
      var grade = String((item && item.grade) || "").toUpperCase();
      var slot = GRADE_DISTRIBUTION_PALETTE_SLOTS[grade] || VISIT_STATUS_PALETTE_SLOTS.Pending;
      var fallback =
        VISIT_STATUS_PALETTE_FALLBACK_RGB[slot] || "92, 103, 247";
      if (!grade) {
        var fallbackSlots = [1, 4, 5, 6, 3, 2];
        slot = fallbackSlots[index % fallbackSlots.length];
        fallback = VISIT_STATUS_PALETTE_FALLBACK_RGB[slot] || fallback;
      }
      return "rgb(" + getNvqfPaletteRgb(slot, fallback) + ")";
    });
  }

  window.fillRegistrationGradeDistributionBreakdown = function () {
    var listEl = document.querySelector(
      "#registration-grade-distribution-breakdown-list",
    );
    if (!listEl) return;

    var items = getRegistrationGradeDistributionData();
    var total = items.reduce(function (sum, item) {
      return sum + (Number(item.count) || 0);
    }, 0);

    listEl.innerHTML = items
      .map(function (item) {
        var grade = String((item && item.grade) || "").toUpperCase();
        var slot =
          GRADE_DISTRIBUTION_PALETTE_SLOTS[grade] ||
          VISIT_STATUS_PALETTE_SLOTS.Pending;
        var count = Number(item.count) || 0;
        var percent =
          item.percent != null && !isNaN(Number(item.percent))
            ? Number(item.percent)
            : total > 0
              ? (count / total) * 100
              : 0;
        return (
          '<li class="visit-status-breakdown-item" data-grade-label="Grade ' +
          item.grade +
          '">' +
          '<div class="flex items-center justify-between gap-2 mb-1 text-xs">' +
          '<span class="flex items-center gap-2 min-w-0">' +
          '<span class="visit-status-legend-dot shrink-0 nvqf-palette-bg-' +
          slot +
          '" data-palette-slot="' +
          slot +
          '"></span>' +
          '<span class="font-medium text-defaulttextcolor dark:text-defaulttextcolor/80">Grade ' +
          item.grade +
          "</span>" +
          "</span>" +
          '<span class="shrink-0 text-defaulttextcolor dark:text-defaulttextcolor/80 text-xs">' +
          '<span class="visit-status-breakdown-pct font-semibold">' +
          percent.toFixed(1) +
          "%</span>" +
          '<span class="text-textmuted dark:text-textmuted/50"> (<span class="visit-status-breakdown-count">' +
          count.toLocaleString() +
          "</span>)</span>" +
          "</span>" +
          "</div>" +
          '<div class="visit-status-progress-track rounded-full">' +
          '<div class="visit-status-progress-bar rounded-full nvqf-palette-bg-' +
          slot +
          '" data-palette-slot="' +
          slot +
          '" role="progressbar" style="width:' +
          Math.max(percent, count > 0 ? 4 : 0) +
          '%;" aria-valuenow="' +
          percent.toFixed(1) +
          '" aria-valuemin="0" aria-valuemax="100"></div>' +
          "</div>" +
          "</li>"
        );
      })
      .join("");
  };

  window.initRegistrationGradeDistributionChart = function () {
    if (typeof ApexCharts === "undefined") return;

    var chartElement = document.querySelector(
      "#registration-grade-distribution-chart",
    );
    if (!chartElement) return;

    var items = getRegistrationGradeDistributionData();
    var breakdownTotal = items.reduce(function (sum, item) {
      return sum + (Number(item.count) || 0);
    }, 0);
    var centerTotal = breakdownTotal;
    var chartLabels = [];
    var chartValues = [];
    var chartColors = [];

    items.forEach(function (item, idx) {
      var count = Number(item.count) || 0;
      if (count > 0) {
        chartLabels.push("Grade " + item.grade);
        chartValues.push(count);
        chartColors.push(
          getRegistrationGradeDistributionChartColors(items)[idx],
        );
      }
    });

    if (window.registrationGradeDistributionChart) {
      try {
        window.registrationGradeDistributionChart.destroy();
      } catch (e) {}
      window.registrationGradeDistributionChart = null;
    }

    if (breakdownTotal <= 0) {
      renderChartEmptyState(chartElement, VISIT_STATUS_CHART_HEIGHT);
      return;
    }

    chartElement.innerHTML = "";

    var labels = chartLabels;
    var values = chartValues;
    var colors = chartColors;

    var options = {
      series: values,
      labels: labels,
      colors: colors,
      chart: {
        height: VISIT_STATUS_CHART_HEIGHT,
        type: "donut",
        toolbar: { show: false },
      },
      dataLabels: { enabled: false },
      legend: { show: false },
      plotOptions: {
        pie: {
          expandOnClick: false,
          donut: {
            size: "75%",
            background: "transparent",
            labels: {
              show: true,
              name: {
                show: true,
                fontSize: "16px",
                fontWeight: 600,
                color: "#373d3f",
                offsetY: -2,
              },
              value: {
                show: true,
                fontSize: "14px",
                fontWeight: 400,
                color: "#373d3f",
                offsetY: 6,
                formatter: function (val) {
                  if (!breakdownTotal) return "0%";
                  var pct = (Number(val) / breakdownTotal) * 100;
                  return pct.toFixed(1) + "%";
                },
              },
              total: {
                show: true,
                showAlways: true,
                label: "Total",
                fontSize: "16px",
                fontWeight: 600,
                color: "#373d3f",
                formatter: function () {
                  return centerTotal.toLocaleString();
                },
              },
            },
          },
        },
      },
      tooltip: {
        enabled: true,
        custom: function (ctx) {
          var seriesIndex = ctx.seriesIndex;
          if (seriesIndex == null || seriesIndex < 0) return "";
          var label = labels[seriesIndex] || "";
          var value = values[seriesIndex] || 0;
          var color = colors[seriesIndex] || "#5c67f7";
          var pct =
            breakdownTotal > 0
              ? ((value / breakdownTotal) * 100).toFixed(1)
              : "0.0";
          return (
            '<div class="visit-status-slice-tooltip" style="background:' +
            color +
            ";color:#fff;padding:8px 12px;border-radius:6px;font-size:12px;font-weight:500;line-height:1.4;box-shadow:0 4px 12px rgba(15,23,42,0.18);\">" +
            label +
            ": " +
            value.toLocaleString() +
            " (" +
            pct +
            "%)</div>"
          );
        },
      },
    };

    window.registrationGradeDistributionChart = new ApexCharts(
      chartElement,
      options,
    );
    window.registrationGradeDistributionChart.render();
  };

  if (document.querySelector("#registration-grade-distribution-chart")) {
    window.initRegistrationGradeDistributionChart();
    window.fillRegistrationGradeDistributionBreakdown();
  }
  /* Registration Grade Distribution */

  function formatNvqfLevelLabel(level) {
    var raw = String(level || "").trim();
    if (!raw) return "Level";
    return raw.replace(/\blevel\b/i, "Level").replace(/\s+/g, " ");
  }

  function getNvqfLevelPaletteSlot(level) {
    var match = String(level || "").match(/(\d+)/);
    var levelNumber = match ? parseInt(match[1], 10) : 1;
    var slots = [1, 2, 3, 4, 5, 6];
    return slots[(levelNumber - 1) % slots.length] || 1;
  }

  var NVQF_LEVEL_DISTRIBUTION_LEVELS = [
    "level 1",
    "level 2",
    "level 3",
    "level 4",
    "level 5",
    "level 6",
  ];

  function extractNvqfLevelNumber(level) {
    var match = String(level || "").match(/(\d+)/);
    return match ? parseInt(match[1], 10) : 0;
  }

  function normalizeRegistrationNvqfLevelWiseData(items) {
    var map = {};
    (items || []).forEach(function (item) {
      if (!item || item.level == null || String(item.level).trim() === "") return;
      var levelNumber = extractNvqfLevelNumber(item.level);
      if (levelNumber < 1 || levelNumber > 6) return;
      map[levelNumber] = {
        level: item.level,
        institutes: Number(item.institutes) || 0,
        percent:
          item.percent != null && !isNaN(Number(item.percent))
            ? Number(item.percent)
            : 0,
      };
    });

    return NVQF_LEVEL_DISTRIBUTION_LEVELS.map(function (defaultLevel, index) {
      var levelNumber = index + 1;
      var item = map[levelNumber];
      if (!item) {
        return {
          level: defaultLevel,
          institutes: 0,
          percent: 0,
        };
      }
      return {
        level: item.level || defaultLevel,
        institutes: Number(item.institutes) || 0,
        percent:
          item.percent != null && !isNaN(Number(item.percent))
            ? Number(item.percent)
            : 0,
      };
    });
  }

  function getRegistrationNvqfLevelWiseData() {
    var data =
      window.dashboardData && window.dashboardData.registrationNvqfLevelWiseDemo;
    if (Array.isArray(data)) {
      return normalizeRegistrationNvqfLevelWiseData(data);
    }

    var chartElement = document.querySelector("#registration-nvqf-level-wise-chart");
    if (!chartElement) return normalizeRegistrationNvqfLevelWiseData([]);

    try {
      var raw = chartElement.getAttribute("data-nvqf-level-wise");
      if (!raw) return normalizeRegistrationNvqfLevelWiseData([]);
      var parsed = JSON.parse(raw);
      return Array.isArray(parsed)
        ? normalizeRegistrationNvqfLevelWiseData(parsed)
        : normalizeRegistrationNvqfLevelWiseData([]);
    } catch (e) {
      return normalizeRegistrationNvqfLevelWiseData([]);
    }
  }

  function getRegistrationNvqfLevelWiseChartColors(items) {
    return (items || []).map(function (item, index) {
      var slot = getNvqfLevelPaletteSlot(item && item.level);
      var fallback =
        VISIT_STATUS_PALETTE_FALLBACK_RGB[slot] || "92, 103, 247";
      if (!item || !item.level) {
        var fallbackSlots = [1, 2, 3, 4, 5, 6];
        slot = fallbackSlots[index % fallbackSlots.length];
        fallback = VISIT_STATUS_PALETTE_FALLBACK_RGB[slot] || fallback;
      }
      return "rgb(" + getNvqfPaletteRgb(slot, fallback) + ")";
    });
  }

  window.fillRegistrationNvqfLevelWiseBreakdown = function () {
    var listEl = document.querySelector(
      "#registration-nvqf-level-wise-breakdown-list",
    );
    if (!listEl) return;

    var items = getRegistrationNvqfLevelWiseData();
    var total = items.reduce(function (sum, item) {
      return sum + (Number(item.institutes) || 0);
    }, 0);

    listEl.innerHTML = items
      .map(function (item) {
        var levelLabel = formatNvqfLevelLabel(item.level);
        var slot = getNvqfLevelPaletteSlot(item.level);
        var count = Number(item.institutes) || 0;
        var percent =
          item.percent != null && !isNaN(Number(item.percent))
            ? Number(item.percent)
            : total > 0
              ? (count / total) * 100
              : 0;
        return (
          '<li class="visit-status-breakdown-item" data-level-label="' +
          levelLabel +
          '">' +
          '<div class="flex items-center justify-between gap-2 mb-1 text-xs">' +
          '<span class="flex items-center gap-2 min-w-0">' +
          '<span class="visit-status-legend-dot shrink-0 nvqf-palette-bg-' +
          slot +
          '" data-palette-slot="' +
          slot +
          '"></span>' +
          '<span class="font-medium text-defaulttextcolor dark:text-defaulttextcolor/80">' +
          levelLabel +
          "</span>" +
          "</span>" +
          '<span class="shrink-0 text-defaulttextcolor dark:text-defaulttextcolor/80 text-xs">' +
          '<span class="visit-status-breakdown-pct font-semibold">' +
          percent.toFixed(1) +
          "%</span>" +
          '<span class="text-textmuted dark:text-textmuted/50"> (<span class="visit-status-breakdown-count">' +
          count.toLocaleString() +
          "</span>)</span>" +
          "</span>" +
          "</div>" +
          '<div class="visit-status-progress-track rounded-full">' +
          '<div class="visit-status-progress-bar rounded-full nvqf-palette-bg-' +
          slot +
          '" data-palette-slot="' +
          slot +
          '" role="progressbar" style="width:' +
          Math.max(percent, count > 0 ? 4 : 0) +
          '%;" aria-valuenow="' +
          percent.toFixed(1) +
          '" aria-valuemin="0" aria-valuemax="100"></div>' +
          "</div>" +
          "</li>"
        );
      })
      .join("");
  };

  window.initRegistrationNvqfLevelWiseChart = function () {
    if (typeof ApexCharts === "undefined") return;

    var chartElement = document.querySelector("#registration-nvqf-level-wise-chart");
    if (!chartElement) return;

    var items = getRegistrationNvqfLevelWiseData();
    var breakdownTotal = items.reduce(function (sum, item) {
      return sum + (Number(item.institutes) || 0);
    }, 0);
    var centerTotal = breakdownTotal;
    var chartLabels = [];
    var chartValues = [];
    var chartColors = [];

    items.forEach(function (item, idx) {
      var count = Number(item.institutes) || 0;
      if (count > 0) {
        chartLabels.push(formatNvqfLevelLabel(item.level));
        chartValues.push(count);
        chartColors.push(getRegistrationNvqfLevelWiseChartColors(items)[idx]);
      }
    });

    if (window.registrationNvqfLevelWiseChart) {
      try {
        window.registrationNvqfLevelWiseChart.destroy();
      } catch (e) {}
      window.registrationNvqfLevelWiseChart = null;
    }

    if (breakdownTotal <= 0) {
      renderChartEmptyState(chartElement, VISIT_STATUS_CHART_HEIGHT);
      return;
    }

    chartElement.innerHTML = "";

    var labels = chartLabels;
    var values = chartValues;
    var colors = chartColors;

    var options = {
      series: values,
      labels: labels,
      colors: colors,
      chart: {
        height: VISIT_STATUS_CHART_HEIGHT,
        type: "donut",
        toolbar: { show: false },
      },
      dataLabels: { enabled: false },
      legend: { show: false },
      plotOptions: {
        pie: {
          expandOnClick: false,
          donut: {
            size: "75%",
            background: "transparent",
            labels: {
              show: true,
              name: {
                show: true,
                fontSize: "16px",
                fontWeight: 600,
                color: "#373d3f",
                offsetY: -2,
              },
              value: {
                show: true,
                fontSize: "14px",
                fontWeight: 400,
                color: "#373d3f",
                offsetY: 6,
                formatter: function (val) {
                  if (!breakdownTotal) return "0%";
                  var pct = (Number(val) / breakdownTotal) * 100;
                  return pct.toFixed(1) + "%";
                },
              },
              total: {
                show: true,
                showAlways: true,
                label: "Total",
                fontSize: "16px",
                fontWeight: 600,
                color: "#373d3f",
                formatter: function () {
                  return centerTotal.toLocaleString();
                },
              },
            },
          },
        },
      },
      tooltip: {
        enabled: true,
        custom: function (ctx) {
          var seriesIndex = ctx.seriesIndex;
          if (seriesIndex == null || seriesIndex < 0) return "";
          var label = labels[seriesIndex] || "";
          var value = values[seriesIndex] || 0;
          var color = colors[seriesIndex] || "#5c67f7";
          var pct =
            breakdownTotal > 0
              ? ((value / breakdownTotal) * 100).toFixed(1)
              : "0.0";
          return (
            '<div class="visit-status-slice-tooltip" style="background:' +
            color +
            ";color:#fff;padding:8px 12px;border-radius:6px;font-size:12px;font-weight:500;line-height:1.4;box-shadow:0 4px 12px rgba(15,23,42,0.18);\">" +
            label +
            ": " +
            value.toLocaleString() +
            " (" +
            pct +
            "%)</div>"
          );
        },
      },
    };

    window.registrationNvqfLevelWiseChart = new ApexCharts(chartElement, options);
    window.registrationNvqfLevelWiseChart.render();
  };

  if (document.querySelector("#registration-nvqf-level-wise-chart")) {
    window.initRegistrationNvqfLevelWiseChart();
    window.fillRegistrationNvqfLevelWiseBreakdown();
  }
  /* Registration NVQF Level-wise Institutes */

  /* Registration Admin widget charts (Institutes, Certificates, Fee Challans) */
  var REGISTRATION_ADMIN_WIDGET_HEIGHT = 232;

  function getRegistrationAdminWidgetChartHeight(element) {
    if (!element) return REGISTRATION_ADMIN_WIDGET_HEIGHT;
    var measured = element.clientHeight || element.offsetHeight || 0;
    return Math.max(measured, REGISTRATION_ADMIN_WIDGET_HEIGHT);
  }

  function buildPaletteSparklineGradient(rgb) {
    var base = "rgb(" + rgb + ")";
    var rgba = function (alpha) {
      return "rgba(" + rgb + ", " + alpha + ")";
    };
    return {
      colors: [base],
      fill: {
        opacity: 0.001,
        type: ["gradient"],
        gradient: {
          shade: "light",
          type: "horizontal",
          shadeIntensity: 0.5,
          gradientToColors: [rgba(0.1)],
          inverseColors: true,
          opacityFrom: 0.35,
          opacityTo: 0.05,
          stops: [0, 50, 100],
          colorStops: [
            [
              { offset: 0, color: rgba(0.4), opacity: 1 },
              { offset: 55, color: rgba(0.1), opacity: 0.1 },
              { offset: 100, color: rgba(0.5), opacity: 0.3 },
            ],
          ],
        },
      },
    };
  }

  function parseWidgetMetricsAttr(element) {
    if (!element) return null;
    var raw = element.getAttribute("data-widget-metrics");
    if (!raw) return null;
    try {
      return JSON.parse(raw);
    } catch (e) {
      return null;
    }
  }

  function readRegistrationAdminWidgetMetrics(key, selector) {
    var widgets =
      window.dashboardData && window.dashboardData.registrationAdminWidgets;
    if (widgets && widgets[key]) {
      return widgets[key];
    }

    return parseWidgetMetricsAttr(document.querySelector(selector));
  }

  function splitTwoWayPct(first, second) {
    var total = Number(first) + Number(second);
    if (total <= 0) return [0, 0];
    var firstPct = Math.round((Number(first) / total) * 100);
    return [firstPct, 100 - firstPct];
  }

  function splitThreeWayPct(a, b, c) {
    var total = Number(a) + Number(b) + Number(c);
    if (total <= 0) return [0, 0, 0];
    var aPct = Math.round((Number(a) / total) * 100);
    var bPct = Math.round((Number(b) / total) * 100);
    return [aPct, bPct, 100 - aPct - bPct];
  }

  function setWidgetFooterPct(key, value) {
    var el = document.querySelector('[data-widget-footer-pct="' + key + '"]');
    if (el) el.textContent = value + "%";
  }

  function setWidgetFooterCount(key, value) {
    var el = document.querySelector('[data-widget-footer-count="' + key + '"]');
    if (el) el.textContent = Number(value || 0).toLocaleString();
  }

  function updateRegistrationAdminWidgetFooters(metrics) {
    if (!metrics) return;
    if (metrics.institutes) {
      setWidgetFooterCount("institutes-govt", metrics.institutes.govt);
      setWidgetFooterCount("institutes-private", metrics.institutes.private);
    }
    if (metrics.certificates) {
      setWidgetFooterCount("certificates-registration", metrics.certificates.registration);
      setWidgetFooterCount("certificates-affiliation", metrics.certificates.affiliation);
      setWidgetFooterCount("certificates-pending", metrics.certificates.pending);
    }
    if (metrics.feeChallans) {
      setWidgetFooterCount("fee-challans-paid", metrics.feeChallans.paid);
      setWidgetFooterCount("fee-challans-pending", metrics.feeChallans.pending);
    }
  }

  function buildNvqfRadialChartOptions(series, labels, total, colors, chartHeight) {
    return {
      series: series,
      chart: {
        height: chartHeight || REGISTRATION_ADMIN_WIDGET_HEIGHT,
        width: "100%",
        type: "radialBar",
        toolbar: { show: false },
        offsetX: 0,
        offsetY: 0,
      },
      plotOptions: {
        radialBar: {
          offsetY: 0,
          dataLabels: {
            name: {
              fontSize: "22px",
              offsetY: 0,
            },
            value: {
              fontSize: "14px",
              offsetY: 5,
              formatter: function (val) {
                return val + "%";
              },
            },
            total: {
              show: true,
              label: "Total",
              formatter: function () {
                return Number(total).toLocaleString();
              },
            },
          },
        },
      },
      legend: {
        show: false,
      },
      tooltip: {
        enabled: false,
      },
      stroke: {
        lineCap: "round",
      },
      grid: {
        padding: {
          bottom: -10,
          top: -10,
        },
      },
      colors: colors || [
        "rgba(var(--primary-rgb))",
        "rgba(227, 84, 212, 0.5)",
      ],
      labels: labels,
    };
  }

  function renderWidgetEmptyState(element) {
    element.innerHTML =
      '<div class="flex items-center justify-center text-textmuted dark:text-textmuted/50" style="min-height:' +
      REGISTRATION_ADMIN_WIDGET_HEIGHT +
      'px">No data available</div>';
  }

  window.initInstitutesWidgetChart = function () {
    if (typeof ApexCharts === "undefined") return;

    var chartElement = document.querySelector("#monthly-target");
    if (!chartElement) return;

    var metrics = readRegistrationAdminWidgetMetrics("institutes", "#monthly-target");
    var govt = Number(metrics && metrics.govt) || 0;
    var priv = Number(metrics && metrics.private) || 0;
    var total = Number(metrics && metrics.total) || govt + priv;
    var seriesPct = splitTwoWayPct(govt, priv);

    if (window.monthlyTargetChart) {
      try {
        window.monthlyTargetChart.destroy();
      } catch (e) {}
      window.monthlyTargetChart = null;
    }

    if (total <= 0) {
      renderWidgetEmptyState(chartElement);
      return;
    }

    chartElement.innerHTML = "";
    var chartHeight = getRegistrationAdminWidgetChartHeight(chartElement);
    var options = buildNvqfRadialChartOptions(
      seriesPct,
      ["Admin Pool", "Posted Employee"],
      total,
      getInstitutesChartColors(),
      chartHeight,
    );
    var centerLabel = chartElement.getAttribute("data-center-label");
    if (
      centerLabel &&
      options.plotOptions &&
      options.plotOptions.radialBar &&
      options.plotOptions.radialBar.dataLabels &&
      options.plotOptions.radialBar.dataLabels.total
    ) {
      options.plotOptions.radialBar.dataLabels.total.label = centerLabel;
    }
    window.monthlyTargetChart = new ApexCharts(chartElement, options);
    window.monthlyTargetChart.render();
  };

  window.initCertificatesWidgetChart = function () {
    if (typeof ApexCharts === "undefined") return;

    var chartElement = document.querySelector("#orders");
    if (!chartElement) return;

    var metrics = readRegistrationAdminWidgetMetrics("certificates", "#orders");
    var registration = Number(metrics && metrics.registration) || 0;
    var affiliation = Number(metrics && metrics.affiliation) || 0;
    var pending = Number(metrics && metrics.pending) || 0;
    var total =
      Number(metrics && metrics.total) || registration + affiliation + pending;

    if (window.ordersChart) {
      try {
        window.ordersChart.destroy();
      } catch (e) {}
      window.ordersChart = null;
    }

    if (total <= 0) {
      renderWidgetEmptyState(chartElement);
      return;
    }

    chartElement.innerHTML = "";
    var chartHeight = getRegistrationAdminWidgetChartHeight(chartElement);
    // Semi-donut: keep enough bottom space so "Total" + count are not clipped
    // (shared Gender card for Admin / Director / AD-I / AD-II).
    var bottomPad = Math.min(-72, Math.round(chartHeight * -0.32));
    var centerLabel =
      chartElement.getAttribute("data-center-label") || "Total";
    var options = {
      series: [registration, affiliation, pending],
      labels: ["Male", "Female", "Others"],
      chart: {
        height: chartHeight,
        width: "100%",
        type: "donut",
        toolbar: { show: false },
        offsetX: 0,
        offsetY: 0,
        parentHeightOffset: 0,
      },
      dataLabels: {
        enabled: false,
      },
      legend: {
        show: false,
      },
      stroke: {
        show: true,
        curve: "smooth",
        lineCap: "round",
        colors: "#fff",
        width: 0,
        dashArray: 0,
      },
      plotOptions: {
        pie: {
          startAngle: -90,
          endAngle: 90,
          offsetY: 8,
          expandOnClick: false,
          donut: {
            size: "78%",
            background: "transparent",
            labels: {
              show: true,
              // Match Employees / Sanctioned Strength radial center typography.
              name: {
                show: true,
                fontSize: "16px",
                fontWeight: 600,
                color: "#373d3f",
                offsetY: -2,
              },
              value: {
                show: true,
                fontSize: "14px",
                fontWeight: 400,
                color: "#373d3f",
                offsetY: 6,
                formatter: function () {
                  return Number(total).toLocaleString();
                },
              },
              total: {
                show: true,
                showAlways: true,
                label: centerLabel,
                fontSize: "16px",
                fontWeight: 600,
                color: "#373d3f",
                formatter: function () {
                  return Number(total).toLocaleString();
                },
              },
            },
          },
        },
      },
      grid: {
        padding: {
          top: 4,
          right: 8,
          left: 8,
          bottom: bottomPad,
        },
      },
      tooltip: {
        enabled: false,
      },
      colors: getCertificatesChartColors(),
    };

    window.ordersChart = new ApexCharts(chartElement, options);
    window.ordersChart.render();
  };

  window.initFeeChallansWidgetChart = function () {
    if (typeof ApexCharts === "undefined") return;

    var chartElement = document.querySelector("#balanceAnalysis");
    if (!chartElement) return;

    var metrics = readRegistrationAdminWidgetMetrics("feeChallans", "#balanceAnalysis");
    var paid = Number(metrics && metrics.paid) || 0;
    var pending = Number(metrics && metrics.pending) || 0;
    var total = Number(metrics && metrics.total) || paid + pending;
    var seriesPct = splitTwoWayPct(paid, pending);

    if (window.balanceAnalysisChart) {
      try {
        window.balanceAnalysisChart.destroy();
      } catch (e) {}
      window.balanceAnalysisChart = null;
    }

    if (total <= 0) {
      renderWidgetEmptyState(chartElement);
      return;
    }

    chartElement.innerHTML = "";
    var chartHeight = getRegistrationAdminWidgetChartHeight(chartElement);
    var options = buildNvqfRadialChartOptions(
      seriesPct,
      ["Filled", "Vacant"],
      total,
      getFeeChallansChartColors(),
      chartHeight,
    );
    var centerLabel = chartElement.getAttribute("data-center-label");
    if (
      centerLabel &&
      options.plotOptions &&
      options.plotOptions.radialBar &&
      options.plotOptions.radialBar.dataLabels &&
      options.plotOptions.radialBar.dataLabels.total
    ) {
      options.plotOptions.radialBar.dataLabels.total.label = centerLabel;
    }
    window.balanceAnalysisChart = new ApexCharts(chartElement, options);
    window.balanceAnalysisChart.render();
  };

  window.initRegistrationAdminWidgetCharts = function () {
    var metrics = {
      institutes: readRegistrationAdminWidgetMetrics("institutes", "#monthly-target"),
      certificates: readRegistrationAdminWidgetMetrics("certificates", "#orders"),
      feeChallans: readRegistrationAdminWidgetMetrics("feeChallans", "#balanceAnalysis"),
    };
    updateRegistrationAdminWidgetFooters(metrics);
    window.initInstitutesWidgetChart();
    window.initCertificatesWidgetChart();
    window.initFeeChallansWidgetChart();
  };

  if (
    document.querySelector("#monthly-target") ||
    document.querySelector("#orders") ||
    document.querySelector("#balanceAnalysis")
  ) {
    window.initRegistrationAdminWidgetCharts();
  }

    function readBudgetSparklineData(chartElement) {
    var feeData = null;

    if (chartElement && chartElement.dataset.trends) {
      try {
        feeData = JSON.parse(chartElement.getAttribute("data-trends"));
      } catch (e) {}
    }

    feeData = feeData || { labels: [], series: { total: [] } };
    var labels = Array.isArray(feeData.labels) ? feeData.labels.slice() : [];
    var values = Array.isArray(feeData.series && feeData.series.total)
      ? feeData.series.total.slice()
      : [];

    var pointCount = 9;
    if (values.length > pointCount) {
      var start = values.length - pointCount;
      values = values.slice(start);
      labels = labels.slice(start);
    }

    values = values.map(function (v) {
      return Number(v) || 0;
    });

    // Drop empty leading months so a single recent claim month fills the sparkline
    // (otherwise 8�—0 + one spike looks like a blank chart with a tick on the right).
    var firstNonZero = -1;
    for (var i = 0; i < values.length; i++) {
      if (values[i] > 0) {
        firstNonZero = i;
        break;
      }
    }
    if (firstNonZero > 0) {
      var trimFrom = Math.max(0, firstNonZero - 1);
      values = values.slice(trimFrom);
      labels = labels.slice(trimFrom);
    }

    if (!values.length) {
      values = [0];
      labels = [""];
    }

    return { labels: labels, values: values };
  }

  function initBudgetBalanceTrendChart(selector) {
    if (typeof ApexCharts === "undefined") return null;

    var chartElement = document.querySelector(selector);
    if (!chartElement) return null;

    var chartKey = selector.replace("#", "") + "Chart";
    if (window[chartKey]) {
      try {
        window[chartKey].destroy();
      } catch (e) {}
      window[chartKey] = null;
    }

    var spark = readBudgetSparklineData(chartElement);
    var maxVal = Math.max.apply(null, spark.values);
    var minVal = Math.min.apply(null, spark.values);
    if (!isFinite(maxVal)) maxVal = 1;
    if (!isFinite(minVal)) minVal = 0;
    if (maxVal <= 0) {
      maxVal = 1;
      minVal = 0;
    } else if (maxVal === minVal) {
      maxVal = maxVal * 1.25;
      minVal = 0;
    }

    var sparkColor = chartElement.getAttribute("data-spark-color") || "success";
    var rgb =
      sparkColor === "danger"
        ? getNvqfPaletteRgb(6, "239, 68, 68")
        : getNvqfPaletteRgb(3, "16, 185, 129");
    var sparkGradient = buildPaletteSparklineGradient(rgb);
    var chartName = chartElement.getAttribute("data-chart-name") || "Balance";
    var isAdDeputationSpark = chartElement.classList.contains(
      "hrms-ad-deputation-spark"
    );
    var parentWidth =
      chartElement.clientWidth ||
      (chartElement.parentElement ? chartElement.parentElement.clientWidth : 0) ||
      160;
    var sparkWidth = isAdDeputationSpark
      ? Math.max(120, parentWidth)
      : Math.max(120, Math.min(160, parentWidth || 140));
    var sparkHeight = isAdDeputationSpark ? 56 : 70;

    var options = {
      series: [{ name: chartName, data: spark.values }],
      chart: {
        height: sparkHeight,
        width: sparkWidth,
        type: "area",
        zoom: { enabled: false },
        sparkline: { enabled: true },
        animations: { enabled: true, easing: "easeinout", speed: 600 },
      },
      tooltip: {
        enabled: true,
        x: {
          show: true,
          formatter: function (_val, opts) {
            var idx =
              opts && opts.dataPointIndex != null ? opts.dataPointIndex : -1;
            return spark.labels[idx] || "";
          },
        },
        y: {
          title: {
            formatter: function () {
              return chartName + ": ";
            },
          },
          formatter: function (val) {
            return formatDashboardCurrency(val);
          },
        },
        marker: { show: false },
      },
      dataLabels: { enabled: false },
      markers: {
        size: spark.values.some(function (v) {
          return Number(v) > 0;
        })
          ? 3
          : 0,
        strokeWidth: 0,
        hover: { size: 5 },
      },
      grid: { borderColor: "transparent", padding: { left: 0, right: 0 } },
      xaxis: { crosshairs: { show: false } },
      yaxis: { max: maxVal * 1.15, min: 0 },
      colors: sparkGradient.colors,
      stroke: {
        show: true,
        curve: "smooth",
        width: 2,
        lineCap: "round",
      },
      fill: sparkGradient.fill,
    };

    window[chartKey] = new ApexCharts(chartElement, options);
    window[chartKey].render();
    return window[chartKey];
  }

  /* Medical / House balance sparklines */
  window.initConversionRateChart = function () {
    initBudgetBalanceTrendChart("#medical-balance-trend-chart");
    initBudgetBalanceTrendChart("#house-balance-trend-chart");
    // Keep legacy selector working if present elsewhere.
    if (document.querySelector("#conversion-rate-chart")) {
      initBudgetBalanceTrendChart("#conversion-rate-chart");
    }
  };

  if (
    document.querySelector("#medical-balance-trend-chart") ||
    document.querySelector("#house-balance-trend-chart") ||
    document.querySelector("#conversion-rate-chart")
  ) {
    window.initConversionRateChart();
  }

  /* Sales Statistics */
  var options = {
    series: [{
      name: 'Total',
      type: 'bar',
      data: [80, 90, 59, 86, 120, 165, 115]
    }, {
      name: 'This Year',
      type: 'bar',
      data: [55, 25, 25, 165, 75, 64, 70]
    }, {
      name: 'Last Year',
      type: 'bar',
      data: [71, 97, 72, 52, 73, 51, 71]
    }
    ],
    chart: {
      height: 265,
      type: 'line',
      stacked: {
        enabled: true,
      },
      toolbar: {
        show: false,
      }
    },
    grid: {
      borderColor: '#f1f1f1',
      strokeDashArray: 3
    },
    legend: {
      show: true,
      position: 'bottom',
      horizontalAlign: 'center',
      markers: {
        shape: "circle",
        size: 4,
        strokeWidth: 0
      },
    },
    stroke: {
      curve: 'smooth',
      width: [0],
    },
    plotOptions: {
      bar: {
        columnWidth: "30%",
        borderRadius: [3],
        borderRadiusWhenStacked: "all",
      }
    },
    colors: ["rgba(var(--primary-rgb))", "rgba(227, 84, 212, 1)", "rgba(255, 142, 111, 1)"],
    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
  };
  
  if (document.querySelector("#sales-statistics")) {
    var chart1 = new ApexCharts(document.querySelector("#sales-statistics"), options);
    chart1.render();
  }
  /* Sales Statistics */

   // linegraph1
   var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 30, 10, 35, 26, 31, 14, 22, 40, 12]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(126, 103, 221)'],
};
if (document.querySelector("#line-graph1")) {
  var chart = new ApexCharts(document.querySelector("#line-graph1"), options);
  chart.render();
}

//linegarph2
var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 20, 15, 25, 15, 25, 6, 25, 32, 15]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(227, 84, 212)'],
};
if (document.querySelector("#line-graph2")) {
  var chart = new ApexCharts(document.querySelector("#line-graph2"), options);
  chart.render();
}

//linegraph3
var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 10, 30, 12, 16, 25, 4, 35, 26, 15]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(255, 93, 159)'],
};
if (document.querySelector("#line-graph3")) {
  var chart = new ApexCharts(document.querySelector("#line-graph3"), options);
  chart.render();
}

//linegraph4
var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 12, 19, 26, 10, 18, 8, 17, 35, 14]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(255, 142, 111)'],
};
if (document.querySelector("#line-graph4")) {
  var chart = new ApexCharts(document.querySelector("#line-graph4"), options);
  chart.render();
}

//linegraph5
var options = {
    chart: {
        type: 'line',
        height: 30,
        width: 100,
        sparkline: {
        enabled: true
        },
        dropShadow: {
        enabled: false,
        blur: 3,
        opacity: 0.2,
        }
        },
        stroke: {
        show: true,
        curve: 'smooth',
        lineCap: 'butt',
        colors: undefined,
        width: 2,
        dashArray: 0,
        },
        fill: {
        gradient: {
        enabled: false
        }
    },
    series: [{
        name: 'Total Income',
        data: [0, 12, 19, 17, 35, 14, 26, 10, 18, 8]
    }],
    yaxis: {
        min: 0
    },
    colors: ['rgb(158, 92, 247)'],
};
if (document.querySelector("#line-graph5")) {
  var chart = new ApexCharts(document.querySelector("#line-graph5"), options);
  chart.render();
}

window.addEventListener("nvqf-text-scale-changed", function () {
  try {
    resizeRegistrationDashboardTrendCharts();
    if (
      window.ordersChart &&
      typeof window.ordersChart.resize === "function"
    ) {
      window.ordersChart.resize();
    }
    if (
      window.balanceAnalysisChart &&
      typeof window.balanceAnalysisChart.resize === "function"
    ) {
      window.balanceAnalysisChart.resize();
    }
    if (
      window.monthlyTargetChart &&
      typeof window.monthlyTargetChart.resize === "function"
    ) {
      window.monthlyTargetChart.resize();
    }
    if (
      window.conversionRateChart &&
      typeof window.conversionRateChart.resize === "function"
    ) {
      window.conversionRateChart.resize();
    }
  } catch (e) {}
});

})(); 