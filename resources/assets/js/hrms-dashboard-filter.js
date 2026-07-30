/**
 * HRMS dashboard filter drawer — mutual exclusivity + Livewire apply/reset
 * (pattern from registration_sys registration-master-filter.js).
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
    trigger.classList.toggle("is-filter-active", !!expanded === false ? false : trigger.classList.contains("is-filter-active"));
  }

  function setTriggerActiveDot(active) {
    var trigger = $(TRIGGER_ID);
    if (!trigger) return;
    trigger.classList.toggle("is-filter-active", !!active);
  }

  function removeFilterPanelBackdrop() {
    var backdropId = PANEL_ID + "-backdrop";
    var backdrop = document.getElementById(backdropId);
    if (backdrop) backdrop.remove();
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

  function ensureBackdrop() {
    var backdropId = PANEL_ID + "-backdrop";
    if (document.getElementById(backdropId)) return;
    var backdrop = document.createElement("div");
    backdrop.id = backdropId;
    backdrop.className =
      "hs-overlay-backdrop transition duration fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-80 dark:bg-neutral-900";
    // Must sit above HRMS sidebar (z-index 160) so the dim covers nav like registration_sys.
    backdrop.style.zIndex = "10150";
    backdrop.addEventListener("click", closeFilterPanel);
    document.body.appendChild(backdrop);
    document.body.classList.add("overflow-hidden", "hs-overlay-open", "overlay-open");
  }

  function closeFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;
    panel.classList.remove("open", "opened");
    panel.classList.add("hidden");
    panel.setAttribute("aria-hidden", "true");
    panel.style.display = "none";
    panel.style.pointerEvents = "none";
    scheduleBackdropCleanup();
    var trigger = $(TRIGGER_ID);
    if (trigger) trigger.setAttribute("aria-expanded", "false");
  }

  function openFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;
    movePanelToBody();
    panel.classList.remove("hidden");
    panel.classList.add("open", "opened");
    panel.setAttribute("aria-hidden", "false");
    panel.style.display = "flex";
    panel.style.pointerEvents = "";
    panel.style.transform = "translateX(0)";
    panel.style.zIndex = "10160";
    ensureBackdrop();
    var trigger = $(TRIGGER_ID);
    if (trigger) trigger.setAttribute("aria-expanded", "true");
  }

  function isPanelOpen() {
    var panel = $(PANEL_ID);
    if (!panel) return false;
    return panel.classList.contains("open") || panel.classList.contains("opened");
  }

  function movePanelToBody() {
    var panels = document.querySelectorAll("#" + PANEL_ID);
    if (!panels.length) return;
    var keep = panels[panels.length - 1];
    panels.forEach(function (el) {
      if (el !== keep) el.remove();
    });
    if (keep.parentElement !== document.body) {
      document.body.appendChild(keep);
    }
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
    var parts = value.trim().split("-");
    if (parts.length !== 3) return null;
    var d = parts[0].padStart(2, "0");
    var m = parts[1].padStart(2, "0");
    var y = parts[2];
    if (y.length !== 4) return null;
    return y + "-" + m + "-" + d;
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
      return "Range: " + (draft.customFrom || "—") + " – " + (draft.customTo || "—");
    }
    return "";
  }

  function readDraftFromDom() {
    var quickEl = $("hrms-dashboard-filter-quick-range");
    var monthEl = $("hrms-dashboard-filter-month-year");
    var fromEl = $("hrms-dashboard-filter-custom-from");
    var toEl = $("hrms-dashboard-filter-custom-to");
    return {
      quickRange: (quickEl && quickEl.value) || "",
      monthYear: (monthEl && monthEl.value) || "",
      customFrom: (fromEl && fromEl.value) || "",
      customTo: (toEl && toEl.value) || "",
    };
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
    if (fromEl) {
      fromEl.value = "";
      if (fromEl._flatpickr) fromEl._flatpickr.clear();
    }
    if (toEl) {
      toEl.value = "";
      if (toEl._flatpickr) toEl._flatpickr.clear();
    }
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
        el.textContent = (isUp ? "▲ " : "▼ ") + Math.abs(value).toFixed(1) + "%";
        el.className = "kpi-trend-chip shrink-0 " + (isUp ? "chip-up" : "chip-down");
      });
    });
  }

  function finishAfterPayload(payload, panelState) {
    var done = function () {
      if (panelState) panelState.isApplying = false;
      hideLoadingOverlay();
      scheduleBackdropCleanup();
      // Safety: never leave the overlay stuck.
      window.setTimeout(function () {
        hideLoadingOverlay();
      }, 50);
    };

    // Hard failsafe — always clear loader within 4s even if chart refresh hangs.
    var failsafe = window.setTimeout(function () {
      if (panelState) panelState.isApplying = false;
      hideLoadingOverlay();
      scheduleBackdropCleanup();
    }, 4000);

    try {
      if (payload && typeof payload === "object") {
        setCriteriaSummary(payload.summary || DEFAULT_CRITERIA_SUMMARY);
        setTriggerActiveDot(!payload.isDefault);
        applyKpiValues(payload.kpiValues || {});
        applyMomTrends(payload.mom || {});
        applyBudgetCards(payload);
        applyNewEmployeesLabel(payload.newEmployeesLabel);
        applyTrendChartPayload(payload.charts || {});

        if (panelState) {
          panelState.appliedSummary = payload.summary || DEFAULT_CRITERIA_SUMMARY;
          panelState.criteriaSummary = panelState.appliedSummary;
          panelState.isDefault = !!payload.isDefault;
          if (payload.draft) {
            panelState.draft = {
              quickRange: payload.draft.quickRange || "",
              monthYear: payload.draft.monthYear || "",
              customFrom: payload.draft.customFrom || "",
              customTo: payload.draft.customTo || "",
            };
          }
        }

        if (payload.isDefault) {
          clearDraftInputs();
        } else if (payload.draft) {
          var quickEl = $("hrms-dashboard-filter-quick-range");
          var monthEl = $("hrms-dashboard-filter-month-year");
          var fromEl = $("hrms-dashboard-filter-custom-from");
          var toEl = $("hrms-dashboard-filter-custom-to");
          if (quickEl) quickEl.value = payload.draft.quickRange || "";
          if (monthEl) monthEl.value = payload.draft.monthYear || "";
          if (fromEl) fromEl.value = payload.draft.customFrom || "";
          if (toEl) toEl.value = payload.draft.customTo || "";
        }
      }

      // Do NOT Livewire $refresh — that remorphs Swiper and collapses KPI cards.
      // Patch values in place (same approach as registration_sys).
      window.setTimeout(function () {
        try {
          if (typeof window.initConversionRateChart === "function") {
            window.initConversionRateChart();
          }
          if (typeof window.updateChartAfterFilter === "function") {
            window.updateChartAfterFilter({ skipExcluded: true });
          }
          if (typeof window.scheduleRegistrationDashboardTrendChartsResize === "function") {
            window.scheduleRegistrationDashboardTrendChartsResize();
          }
          if (typeof window.initRegistrationTrendsChart === "function") {
            window.initRegistrationTrendsChart();
          }
          if (typeof window.fillRegistrationTrendsSummary === "function") {
            window.fillRegistrationTrendsSummary();
          }
        } catch (e) {
          console.warn("[HRMS Filter] chart refresh error", e);
        }
        window.clearTimeout(failsafe);
        done();
      }, 200);
    } catch (e) {
      console.error("[HRMS Filter] finishAfterPayload error", e);
      window.clearTimeout(failsafe);
      done();
    }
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

  function applyTrendChartPayload(charts) {
    if (!charts || typeof charts !== "object") return;

    // Attendance trends payload is stored on the registration-trends chart root when present.
    if (charts.registrationTrends && window.dashboardData) {
      try {
        window.dashboardData.registrationTrends = charts.registrationTrends;
      } catch (e) {}
    }
    if (charts.qabPerformanceOverview && window.dashboardData) {
      try {
        window.dashboardData.qabPerformanceOverview = charts.qabPerformanceOverview;
      } catch (e) {}
    }

    var attendanceRoot = document.querySelector(
      '[data-chart="registration-trends"], #registration-trends-chart, [id*="registration-trends"]'
    );
    if (attendanceRoot && charts.registrationTrends) {
      attendanceRoot.setAttribute(
        "data-trends",
        JSON.stringify(charts.registrationTrends)
      );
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
        var payload = result;
        if (Array.isArray(result) && result.length) payload = result[0];
        finishAfterPayload(payload);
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
        var payload = result;
        if (Array.isArray(result) && result.length) payload = result[0];
        finishAfterPayload(payload);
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
      quickEl.addEventListener("change", function () {
        if (!quickEl.value) return;
        if (monthEl) monthEl.value = "";
        if (fromEl) {
          fromEl.value = "";
          if (fromEl._flatpickr) fromEl._flatpickr.clear();
        }
        if (toEl) {
          toEl.value = "";
          if (toEl._flatpickr) toEl._flatpickr.clear();
        }
        preview();
      });
    }
    if (monthEl) {
      monthEl.addEventListener("change", function () {
        if (!monthEl.value) return;
        if (quickEl) quickEl.value = "";
        if (fromEl) {
          fromEl.value = "";
          if (fromEl._flatpickr) fromEl._flatpickr.clear();
        }
        if (toEl) {
          toEl.value = "";
          if (toEl._flatpickr) toEl._flatpickr.clear();
        }
        preview();
      });
    }

    function onCustomChange() {
      if (!(fromEl && fromEl.value) && !(toEl && toEl.value)) return;
      if (quickEl) quickEl.value = "";
      if (monthEl) monthEl.value = "";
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

  function initFlatpickrOnPanel() {
    if (typeof flatpickr === "undefined") return;
    var fromEl = $("hrms-dashboard-filter-custom-from");
    var toEl = $("hrms-dashboard-filter-custom-to");
    if (!fromEl || !toEl) return;

    if (!fromEl._flatpickr) {
      flatpickr(fromEl, {
        dateFormat: "d-m-Y",
        maxDate: "today",
        onChange: function (_dates, dateStr) {
          fromEl.value = dateStr || "";
          if (toEl._flatpickr) toEl._flatpickr.set("minDate", dateStr || null);
          var quickEl = $("hrms-dashboard-filter-quick-range");
          var monthEl = $("hrms-dashboard-filter-month-year");
          if (quickEl) quickEl.value = "";
          if (monthEl) monthEl.value = "";
          setCriteriaSummary(computeDraftSummary(readDraftFromDom()) || DEFAULT_CRITERIA_SUMMARY);
        },
        onReady: function (_d, _s, instance) {
          if (instance.calendarContainer) instance.calendarContainer.style.zIndex = "99998";
        },
      });
    }
    if (!toEl._flatpickr) {
      flatpickr(toEl, {
        dateFormat: "d-m-Y",
        maxDate: "today",
        onChange: function (_dates, dateStr) {
          toEl.value = dateStr || "";
          var quickEl = $("hrms-dashboard-filter-quick-range");
          var monthEl = $("hrms-dashboard-filter-month-year");
          if (quickEl) quickEl.value = "";
          if (monthEl) monthEl.value = "";
          setCriteriaSummary(computeDraftSummary(readDraftFromDom()) || DEFAULT_CRITERIA_SUMMARY);
        },
        onReady: function (_d, _s, instance) {
          if (instance.calendarContainer) instance.calendarContainer.style.zIndex = "99998";
        },
      });
    }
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
    if (upper && budget.upperPrimary != null) {
      upper.textContent = budget.upperPrimary;
      upper.setAttribute("data-value", budget.upperPrimary);
    }
    if (lower && budget.lowerPrimary != null) {
      lower.textContent = budget.lowerPrimary;
      lower.setAttribute("data-value", budget.lowerPrimary);
    }

    var medicalChart = document.getElementById("medical-balance-trend-chart");
    var houseChart = document.getElementById("house-balance-trend-chart");
    if (medicalChart && budget.medicalTrends) {
      medicalChart.setAttribute("data-trends", JSON.stringify(budget.medicalTrends));
    }
    if (houseChart && budget.houseTrends) {
      houseChart.setAttribute("data-trends", JSON.stringify(budget.houseTrends));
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
    // Shared path with DOM apply — never $refresh (breaks Swiper KPI row).
    finishAfterPayload(payload, panelState);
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
      customFromPicker: null,
      customToPicker: null,
      criteriaSummary: appliedSummary,
      _clearing: false,

      initFromConfig() {
        var raw = this.$el.getAttribute("data-hrms-dashboard-filter-config");
        if (raw) {
          try {
            var parsed = JSON.parse(raw);
            this.draft = {
              quickRange: (parsed.draft && parsed.draft.quickRange) || "",
              monthYear: (parsed.draft && parsed.draft.monthYear) || "",
              customFrom: (parsed.draft && parsed.draft.customFrom) || "",
              customTo: (parsed.draft && parsed.draft.customTo) || "",
            };
            this.appliedSummary = parsed.appliedSummary || DEFAULT_CRITERIA_SUMMARY;
            this.isDefault = !!parsed.isDefault;
            this.criteriaSummary = this.appliedSummary;
          } catch (e) {}
        }
        setTriggerActiveDot(!this.isDefault);
        this.bindDraftWatchers();
        this.$nextTick(() => {
          this.initCustomDatePickers();
        });
      },

      bindDraftWatchers() {
        var self = this;
        this.$watch("draft.quickRange", function (value) {
          if (self._clearing) return;
          if (value) {
            self._clearing = true;
            self.draft.monthYear = "";
            self.draft.customFrom = "";
            self.draft.customTo = "";
            if (self.customFromPicker) self.customFromPicker.clear();
            if (self.customToPicker) self.customToPicker.clear();
            self._clearing = false;
          }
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
          }
          self.updateCriteriaPreview();
        });
      },

      updateCriteriaPreview() {
        var preview = computeDraftSummary(this.draft);
        this.criteriaSummary = preview || this.appliedSummary;
      },

      initCustomDatePickers() {
        if (typeof flatpickr === "undefined") return;
        var fromInput = this.$refs.customFromInput;
        var toInput = this.$refs.customToInput;
        if (!fromInput || !toInput) return;
        var self = this;

        if (!fromInput._flatpickr) {
          this.customFromPicker = flatpickr(fromInput, {
            dateFormat: "d-m-Y",
            maxDate: "today",
            defaultDate: this.draft.customFrom || null,
            onChange: function (_selectedDates, dateStr) {
              self.draft.customFrom = dateStr || "";
              if (self.customToPicker) {
                self.customToPicker.set("minDate", dateStr || null);
              }
            },
            onReady: function (_dates, _str, instance) {
              if (instance.calendarContainer) instance.calendarContainer.style.zIndex = "99998";
            },
            onOpen: function (_dates, _str, instance) {
              if (instance.calendarContainer) instance.calendarContainer.style.zIndex = "99998";
            },
          });
        }

        if (!toInput._flatpickr) {
          this.customToPicker = flatpickr(toInput, {
            dateFormat: "d-m-Y",
            maxDate: "today",
            minDate: this.draft.customFrom || null,
            defaultDate: this.draft.customTo || null,
            onChange: function (_selectedDates, dateStr) {
              self.draft.customTo = dateStr || "";
            },
            onReady: function (_dates, _str, instance) {
              if (instance.calendarContainer) instance.calendarContainer.style.zIndex = "99998";
            },
            onOpen: function (_dates, _str, instance) {
              if (instance.calendarContainer) instance.calendarContainer.style.zIndex = "99998";
            },
          });
        }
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

  function bindTrigger() {
    // Header inline script owns open/close (capture-phase). Avoid double-toggle.
    if (window.__hrmsDashboardFilterInlineBound) return;

    var trigger = $(TRIGGER_ID);
    if (!trigger || trigger.dataset.hrmsFilterTriggerBound === "1") return;
    trigger.dataset.hrmsFilterTriggerBound = "1";
    trigger.addEventListener("click", function (event) {
      event.preventDefault();
      event.stopPropagation();
      if (isPanelOpen()) closeFilterPanel();
      else openFilterPanel();
    });
  }

  function bindDocumentCloseHandlers() {
    if (window.__hrmsDashboardFilterDocBound || window.__hrmsDashboardFilterInlineBound) return;
    window.__hrmsDashboardFilterDocBound = true;
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && isPanelOpen()) closeFilterPanel();
    });
  }

  function init() {
    registerAlpine();
    movePanelToBody();
    bindApplyResetButtons();
    bindMutualExclusivity();
    initFlatpickrOnPanel();
    // Prefer header inline open/close; only bind as fallback.
    if (!window.__hrmsDashboardFilterInlineBound) {
      bindTrigger();
      bindDocumentCloseHandlers();
    }
  }

  window.applyHrmsDashboardFilters = applyFiltersFromDom;
  window.resetHrmsDashboardFilters = resetFiltersFromDom;

  // Keep module open/close available, but do not overwrite inline handlers.
  if (!window.closeHrmsDashboardFilterPanel) {
    window.closeHrmsDashboardFilterPanel = closeFilterPanel;
  }
  if (!window.openHrmsDashboardFilterPanel) {
    window.openHrmsDashboardFilterPanel = openFilterPanel;
  }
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
