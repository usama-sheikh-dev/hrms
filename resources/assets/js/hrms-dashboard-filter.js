/**
 * HRMS dashboard filter drawer — mutual exclusivity + Livewire apply/reset
 * (pattern from registration_sys registration-master-filter.js).
 *
 * Month/year and custom dates use Flatpickr (same as HRMS list/form standards).
 */
import flatpickr from "flatpickr";
import "flatpickr/dist/flatpickr.min.css";
import monthSelectPlugin from "flatpickr/dist/plugins/monthSelect/index.js";
import "flatpickr/dist/plugins/monthSelect/style.css";

(function () {
  "use strict";

  var PANEL_ID = "hrms-dashboard-filter-panel";
  var TRIGGER_ID = "hrms-dashboard-filter-trigger";
  var OVERLAY_ID = "hrms-dashboard-filter-loading-overlay";
  var DEFAULT_CRITERIA_SUMMARY = "All values";
  var PRESET_LABELS = {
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
  var isApplyingFilter = false;
  var filterJobStartedAt = 0;

  function $(id) {
    return document.getElementById(id);
  }

  function resetFilterTriggerUi() {
    document.querySelectorAll(".hrms-dashboard-filter-trigger").forEach(function (trigger) {
      trigger.setAttribute("aria-expanded", "false");
      trigger.classList.remove("active", "show", "hs-overlay-open");
      trigger.removeAttribute("aria-pressed");
      try {
        trigger.blur();
      } catch (e) {}
    });
    var active = document.activeElement;
    if (active && active.classList && active.classList.contains("hrms-dashboard-filter-trigger")) {
      try {
        active.blur();
      } catch (e) {}
    }
  }

  function setTriggerExpanded(expanded) {
    document.querySelectorAll(".hrms-dashboard-filter-trigger").forEach(function (trigger) {
      trigger.setAttribute("aria-expanded", expanded ? "true" : "false");
      if (!expanded) {
        trigger.classList.remove("active", "show", "hs-overlay-open");
        try {
          trigger.blur();
        } catch (e) {}
      }
    });
  }

  function setTriggerActiveDot(active) {
    var trigger = $(TRIGGER_ID);
    if (!trigger) return;
    trigger.classList.toggle("is-filter-active", !!active);
  }

  function setFilterOpenBodyClass(open) {
    document.body.classList.toggle("hrms-dashboard-filter-open", !!open);
  }

  function removeOwnBackdrop() {
    var backdrop = document.getElementById(PANEL_ID + "-backdrop");
    if (backdrop) backdrop.remove();
  }

  function otherOverlayIsOpen() {
    return !!(
      document.querySelector(".fi-modal, .fi-modal-close-overlay") ||
      document.querySelector(".hs-overlay.open, .hs-overlay.opened, .hs-overlay.hs-overlay-open")
    );
  }

  function removeFilterPanelBackdrop() {
    removeOwnBackdrop();
    document.body.classList.remove("hrms-dashboard-filter-open");
    if (otherOverlayIsOpen()) return;
    document.body.classList.remove("overflow-hidden", "hs-overlay-open", "overlay-open");
    document.documentElement.classList.remove("overflow-hidden", "hs-overlay-open", "overlay-open");
    document.body.style.overflow = "";
    document.body.style.paddingRight = "";
    document.documentElement.style.overflow = "";
  }

  var backdropCleanupTimers = [];

  function cancelBackdropCleanup() {
    backdropCleanupTimers.forEach(function (id) {
      window.clearTimeout(id);
    });
    backdropCleanupTimers = [];
  }

  function scheduleBackdropCleanup() {
    cancelBackdropCleanup();
    removeFilterPanelBackdrop();
  }

  function ensureBackdrop() {
    var backdropId = PANEL_ID + "-backdrop";
    if (document.getElementById(backdropId)) return;
    var backdrop = document.createElement("div");
    backdrop.id = backdropId;
    backdrop.className =
      "hs-overlay-backdrop fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-80 dark:bg-neutral-900";
    backdrop.style.zIndex = "10270";
    backdrop.style.inset = "0";
    backdrop.style.top = "0";
    backdrop.style.left = "0";
    backdrop.style.right = "0";
    backdrop.style.bottom = "0";
    backdrop.style.insetInlineStart = "0";
    backdrop.addEventListener("click", closeFilterPanel);
    document.body.appendChild(backdrop);
    document.body.classList.add("overflow-hidden");
  }

  function closeFilterCalendars() {
    var panel = $(PANEL_ID);
    var stack = panel && panel._x_dataStack && panel._x_dataStack[0];
    ["monthYearPicker", "customFromPicker", "customToPicker"].forEach(function (key) {
      if (stack && stack[key] && typeof stack[key].close === "function") {
        try {
          stack[key].close();
        } catch (e) {}
      }
    });
    removeOrphanFilterCalendars();
  }

  function removeOrphanFilterCalendars() {
    document.querySelectorAll(".flatpickr-calendar.hrms-flatpickr-calendar").forEach(function (cal) {
      try {
        cal.classList.remove("open");
        cal.style.display = "none";
        cal.style.pointerEvents = "none";
      } catch (e) {}
    });
  }

  function stripBlockingLayers() {
    hideLoadingOverlay();
    removeOwnBackdrop();
    removeOrphanFilterCalendars();
  }

  function reviveFilterControls() {
    var panel = $(PANEL_ID);
    var stack = panel && panel._x_dataStack && panel._x_dataStack[0];
    if (stack && typeof stack.initPickers === "function" && !stack.monthYearPicker) {
      try {
        stack.initPickers();
      } catch (e) {}
    }
    var value = "";
    if (stack && stack.draft) value = stack.draft.quickRange || "";
    var hidden = $("hrms-dashboard-filter-quick-range");
    if (!value && hidden && hidden.value) value = hidden.value;
    syncQuickRangeDropdown(value);
  }

  function setPanelInert(panel, inert) {
    if (!panel) return;
    try {
      panel.inert = !!inert;
    } catch (e) {}
    if (inert) panel.setAttribute("inert", "");
    else panel.removeAttribute("inert");
  }

  function releasePanelFocus(panel) {
    var active = document.activeElement;
    if (active && panel && panel.contains(active) && typeof active.blur === "function") {
      active.blur();
    }
  }

  function closeFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;
    closeFilterCalendars();
    if (panel._x_dataStack && panel._x_dataStack[0]) {
      panel._x_dataStack[0].quickRangeOpen = false;
    }
    releasePanelFocus(panel);
    panel.classList.remove("open", "opened");
    panel.classList.add("hidden");
    panel.setAttribute("aria-hidden", "true");
    setPanelInert(panel, false);
    panel.style.setProperty("display", "none", "important");
    panel.style.pointerEvents = "none";
    setFilterOpenBodyClass(false);
    scheduleBackdropCleanup();
    resetFilterTriggerUi();
  }

  function openFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;
    cancelBackdropCleanup();
    hideLoadingOverlay();
    if (panel.parentElement !== document.body) {
      document.body.appendChild(panel);
    }
    setPanelInert(panel, false);
    panel.classList.remove("hidden");
    panel.classList.add("open", "opened");
    panel.setAttribute("aria-hidden", "false");
    panel.style.setProperty("display", "flex", "important");
    panel.style.setProperty("transform", "none", "important");
    panel.style.setProperty("visibility", "visible", "important");
    panel.style.setProperty("opacity", "1", "important");
    panel.style.setProperty("top", "0", "important");
    panel.style.setProperty("height", "100%", "important");
    panel.style.pointerEvents = "auto";
    panel.style.overflow = "visible";
    panel.style.zIndex = "10280";
    setFilterOpenBodyClass(true);
    ensureBackdrop();
    setTriggerExpanded(true);
    window.requestAnimationFrame(function () {
      reviveFilterControls();
    });
  }

  function isPanelOpen() {
    var panel = $(PANEL_ID);
    if (!panel) return false;
    if (panel.inert || panel.hasAttribute("inert")) return false;
    if (panel.getAttribute("aria-hidden") === "true") return false;
    if (panel.classList.contains("hidden")) return false;
    if (!panel.classList.contains("open") && !panel.classList.contains("opened")) return false;
    var style;
    try {
      style = window.getComputedStyle(panel);
    } catch (e) {
      style = null;
    }
    if (style && (style.display === "none" || style.visibility === "hidden" || style.opacity === "0")) {
      return false;
    }
    var rect = panel.getBoundingClientRect();
    if (rect.width < 80 || rect.height < 80) return false;
    if (rect.left >= window.innerWidth - 8) return false;
    if (rect.right <= 8) return false;
    return true;
  }

  function toggleFilterPanel() {
    hideLoadingOverlay();
    if (isPanelOpen()) {
      closeFilterPanel();
      return;
    }
    openFilterPanel();
  }

  function movePanelToBody() {
    var panels = document.querySelectorAll("#" + PANEL_ID);
    if (!panels.length) return;
    var keep = panels[panels.length - 1];
    panels.forEach(function (el) {
      if (el !== keep) el.remove();
    });
    if (keep.parentElement === document.body) return;
    document.body.appendChild(keep);
  }

  function overlayIsVisible() {
    var el = $(OVERLAY_ID);
    return !!(el && el.classList.contains("is-visible"));
  }

  function showLoadingOverlay() {
    var el = $(OVERLAY_ID);
    if (!el) return;
    if (el.parentElement !== document.body) {
      document.body.appendChild(el);
    }
    removeOwnBackdrop();
    el.classList.remove("hidden");
    el.classList.add("is-visible");
    el.style.visibility = "visible";
    el.style.opacity = "1";
    el.style.alignItems = "center";
    el.style.justifyContent = "center";
    el.style.zIndex = "10290";
    el.style.top = "0";
    el.style.left = "0";
    el.style.right = "0";
    el.style.bottom = "0";
    el.style.insetInlineStart = "0";
    try {
      el.style.setProperty("display", "flex", "important");
      el.style.setProperty("pointer-events", "auto", "important");
      el.style.setProperty("visibility", "visible", "important");
      el.style.setProperty("top", "0", "important");
    } catch (e) {
      el.style.display = "flex";
      el.style.pointerEvents = "auto";
    }
    el.setAttribute("aria-busy", "true");
  }

  function hideLoadingOverlay() {
    document.querySelectorAll('[id="' + OVERLAY_ID + '"]').forEach(function (el) {
      el.classList.add("hidden");
      el.classList.remove("is-visible");
      el.style.display = "none";
      el.style.visibility = "hidden";
      el.style.opacity = "0";
      el.style.pointerEvents = "none";
      try {
        el.style.setProperty("display", "none", "important");
        el.style.setProperty("pointer-events", "none", "important");
        el.style.setProperty("visibility", "hidden", "important");
      } catch (e) {}
      el.setAttribute("aria-busy", "false");
    });
    isApplyingFilter = false;
    window.__hrmsFilterApplying = false;
    if (window.__hrmsFilterLoadingFailsafe) {
      window.clearTimeout(window.__hrmsFilterLoadingFailsafe);
      window.__hrmsFilterLoadingFailsafe = null;
    }
    var panel = $(PANEL_ID);
    if (panel && panel._x_dataStack && panel._x_dataStack[0]) {
      panel._x_dataStack[0].isApplying = false;
    }
  }

  function releaseFilterUi() {
    hideLoadingOverlay();
    removeOrphanFilterCalendars();
    // Do not close a panel the user already reopened while Apply was finishing.
    if (isPanelOpen()) return;
    removeOwnBackdrop();
    setFilterOpenBodyClass(false);
    resetFilterTriggerUi();
    scheduleBackdropCleanup();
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
      return "Quick: " + (PRESET_LABELS[draft.quickRange] || draft.quickRange);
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

  var chartRefreshTimer = null;
  function scheduleChartRefresh() {
    if (chartRefreshTimer) {
      window.clearTimeout(chartRefreshTimer);
      chartRefreshTimer = null;
    }
    var attempt = function () {
      chartRefreshTimer = null;
      if (isPanelOpen()) {
        chartRefreshTimer = window.setTimeout(attempt, 250);
        return;
      }
      try {
        refreshDashboardCharts();
      } catch (e) {
        console.warn("[HRMS Filter] chart refresh error", e);
      }
    };
    chartRefreshTimer = window.setTimeout(attempt, 250);
  }

  function finishAfterPayload(payload, panelState) {
    // Unfreeze UI first — chart re-inits must never keep the overlay up.
    releaseFilterUi();

    runAfterPaint(function () {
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

        scheduleChartRefresh();
      } catch (e) {
        console.error("[HRMS Filter] finishAfterPayload error", e);
        releaseFilterUi();
      }
    });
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
    if (!payload || typeof payload !== "object") {
      releaseFilterUi();
      return;
    }
    if (payload.payload && typeof payload.payload === "object" && !payload.charts) {
      payload = payload.payload;
    }
    var hasCharts = !!(
      payload.charts &&
      (payload.charts.registrationTrends || payload.charts.qabPerformanceOverview)
    );
    var now = Date.now();
    if (now - lastFilterPayloadAt < 500 && lastFilterHadCharts) {
      hideLoadingOverlay();
      return;
    }
    if (now - lastFilterPayloadAt < 500 && !hasCharts && lastFilterHadCharts) {
      hideLoadingOverlay();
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
        if (!payload || typeof payload !== "object") {
          if (isApplyingFilter || window.__hrmsFilterApplying) {
            releaseFilterUi();
          }
          return;
        }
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
      releaseFilterUi();
    }, 12000);
  }

  function syncQuickRangeDropdown(value) {
    value = value ? String(value) : "";
    var mirror = $("hrms-dashboard-filter-quick-range");
    if (mirror) mirror.value = value;
    var panel = $(PANEL_ID);
    if (panel && panel._x_dataStack && panel._x_dataStack[0] && panel._x_dataStack[0].draft) {
      if ((panel._x_dataStack[0].draft.quickRange || "") !== value) {
        panel._x_dataStack[0]._clearing = true;
        panel._x_dataStack[0].draft.quickRange = value;
        panel._x_dataStack[0]._clearing = false;
      }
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

  function runAfterPaint(fn) {
    window.requestAnimationFrame(function () {
      window.setTimeout(fn, 0);
    });
  }

  function startFilterJob(job) {
    if (isApplyingFilter && overlayIsVisible()) return false;
    isApplyingFilter = true;
    filterJobStartedAt = Date.now();
    closeFilterPanel();
    showLoadingOverlay();
    armLoadingFailsafe();
    runAfterPaint(function () {
      try {
        job();
      } catch (e) {
        console.error("[HRMS Filter] job failed", e);
        releaseFilterUi();
      }
    });
    return true;
  }

  function applyFiltersFromDom() {
    var draft = readDraftFromDom();
    if (!validateDraft(draft)) return;

    startFilterJob(function () {
      var component = findDashboardLivewire();
      if (!component) {
        console.warn("[HRMS Filter] Livewire Dashboard component not found");
        releaseFilterUi();
        window.alert("Unable to apply filters right now. Please refresh the page and try again.");
        return;
      }
      component
        .call(
          "applyMasterFilterFromDraft",
          draft.quickRange || null,
          draft.monthYear || null,
          parseDmY(draft.customFrom) || draft.customFrom || null,
          parseDmY(draft.customTo) || draft.customTo || null
        )
        .then(function (result) {
          var payload = normalizeFilterPayload(result);
          if (payload && typeof payload === "object") {
            finishAfterPayloadOnce(payload);
          } else {
            releaseFilterUi();
          }
        })
        .catch(function (err) {
          console.error("[HRMS Filter] apply failed", err);
          releaseFilterUi();
        });
    });
  }

  function resetFiltersFromDom() {
    startFilterJob(function () {
      var component = findDashboardLivewire();
      if (!component) {
        console.warn("[HRMS Filter] Livewire Dashboard component not found");
        releaseFilterUi();
        return;
      }
      component
        .call("resetMasterFilter")
        .then(function (result) {
          var payload = normalizeFilterPayload(result);
          if (payload && typeof payload === "object") {
            finishAfterPayloadOnce(payload);
          } else {
            releaseFilterUi();
          }
        })
        .catch(function (err) {
          console.error("[HRMS Filter] reset failed", err);
          releaseFilterUi();
        });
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

  function bindPresetDropdownSync() {
    if (window.__hrmsDashboardFilterPresetBound) return;
    window.__hrmsDashboardFilterPresetBound = true;

    document.addEventListener("click", function (event) {
      var panel = $(PANEL_ID);
      if (!panel || !panel._x_dataStack || !panel._x_dataStack[0]) return;
      var state = panel._x_dataStack[0];
      if (!state.quickRangeOpen) return;
      if (state._quickRangeOpenedAt && Date.now() - state._quickRangeOpenedAt < 150) return;
      var wrap = document.getElementById("hrms-dashboard-filter-quick-range-dropdown");
      var menu = document.getElementById("hrms-dashboard-filter-quick-range-menu");
      var target = event.target;
      if (wrap && wrap.contains(target)) return;
      if (menu && menu.contains(target)) return;
      state.quickRangeOpen = false;
    });
  }

  function bindApplyResetButtons() {
    if (window.__hrmsDashboardFilterApplyBound) return;
    window.__hrmsDashboardFilterApplyBound = true;

    document.addEventListener("click", function (event) {
      var t = event.target;
      if (!t || !t.closest) return;
      if (t.closest("[data-hrms-filter-apply]")) {
        event.preventDefault();
        applyFiltersFromDom();
        return;
      }
      if (t.closest("[data-hrms-filter-reset]")) {
        event.preventDefault();
        resetFiltersFromDom();
      }
    });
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
      monthYearPicker: null,
      customFromPicker: null,
      customToPicker: null,
      criteriaSummary: appliedSummary,
      _clearing: false,
      quickRangeOpen: false,
      quickRangeSearch: "",
      quickRangeOptions: [],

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
            if (Array.isArray(parsed.quickRangeOptions)) {
              this.quickRangeOptions = parsed.quickRangeOptions;
            }
          } catch (e) {}
        }
        if (!this.quickRangeOptions.length) {
          this.quickRangeOptions = Object.keys(PRESET_LABELS).map(function (id) {
            return { id: id, name: PRESET_LABELS[id] };
          });
        }
        this.bindDraftWatchers();
        this.$nextTick(function () {
          this.initPickers();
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
            if (self.monthYearPicker) self.monthYearPicker.clear();
            if (self.customFromPicker) self.customFromPicker.clear();
            if (self.customToPicker) self.customToPicker.clear();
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
            if (self.customFromPicker) self.customFromPicker.clear();
            if (self.customToPicker) self.customToPicker.clear();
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
            if (self.monthYearPicker) self.monthYearPicker.clear();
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
            if (self.monthYearPicker) self.monthYearPicker.clear();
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

      quickRangeLabel() {
        var id = this.draft && this.draft.quickRange;
        if (!id) return "";
        var opts = this.quickRangeOptions || [];
        for (var i = 0; i < opts.length; i++) {
          if (String(opts[i].id) === String(id)) return opts[i].name;
        }
        return PRESET_LABELS[id] || String(id);
      },

      filteredQuickRangeOptions() {
        var q = String(this.quickRangeSearch || "").toLowerCase();
        var opts = this.quickRangeOptions || [];
        if (!q) return opts;
        return opts.filter(function (o) {
          return String(o.name || "").toLowerCase().indexOf(q) !== -1;
        });
      },

      positionQuickRangeMenu() {
        var btn = this.$refs && this.$refs.quickRangeButton;
        var menu = this.$refs && this.$refs.quickRangeMenu;
        if (!btn || !menu) return;
        var r = btn.getBoundingClientRect();
        menu.style.position = "fixed";
        menu.style.top = r.bottom + 4 + "px";
        menu.style.left = r.left + "px";
        menu.style.width = r.width + "px";
        menu.style.zIndex = "10290";
      },

      toggleQuickRange() {
        this.quickRangeOpen = !this.quickRangeOpen;
        if (this.quickRangeOpen) {
          this._quickRangeOpenedAt = Date.now();
          var self = this;
          this.$nextTick(function () {
            self.positionQuickRangeMenu();
          });
        }
      },

      selectQuickRange(id) {
        this.draft.quickRange = id || "";
        this.quickRangeOpen = false;
        this.quickRangeSearch = "";
        var hidden = $("hrms-dashboard-filter-quick-range");
        if (hidden) hidden.value = this.draft.quickRange;
        this.updateCriteriaPreview();
      },

      raisePicker(instance) {
        if (instance && instance.calendarContainer) {
          instance.calendarContainer.style.zIndex = "10290";
          instance.calendarContainer.classList.add("hrms-flatpickr-calendar");
        }
      },

      initPickers() {
        try {
          this.initMonthYearPicker();
          this.initCustomDatePickers();
        } catch (e) {
          console.warn("[HRMS Filter] picker init failed", e);
        }
      },

      initMonthYearPicker() {
        var input = this.$refs && this.$refs.monthYearInput;
        if (!input) input = $("hrms-dashboard-filter-month-year");
        if (!input) return;
        if (input._flatpickr) {
          try {
            input._flatpickr.destroy();
          } catch (e) {}
        }

        var self = this;
        this.monthYearPicker = flatpickr(input, {
          plugins: [
            new monthSelectPlugin({
              shorthand: false,
              dateFormat: "Y-m",
              altFormat: "F Y",
              theme: "light",
            }),
          ],
          appendTo: document.body,
          maxDate: "today",
          defaultDate: this.draft.monthYear || null,
          onChange: function (_selectedDates, dateStr) {
            self.draft.monthYear = dateStr || "";
          },
          onReady: function (_dates, _str, instance) {
            self.raisePicker(instance);
          },
          onOpen: function (_dates, _str, instance) {
            self.raisePicker(instance);
          },
        });
      },

      initCustomDatePickers() {
        var fromInput = (this.$refs && this.$refs.customFromInput) || $("hrms-dashboard-filter-custom-from");
        var toInput = (this.$refs && this.$refs.customToInput) || $("hrms-dashboard-filter-custom-to");
        if (!fromInput || !toInput) return;

        var self = this;

        if (fromInput._flatpickr) {
          try { fromInput._flatpickr.destroy(); } catch (e) {}
        }
        this.customFromPicker = flatpickr(fromInput, {
          dateFormat: "d-m-Y",
          appendTo: document.body,
          maxDate: "today",
          allowInput: false,
          defaultDate: this.draft.customFrom || null,
          onChange: function (_selectedDates, dateStr) {
            self.draft.customFrom = dateStr || "";
            if (self.customToPicker) {
              self.customToPicker.set("minDate", dateStr || null);
            }
          },
          onReady: function (_dates, _str, instance) {
            self.raisePicker(instance);
          },
          onOpen: function (_dates, _str, instance) {
            self.raisePicker(instance);
          },
        });

        if (toInput._flatpickr) {
          try { toInput._flatpickr.destroy(); } catch (e) {}
        }
        this.customToPicker = flatpickr(toInput, {
          dateFormat: "d-m-Y",
          appendTo: document.body,
          maxDate: "today",
          allowInput: false,
          minDate: this.draft.customFrom || null,
          defaultDate: this.draft.customTo || null,
          onChange: function (_selectedDates, dateStr) {
            self.draft.customTo = dateStr || "";
          },
          onReady: function (_dates, _str, instance) {
            self.raisePicker(instance);
          },
          onOpen: function (_dates, _str, instance) {
            self.raisePicker(instance);
          },
        });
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
        applyFiltersFromDom();
      },

      resetFilters() {
        resetFiltersFromDom();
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

  function bindTrigger() {
    // Header inline capture-phase listener calls window.toggleHrmsDashboardFilterPanel.
    if (window.__hrmsDashboardFilterInlineBound) return;

    if (window.__hrmsDashboardFilterTriggerDelegated) return;
    window.__hrmsDashboardFilterTriggerDelegated = true;
    document.addEventListener(
      "click",
      function (event) {
        if (!eventTargetIsFilterTrigger(event)) return;
        event.preventDefault();
        event.stopPropagation();
        toggleFilterPanel();
      },
      true
    );
  }

  function eventTargetIsFilterTrigger(event) {
    var target = event.target;
    if (target && target.closest && target.closest("#" + TRIGGER_ID + ", .hrms-dashboard-filter-trigger")) {
      return true;
    }
    var x = event.clientX;
    var y = event.clientY;
    if (typeof x !== "number" || typeof y !== "number") return false;
    var nodes = document.querySelectorAll(".hrms-dashboard-filter-trigger");
    for (var i = 0; i < nodes.length; i++) {
      var r = nodes[i].getBoundingClientRect();
      if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) return true;
    }
    return false;
  }

  function bindDocumentCloseHandlers() {
    if (window.__hrmsDashboardFilterDocBound || window.__hrmsDashboardFilterInlineBound) return;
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
        if (typeof next.initPickers === "function") {
          next.initPickers();
        }
      }, 0);
      return;
    }

    if (stack && stack.draft) {
      syncQuickRangeDropdown(stack.draft.quickRange || "");
      if (typeof stack.initPickers === "function") {
        stack.initPickers();
      }
    }
  }

  function init() {
    registerAlpine();
    movePanelToBody();
    upgradePanelAlpine();
    bindApplyResetButtons();
    bindMutualExclusivity();
    bindPresetDropdownSync();
    bindLivewireFilterEvent();
    // Prefer header inline open/close; only bind as fallback.
    if (!window.__hrmsDashboardFilterInlineBound) {
      bindTrigger();
      bindDocumentCloseHandlers();
    }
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
    var trigger = $(TRIGGER_ID);
    if (trigger) delete trigger.dataset.hrmsFilterTriggerBound;
    window.setTimeout(init, 0);
  });
})();
