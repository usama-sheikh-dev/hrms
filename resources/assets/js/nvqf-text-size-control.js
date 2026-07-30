/**
 * HRMS text size control (header / welcome bar). Persists in localStorage.
 * Scales #hrms-app-shell on all Filament HRMS pages, or #nvqf-dashboard-root on standalone dashboards.
 */
(function () {
  "use strict";

  const NVQF_TEXT_SCALE_KEY = "nvqf-dashboard-text-scale";
  const NVQF_TEXT_SCALE_VALUES = ["90", "100", "112", "125"];
  const NVQF_TEXT_SCALE_CLASSES = NVQF_TEXT_SCALE_VALUES.map(function (v) {
    return "nvqf-text-scale-" + v;
  });

  function nvqfTextScaleTargets() {
    return [
      document.getElementById("hrms-app-shell"),
      document.getElementById("nvqf-dashboard-root"),
      document.querySelector(".hrms-app-shell__body"),
    ].filter(Boolean);
  }

  function nvqfTextScaleTarget() {
    return (
      document.getElementById("hrms-app-shell") ||
      document.getElementById("nvqf-dashboard-root") ||
      document.querySelector(".hrms-app-shell__body")
    );
  }

  function nvqfClearTextScaleClasses() {
    nvqfTextScaleTargets().forEach(function (el) {
      el.classList.remove.apply(el.classList, NVQF_TEXT_SCALE_CLASSES);
    });
  }

  function nvqfUpdateTextScaleChecks(valid) {
    document.querySelectorAll(".nvqf-text-size-check").forEach(function (icon) {
      var match = icon.getAttribute("data-scale-icon") === valid;
      icon.classList.toggle("opacity-0", !match);
      icon.classList.toggle("text-primary", match);
    });
  }

  function nvqfApplyTextScale(scale) {
    var valid = NVQF_TEXT_SCALE_VALUES.includes(scale) ? scale : "100";
    nvqfClearTextScaleClasses();
    var root = nvqfTextScaleTarget();
    if (root) {
      root.classList.add("nvqf-text-scale-" + valid);
    }
    nvqfUpdateTextScaleChecks(valid);
    return valid;
  }

  function nvqfNotifyLayoutScaled() {
    setTimeout(function () {
      try {
        window.dispatchEvent(
          new CustomEvent("nvqf-text-scale-changed", { bubbles: true })
        );
      } catch (_) {}
      try {
        window.dispatchEvent(new Event("resize"));
      } catch (_) {}
    }, 50);
  }

  function nvqfSyncTextScaleFromStorage() {
    var root = nvqfTextScaleTarget();
    var wrap = document.querySelector(".nvqf-text-size-control");

    if (!root) {
      if (wrap) {
        wrap.style.display = "none";
      }
      return;
    }

    if (wrap) {
      wrap.style.display = "";
    }

    var saved = localStorage.getItem(NVQF_TEXT_SCALE_KEY) || "100";
    nvqfApplyTextScale(saved);
    nvqfNotifyLayoutScaled();
  }

  var nvqfTextSizeControlsBound = false;

  function nvqfBindTextSizeControls() {
    if (nvqfTextSizeControlsBound) {
      return;
    }
    nvqfTextSizeControlsBound = true;

    document.addEventListener("click", function (e) {
      var trigger = e.target.closest("#nvqf-text-size-trigger");
      if (trigger) {
        e.stopPropagation();
        var dropdown = document.getElementById("nvqf-text-size-dropdown");
        if (dropdown) {
          dropdown.classList.toggle("hidden");
        }
        return;
      }

      var opt = e.target.closest(".nvqf-text-size-opt");
      if (opt) {
        e.stopPropagation();
        var scale = opt.getAttribute("data-scale") || "100";
        var valid = nvqfApplyTextScale(scale);
        localStorage.setItem(NVQF_TEXT_SCALE_KEY, valid);
        var menu = document.getElementById("nvqf-text-size-dropdown");
        if (menu) {
          menu.classList.add("hidden");
        }
        nvqfNotifyLayoutScaled();
        return;
      }

      if (!e.target.closest(".nvqf-text-size-control")) {
        var panel = document.getElementById("nvqf-text-size-dropdown");
        if (panel) {
          panel.classList.add("hidden");
        }
      }
    });
  }

  function nvqfInitTextSizeControl() {
    nvqfBindTextSizeControls();
    nvqfSyncTextScaleFromStorage();
  }

  window.HrmsApplyTextScaleFromStorage = nvqfSyncTextScaleFromStorage;
  window.HrmsApplyTextScale = nvqfApplyTextScale;

  document.addEventListener("DOMContentLoaded", nvqfInitTextSizeControl);
  document.addEventListener("livewire:navigated", nvqfSyncTextScaleFromStorage);
})();
