/**
 * HRMS dashboard filter drawer — same pattern as registration_sys:
 * Preline `data-hs-overlay` opens the panel; we force .open/.opened + display.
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
    if (backdrop) {
      backdrop.remove();
    }

    document.querySelectorAll(".hs-overlay-backdrop").forEach(function (el) {
      if (el.id === backdropId) {
        el.remove();
      }
    });

    document.body.classList.remove(
      "overflow-hidden",
      "hs-overlay-open",
      "overlay-open",
      "hrms-dashboard-filter-open"
    );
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
    if (!document.getElementById(backdropId)) {
      var backdrop = document.createElement("div");
      backdrop.id = backdropId;
      backdrop.className =
        "hs-overlay-backdrop transition duration fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-80 dark:bg-neutral-900";
      // Above sidebar (160) / header (100); below filter drawer (210)
      backdrop.style.zIndex = "200";
      backdrop.style.pointerEvents = "auto";
      backdrop.addEventListener("click", function () {
        closeFilterPanel();
      });
      document.body.appendChild(backdrop);
    }

    document.body.classList.add(
      "overflow-hidden",
      "hs-overlay-open",
      "overlay-open",
      "hrms-dashboard-filter-open"
    );
  }

  function movePanelToBody() {
    var panels = document.querySelectorAll("#" + PANEL_ID);
    if (!panels.length) return;
    var keep = panels[panels.length - 1];
    panels.forEach(function (el) {
      if (el !== keep) el.remove();
    });
    if (keep.parentElement === document.body) return;

    // Moving an Alpine root without re-init leaves nested dropdowns non-reactive
    // (selectedTitle stays empty â†’ UI stuck on "Select preset").
    var hadAlpine = !!(keep._x_dataStack && keep._x_dataStack.length);
    if (hadAlpine && window.Alpine && typeof window.Alpine.destroyTree === "function") {
      try {
        window.Alpine.destroyTree(keep);
      } catch (e) {}
    }
    document.body.appendChild(keep);
    if (hadAlpine && window.Alpine && typeof window.Alpine.initTree === "function") {
      try {
        window.Alpine.initTree(keep);
      } catch (e) {}
    }
  }

  function prepareFilterPanelForOpen() {
    var panel = $(PANEL_ID);
    if (!panel) return;

    movePanelToBody();
    panel.classList.remove("hidden");
    panel.classList.add("open", "opened");
    panel.style.pointerEvents = "";
    panel.style.display = "flex";
    panel.style.transform = "translateX(0)";
    panel.style.zIndex = "210";
    panel.setAttribute("aria-hidden", "false");
    ensureBackdrop();
    setTriggerExpanded(true);
  }

  function closeFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;

    panel.classList.remove("open", "opened");
    panel.classList.add("hidden");
    panel.setAttribute("aria-hidden", "true");
    panel.style.pointerEvents = "";
    panel.style.display = "";
    panel.style.transform = "";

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
  }

  function openFilterPanel() {
    prepareFilterPanelForOpen();

    try {
      if (typeof window.HSOverlay !== "undefined" && typeof window.HSOverlay.getInstance === "function") {
        var instance = window.HSOverlay.getInstance("#" + PANEL_ID, true);
        if (instance && typeof instance.open === "function") {
          instance.open();
        }
      }
    } catch (e) {}
  }

  function isPanelOpen() {
    var panel = $(PANEL_ID);
    if (!panel) return false;
    return panel.classList.contains("open") || panel.classList.contains("opened");
  }

  function bindCloseButtons(panel) {
    panel.querySelectorAll("[data-hrms-filter-close]").forEach(function (btn) {
      if (btn.dataset.hrmsFilterCloseBound === "1") return;
      btn.dataset.hrmsFilterCloseBound = "1";
      btn.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        closeFilterPanel();
      });
    });
  }

  function bindPanelEvents() {
    var panel = $(PANEL_ID);
    if (!panel) return;

    if (panel.dataset.hrmsFilterPanelBound !== "1") {
      panel.dataset.hrmsFilterPanelBound = "1";
      panel.addEventListener("open.hs.overlay", function () {
        prepareFilterPanelForOpen();
      });
      panel.addEventListener("close.hs.overlay", function () {
        panel.classList.remove("open", "opened");
        panel.classList.add("hidden");
        panel.style.display = "";
        panel.style.transform = "";
        setTriggerExpanded(false);
        scheduleBackdropCleanup();
      });
    }

    bindCloseButtons(panel);
  }

  function bindTrigger() {
    // Header inline script owns open/close (capture-phase). Avoid double-toggle.
    if (window.__hrmsDashboardFilterInlineBound) return;

    var trigger = $(TRIGGER_ID);
    if (!trigger) return;

    if (!trigger.getAttribute("data-hs-overlay")) {
      trigger.setAttribute("data-hs-overlay", "#" + PANEL_ID);
    }

    if (trigger.dataset.hrmsFilterTriggerBound === "1") return;
    trigger.dataset.hrmsFilterTriggerBound = "1";

    // Fallback when Preline does not wire the overlay (common after Livewire navigate).
    trigger.addEventListener("click", function () {
      window.setTimeout(function () {
        if (!isPanelOpen()) {
          openFilterPanel();
        }
      }, 30);
    });
  }

  function bindDocumentHandlers() {
    if (window.__hrmsDashboardFilterDocBound) return;
    window.__hrmsDashboardFilterDocBound = true;
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && isPanelOpen()) {
        closeFilterPanel();
      }
    });

    document.addEventListener("click", function (event) {
      var target = event.target;
      if (!target || typeof target.closest !== "function") return;

      if (target.closest("#" + PANEL_ID + "-backdrop")) {
        closeFilterPanel();
      }
    });
  }

  function bindEvents() {
    movePanelToBody();
    bindPanelEvents();
    bindTrigger();
    bindDocumentHandlers();
  }

  window.closeHrmsDashboardFilterPanel = closeFilterPanel;
  window.openHrmsDashboardFilterPanel = openFilterPanel;

  function init() {
    registerAlpine();
    movePanelToBody();
    upgradePanelAlpine();
    bindApplyResetButtons();
    bindMutualExclusivity();
    bindLivewireFilterEvent();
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
    if (trigger) {
      delete trigger.dataset.hrmsFilterTriggerBound;
    }
    var panel = $(PANEL_ID);
    if (panel) {
      delete panel.dataset.hrmsFilterPanelBound;
      panel.querySelectorAll("[data-hrms-filter-close]").forEach(function (btn) {
        delete btn.dataset.hrmsFilterCloseBound;
      });
    }
    window.setTimeout(function () {
      try {
        if (typeof window.HSStaticMethods !== "undefined" && typeof window.HSStaticMethods.autoInit === "function") {
          window.HSStaticMethods.autoInit();
        }
      } catch (e) {}
      init();
    }, 0);
  });
})();
