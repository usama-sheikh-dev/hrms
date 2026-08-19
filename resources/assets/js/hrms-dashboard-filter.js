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
  var chartRefreshTimer = null;
  var chartRefreshIdleId = null;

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

  function setBodyFilterOpen(open) {
    document.body.classList.toggle("hrms-dashboard-filter-open", !!open);
  }

  function setFilterOpenBodyClass(open) {
    setBodyFilterOpen(open);
  }

  function removeOwnBackdrop() {
    removeFilterPanelBackdrop();
  }

  function removeOrphanFilterCalendars() {
    document.querySelectorAll(".flatpickr-calendar.hrms-flatpickr-calendar").forEach(function (el) {
      if (el.classList.contains("open")) return;
      el.style.visibility = "hidden";
      el.style.pointerEvents = "none";
    });
  }

  var PICKER_ZINDEX = "99999";

  function getAlpineState() {
    var panel = $(PANEL_ID);
    return panel && panel._x_dataStack && panel._x_dataStack[0] ? panel._x_dataStack[0] : null;
  }

  function draftHasValues(draft) {
    draft = draft || {};
    return !!(draft.quickRange || draft.monthYear || draft.customFrom || draft.customTo);
  }

  function computeIsDefault(appliedSummary, draft) {
    var appliedDefault = !appliedSummary || appliedSummary === DEFAULT_CRITERIA_SUMMARY;
    return appliedDefault && !draftHasValues(draft);
  }

  var FILTER_PICKER_INPUT_IDS = [
    "hrms-dashboard-filter-month-year",
    "hrms-dashboard-filter-custom-from",
    "hrms-dashboard-filter-custom-to",
  ];

  function filterPickerInputFromEvent(target) {
    if (!target || typeof target.closest !== "function") return null;
    var input = target.closest("#" + FILTER_PICKER_INPUT_IDS.join(", #"));
    if (input) return input;
    var wrap = target.closest("[data-hrms-filter-picker-wrap]");
    if (!wrap) return null;
    return wrap.querySelector("#" + FILTER_PICKER_INPUT_IDS.join(", #"));
  }

  function raiseCalendar(instance) {
    if (!instance || !instance.calendarContainer) return;
    var cal = instance.calendarContainer;
    cal.classList.add("hrms-flatpickr-calendar");
    cal.style.setProperty("z-index", PICKER_ZINDEX, "important");
    if (!instance.isOpen) return;
    cal.style.setProperty("display", "block", "important");
    cal.style.setProperty("visibility", "visible", "important");
    cal.style.setProperty("pointer-events", "auto", "important");
    cal.style.setProperty("opacity", "1", "important");
  }

  function closeAllFilterPickers(exceptInput) {
    FILTER_PICKER_INPUT_IDS.forEach(function (id) {
      var el = $(id);
      if (!el || el === exceptInput || !el._flatpickr) return;
      try {
        el._flatpickr.close();
      } catch (e) {}
    });
  }

  function openPickerForInput(input) {
    if (!input || !isPanelOpen()) return;
    bindFilterDatePickers();
    var fp = input._flatpickr;
    if (!fp) return;
    closeAllFilterPickers(input);
    window.setTimeout(function () {
      if (!isPanelOpen() || !input._flatpickr) return;
      try {
        input._flatpickr.open();
      } catch (e) {}
      raiseCalendar(input._flatpickr);
    }, 0);
  }

  function bindPickerOpenDelegation() {
    if (window.__hrmsDashboardFilterPickerClickBound) return;
    window.__hrmsDashboardFilterPickerClickBound = true;
    document.addEventListener(
      "click",
      function (event) {
        if (!isPanelOpen()) return;
        if (event.target && event.target.closest && event.target.closest(".flatpickr-calendar")) {
          return;
        }
        var input = filterPickerInputFromEvent(event.target);
        if (!input) return;
        event.preventDefault();
        event.stopPropagation();
        openPickerForInput(input);
      },
      true
    );
  }

  function commonPickerHooks() {
    return {
      onReady: function (_dates, _str, instance) {
        if (instance && instance.calendarContainer) {
          instance.calendarContainer.classList.add("hrms-flatpickr-calendar");
          instance.calendarContainer.style.setProperty("z-index", PICKER_ZINDEX, "important");
        }
      },
      onOpen: function (_dates, _str, instance) {
        raiseCalendar(instance);
      },
      onClose: function (_dates, _str, instance) {
        if (!instance || !instance.calendarContainer) return;
        instance.calendarContainer.style.removeProperty("display");
        instance.calendarContainer.style.removeProperty("visibility");
        instance.calendarContainer.style.removeProperty("opacity");
      },
    };
  }

  function bindFilterDatePickers() {
    if (typeof flatpickr === "undefined") return;

    var state = getAlpineState();
    var monthInput = $("hrms-dashboard-filter-month-year");
    var fromInput = $("hrms-dashboard-filter-custom-from");
    var toInput = $("hrms-dashboard-filter-custom-to");
    var hooks = commonPickerHooks();

    if (monthInput && !monthInput._flatpickr) {
      var monthPicker = flatpickr(monthInput, Object.assign({
        plugins: [
          new monthSelectPlugin({
            shorthand: false,
            dateFormat: "Y-m",
            altFormat: "F Y",
            theme: "light",
          }),
        ],
        appendTo: document.body,
        clickOpens: false,
        allowInput: false,
        maxDate: "today",
        disableMobile: true,
        defaultDate: (state && state.draft && state.draft.monthYear) || null,
        onChange: function (_dates, dateStr) {
          var s = getAlpineState();
          if (s && s.draft) s.draft.monthYear = dateStr || "";
        },
      }, hooks));
      if (state) state.monthYearPicker = monthPicker;
    } else if (monthInput && monthInput._flatpickr && state) {
      state.monthYearPicker = monthInput._flatpickr;
    }

    if (fromInput && !fromInput._flatpickr) {
      var fromPicker = flatpickr(fromInput, Object.assign({
        dateFormat: "d-m-Y",
        appendTo: document.body,
        clickOpens: false,
        maxDate: "today",
        allowInput: false,
        disableMobile: true,
        defaultDate: (state && state.draft && state.draft.customFrom) || null,
        onChange: function (_dates, dateStr) {
          var s = getAlpineState();
          if (s && s.draft) s.draft.customFrom = dateStr || "";
          var toEl = $("hrms-dashboard-filter-custom-to");
          if (toEl && toEl._flatpickr) toEl._flatpickr.set("minDate", dateStr || null);
        },
      }, hooks));
      if (state) state.customFromPicker = fromPicker;
    } else if (fromInput && fromInput._flatpickr && state) {
      state.customFromPicker = fromInput._flatpickr;
    }

    if (toInput && !toInput._flatpickr) {
      var toPicker = flatpickr(toInput, Object.assign({
        dateFormat: "d-m-Y",
        appendTo: document.body,
        clickOpens: false,
        maxDate: "today",
        allowInput: false,
        disableMobile: true,
        minDate: (state && state.draft && state.draft.customFrom) || null,
        defaultDate: (state && state.draft && state.draft.customTo) || null,
        onChange: function (_dates, dateStr) {
          var s = getAlpineState();
          if (s && s.draft) s.draft.customTo = dateStr || "";
        },
      }, hooks));
      if (state) state.customToPicker = toPicker;
    } else if (toInput && toInput._flatpickr && state) {
      state.customToPicker = toInput._flatpickr;
    }
  }

  function closeFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) {
      setBodyFilterOpen(false);
      scheduleBackdropCleanup();
      setTriggerExpanded(false);
      return;
    }

    var active = document.activeElement;
    if (active && panel.contains(active) && typeof active.blur === "function") {
      try {
        active.blur();
      } catch (e) {}
    }

    closeAllFilterPickers(null);

    panel.classList.remove("open", "opened");
    panel.classList.add("hidden");
    panel.setAttribute("aria-hidden", "true");
    panel.removeAttribute("aria-overlay");
    panel.style.cssText = "";
    panel.style.display = "none";

    restorePanelFromBody(panel);
    setBodyFilterOpen(false);
    scheduleBackdropCleanup();
    setTriggerExpanded(false);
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

    if (chartRefreshTimer) {
      window.clearTimeout(chartRefreshTimer);
      chartRefreshTimer = null;
    }

    // Escape Filament/Livewire stacking + overflow traps.
    mountPanelToBody(panel);
    prepareFilterPanelForOpen();
    panel.style.cssText =
      "display:flex !important;position:fixed !important;top:0 !important;right:0 !important;" +
      "bottom:0 !important;width:min(350px,100vw) !important;max-width:100vw !important;" +
      "height:100% !important;max-height:100vh !important;z-index:10500 !important;" +
      "transform:none !important;overflow:visible !important;pointer-events:auto !important;background:#fff !important;" +
      "box-shadow:-4px 0 24px rgba(15,23,42,0.12) !important;flex-direction:column !important;";
    ensureFilterBackdrop();
    setBodyFilterOpen(true);
    setTriggerExpanded(true);
    window.setTimeout(function () {
      bindFilterDatePickers();
      bindPickerOpenDelegation();
      syncResetButton();
    }, 0);
  }

  function isPanelOpen() {
    var panel = $(PANEL_ID);
    if (!panel) return false;
    if (panel.classList.contains("hidden") && !panel.classList.contains("open") && !panel.classList.contains("opened")) {
      return false;
    }
    if (panel.style.display === "none") return false;
    return panel.classList.contains("open") || panel.classList.contains("opened");
  }

  function overlayIsVisible() {
    var el = $(OVERLAY_ID);
    if (!el) return false;
    if (el.classList.contains("hidden") || !el.classList.contains("is-visible")) return false;
    var display = el.style.display || "";
    if (!display) {
      try {
        display = window.getComputedStyle(el).display;
      } catch (e) {
        display = "";
      }
    }
    return display !== "none";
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

  function computeDraftSummary(draft, lastTouched) {
    draft = draft || {};
    var mode = resolveDraftMode(draft, lastTouched);
    if (mode === "quick" && draft.quickRange) {
      return "Quick: " + (PRESET_LABELS[draft.quickRange] || draft.quickRange);
    }
    if (mode === "month_year" && draft.monthYear) {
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
    if (mode === "custom" && (draft.customFrom || draft.customTo)) {
      return (
        "Range: " +
        formatDisplayDate(draft.customFrom) +
        " – " +
        formatDisplayDate(draft.customTo)
      );
    }
    return "";
  }

  function resolveDraftMode(draft, lastTouched) {
    draft = draft || {};
    if (lastTouched === "custom" && (draft.customFrom || draft.customTo)) return "custom";
    if (lastTouched === "month_year" && draft.monthYear) return "month_year";
    if (lastTouched === "quick" && draft.quickRange) return "quick";
    if (draft.customFrom && draft.customTo) return "custom";
    if (draft.monthYear) return "month_year";
    if (draft.quickRange) return "quick";
    if (draft.customFrom || draft.customTo) return "custom";
    return null;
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

  function syncResetButton(isDefault, isApplying) {
    var state = getAlpineState();
    if (typeof isDefault === "undefined") {
      var draft = (state && state.draft) || readDraftFromDom();
      var summary = (state && (state.appliedSummary || state.criteriaSummary)) || "";
      isDefault = computeIsDefault(summary, draft);
    }
    if (state) {
      state.isDefault = !!isDefault;
      if (typeof isApplying === "boolean") {
        state.isApplying = isApplying;
      }
    }
    var applying = typeof isApplying === "boolean" ? isApplying : !!(state && state.isApplying);
    var btn = $("hrms-dashboard-filter-reset-btn");
    if (!btn) return;
    btn.disabled = !!applying || !!isDefault;
    btn.classList.toggle("opacity-50", btn.disabled);
    btn.classList.remove("pointer-events-none");
    if (btn.disabled) {
      btn.setAttribute("aria-disabled", "true");
    } else {
      btn.removeAttribute("aria-disabled");
    }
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
    var state = getAlpineState();
    var mode = resolveDraftMode(draft, state && state.lastTouched);
    if (mode !== "custom") return true;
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

  function cancelScheduledChartRefresh() {
    if (chartRefreshTimer) {
      window.clearTimeout(chartRefreshTimer);
      chartRefreshTimer = null;
    }
    if (chartRefreshIdleId !== null && typeof window.cancelIdleCallback === "function") {
      try {
        window.cancelIdleCallback(chartRefreshIdleId);
      } catch (e) {}
      chartRefreshIdleId = null;
    }
  }

  function scheduleChartRefresh() {
    cancelScheduledChartRefresh();
    var run = function () {
      chartRefreshIdleId = null;
      chartRefreshTimer = null;
      if (isPanelOpen()) return;
      try {
        refreshDashboardCharts();
      } catch (e) {
        console.warn("[HRMS Filter] chart refresh error", e);
      }
    };
    // Yield so the next Filter click is not blocked by chart re-inits.
    if (typeof window.requestIdleCallback === "function") {
      chartRefreshIdleId = window.requestIdleCallback(run, { timeout: 8000 });
    } else {
      chartRefreshTimer = window.setTimeout(run, 2500);
    }
  }

  function finishAfterPayload(payload, panelState) {
    // Unfreeze UI first — chart re-inits must never keep the overlay up.
    releaseFilterUi();

    runAfterPaint(function () {
      try {
        if (payload && typeof payload === "object") {
          if (payload.payload && typeof payload.payload === "object" && !payload.charts && !payload.ess) {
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
          if (payload.ess) {
            applyEssDashboard(payload.ess);
          }
          if (payload.widgetMetrics) {
            window.__hrmsMasterFilterWidgets = payload.widgetMetrics;
            applyWidgetMetrics(payload.widgetMetrics);
          }

          if (!panelState) {
            panelState = getAlpineState();
          }
          if (panelState) {
            panelState.appliedSummary = payload.summary || DEFAULT_CRITERIA_SUMMARY;
            panelState.criteriaSummary = panelState.appliedSummary;
            if (payload.draft) {
              if (!panelState.draft || typeof panelState.draft !== "object") {
                panelState.draft = {};
              }
              panelState.draft.quickRange = payload.draft.quickRange || "";
              panelState.draft.monthYear = payload.draft.monthYear || "";
              panelState.draft.customFrom = toIsoDate(payload.draft.customFrom || "");
              panelState.draft.customTo = toIsoDate(payload.draft.customTo || "");
            }
            panelState.isDefault = computeIsDefault(panelState.appliedSummary, panelState.draft);
            panelState.isApplying = false;
          }
          syncResetButton(
            panelState ? panelState.isDefault : !!payload.isDefault,
            false
          );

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

        // Server payload already updates most charts/widgets; avoid immediate heavy re-inits
        // that can block the next header Filter click.
        var hasChartPayload =
          (payload &&
            payload.charts &&
            typeof payload.charts === "object" &&
            Object.keys(payload.charts).length > 0) ||
          !!(payload && payload.ess);
        if (!hasChartPayload) {
          scheduleChartRefresh();
        } else {
          cancelScheduledChartRefresh();
        }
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
    if (payload && typeof payload === "object" && payload.payload && !payload.charts && !payload.ess) {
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
    if (payload.payload && typeof payload.payload === "object" && !payload.charts && !payload.ess) {
      payload = payload.payload;
    }
    var hasCharts = !!(
      (payload.charts &&
        (payload.charts.registrationTrends || payload.charts.qabPerformanceOverview)) ||
      payload.ess
    );
    var now = Date.now();
    if (now - lastFilterPayloadAt < 500 && lastFilterHadCharts) {
      releaseFilterUi();
      return;
    }
    if (now - lastFilterPayloadAt < 500 && !hasCharts && lastFilterHadCharts) {
      releaseFilterUi();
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
    var nestedHidden = document.querySelector("#hrms-dashboard-filter-quick-range-dropdown input[type=\"hidden\"]");
    if (nestedHidden && nestedHidden !== mirror && String(nestedHidden.value || "") !== value) {
      nestedHidden.value = value;
    }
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

  function applyEssRecentLeave(rows) {
    var tbody = document.getElementById("hrms-ess-recent-leave-tbody");
    if (!tbody) return;
    var palette = [1, 2, 4, 3, 5, 6];
    if (!rows || !rows.length) {
      tbody.innerHTML =
        '<tr><td colspan="5" class="text-center text-textmuted dark:text-textmuted/50 py-8">No records found</td></tr>';
      return;
    }
    tbody.innerHTML = rows
      .map(function (req, index) {
        var status = String((req && req.status) || "approved");
        var statusPalette =
          status === "approved" ? 3 : status === "pending" ? 4 : status === "rejected" ? 2 : status === "cancelled" ? 5 : 1;
        var rowPalette = palette[index % palette.length];
        var typeName = (req && req.typeName) || "—";
        var dateRange =
          (req && req.dateRange) ||
          ((req && req.startDate ? req.startDate : "—") + " → " + (req && req.endDate ? req.endDate : "—"));
        var days = req && req.totalDays != null ? req.totalDays : "";
        var recorded = req && req.recordedAt ? req.recordedAt : "—";
        var statusLabel = status.replace(/_/g, " ");
        statusLabel = statusLabel.charAt(0).toUpperCase() + statusLabel.slice(1);
        return (
          "<tr>" +
          '<td class="min-w-0 align-top"><div class="flex items-start gap-2 min-w-0">' +
          '<span class="nvqf-dashboard-row-icon-wrap shrink-0" data-palette-index="' +
          rowPalette +
          '" aria-hidden="true"><i class="ti ti-calendar-stats text-[1rem]"></i></span>' +
          '<span class="font-medium whitespace-normal break-words">' +
          String(typeName).replace(/</g, "&lt;") +
          "</span></div></td>" +
          '<td class="align-top whitespace-nowrap"><span class="text-xs">' +
          String(dateRange).replace(/</g, "&lt;") +
          "</span></td>" +
          '<td class="align-top whitespace-nowrap text-end"><span class="text-xs">' +
          String(days).replace(/</g, "&lt;") +
          "</span></td>" +
          '<td class="align-top whitespace-nowrap"><span class="badge nvqf-status-badge text-xs" data-palette-index="' +
          statusPalette +
          '">' +
          statusLabel.replace(/</g, "&lt;") +
          "</span></td>" +
          '<td class="align-top whitespace-nowrap"><span class="text-xs">' +
          String(recorded).replace(/</g, "&lt;") +
          "</span></td>" +
          "</tr>"
        );
      })
      .join("");
  }

  function applyEssDashboard(ess) {
    if (!ess || typeof ess !== "object") return;
    if (!document.querySelector(".hrms-ess-dashboard")) return;
    var charts = window.hrmsEssCharts || {};
    if (typeof charts.updateMix === "function") {
      charts.updateMix(ess.mix || {}, ess.mixEmpty || "");
    }
    if (typeof charts.updateTrend === "function") {
      charts.updateTrend(ess.trend || {}, ess.trendEmpty || "");
    }
    if (typeof charts.updateLeave === "function") {
      charts.updateLeave(ess.leave || {});
    }
    applyEssRecentLeave(ess.recentLeave || []);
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
          parseDmY(draft.customTo) || draft.customTo || null,
          (getAlpineState() && getAlpineState().lastTouched) || null
        )
        .then(function (result) {
          var payload = normalizeFilterPayload(result);
          if (payload && typeof payload === "object") {
            finishAfterPayloadOnce(payload, getAlpineState());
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
            finishAfterPayloadOnce(payload, getAlpineState());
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
      var state = getAlpineState();
      setCriteriaSummary(computeDraftSummary(readDraftFromDom(), state && state.lastTouched) || DEFAULT_CRITERIA_SUMMARY);
    }

    if (quickEl) quickEl.addEventListener("input", preview);
    if (monthEl) monthEl.addEventListener("change", preview);
    if (fromEl) fromEl.addEventListener("change", preview);
    if (toEl) toEl.addEventListener("change", preview);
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
      if (t.closest("#" + TRIGGER_ID + ", .hrms-dashboard-filter-trigger")) return;
      if (event.defaultPrevented) return;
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
      lastTouched: "",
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
          if (value) self.lastTouched = "quick";
          self.$nextTick(function () {
            syncQuickRangeDropdown(value || "");
          });
          self.updateCriteriaPreview();
        });
        this.$watch("draft.monthYear", function (value) {
          if (self._clearing) return;
          if (value) self.lastTouched = "month_year";
          self.updateCriteriaPreview();
        });
        this.$watch("draft.customFrom", function () {
          if (self._clearing) return;
          if (self.draft.customFrom || self.draft.customTo) self.lastTouched = "custom";
          self.updateCriteriaPreview();
        });
        this.$watch("draft.customTo", function () {
          if (self._clearing) return;
          if (self.draft.customFrom || self.draft.customTo) self.lastTouched = "custom";
          self.updateCriteriaPreview();
        });
      },

      updateCriteriaPreview() {
        var preview = computeDraftSummary(this.draft, this.lastTouched);
        this.criteriaSummary = preview || this.appliedSummary;
        this.isDefault = computeIsDefault(this.appliedSummary, this.draft);
        syncResetButton(this.isDefault, this.isApplying);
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
        menu.style.width = Math.max(r.width, 220) + "px";
        menu.style.setProperty("z-index", PICKER_ZINDEX, "important");
        menu.style.pointerEvents = "auto";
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
        raiseCalendar(instance);
      },

      initPickers() {
        bindFilterDatePickers();
      },

      initMonthYearPicker() {
        bindFilterDatePickers();
      },

      initCustomDatePickers() {
        bindFilterDatePickers();
      },

      validateDraft() {
        this.errors = {};
        var mode = resolveDraftMode(this.draft, this.lastTouched);

        if (mode !== "custom") {
          return true;
        }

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

  var lastToggleAt = 0;

  function toggleFilterPanel() {
    cancelScheduledChartRefresh();
    var now = Date.now();
    if (now - lastToggleAt < 80) return;
    lastToggleAt = now;
    if (isPanelOpen()) {
      closeFilterPanel();
    } else {
      openFilterPanel();
    }
  }

  function bindTriggerFallback() {
    // Inline panel script already binds a capture-phase click. A second listener
    // would open then immediately close the drawer.
    if (window.__hrmsDashboardFilterInlineBound) return;
    if (window.__hrmsDashboardFilterTriggerDelegated) return;
    window.__hrmsDashboardFilterTriggerDelegated = true;

    document.addEventListener("click", function (event) {
      var target = event.target;
      if (!target || typeof target.closest !== "function") return;
      var trigger = target.closest("#" + TRIGGER_ID + ", .hrms-dashboard-filter-trigger");
      if (!trigger) return;
      event.preventDefault();
      event.stopPropagation();
      toggleFilterPanel();
    }, true);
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
      var full = buildPanelState({
        draft: stack.draft,
        appliedSummary: stack.appliedSummary,
        isDefault: stack.isDefault,
      });
      Object.keys(full).forEach(function (key) {
        if (typeof full[key] === "function") {
          stack[key] = full[key];
        }
      });
      try {
        stack.bindDraftWatchers();
      } catch (e) {}
      bindFilterDatePickers();
      if (typeof stack.initPickers === "function") {
        try {
          stack.initPickers();
        } catch (e) {}
      }
      return;
    }

    if (stack && stack.draft) {
      syncQuickRangeDropdown(stack.draft.quickRange || "");
      bindFilterDatePickers();
    }
  }

  function init() {
    registerAlpine();
    upgradePanelAlpine();
    bindApplyResetButtons();
    bindMutualExclusivity();
    bindPresetDropdownSync();
    bindLivewireFilterEvent();
    bindPanelEvents();
    bindTriggerFallback();
    bindDocumentCloseHandlers();
    bindFilterDatePickers();
    bindPickerOpenDelegation();
    syncResetButton();
  }

  function afterAlpinePanelInit(panelEl) {
    upgradePanelAlpine();
    bindFilterDatePickers();
    var stack = panelEl && panelEl._x_dataStack && panelEl._x_dataStack[0];
    if (stack && typeof stack.initPickers === "function") {
      try {
        stack.initPickers();
      } catch (e) {}
    }
  }

  window.applyHrmsDashboardFilters = applyFiltersFromDom;
  window.resetHrmsDashboardFilters = resetFiltersFromDom;
  window.closeHrmsDashboardFilterPanel = closeFilterPanel;
  window.openHrmsDashboardFilterPanel = openFilterPanel;
  window.toggleHrmsDashboardFilterPanel = toggleFilterPanel;
  window.bindHrmsDashboardFilterPickers = bindFilterDatePickers;
  window.hrmsDashboardFilterAfterAlpineInit = afterAlpinePanelInit;
  window.hrmsDashboardFilterPanel = function () {
    return buildPanelState({});
  };

  document.addEventListener("alpine:init", registerAlpine);
  document.addEventListener("alpine:initialized", function () {
    window.setTimeout(function () {
      upgradePanelAlpine();
      bindFilterDatePickers();
    }, 0);
  });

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
