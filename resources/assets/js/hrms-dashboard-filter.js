/**
 * HRMS dashboard filter drawer â€” mutual exclusivity + Livewire apply/reset
 * (pattern from registration_sys registration-master-filter.js).
 *
 * Custom dates / month-year use native browser pickers (type=date / type=month)
 * so the calendar always opens inside the filter drawer stacking context.
 */
(function () {
  "use strict";

  var PANEL_ID = "hrms-dashboard-filter-panel";
  var TRIGGER_ID = "hrms-dashboard-filter-trigger";
  var OVERLAY_ID = "hrms-dashboard-filter-loading-overlay";
  var DEFAULT_CRITERIA_SUMMARY = "All values";
  var isApplyingFilter = false;

  function $(id) {
    return document.getElementById(id);
  }

  function setTriggerExpanded(expanded) {
    var trigger = $(TRIGGER_ID);
    if (!trigger) return;
    trigger.setAttribute("aria-expanded", expanded ? "true" : "false");
  }

  function setTriggerActiveDot(active) {
    var trigger = $(TRIGGER_ID);
    if (!trigger) return;
    trigger.classList.toggle("is-filter-active", !!active);
  }

  function removeFilterPanelBackdrop() {
    var backdropId = PANEL_ID + "-backdrop";
    var backdrop = document.getElementById(backdropId);
    if (backdrop) {
      backdrop.remove();
    }

    document.querySelectorAll(".hs-overlay-backdrop").forEach(function (el) {
      if (el.id === backdropId || !el.id) {
        // Only remove our named backdrop; leave other overlays alone when id mismatches.
        if (el.id === backdropId) el.remove();
      }
    });

    document.querySelectorAll("[data-hs-overlay-backdrop-template]").forEach(function (el) {
      if (el.id === backdropId) {
        el.remove();
      }
    });

    document.body.classList.remove("overflow-hidden", "hs-overlay-open", "overlay-open");
    document.documentElement.classList.remove("overflow-hidden", "hs-overlay-open", "overlay-open");
    document.body.style.overflow = "";
    document.body.style.paddingRight = "";
    document.documentElement.style.overflow = "";
  }

  function scheduleBackdropCleanup() {
    removeFilterPanelBackdrop();
    window.setTimeout(removeFilterPanelBackdrop, 0);
    window.setTimeout(removeFilterPanelBackdrop, 50);
    window.setTimeout(removeFilterPanelBackdrop, 200);
  }

  function prepareFilterPanelForOpen() {
    var panel = $(PANEL_ID);
    if (!panel) return;

    // CSS requires .open/.opened for display:flex — HS alone is not always enough after Livewire morph.
    panel.classList.remove("hidden");
    panel.classList.add("open", "opened");
    panel.style.pointerEvents = "auto";
    panel.style.display = "flex";
    panel.style.transform = "translateX(0)";
    panel.setAttribute("aria-hidden", "false");
  }

  function closeFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) {
      scheduleBackdropCleanup();
      setTriggerExpanded(false);
      return;
    }

    panel.classList.remove("open", "opened");
    panel.classList.add("hidden");
    panel.setAttribute("aria-hidden", "true");
    panel.removeAttribute("aria-overlay");
    panel.style.cssText = "";
    panel.style.display = "none";

    restorePanelFromBody(panel);
    scheduleBackdropCleanup();
    setTriggerExpanded(false);

    try {
      if (typeof window.HSOverlay !== "undefined" && typeof window.HSOverlay.getInstance === "function") {
        var instance = window.HSOverlay.getInstance("#" + PANEL_ID, true);
        if (instance && typeof instance.close === "function") {
          instance.close(true);
        }
      }
    } catch (e) {}

    scheduleBackdropCleanup();
  }

  function ensureFilterBackdrop() {
    var backdropId = PANEL_ID + "-backdrop";
    var existing = document.getElementById(backdropId);
    if (existing) {
      existing.style.zIndex = "10490";
      existing.style.display = "block";
      return;
    }

    var backdrop = document.createElement("div");
    backdrop.id = backdropId;
    backdrop.className = "hs-overlay-backdrop hrms-dashboard-filter-backdrop";
    backdrop.setAttribute("aria-hidden", "true");
    backdrop.style.cssText =
      "position:fixed;inset:0;z-index:10490;background:rgba(15,23,42,0.45);display:block;pointer-events:auto;";
    backdrop.addEventListener("click", function () {
      closeFilterPanel();
    });
    document.body.appendChild(backdrop);
    document.body.classList.add("overflow-hidden", "hs-overlay-open", "overlay-open");
  }

  function mountPanelToBody(panel) {
    if (!panel || panel.parentElement === document.body) return;
    panel.__hrmsFilterOriginalParent = panel.parentElement;
    panel.__hrmsFilterNextSibling = panel.nextSibling;
    document.body.appendChild(panel);
  }

  function restorePanelFromBody(panel) {
    if (!panel || !panel.__hrmsFilterOriginalParent) return;
    try {
      if (panel.__hrmsFilterNextSibling && panel.__hrmsFilterNextSibling.parentElement === panel.__hrmsFilterOriginalParent) {
        panel.__hrmsFilterOriginalParent.insertBefore(panel, panel.__hrmsFilterNextSibling);
      } else {
        panel.__hrmsFilterOriginalParent.appendChild(panel);
      }
    } catch (e) {
      document.body.appendChild(panel);
    }
    panel.__hrmsFilterOriginalParent = null;
    panel.__hrmsFilterNextSibling = null;
  }

  function openFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) {
      console.warn("[HRMS Filter] Panel #" + PANEL_ID + " not found in DOM");
      return;
    }

    // Escape Filament/Livewire stacking + overflow traps.
    mountPanelToBody(panel);
    prepareFilterPanelForOpen();
    panel.style.cssText =
      "display:flex !important;position:fixed !important;top:0 !important;right:0 !important;" +
      "bottom:0 !important;width:min(350px,100vw) !important;max-width:100vw !important;" +
      "height:100% !important;max-height:100vh !important;z-index:10500 !important;" +
      "transform:translateX(0) !important;pointer-events:auto !important;background:#fff !important;" +
      "box-shadow:-4px 0 24px rgba(15,23,42,0.12) !important;flex-direction:column !important;";
    ensureFilterBackdrop();
    setTriggerExpanded(true);
  }

  function isPanelOpen() {
    var panel = $(PANEL_ID);
    if (!panel) return false;
    if (panel.style.display === "none") return false;
    return (
      panel.classList.contains("open") ||
      panel.classList.contains("opened") ||
      panel.getAttribute("aria-overlay") === "true" ||
      panel.style.display === "flex"
    );
  }

  function showLoadingOverlay() {
    var el = $(OVERLAY_ID);
    if (!el) return;
    if (el.parentElement !== document.body) {
      document.body.appendChild(el);
    }
    el.classList.remove("hidden");
    el.style.display = "flex";
    el.style.alignItems = "center";
    el.style.justifyContent = "center";
    el.style.zIndex = "9999";
  }

  function hideLoadingOverlay() {
    var el = $(OVERLAY_ID);
    if (!el) return;
    el.classList.add("hidden");
    el.style.display = "none";
    isApplyingFilter = false;
    if (window.__hrmsFilterLoadingFailsafe) {
      window.clearTimeout(window.__hrmsFilterLoadingFailsafe);
      window.__hrmsFilterLoadingFailsafe = null;
    }
  }

  function parseDmY(value) {
    if (!value || typeof value !== "string") return null;
    value = value.trim();
    // Native <input type="date"> already yields Y-m-d.
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) return value;
    var parts = value.split("-");
    if (parts.length !== 3) return null;
    var d = parts[0].padStart(2, "0");
    var m = parts[1].padStart(2, "0");
    var y = parts[2];
    if (y.length !== 4) return null;
    return y + "-" + m + "-" + d;
  }

  function toIsoDate(value) {
    return parseDmY(value) || "";
  }

  function formatDisplayDate(value) {
    var iso = parseDmY(value);
    if (!iso) return value || "-";
    var parts = iso.split("-");
    return parts[2] + "-" + parts[1] + "-" + parts[0];
  }

  function computeDraftSummary(draft) {
    draft = draft || {};
    if (draft.quickRange) {
      var labels = {
        today: "Today",
        last_7_days: "Last 7 Days",
        last_30_days: "Last 30 Days",
        this_month: "This Month",
        last_month: "Last Month",
        this_quarter: "This Quarter",
        last_quarter: "Last Quarter",
        this_year: "This Year",
        last_year: "Last Year",
        this_week: "This week",
        last_30: "Last 30 days",
      };
      return "Quick: " + (labels[draft.quickRange] || draft.quickRange);
    }
    if (draft.monthYear) {
      var bits = String(draft.monthYear).split("-");
      if (bits.length === 2) {
        var months = [
          "January",
          "February",
          "March",
          "April",
          "May",
          "June",
          "July",
          "August",
          "September",
          "October",
          "November",
          "December",
        ];
        var idx = parseInt(bits[1], 10) - 1;
        return "Month: " + (months[idx] || bits[1]) + " " + bits[0];
      }
      return "Month: " + draft.monthYear;
    }
    if (draft.customFrom || draft.customTo) {
      return (
        "Range: " +
        formatDisplayDate(draft.customFrom) +
        " – " +
        formatDisplayDate(draft.customTo)
      );
    }
    return "";
  }

  function readDraftFromDom() {
    var draft = {
      quickRange: "",
      monthYear: "",
      customFrom: "",
      customTo: "",
    };

    var panel = $(PANEL_ID);
    if (panel && panel._x_dataStack && panel._x_dataStack[0] && panel._x_dataStack[0].draft) {
      var alpineDraft = panel._x_dataStack[0].draft;
      draft.quickRange = alpineDraft.quickRange || "";
      draft.monthYear = alpineDraft.monthYear || "";
      draft.customFrom = alpineDraft.customFrom || "";
      draft.customTo = alpineDraft.customTo || "";
    }

    // Flatpickr may write input values before Alpine draft is synced.
    var quickEl = $("hrms-dashboard-filter-quick-range");
    var monthEl = $("hrms-dashboard-filter-month-year");
    var fromEl = $("hrms-dashboard-filter-custom-from");
    var toEl = $("hrms-dashboard-filter-custom-to");
    if (!draft.quickRange && quickEl && quickEl.value) draft.quickRange = quickEl.value;
    if (!draft.monthYear && monthEl && monthEl.value) draft.monthYear = monthEl.value;
    if (!draft.customFrom && fromEl && fromEl.value) draft.customFrom = fromEl.value;
    if (!draft.customTo && toEl && toEl.value) draft.customTo = toEl.value;

    return draft;
  }

  function setCriteriaSummary(text) {
    var el = document.querySelector(
      "#hrms-dashboard-filter-panel .hrms-dashboard-filter-criteria__value"
    );
    if (el) el.textContent = text || DEFAULT_CRITERIA_SUMMARY;
  }

  function clearDraftInputs() {
    var quickEl = $("hrms-dashboard-filter-quick-range");
    var monthEl = $("hrms-dashboard-filter-month-year");
    var fromEl = $("hrms-dashboard-filter-custom-from");
    var toEl = $("hrms-dashboard-filter-custom-to");
    if (quickEl) quickEl.value = "";
    if (monthEl) monthEl.value = "";
    if (fromEl) fromEl.value = "";
    if (toEl) toEl.value = "";
  }

  function validateDraft(draft) {
    var hasQuick = !!draft.quickRange;
    var hasMonth = !!draft.monthYear;
    var hasCustom = !!(draft.customFrom || draft.customTo);
    if (!hasQuick && !hasMonth && !hasCustom) return true;
    if (hasCustom) {
      if (!draft.customFrom || !draft.customTo) {
        window.alert("Please select both From Date and To Date.");
        return false;
      }
      var fromIso = parseDmY(draft.customFrom);
      var toIso = parseDmY(draft.customTo);
      if (fromIso && toIso && fromIso > toIso) {
        window.alert("To Date must be on or after From Date.");
        return false;
      }
    }
    return true;
  }

  function findDashboardLivewire() {
    if (typeof window.Livewire === "undefined") return null;

    var anchor = document.getElementById("hrms-dashboard-wire-anchor");
    if (anchor && anchor.getAttribute("data-wire-id")) {
      try {
        var byAnchor = window.Livewire.find(anchor.getAttribute("data-wire-id"));
        if (byAnchor) return byAnchor;
      } catch (e) {}
    }

    var nodes = document.querySelectorAll("[wire\\:id]");
    for (var i = 0; i < nodes.length; i++) {
      var id = nodes[i].getAttribute("wire:id");
      try {
        var component = window.Livewire.find(id);
        if (!component) continue;
        if (typeof component.applyMasterFilterFromDraft === "function") {
          return component;
        }
        if (component.__instance && component.__instance.fingerprint) {
          var name = String(component.__instance.fingerprint.name || "");
          if (name.toLowerCase().indexOf("dashboard") !== -1) return component;
        }
      } catch (e) {}
    }

    if (typeof window.Livewire.all === "function") {
      var all = window.Livewire.all();
      for (var j = 0; j < all.length; j++) {
        try {
          if (typeof all[j].applyMasterFilterFromDraft === "function") {
            return all[j];
          }
        } catch (e) {}
      }
    }

    return null;
  }

  function applyMomTrends(mom) {
    if (!mom || typeof mom !== "object") return;
    Object.keys(mom).forEach(function (key) {
      document.querySelectorAll('[data-carousel-trend="' + key + '"]').forEach(function (el) {
        var value = Number(mom[key] || 0);
        var isUp = value >= 0;
        el.textContent = (isUp ? "â–² " : "â–¼ ") + Math.abs(value).toFixed(1) + "%";
        el.className = "kpi-trend-chip shrink-0 " + (isUp ? "chip-up" : "chip-down");
      });
    });
  }

  function refreshDashboardCharts() {
    try {
      // Attendance / leave trends (skipped when updateChartAfterFilter uses skipExcluded).
      if (typeof window.initRegistrationTrendsChart === "function") {
        window.initRegistrationTrendsChart();
      }
      if (typeof window.fillRegistrationTrendsSummary === "function") {
        window.fillRegistrationTrendsSummary();
      }
      if (typeof window.fillRegistrationTrendsTable === "function") {
        window.fillRegistrationTrendsTable();
      }
      if (typeof window.initQabPerformanceOverviewChart === "function") {
        window.initQabPerformanceOverviewChart();
      }
      if (typeof window.fillQabPerformanceOverviewTable === "function") {
        window.fillQabPerformanceOverviewTable();
      }
      if (typeof window.initVisitStatusChart === "function") {
        window.initVisitStatusChart();
      }
      if (typeof window.fillVisitStatusBreakdown === "function") {
        window.fillVisitStatusBreakdown();
      }
      if (typeof window.initFeeCollectionTrendsChart === "function") {
        window.initFeeCollectionTrendsChart();
      }
      if (typeof window.fillFeeCollectionTrendsTable === "function") {
        window.fillFeeCollectionTrendsTable();
      }
      if (typeof window.initRegistrationAdminWidgetCharts === "function") {
        window.initRegistrationAdminWidgetCharts();
      }
      if (typeof window.initConversionRateChart === "function") {
        window.initConversionRateChart();
      }
      // Catch-all for any remaining dashboard widgets.
      if (typeof window.updateChartAfterFilter === "function") {
        window.updateChartAfterFilter({ skipExcluded: true });
      }
    } catch (e) {
      console.warn("[HRMS Filter] chart refresh error", e);
    }
  }

  function finishAfterPayload(payload, panelState) {
    var done = function () {
      window.__hrmsFilterApplying = false;
      if (panelState) panelState.isApplying = false;
      hideLoadingOverlay();
      scheduleBackdropCleanup();
    };

    window.__hrmsFilterApplying = true;
    var failsafe = window.setTimeout(done, 4000);

    try {
      if (payload && typeof payload === "object") {
        if (payload.payload && typeof payload.payload === "object" && !payload.charts) {
          payload = payload.payload;
        }

        setCriteriaSummary(payload.summary || DEFAULT_CRITERIA_SUMMARY);
        setTriggerActiveDot(!payload.isDefault);
        applyKpiValues(payload.kpiValues || {});
        applyMomTrends(payload.mom || {});
        applyBudgetCards(payload);
        applyNewEmployeesLabel(payload.newEmployeesLabel);
        applyJobsSubline(payload.jobsSubline);
        applyTrendChartPayload(payload.charts || {});
        if (payload.widgetMetrics) {
          window.__hrmsMasterFilterWidgets = payload.widgetMetrics;
          applyWidgetMetrics(payload.widgetMetrics);
        }

        if (panelState) {
          panelState.appliedSummary = payload.summary || DEFAULT_CRITERIA_SUMMARY;
          panelState.criteriaSummary = panelState.appliedSummary;
          panelState.isDefault = !!payload.isDefault;
          if (payload.draft) {
            if (!panelState.draft || typeof panelState.draft !== "object") {
              panelState.draft = {};
            }
            panelState.draft.quickRange = payload.draft.quickRange || "";
            panelState.draft.monthYear = payload.draft.monthYear || "";
            panelState.draft.customFrom = toIsoDate(payload.draft.customFrom || "");
            panelState.draft.customTo = toIsoDate(payload.draft.customTo || "");
          }
        }

        if (payload.isDefault) {
          window.__hrmsMasterFilterCharts = null;
          window.__hrmsMasterFilterWidgets = null;
          clearDraftInputs();
          syncDraftToUi({
            quickRange: "",
            monthYear: "",
            customFrom: "",
            customTo: "",
          });
        } else if (payload.draft) {
          syncDraftToUi(payload.draft);
        }
      }

      // Yield once so KPI DOM patches can paint, then refresh charts, then drop loader.
      window.setTimeout(function () {
        try {
          refreshDashboardCharts();
        } finally {
          window.clearTimeout(failsafe);
          window.requestAnimationFrame(function () {
            done();
          });
        }
      }, 0);
    } catch (e) {
      console.error("[HRMS Filter] finishAfterPayload error", e);
      window.clearTimeout(failsafe);
      done();
    }
  }

  function normalizeFilterPayload(result) {
    var payload = result;
    if (Array.isArray(result) && result.length) {
      payload = result[0];
    }
    if (payload && typeof payload === "object" && payload.payload && !payload.charts) {
      payload = payload.payload;
    }
    return payload;
  }

  var lastFilterPayloadAt = 0;
  var lastFilterHadCharts = false;
  function finishAfterPayloadOnce(payload, panelState) {
    if (!payload || typeof payload !== "object") return;
    if (payload.payload && typeof payload.payload === "object" && !payload.charts) {
      payload = payload.payload;
    }
    var hasCharts = !!(
      payload.charts &&
      (payload.charts.registrationTrends || payload.charts.qabPerformanceOverview)
    );
    var now = Date.now();
    // Duplicate apply/event within 500ms — leave loader to the in-flight finish.
    if (now - lastFilterPayloadAt < 500 && lastFilterHadCharts) {
      return;
    }
    if (now - lastFilterPayloadAt < 500 && !hasCharts && lastFilterHadCharts) {
      return;
    }
    lastFilterPayloadAt = now;
    lastFilterHadCharts = hasCharts || lastFilterHadCharts;
    finishAfterPayload(payload, panelState);
  }

  function bindLivewireFilterEvent() {
    if (window.__hrmsDashboardFilterLivewireBound) return;
    window.__hrmsDashboardFilterLivewireBound = true;

    var attach = function () {
      if (typeof window.Livewire === "undefined" || typeof window.Livewire.on !== "function") {
        return;
      }
      window.Livewire.on("hrms-dashboard-filter-updated", function () {
        var args = Array.prototype.slice.call(arguments);
        var payload = normalizeFilterPayload(args.length === 1 ? args[0] : args);
        if (!payload || typeof payload !== "object") return;
        finishAfterPayloadOnce(payload);
      });
    };

    if (typeof window.Livewire !== "undefined") {
      attach();
    }
    document.addEventListener("livewire:init", attach);
    document.addEventListener("livewire:navigated", function () {
      attach();
      // If a navigate remounted charts with stale series, restore the applied filter.
      window.setTimeout(reapplyCachedFilterCharts, 50);
      window.setTimeout(reapplyCachedFilterCharts, 300);
    });

    document.addEventListener("livewire:init", function () {
      if (window.__hrmsDashboardFilterMorphBound) return;
      if (typeof window.Livewire === "undefined" || typeof window.Livewire.hook !== "function") {
        return;
      }
      window.__hrmsDashboardFilterMorphBound = true;
      window.Livewire.hook("morph.updated", function () {
        if (!window.__hrmsMasterFilterCharts) return;
        if (window.__hrmsFilterApplying) return;
        window.setTimeout(reapplyCachedFilterCharts, 0);
      });
    });
  }

  function armLoadingFailsafe() {
    if (window.__hrmsFilterLoadingFailsafe) {
      window.clearTimeout(window.__hrmsFilterLoadingFailsafe);
    }
    window.__hrmsFilterLoadingFailsafe = window.setTimeout(function () {
      hideLoadingOverlay();
      scheduleBackdropCleanup();
    }, 8000);
  }

  function syncQuickRangeDropdown(value) {
    var wrap = document.getElementById("hrms-dashboard-filter-quick-range-dropdown");
    if (!wrap) return;
    var root =
      wrap.querySelector('[x-data*="reusableDropdown"]') || wrap.querySelector("[x-data]");
    if (!root || !root._x_dataStack || !root._x_dataStack[0]) return;

    var dropdown = root._x_dataStack[0];
    if (!value) {
      dropdown.selectedValue = null;
      dropdown.selectedTitle = "";
      if (dropdown.$refs && dropdown.$refs.hiddenInput) {
        dropdown.$refs.hiddenInput.value = "";
      }
      return;
    }

    dropdown.selectedValue = value;
    if (typeof dropdown.setSelectedTitle === "function") {
      dropdown.setSelectedTitle(value);
    } else if (Array.isArray(dropdown.options)) {
      var match = dropdown.options.find(function (opt) {
        return String(opt[dropdown.valueField || "id"]) === String(value);
      });
      dropdown.selectedTitle = match ? match[dropdown.displayField || "name"] : value;
    }
    if (dropdown.$refs && dropdown.$refs.hiddenInput) {
      dropdown.$refs.hiddenInput.value = value;
    }
  }

  function syncDraftToUi(draft) {
    draft = draft || {};
    var panel = $(PANEL_ID);
    if (panel && panel._x_dataStack && panel._x_dataStack[0]) {
      var alpine = panel._x_dataStack[0];
      alpine._clearing = true;
      // Mutate fields — do not replace draft object (breaks nested x-model / dropdown).
      if (!alpine.draft || typeof alpine.draft !== "object") {
        alpine.draft = {};
      }
      alpine.draft.quickRange = draft.quickRange || "";
      alpine.draft.monthYear = draft.monthYear || "";
      alpine.draft.customFrom = toIsoDate(draft.customFrom);
      alpine.draft.customTo = toIsoDate(draft.customTo);
      alpine._clearing = false;
      if (typeof alpine.updateCriteriaPreview === "function") {
        alpine.updateCriteriaPreview();
      }
    }

    if (panel) {
      try {
        var cfg = {};
        var raw = panel.getAttribute("data-hrms-dashboard-filter-config");
        if (raw) cfg = JSON.parse(raw) || {};
        cfg.draft = {
          quickRange: draft.quickRange || "",
          monthYear: draft.monthYear || "",
          customFrom: draft.customFrom || "",
          customTo: draft.customTo || "",
        };
        if (draft.quickRange || draft.monthYear || draft.customFrom || draft.customTo) {
          cfg.isDefault = false;
        }
        panel.setAttribute("data-hrms-dashboard-filter-config", JSON.stringify(cfg));
      } catch (e) {}
    }

    var quickEl = $("hrms-dashboard-filter-quick-range");
    var monthEl = $("hrms-dashboard-filter-month-year");
    var fromEl = $("hrms-dashboard-filter-custom-from");
    var toEl = $("hrms-dashboard-filter-custom-to");
    if (quickEl) quickEl.value = draft.quickRange || "";
    if (monthEl) monthEl.value = draft.monthYear || "";
    if (fromEl) fromEl.value = toIsoDate(draft.customFrom);
    if (toEl) toEl.value = toIsoDate(draft.customTo);

    syncQuickRangeDropdown(draft.quickRange || "");
  }

  function setElementDataJson(selector, attrName, value) {
    if (value == null) return;
    var el = document.querySelector(selector);
    if (!el) return;
    try {
      el.setAttribute(attrName, JSON.stringify(value));
    } catch (e) {}
  }

  function applyTrendChartPayload(charts) {
    if (!charts || typeof charts !== "object") return;

    window.dashboardData = window.dashboardData || {};
    // Durable cache so remorph / late chart inits cannot restore pre-filter series.
    window.__hrmsMasterFilterCharts = charts;

    if (charts.registrationTrends) {
      window.dashboardData.registrationTrends = charts.registrationTrends;
      setElementDataJson("#registration-trends", "data-trends", charts.registrationTrends);
    }

    if (charts.qabPerformanceOverview) {
      window.dashboardData.qabPerformanceOverview = charts.qabPerformanceOverview;
      setElementDataJson(
        "#qab-performance-overview-chart",
        "data-overview",
        charts.qabPerformanceOverview
      );
    }

    if (charts.visitStatus) {
      window.dashboardData.visitStatus = charts.visitStatus;
      window.dashboardData.visitStatusBreakdown = charts.visitStatus;
      setElementDataJson("#visit-status-chart", "data-visit-status", charts.visitStatus);
    }

    if (charts.feeCollectionTrends) {
      window.dashboardData.feeCollectionTrends = charts.feeCollectionTrends;
      setElementDataJson(
        "#fee-collection-trends-chart",
        "data-trends",
        charts.feeCollectionTrends
      );
      setElementDataJson("#conversion-rate-chart", "data-trends", charts.feeCollectionTrends);
    }
  }

  function applyWidgetMetrics(widgetMetrics) {
    if (!widgetMetrics || typeof widgetMetrics !== "object") return;

    setElementDataJson("#monthly-target", "data-widget-metrics", widgetMetrics.institutes);
    setElementDataJson("#orders", "data-widget-metrics", widgetMetrics.certificates);
    setElementDataJson("#balanceAnalysis", "data-widget-metrics", widgetMetrics.feeChallans);

    window.dashboardData = window.dashboardData || {};
    window.dashboardData.registrationAdminWidgets = {
      institutes: widgetMetrics.institutes || { govt: 0, private: 0, total: 0 },
      certificates: widgetMetrics.certificates || {
        registration: 0,
        affiliation: 0,
        pending: 0,
        total: 0,
      },
      feeChallans: widgetMetrics.feeChallans || { paid: 0, pending: 0, total: 0 },
    };
  }

  function applyJobsSubline(subline) {
    if (!subline) return;
    document.querySelectorAll('[data-id="carousel-card-jobs-subline"]').forEach(function (el) {
      el.textContent = subline;
    });
  }

  function reapplyCachedFilterCharts() {
    if (!window.__hrmsMasterFilterCharts) return;
    applyTrendChartPayload(window.__hrmsMasterFilterCharts);
    if (window.__hrmsMasterFilterWidgets) {
      applyWidgetMetrics(window.__hrmsMasterFilterWidgets);
    }
    try {
      if (typeof window.initRegistrationTrendsChart === "function") {
        window.initRegistrationTrendsChart();
      }
      if (typeof window.fillRegistrationTrendsSummary === "function") {
        window.fillRegistrationTrendsSummary();
      }
      if (typeof window.fillRegistrationTrendsTable === "function") {
        window.fillRegistrationTrendsTable();
      }
      if (typeof window.initQabPerformanceOverviewChart === "function") {
        window.initQabPerformanceOverviewChart();
      }
      if (typeof window.fillQabPerformanceOverviewTable === "function") {
        window.fillQabPerformanceOverviewTable();
      }
      if (typeof window.initVisitStatusChart === "function") {
        window.initVisitStatusChart();
      }
      if (typeof window.fillVisitStatusBreakdown === "function") {
        window.fillVisitStatusBreakdown();
      }
      if (typeof window.initFeeCollectionTrendsChart === "function") {
        window.initFeeCollectionTrendsChart();
      }
      if (typeof window.fillFeeCollectionTrendsTable === "function") {
        window.fillFeeCollectionTrendsTable();
      }
      if (typeof window.initRegistrationAdminWidgetCharts === "function") {
        window.initRegistrationAdminWidgetCharts();
      }
    } catch (e) {
      console.warn("[HRMS Filter] reapply cached charts failed", e);
    }
  }

  function applyFiltersFromDom() {
    if (isApplyingFilter) return;
    var draft = readDraftFromDom();
    if (!validateDraft(draft)) return;

    var component = findDashboardLivewire();
    if (!component) {
      console.warn("[HRMS Filter] Livewire Dashboard component not found");
      window.alert("Unable to apply filters right now. Please refresh the page and try again.");
      return;
    }

    isApplyingFilter = true;
    if (typeof window.closeHrmsDashboardFilterPanel === "function") {
      window.closeHrmsDashboardFilterPanel();
    } else {
      closeFilterPanel();
    }
    showLoadingOverlay();
    armLoadingFailsafe();

    component
      .call(
        "applyMasterFilterFromDraft",
        draft.quickRange || null,
        draft.monthYear || null,
        parseDmY(draft.customFrom) || draft.customFrom || null,
        parseDmY(draft.customTo) || draft.customTo || null
      )
      .then(function (result) {
        finishAfterPayloadOnce(normalizeFilterPayload(result));
      })
      .catch(function (err) {
        console.error("[HRMS Filter] apply failed", err);
        hideLoadingOverlay();
        scheduleBackdropCleanup();
      });
  }

  function resetFiltersFromDom() {
    if (isApplyingFilter) return;

    var component = findDashboardLivewire();
    if (!component) {
      console.warn("[HRMS Filter] Livewire Dashboard component not found");
      return;
    }

    isApplyingFilter = true;
    if (typeof window.closeHrmsDashboardFilterPanel === "function") {
      window.closeHrmsDashboardFilterPanel();
    } else {
      closeFilterPanel();
    }
    showLoadingOverlay();
    armLoadingFailsafe();

    component
      .call("resetMasterFilter")
      .then(function (result) {
        finishAfterPayloadOnce(normalizeFilterPayload(result));
      })
      .catch(function (err) {
        console.error("[HRMS Filter] reset failed", err);
        hideLoadingOverlay();
        scheduleBackdropCleanup();
      });
  }

  function bindMutualExclusivity() {
    if (window.__hrmsDashboardFilterExclusiveBound) return;
    window.__hrmsDashboardFilterExclusiveBound = true;

    var quickEl = $("hrms-dashboard-filter-quick-range");
    var monthEl = $("hrms-dashboard-filter-month-year");
    var fromEl = $("hrms-dashboard-filter-custom-from");
    var toEl = $("hrms-dashboard-filter-custom-to");

    function preview() {
      setCriteriaSummary(computeDraftSummary(readDraftFromDom()) || DEFAULT_CRITERIA_SUMMARY);
    }

    if (quickEl) {
      quickEl.addEventListener("input", function () {
        if (!quickEl.value) {
          preview();
          return;
        }
        if (monthEl) monthEl.value = "";
        if (fromEl) fromEl.value = "";
        if (toEl) toEl.value = "";
        preview();
      });
    }
    if (monthEl) {
      monthEl.addEventListener("change", function () {
        if (!monthEl.value) return;
        if (quickEl) quickEl.value = "";
        syncQuickRangeDropdown("");
        if (fromEl) fromEl.value = "";
        if (toEl) toEl.value = "";
        var panel = $(PANEL_ID);
        if (panel && panel._x_dataStack && panel._x_dataStack[0] && panel._x_dataStack[0].draft) {
          panel._x_dataStack[0]._clearing = true;
          panel._x_dataStack[0].draft.quickRange = "";
          panel._x_dataStack[0].draft.customFrom = "";
          panel._x_dataStack[0].draft.customTo = "";
          panel._x_dataStack[0]._clearing = false;
        }
        preview();
      });
    }

    function onCustomChange() {
      if (!(fromEl && fromEl.value) && !(toEl && toEl.value)) return;
      if (quickEl) quickEl.value = "";
      syncQuickRangeDropdown("");
      if (monthEl) monthEl.value = "";
      var panel = $(PANEL_ID);
      if (panel && panel._x_dataStack && panel._x_dataStack[0] && panel._x_dataStack[0].draft) {
        panel._x_dataStack[0]._clearing = true;
        panel._x_dataStack[0].draft.quickRange = "";
        panel._x_dataStack[0].draft.monthYear = "";
        panel._x_dataStack[0]._clearing = false;
      }
      preview();
    }
    if (fromEl) fromEl.addEventListener("change", onCustomChange);
    if (toEl) toEl.addEventListener("change", onCustomChange);
  }

  function bindApplyResetButtons() {
    if (window.__hrmsDashboardFilterApplyBound) return;
    window.__hrmsDashboardFilterApplyBound = true;

    document.addEventListener(
      "click",
      function (event) {
        var t = event.target;
        if (!t || !t.closest) return;
        if (t.closest("[data-hrms-filter-apply]")) {
          event.preventDefault();
          event.stopPropagation();
          applyFiltersFromDom();
          return;
        }
        if (t.closest("[data-hrms-filter-reset]")) {
          event.preventDefault();
          event.stopPropagation();
          resetFiltersFromDom();
        }
      },
      true
    );
  }


  function applyKpiValues(kpiValues) {
    if (!kpiValues) return;
    Object.keys(kpiValues).forEach(function (dataId) {
      var value = Number(kpiValues[dataId] || 0);
      document.querySelectorAll('[data-id="' + dataId + '"]').forEach(function (el) {
        el.textContent = value.toLocaleString();
      });
    });
  }

  function applyBudgetCards(payload) {
    if (!payload || !payload.budget) return;
    var budget = payload.budget;
    var upper = document.getElementById("medical-reimbursement-balance-value");
    var lower = document.getElementById("house-requisition-balance-value");
    var upperTotal = document.getElementById("medical-reimbursement-total-value");
    var lowerTotal = document.getElementById("house-requisition-total-value");
    if (upper && budget.upperPrimary != null) {
      upper.setAttribute("data-value", budget.upperPrimary);
      if (upper.getAttribute("data-visible") === "true") {
        upper.textContent = budget.upperPrimary;
      }
    }
    if (lower && budget.lowerPrimary != null) {
      lower.setAttribute("data-value", budget.lowerPrimary);
      if (lower.getAttribute("data-visible") === "true") {
        lower.textContent = budget.lowerPrimary;
      }
    }
    if (upperTotal && budget.upperSecondary != null) {
      upperTotal.textContent = budget.upperSecondary;
    }
    if (lowerTotal && budget.lowerSecondary != null) {
      lowerTotal.textContent = budget.lowerSecondary;
    }

    var medicalChart = document.getElementById("medical-balance-trend-chart");
    var houseChart = document.getElementById("house-balance-trend-chart");
    if (medicalChart && budget.medicalTrends) {
      medicalChart.setAttribute("data-trends", JSON.stringify(budget.medicalTrends));
    }
    if (houseChart && budget.houseTrends) {
      houseChart.setAttribute("data-trends", JSON.stringify(budget.houseTrends));
    }

    if (typeof window.initConversionRateChart === "function") {
      window.initConversionRateChart();
    }
    if (typeof window.initFeesCollectedBalanceToggle === "function") {
      window.initFeesCollectedBalanceToggle();
    } else if (typeof window.initHrmsBudgetBalanceToggles === "function") {
      window.initHrmsBudgetBalanceToggles();
    }
  }

  function applyNewEmployeesLabel(label) {
    if (!label) return;
    var cards = document.querySelectorAll('[data-id="carousel-card-applications"]');
    cards.forEach(function (el) {
      var card = el.closest(".nvqf-palette-card, .nvqf-ref-kpi, a, .box");
      if (!card) return;
      var labelEl = card.querySelector("p.text-sm, p.text-textmuted");
      if (labelEl && !labelEl.classList.contains("text-xs")) {
        labelEl.textContent = label;
      }
    });
  }

  function handleFilterPayload(payload, panelState) {
    // Shared path with DOM apply â€” never $refresh (breaks Swiper KPI row).
    finishAfterPayloadOnce(normalizeFilterPayload(payload), panelState);
  }

  function buildPanelState(config) {
    config = config || {};
    var initialDraft = config.draft || {};
    var appliedSummary = config.appliedSummary || DEFAULT_CRITERIA_SUMMARY;

    return {
      draft: {
        quickRange: initialDraft.quickRange || "",
        monthYear: initialDraft.monthYear || "",
        customFrom: initialDraft.customFrom || "",
        customTo: initialDraft.customTo || "",
      },
      appliedSummary: appliedSummary,
      isDefault: !!config.isDefault,
      isApplying: false,
      errors: {},
      criteriaSummary: appliedSummary,
      _clearing: false,

      initFromConfig() {
        var raw = this.$el.getAttribute("data-hrms-dashboard-filter-config");
        if (raw) {
          try {
            var parsed = JSON.parse(raw);
            // Mutate draft fields — do not replace the object (breaks nested x-model).
            if (!this.draft || typeof this.draft !== "object") {
              this.draft = {};
            }
            this.draft.quickRange = (parsed.draft && parsed.draft.quickRange) || "";
            this.draft.monthYear = (parsed.draft && parsed.draft.monthYear) || "";
            this.draft.customFrom = toIsoDate((parsed.draft && parsed.draft.customFrom) || "");
            this.draft.customTo = toIsoDate((parsed.draft && parsed.draft.customTo) || "");
            this.appliedSummary = parsed.appliedSummary || DEFAULT_CRITERIA_SUMMARY;
            this.isDefault = !!parsed.isDefault;
            this.criteriaSummary = this.appliedSummary;
          } catch (e) {}
        }
        this.bindDraftWatchers();
        this.$nextTick(function () {
          syncQuickRangeDropdown(this.draft.quickRange || "");
        }.bind(this));
      },

      bindDraftWatchers() {
        if (this._draftWatchersBound) return;
        this._draftWatchersBound = true;
        var self = this;
        this.$watch("draft.quickRange", function (value) {
          if (self._clearing) return;
          if (value) {
            self._clearing = true;
            self.draft.monthYear = "";
            self.draft.customFrom = "";
            self.draft.customTo = "";
            self._clearing = false;
          }
          self.$nextTick(function () {
            syncQuickRangeDropdown(value || "");
          });
          self.updateCriteriaPreview();
        });
        this.$watch("draft.monthYear", function (value) {
          if (self._clearing) return;
          if (value) {
            self._clearing = true;
            self.draft.quickRange = "";
            self.draft.customFrom = "";
            self.draft.customTo = "";
            self._clearing = false;
            self.$nextTick(function () {
              syncQuickRangeDropdown("");
            });
          }
          self.updateCriteriaPreview();
        });
        this.$watch("draft.customFrom", function () {
          if (self._clearing) return;
          if (self.draft.customFrom || self.draft.customTo) {
            self._clearing = true;
            self.draft.quickRange = "";
            self.draft.monthYear = "";
            self._clearing = false;
            self.$nextTick(function () {
              syncQuickRangeDropdown("");
            });
          }
          self.updateCriteriaPreview();
        });
        this.$watch("draft.customTo", function () {
          if (self._clearing) return;
          if (self.draft.customFrom || self.draft.customTo) {
            self._clearing = true;
            self.draft.quickRange = "";
            self.draft.monthYear = "";
            self._clearing = false;
            self.$nextTick(function () {
              syncQuickRangeDropdown("");
            });
          }
          self.updateCriteriaPreview();
        });
      },

      updateCriteriaPreview() {
        var preview = computeDraftSummary(this.draft);
        this.criteriaSummary = preview || this.appliedSummary;
      },

      validateDraft() {
        this.errors = {};
        var hasQuick = !!this.draft.quickRange;
        var hasMonth = !!this.draft.monthYear;
        var hasCustom = !!(this.draft.customFrom || this.draft.customTo);

        if (!hasQuick && !hasMonth && !hasCustom) {
          return true;
        }

        if (hasCustom) {
          if (!this.draft.customFrom || !this.draft.customTo) {
            this.errors.customFrom = "Please select both From Date and To Date.";
            return false;
          }
          var fromIso = parseDmY(this.draft.customFrom);
          var toIso = parseDmY(this.draft.customTo);
          if (fromIso && toIso && fromIso > toIso) {
            this.errors.customTo = "To Date must be on or after From Date.";
            return false;
          }
        }

        return true;
      },

      closePanel() {
        closeFilterPanel();
      },

      applyFilters() {
        if (this.isApplying || isApplyingFilter) return;
        if (!this.validateDraft()) return;

        var component = findDashboardLivewire();
        if (!component) return;

        this.isApplying = true;
        isApplyingFilter = true;
        closeFilterPanel();
        showLoadingOverlay();
        armLoadingFailsafe();

        var self = this;
        component
          .call(
            "applyMasterFilterFromDraft",
            this.draft.quickRange || null,
            this.draft.monthYear || null,
            parseDmY(this.draft.customFrom) || this.draft.customFrom || null,
            parseDmY(this.draft.customTo) || this.draft.customTo || null
          )
          .then(function (result) {
            var payload = result;
            if (Array.isArray(result) && result.length) payload = result[0];
            handleFilterPayload(payload, self);
          })
          .catch(function () {
            hideLoadingOverlay();
            self.isApplying = false;
            isApplyingFilter = false;
            scheduleBackdropCleanup();
          });
      },

      resetFilters() {
        if (this.isApplying || isApplyingFilter || this.isDefault) return;

        var component = findDashboardLivewire();
        if (!component) return;

        var self = this;
        this.isApplying = true;
        isApplyingFilter = true;
        closeFilterPanel();
        showLoadingOverlay();
        armLoadingFailsafe();

        component
          .call("resetMasterFilter")
          .then(function (result) {
            var payload = result;
            if (Array.isArray(result) && result.length) payload = result[0];
            handleFilterPayload(payload, self);
          })
          .catch(function () {
            hideLoadingOverlay();
            self.isApplying = false;
            isApplyingFilter = false;
            scheduleBackdropCleanup();
          });
      },
    };
  }

  function registerAlpine() {
    if (typeof window.Alpine === "undefined") return;
    if (window.__hrmsDashboardFilterAlpineRegistered) return;
    window.__hrmsDashboardFilterAlpineRegistered = true;
    window.Alpine.data("hrmsDashboardFilterPanel", function () {
      return buildPanelState({});
    });
  }

  function bindPanelEvents() {
    var panel = $(PANEL_ID);
    if (!panel || panel.dataset.bound === "1") return;
    panel.dataset.bound = "1";

    // Let Preline HSOverlay open via data-hs-overlay; force visible classes like registration_sys.
    panel.addEventListener("open.hs.overlay", function () {
      prepareFilterPanelForOpen();
      setTriggerExpanded(true);
    });
    panel.addEventListener("close.hs.overlay", function () {
      setTriggerExpanded(false);
      scheduleBackdropCleanup();
    });

    document.addEventListener("click", function (event) {
      var target = event.target;
      if (!target || typeof target.closest !== "function") return;
      var backdrop = target.closest("#" + PANEL_ID + "-backdrop");
      if (backdrop) {
        closeFilterPanel();
      }
    });
  }

  function toggleFilterPanel() {
    if (isPanelOpen()) {
      closeFilterPanel();
    } else {
      openFilterPanel();
    }
  }

  function bindTriggerFallback() {
    // Prefer the button onclick (toggleHrmsDashboardFilterPanel). Keep a single
    // bubble-phase fallback if onclick is stripped by Livewire morph.
    if (window.__hrmsDashboardFilterTriggerDelegated) return;
    window.__hrmsDashboardFilterTriggerDelegated = true;

    document.addEventListener("click", function (event) {
      var target = event.target;
      if (!target || typeof target.closest !== "function") return;
      var trigger = target.closest("#" + TRIGGER_ID + ", .hrms-dashboard-filter-trigger");
      if (!trigger) return;
      // Inline onclick already handled this click.
      if (event.defaultPrevented) return;
      event.preventDefault();
      toggleFilterPanel();
    });
  }

  function bindDocumentCloseHandlers() {
    if (window.__hrmsDashboardFilterDocBound) return;
    window.__hrmsDashboardFilterDocBound = true;
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && isPanelOpen()) closeFilterPanel();
    });
  }

  function upgradePanelAlpine() {
    var panel = $(PANEL_ID);
    if (!panel || typeof window.Alpine === "undefined") return;

    var stack = panel._x_dataStack && panel._x_dataStack[0];
    // Stub from inline script has no bindDraftWatchers â€” rebuild with full factory.
    if (stack && typeof stack.bindDraftWatchers !== "function") {
      var snapshot = {
        draft: {
          quickRange: (stack.draft && stack.draft.quickRange) || "",
          monthYear: (stack.draft && stack.draft.monthYear) || "",
          customFrom: (stack.draft && stack.draft.customFrom) || "",
          customTo: (stack.draft && stack.draft.customTo) || "",
        },
        appliedSummary: stack.appliedSummary || DEFAULT_CRITERIA_SUMMARY,
        criteriaSummary: stack.criteriaSummary || DEFAULT_CRITERIA_SUMMARY,
        isDefault: !!stack.isDefault,
      };

      try {
        if (typeof window.Alpine.destroyTree === "function") {
          window.Alpine.destroyTree(panel);
        }
      } catch (e) {}

      panel.setAttribute("x-data", "hrmsDashboardFilterPanel()");
      try {
        window.Alpine.initTree(panel);
      } catch (e) {
        console.warn("[HRMS Filter] Alpine re-init failed", e);
        return;
      }

      window.setTimeout(function () {
        var next = panel._x_dataStack && panel._x_dataStack[0];
        if (!next) return;
        next._clearing = true;
        next.draft.quickRange = snapshot.draft.quickRange;
        next.draft.monthYear = snapshot.draft.monthYear;
        next.draft.customFrom = snapshot.draft.customFrom;
        next.draft.customTo = snapshot.draft.customTo;
        next.appliedSummary = snapshot.appliedSummary;
        next.criteriaSummary = snapshot.criteriaSummary;
        next.isDefault = snapshot.isDefault;
        next._clearing = false;
        syncDraftToUi(snapshot.draft);
        if (typeof next.updateCriteriaPreview === "function") {
          next.updateCriteriaPreview();
        }
      }, 0);
      return;
    }

    if (stack && stack.draft) {
      syncQuickRangeDropdown(stack.draft.quickRange || "");
    }
  }

  function init() {
    registerAlpine();
    upgradePanelAlpine();
    bindApplyResetButtons();
    bindMutualExclusivity();
    bindLivewireFilterEvent();
    bindPanelEvents();
    bindTriggerFallback();
    bindDocumentCloseHandlers();
  }

  window.applyHrmsDashboardFilters = applyFiltersFromDom;
  window.resetHrmsDashboardFilters = resetFiltersFromDom;
  window.closeHrmsDashboardFilterPanel = closeFilterPanel;
  window.openHrmsDashboardFilterPanel = openFilterPanel;
  window.toggleHrmsDashboardFilterPanel = toggleFilterPanel;
  window.hrmsDashboardFilterPanel = function () {
    return buildPanelState({});
  };

  document.addEventListener("alpine:init", registerAlpine);

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }

  document.addEventListener("livewire:navigated", function () {
    var panel = $(PANEL_ID);
    if (panel) delete panel.dataset.bound;
    window.setTimeout(init, 0);
  });
})();
