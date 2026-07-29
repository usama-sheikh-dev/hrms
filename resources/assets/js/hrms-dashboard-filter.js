/**
 * HRMS dashboard filter drawer — open/close behavior mirrors registration_sys
 * registration-master-filter.js (UI shell only; no Livewire apply yet).
 */
(function () {
  "use strict";

  var PANEL_ID = "hrms-dashboard-filter-panel";
  var TRIGGER_ID = "hrms-dashboard-filter-trigger";

  function $(id) {
    return document.getElementById(id);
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
    backdrop.className = "hs-overlay-backdrop transition duration fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-80 dark:bg-neutral-900";
    backdrop.style.zIndex = "109";
    backdrop.addEventListener("click", function () {
      closeFilterPanel();
    });
    document.body.appendChild(backdrop);
    document.body.classList.add("overflow-hidden", "hs-overlay-open", "overlay-open");
  }

  function closeFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;

    panel.classList.remove("open", "opened");
    panel.classList.add("hidden");
    panel.setAttribute("aria-hidden", "true");
    panel.style.pointerEvents = "none";

    scheduleBackdropCleanup();
    setTriggerExpanded(false);
  }

  function openFilterPanel() {
    var panel = $(PANEL_ID);
    if (!panel) return;

    movePanelToBody();
    panel.classList.remove("hidden");
    panel.classList.add("open", "opened");
    panel.setAttribute("aria-hidden", "false");
    panel.style.pointerEvents = "";
    ensureBackdrop();
    setTriggerExpanded(true);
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

  function bindTrigger() {
    var trigger = $(TRIGGER_ID);
    if (!trigger || trigger.dataset.hrmsFilterTriggerBound === "1") return;

    trigger.dataset.hrmsFilterTriggerBound = "1";
    trigger.addEventListener("click", function (event) {
      event.preventDefault();
      event.stopPropagation();
      if (isPanelOpen()) {
        closeFilterPanel();
      } else {
        openFilterPanel();
      }
    });
  }

  function bindDocumentCloseHandlers() {
    if (window.__hrmsDashboardFilterDocBound) return;
    window.__hrmsDashboardFilterDocBound = true;

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && isPanelOpen()) {
        closeFilterPanel();
      }
    });
  }

  function bindEvents() {
    movePanelToBody();

    var panel = $(PANEL_ID);
    if (!panel) return;

    bindCloseButtons(panel);
    bindTrigger();
    bindDocumentCloseHandlers();
  }

  window.closeHrmsDashboardFilterPanel = closeFilterPanel;
  window.openHrmsDashboardFilterPanel = openFilterPanel;

  function init() {
    if (!$(PANEL_ID) && !$(TRIGGER_ID)) return;
    bindEvents();
  }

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
    window.setTimeout(init, 0);
  });
})();
