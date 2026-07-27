import monthSelectPlugin from "flatpickr/dist/plugins/monthSelect/index.js";
import "flatpickr/dist/plugins/monthSelect/style.css";

(function () {
  "use strict";

  var PANEL_ID = "registration-master-filter-panel";
  var TRIGGER_ID = "registration-master-filter-trigger";
  var OVERLAY_ID = "filter-loading-overlay";
  var ACTIVE_DOT_ID = "registration-master-filter-active-dot";
  var DEFAULT_CRITERIA_SUMMARY = "All values";

  var isApplyingFilter = false;

  function $(id) {
    return document.getElementById(id);
  }

  function parseFilterEventDetail(event) {
    var detail = (event && event.detail) || {};
    if (Array.isArray(detail)) {
      detail = detail[0] || {};
    }
    return detail;
  }

  function showLoadingOverlay() {
    var overlay = $(OVERLAY_ID);
    if (!overlay) return;
    overlay.classList.remove("hidden");
    overlay.style.display = "flex";
  }

  function hideLoadingOverlay() {
    var overlay = $(OVERLAY_ID);
    if (!overlay) return;
    overlay.classList.add("hidden");
    overlay.style.display = "none";
    isApplyingFilter = false;
    window.__registrationMasterFilterApplying = false;
    scheduleBackdropCleanup();
  }

  window.hideRegistrationMasterFilterLoadingOverlay = hideLoadingOverlay;

  function updateActiveDot(isActive) {
    var dot = $(ACTIVE_DOT_ID);
    if (!dot) return;
    dot.classList.toggle("hidden", !isActive);
  }

  function setTriggerExpanded(expanded) {
    var trigger = $(TRIGGER_ID);
    if (!trigger) return;
    trigger.setAttribute("aria-expanded", expanded ? "true" : "false");
  }

  function removeFilterPanelBackdrop() {
    var backdropId = PANEL_ID + "-backdrop";
    var backdrop = document.getElementById(backdropId);
    if (backdrop) {
      backdrop.remove();
    }

    document.querySelectorAll(".hs-overlay-backdrop").forEach(function (el) {
      if (el.id === backdropId) {
        el.remove();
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

  function closeFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;

    panel.classList.remove("open", "opened");
    panel.classList.add("hidden");
    panel.setAttribute("aria-hidden", "true");
    panel.removeAttribute("aria-overlay");
    panel.style.pointerEvents = "none";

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

    panel.dispatchEvent(new CustomEvent("close.hs.overlay", { bubbles: true }));
  }

  window.closeRegistrationMasterFilterPanel = closeFilterPanel;

  function openFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;
    panel.style.pointerEvents = "";
  }

  function formatFilterNumber(value) {
    return Number(value || 0).toLocaleString();
  }

  function setElementDataJson(selector, attribute, data) {
    if (data === undefined) return;
    var el = document.querySelector(selector);
    if (!el) return;
    el.setAttribute(attribute, JSON.stringify(data));
  }

  function updateRevenueChangeDisplay(change) {
    var value = Number(change || 0);
    var isUp = value >= 0;
    var root = document.getElementById("fees-collected-balance-value");
    if (!root) return;

    var container = root.closest(".pb-3");
    if (!container) return;

    var changeLabel = container.querySelector("div.text-textmuted");
    var changeValue = container.querySelector("span.text-success, span.text-danger");
    if (changeLabel) {
      changeLabel.textContent = isUp ? "Increased By" : "Decreased By";
    }
    if (changeValue) {
      changeValue.className = isUp ? "text-success" : "text-danger";
      changeValue.innerHTML =
        Math.abs(value).toFixed(2) +
        "%<i class=\"ti ti-arrow-narrow-" +
        (isUp ? "up" : "down") +
        " text-[16px]\"></i>";
    }

    if (typeof window.initFeesCollectedBalanceToggle === "function") {
      window.initFeesCollectedBalanceToggle();
    }
  }

  function handleMasterFilterPayload(payload, panelState) {
    if (!payload || typeof payload !== "object") {
      hideLoadingOverlay();
      if (panelState) panelState.isApplying = false;
      return;
    }

    if (typeof window.applyRegistrationMasterFilterPayload === "function") {
      window.applyRegistrationMasterFilterPayload(payload);
    }

    if (panelState) {
      panelState.syncFromServer(payload.summary, payload.isDefault, payload.draft || null);
    }

    updateActiveDot(!payload.isDefault);
    closeFilterPanel();
    hideLoadingOverlay();
  }

  var APP_TYPE_PALETTE_MAP = {
    "New Registration": 5,
    Renewal: 3,
    Affiliation: 4,
    "RPL Assessment": 6,
  };
  var APP_TYPE_PALETTE_FALLBACK = [3, 4, 5, 6, 7, 8];

  function setApplicationTypeDistributionEmptyState(isEmpty) {
    var emptyEl = document.getElementById("application-type-distribution-empty");
    var contentEl = document.getElementById("application-type-distribution-content");
    if (emptyEl) emptyEl.classList.toggle("hidden", !isEmpty);
    if (contentEl) contentEl.classList.toggle("hidden", isEmpty);
  }

  function normalizeApplicationTypeDistribution(distribution) {
    if (!distribution || typeof distribution !== "object") {
      return { total: 0, items: [] };
    }

    if (Array.isArray(distribution.items)) {
      return {
        total: Number(distribution.total) || 0,
        items: distribution.items,
      };
    }

    var items = [];
    var total = 0;
    var index = 0;

    Object.keys(distribution).forEach(function (type) {
      if (type === "total" || type === "items") return;
      var count = Number(distribution[type]) || 0;
      if (count <= 0) return;
      total += count;
      items.push({
        type: type,
        count: count,
        percent: 0,
        paletteIndex:
          APP_TYPE_PALETTE_MAP[type] ||
          APP_TYPE_PALETTE_FALLBACK[index % APP_TYPE_PALETTE_FALLBACK.length],
      });
      index++;
    });

    items.forEach(function (item) {
      item.percent = total > 0 ? (item.count / total) * 100 : 0;
    });

    return { total: total, items: items };
  }

  function updateApplicationTypeDistribution(distribution) {
    var normalized = normalizeApplicationTypeDistribution(distribution);

    window.dashboardData = window.dashboardData || {};
    window.dashboardData.appTypeDistribution = normalized;

    var hasData = normalized.total > 0 && normalized.items.length > 0;
    setApplicationTypeDistributionEmptyState(!hasData);
    if (!hasData) return;

    var totalEl = document.getElementById("application-type-distribution-total");
    if (totalEl) {
      totalEl.textContent = formatFilterNumber(normalized.total || 0);
    }

    var progressEl = document.getElementById("application-type-distribution-progress");
    if (progressEl) {
      progressEl.innerHTML = "";
      normalized.items.forEach(function (item, index) {
        var bar = document.createElement("div");
        var paletteIndex = Number(item.paletteIndex) || 1;
        bar.className =
          "progress-bar nvqf-palette-bg-" +
          paletteIndex +
          (index === 0 ? "" : " !rounded-none") +
          (index === normalized.items.length - 1 ? " !rounded-tr-md !rounded-br-md" : "");
        bar.style.width = (Number(item.percent) || 0) + "%";
        bar.setAttribute("role", "progressbar");
        bar.setAttribute("aria-valuenow", String(item.percent || 0));
        bar.setAttribute("aria-valuemin", "0");
        bar.setAttribute("aria-valuemax", "100");
        progressEl.appendChild(bar);
      });
    }

    var tbody = document.getElementById("application-type-distribution-table-body");
    if (!tbody) return;

    tbody.innerHTML = "";
    normalized.items.forEach(function (item, index) {
      var tr = document.createElement("tr");
      if (index < normalized.items.length - 1) {
        tr.className = "border-b border-defaultborder dark:border-defaultborder/10";
      }
      var paletteIndex = Number(item.paletteIndex) || 1;
      tr.innerHTML =
        '<td><span class="font-medium">' +
        (item.type || "") +
        "</span></td>" +
        '<td><span class="font-medium">' +
        formatFilterNumber(item.count || 0) +
        "</span></td>" +
        '<td class="!text-end"><span style="font-size: 13px; font-weight: bolder;" class="badge nvqf-distribution-badge" data-palette-index="' +
        paletteIndex +
        '">' +
        (Number(item.percent) || 0).toFixed(1) +
        "%</span></td>";
      tbody.appendChild(tr);
    });
  }

  window.updateApplicationTypeDistribution = updateApplicationTypeDistribution;

  var DASHBOARD_ROW_PALETTE_ORDER = [3, 4, 5, 6, 7, 8];
  var DASHBOARD_DISTRICT_PALETTE_ORDER = [3, 4, 5, 6, 7, 8, 1];
  var DASHBOARD_PALETTE_BG = {
    1: "nvqf-palette-bg-1",
    2: "nvqf-palette-bg-2",
    3: "nvqf-palette-bg-3",
    4: "nvqf-palette-bg-4",
    5: "nvqf-palette-bg-5",
    6: "nvqf-palette-bg-6",
    7: "nvqf-palette-bg-7",
    8: "nvqf-palette-bg-8",
  };

  function limitDashboardLabel(value, maxLength) {
    var text = String(value == null ? "" : value);
    if (text.length <= maxLength) return text;
    return text.slice(0, maxLength) + "...";
  }

  function updateUsersWaitingApprovalQueue(queue) {
    if (!queue || typeof queue !== "object") return;

    var tbody = document.getElementById("users-waiting-approval-table-body");
    if (!tbody) return;

    var widget = document.getElementById("users-waiting-approval-widget");
    var clickable = widget && widget.getAttribute("data-users-waiting-clickable") === "1";
    var url = widget ? widget.getAttribute("data-users-waiting-url") || "#" : "#";
    var isQabManager = queue.isQabManager === true;
    var rows = Array.isArray(queue.rows) ? queue.rows : [];
    var emptyMessage = isQabManager
      ? "No applications waiting for verification"
      : "No users waiting for approval";
    var statusLabel = isQabManager ? "Unverified" : "Pending";

    tbody.innerHTML = "";

    if (!rows.length) {
      var emptyRow = document.createElement("tr");
      emptyRow.innerHTML =
        '<td colspan="3" class="text-center text-textmuted dark:text-textmuted/50 py-4">' +
        emptyMessage +
        "</td>";
      tbody.appendChild(emptyRow);
      return;
    }

    rows.forEach(function (row, index) {
      var paletteIdx = DASHBOARD_ROW_PALETTE_ORDER[index % DASHBOARD_ROW_PALETTE_ORDER.length];
      var tr = document.createElement("tr");
      tr.className =
        "border !border-defaultborder dark:!border-defaultborder/10" +
        (clickable ? " cursor-pointer hover:bg-gray-50 dark:hover:bg-white/5" : "");
      if (clickable) {
        tr.addEventListener("click", function () {
          window.location.href = url;
        });
      }

      tr.innerHTML =
        '<td><div class="flex items-center gap-2">' +
        '<span class="nvqf-dashboard-row-icon-wrap" data-palette-index="' +
        paletteIdx +
        '" aria-hidden="true"><i class="ti ti-building text-[1rem]"></i></span>' +
        '<span class="font-medium">' +
        limitDashboardLabel(row.institute_name || "N/A", 20) +
        "</span></div></td>" +
        '<td><span class="text-xs">' +
        (row.application_type_label || "N/A") +
        "</span></td>" +
        '<td><span class="badge nvqf-status-badge" data-palette-index="4">' +
        statusLabel +
        "</span></td>";

      tbody.appendChild(tr);
    });
  }

  function updateApplicationsByDistrictList(districts, viewAllUrl) {
    var list = document.getElementById("applications-by-district-list");
    if (!list) return;

    var items = Array.isArray(districts) ? districts : [];
    var totalAllDistricts = items.reduce(function (sum, district) {
      return sum + (Number(district.total) || 0);
    }, 0);

    if (viewAllUrl) {
      var viewAllEl = document.getElementById("applications-by-district-view-all");
      if (viewAllEl) {
        viewAllEl.href = viewAllUrl;
      }
    }

    list.innerHTML = "";

    if (!items.length) {
      list.innerHTML =
        '<li><div class="text-center text-textmuted dark:text-textmuted/50 py-4">No data available</div></li>';
      return;
    }

    items.forEach(function (district, index) {
      var newReg = Number(district.new_registration) || 0;
      var renewal = Number(district.renewal) || 0;
      var total = Number(district.total) || 0;
      var percentage =
        totalAllDistricts > 0 ? Math.round((total / totalAllDistricts) * 1000) / 10 : 0;
      var paletteIdx =
        DASHBOARD_DISTRICT_PALETTE_ORDER[index % DASHBOARD_DISTRICT_PALETTE_ORDER.length];
      var barClass = DASHBOARD_PALETTE_BG[paletteIdx] || "nvqf-palette-bg-3";

      var li = document.createElement("li");
      li.innerHTML =
        '<div class="flex items-start gap-4">' +
        '<div class="leading-none">' +
        '<span class="nvqf-dashboard-row-icon-wrap" data-palette-index="' +
        paletteIdx +
        '" aria-hidden="true"><i class="ti ti-map-pin text-[1rem]"></i></span>' +
        "</div>" +
        '<div class="flex-auto w-full">' +
        '<div class="flex items-center justify-between mb-2">' +
        '<span class="block font-medium mb-0 leading-none">' +
        (district.district_name || "Unknown") +
        "</span>" +
        '<span class="text-[14px] font-medium block leading-none">' +
        formatFilterNumber(total) +
        "</span>" +
        "</div>" +
        '<div class="mb-1">' +
        '<div class="text-xs text-textmuted dark:text-textmuted/50 mb-1">New: ' +
        formatFilterNumber(newReg) +
        " | Renewal: " +
        formatFilterNumber(renewal) +
        "</div>" +
        "</div>" +
        '<div class="progress progress-md p-1" role="progressbar" aria-valuenow="' +
        percentage +
        '" aria-valuemin="0" aria-valuemax="100">' +
        '<div class="progress-bar ' +
        barClass +
        ' !rounded-s-full" style="width: ' +
        percentage +
        '%"></div>' +
        "</div>" +
        "</div>" +
        "</div>";

      list.appendChild(li);
    });
  }

  window.updateUsersWaitingApprovalQueue = updateUsersWaitingApprovalQueue;
  window.updateApplicationsByDistrictList = updateApplicationsByDistrictList;

  window.applyRegistrationMasterFilterPayload = function (payload) {
    if (!payload || typeof payload !== "object") return;

    window.dashboardData = window.dashboardData || {};

    Object.keys(payload.kpiValues || {}).forEach(function (id) {
      document.querySelectorAll('[data-id="' + id + '"]').forEach(function (el) {
        el.textContent = formatFilterNumber(payload.kpiValues[id]);
      });
    });

    Object.keys(payload.mom || {}).forEach(function (key) {
      document.querySelectorAll('[data-carousel-trend="' + key + '"]').forEach(function (el) {
        var value = Number(payload.mom[key] || 0);
        var isUp = value >= 0;
        el.textContent = (isUp ? "▲ " : "▼ ") + Math.abs(value).toFixed(1) + "%";
        el.className = "kpi-trend-chip shrink-0 " + (isUp ? "chip-up" : "chip-down");
      });
    });

    var charts = payload.charts || {};
    if (charts.visitStatus) {
      window.dashboardData.visitStatusBreakdown = charts.visitStatus;
      window.dashboardData.visitStatus = charts.visitStatus;
    }
    if (payload.applicationsTotal != null) {
      window.dashboardData.applicationsTotal = Number(payload.applicationsTotal) || 0;
    }

    setElementDataJson("#visit-status-chart", "data-visit-status", charts.visitStatus);
    setElementDataJson("#registration-grade-distribution-chart", "data-grade-distribution", charts.gradeDistribution);
    setElementDataJson("#registration-nvqf-level-wise-chart", "data-nvqf-level-wise", charts.nvqfLevelWise);
    setElementDataJson("#fee-collection-trends-chart", "data-trends", charts.feeCollectionTrends);
    setElementDataJson("#conversion-rate-chart", "data-trends", charts.feeCollectionTrends);

    if (charts.gradeDistribution) {
      window.dashboardData.registrationGradeDistributionDemo = charts.gradeDistribution;
    }
    if (charts.nvqfLevelWise) {
      window.dashboardData.registrationNvqfLevelWiseDemo = charts.nvqfLevelWise;
    }
    if (charts.feeCollectionTrends) {
      window.dashboardData.feeCollectionTrends = charts.feeCollectionTrends;
    }

    var widgetMetrics = payload.widgetMetrics || {};
    setElementDataJson("#monthly-target", "data-widget-metrics", widgetMetrics.institutes);
    setElementDataJson("#orders", "data-widget-metrics", widgetMetrics.certificates);
    setElementDataJson("#balanceAnalysis", "data-widget-metrics", widgetMetrics.feeChallans);

    window.dashboardData.registrationAdminWidgets = {
      institutes: widgetMetrics.institutes || { govt: 0, private: 0, total: 0 },
      certificates: widgetMetrics.certificates || { registration: 0, affiliation: 0, pending: 0, total: 0 },
      feeChallans: widgetMetrics.feeChallans || { paid: 0, pending: 0, total: 0 },
    };

    if (typeof window.initRegistrationAdminWidgetCharts === "function") {
      window.initRegistrationAdminWidgetCharts();
    }

    if (payload.appTypeDistribution) {
      updateApplicationTypeDistribution(payload.appTypeDistribution);
    }

    if (payload.usersWaitingQueue) {
      updateUsersWaitingApprovalQueue(payload.usersWaitingQueue);
    }

    if (payload.districtWiseApplications) {
      updateApplicationsByDistrictList(
        payload.districtWiseApplications,
        payload.districtDetailsUrl || null
      );
    }

    if (payload.feesCollectedBalance) {
      var balanceEl = document.getElementById("fees-collected-balance-value");
      if (balanceEl) {
        balanceEl.setAttribute("data-value", payload.feesCollectedBalance);
        if (balanceEl.getAttribute("data-visible") === "true") {
          balanceEl.textContent = payload.feesCollectedBalance;
        }
      }
    }

    if (payload.revenueChange !== undefined) {
      updateRevenueChangeDisplay(payload.revenueChange);
    }

    if (typeof window.finishRegistrationDashboardFilterRefresh === "function") {
      window.finishRegistrationDashboardFilterRefresh();
    } else if (typeof window.updateChartAfterFilter === "function") {
      window.updateChartAfterFilter({ skipExcluded: true });
    }
  };

  function formatDisplayDate(isoDate) {
    if (!isoDate) return "";
    var parts = String(isoDate).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!parts) return isoDate;
    var months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    return parts[3] + " " + months[parseInt(parts[2], 10) - 1] + " " + parts[1];
  }

  function parseDmY(value) {
    if (!value) return null;
    var match = String(value).match(/^(\d{1,2})-(\d{1,2})-(\d{4})$/);
    if (!match) return null;
    return match[3] + "-" + match[2].padStart(2, "0") + "-" + match[1].padStart(2, "0");
  }

  function computeDraftSummary(draft) {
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
      };
      return "Preset: " + (labels[draft.quickRange] || draft.quickRange);
    }

    if (draft.monthYear) {
      var monthParts = String(draft.monthYear).match(/^(\d{4})-(\d{2})/);
      if (monthParts) {
        var monthNames = [
          "January", "February", "March", "April", "May", "June",
          "July", "August", "September", "October", "November", "December",
        ];
        return "Month: " + monthNames[parseInt(monthParts[2], 10) - 1] + " " + monthParts[1];
      }
    }

    if (draft.customFrom || draft.customTo) {
      var fromIso = parseDmY(draft.customFrom) || draft.customFrom;
      var toIso = parseDmY(draft.customTo) || draft.customTo;
      if (fromIso && toIso) {
        return "Range: " + formatDisplayDate(fromIso) + " – " + formatDisplayDate(toIso);
      }
      if (fromIso) return "From: " + formatDisplayDate(fromIso);
      if (toIso) return "To: " + formatDisplayDate(toIso);
    }

    return "";
  }

  function syncQuickRangeDropdown(value) {
    var wrap = document.getElementById("registration-master-filter-quick-range-dropdown");
    if (!wrap) return;
    var root = wrap.querySelector('[x-data*="reusableDropdown"]');
    if (!root || !root._x_dataStack || !root._x_dataStack[0]) return;

    var dropdown = root._x_dataStack[0];
    if (!value) {
      if (typeof dropdown.clearWireSelection === "function") {
        dropdown.clearWireSelection();
      } else {
        dropdown.selectedValue = null;
        dropdown.selectedTitle = "";
      }
      return;
    }

    dropdown.selectedValue = value;
    if (typeof dropdown.setSelectedTitle === "function") {
      dropdown.setSelectedTitle(value);
    }
    if (dropdown.$refs && dropdown.$refs.hiddenInput) {
      dropdown.$refs.hiddenInput.value = value;
      dropdown.$refs.hiddenInput.dispatchEvent(new Event("input", { bubbles: true }));
    }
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

      initFromConfig() {
        var raw = this.$el.getAttribute("data-registration-master-filter-config");
        if (raw) {
          try {
            var parsed = JSON.parse(raw);
            this.draft = {
              quickRange: parsed.draft?.quickRange || "",
              monthYear: parsed.draft?.monthYear || "",
              customFrom: parsed.draft?.customFrom || "",
              customTo: parsed.draft?.customTo || "",
            };
            this.appliedSummary = parsed.appliedSummary || DEFAULT_CRITERIA_SUMMARY;
            this.isDefault = !!parsed.isDefault;
            this.criteriaSummary = this.appliedSummary;
          } catch (e) {}
        }

        this.bindDraftWatchers();
        this.$nextTick(() => {
          this.initPickers();
          syncQuickRangeDropdown(this.draft.quickRange || "");
        });
      },

      bindDraftWatchers() {
        var self = this;
        this.$watch("draft.quickRange", function (value) {
          if (value) {
            self.draft.monthYear = "";
            self.draft.customFrom = "";
            self.draft.customTo = "";
            if (self.monthYearPicker) self.monthYearPicker.clear();
            if (self.customFromPicker) self.customFromPicker.clear();
            if (self.customToPicker) self.customToPicker.clear();
          }
          self.$nextTick(function () {
            syncQuickRangeDropdown(value || "");
          });
          self.updateCriteriaPreview();
        });
        this.$watch("draft.monthYear", function (value) {
          if (value) {
            self.draft.quickRange = "";
            self.draft.customFrom = "";
            self.draft.customTo = "";
            if (self.customFromPicker) self.customFromPicker.clear();
            if (self.customToPicker) self.customToPicker.clear();
            self.$nextTick(function () {
              syncQuickRangeDropdown("");
            });
          }
          self.updateCriteriaPreview();
        });
        this.$watch("draft.customFrom", function () {
          if (self.draft.customFrom || self.draft.customTo) {
            self.draft.quickRange = "";
            self.draft.monthYear = "";
            if (self.monthYearPicker) self.monthYearPicker.clear();
            self.$nextTick(function () {
              syncQuickRangeDropdown("");
            });
          }
          self.updateCriteriaPreview();
        });
        this.$watch("draft.customTo", function () {
          if (self.draft.customFrom || self.draft.customTo) {
            self.draft.quickRange = "";
            self.draft.monthYear = "";
            if (self.monthYearPicker) self.monthYearPicker.clear();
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

      initPickers() {
        if (typeof flatpickr === "undefined") {
          return;
        }

        this.initMonthYearPicker();
        this.initCustomDatePickers();
      },

      initMonthYearPicker() {
        var input = this.$refs.monthYearInput;
        if (!input || input._flatpickr) return;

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
          maxDate: "today",
          defaultDate: this.draft.monthYear || null,
          onChange: function (_selectedDates, dateStr) {
            self.draft.monthYear = dateStr || "";
          },
          onReady: function (_dates, _str, instance) {
            if (instance.calendarContainer) {
              instance.calendarContainer.style.zIndex = "99998";
            }
          },
          onOpen: function (_dates, _str, instance) {
            if (instance.calendarContainer) {
              instance.calendarContainer.style.zIndex = "99998";
            }
          },
        });
      },

      initCustomDatePickers() {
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
              if (instance.calendarContainer) {
                instance.calendarContainer.style.zIndex = "99998";
              }
            },
            onOpen: function (_dates, _str, instance) {
              if (instance.calendarContainer) {
                instance.calendarContainer.style.zIndex = "99998";
              }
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
              if (instance.calendarContainer) {
                instance.calendarContainer.style.zIndex = "99998";
              }
            },
            onOpen: function (_dates, _str, instance) {
              if (instance.calendarContainer) {
                instance.calendarContainer.style.zIndex = "99998";
              }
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

      applyFilters() {
        if (this.isApplying || isApplyingFilter) return;
        if (!this.validateDraft()) return;

        var root = this.$el.closest("[wire\\:id]");
        if (!root || typeof window.Livewire === "undefined") return;
        var componentId = root.getAttribute("wire:id");
        var component = window.Livewire.find(componentId);
        if (!component) return;

        this.isApplying = true;
        isApplyingFilter = true;
        window.__registrationMasterFilterApplying = true;
        closeFilterPanel();
        showLoadingOverlay();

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
            if (Array.isArray(result) && result.length) {
              payload = result[0];
            }
            handleMasterFilterPayload(payload, self);
          })
          .catch(function () {
            hideLoadingOverlay();
            self.isApplying = false;
            scheduleBackdropCleanup();
          });
      },

      resetFilters() {
        if (this.isApplying || isApplyingFilter || this.isDefault) return;

        var root = this.$el.closest("[wire\\:id]");
        if (!root || typeof window.Livewire === "undefined") return;
        var componentId = root.getAttribute("wire:id");
        var component = window.Livewire.find(componentId);
        if (!component) return;

        var self = this;
        this.isApplying = true;
        isApplyingFilter = true;
        window.__registrationMasterFilterApplying = true;
        closeFilterPanel();
        showLoadingOverlay();

        component
          .call("resetMasterFilter")
          .then(function (result) {
            var payload = result;
            if (Array.isArray(result) && result.length) {
              payload = result[0];
            }
            handleMasterFilterPayload(payload, self);
          })
          .catch(function () {
            hideLoadingOverlay();
            self.isApplying = false;
            scheduleBackdropCleanup();
          });
      },

      closePanel() {
        closeFilterPanel();
      },

      syncFromServer(summary, isDefault, draft) {
        this.appliedSummary = summary || DEFAULT_CRITERIA_SUMMARY;
        this.isDefault = !!isDefault;
        this.isApplying = false;
        if (draft) {
          this.draft.quickRange = draft.quickRange || "";
          this.draft.monthYear = draft.monthYear || "";
          this.draft.customFrom = draft.customFrom || "";
          this.draft.customTo = draft.customTo || "";
          if (this.monthYearPicker) {
            if (this.draft.monthYear) {
              this.monthYearPicker.setDate(this.draft.monthYear, false);
            } else {
              this.monthYearPicker.clear();
            }
          }
          if (this.customFromPicker) {
            if (this.draft.customFrom) {
              this.customFromPicker.setDate(this.draft.customFrom, false);
            } else {
              this.customFromPicker.clear();
            }
          }
          if (this.customToPicker) {
            if (this.draft.customTo) {
              this.customToPicker.setDate(this.draft.customTo, false);
            } else {
              this.customToPicker.clear();
            }
          }
        }
        this.$nextTick(function () {
          syncQuickRangeDropdown(this.draft.quickRange || "");
        }.bind(this));
        this.criteriaSummary = this.appliedSummary;
        this.errors = {};
      },
    };
  }

  function registerAlpineComponent() {
    var register = function () {
      if (typeof window.Alpine === "undefined") return;
      window.Alpine.data("registrationMasterFilterPanel", function () {
        return buildPanelState();
      });
    };

    if (typeof window.Alpine !== "undefined") {
      register();
    } else {
      document.addEventListener("alpine:init", register);
    }
  }

  function bindPanelEvents() {
    var panel = $(PANEL_ID);
    if (!panel || panel.dataset.bound === "1") return;
    panel.dataset.bound = "1";

    panel.addEventListener("open.hs.overlay", function () {
      openFilterPanel();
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

  function bindLivewireEvents() {
    if (window.__registrationMasterFilterLivewireBound) return;
    window.__registrationMasterFilterLivewireBound = true;

    document.addEventListener("livewire:init", function () {
      if (typeof window.Livewire === "undefined" || typeof window.Livewire.on !== "function") {
        return;
      }

      window.Livewire.on("master-filter-validation-failed", function (payload) {
        hideLoadingOverlay();
        isApplyingFilter = false;
        window.__registrationMasterFilterApplying = false;

        var panel = $(PANEL_ID);
        if (panel && panel._x_dataStack && panel._x_dataStack[0]) {
          panel._x_dataStack[0].isApplying = false;
          var errors = payload;
          if (Array.isArray(payload)) {
            errors = payload[0] || {};
          }
          panel._x_dataStack[0].errors = (errors && errors.errors) || errors || {};
        }
      });
    });
  }

  function init() {
    registerAlpineComponent();
    bindPanelEvents();
    bindLivewireEvents();

    if (
      document.getElementById("application-type-distribution-empty") &&
      window.dashboardData &&
      window.dashboardData.appTypeDistribution
    ) {
      updateApplicationTypeDistribution(window.dashboardData.appTypeDistribution);
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
