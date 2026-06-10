/**
 * NVQF dashboard text size control (header). Requires #nvqf-dashboard-root in the page.
 * Hides itself when the root is absent (e.g. legacy dashboard view).
 */
(function () {
  "use strict";

  const NVQF_TEXT_SCALE_KEY = "nvqf-dashboard-text-scale";
  const NVQF_TEXT_SCALE_VALUES = ["90", "100", "112", "125"];

  function nvqfNotifyLayoutScaled() {
    setTimeout(function () {
      /* Custom event: synthetic window "resize" breaks Preline (reads .length on undefined). */
      try {
        window.dispatchEvent(
          new CustomEvent("nvqf-text-scale-changed", { bubbles: true })
        );
      } catch (_) {}
    }, 0);
  }

  function initNvqfTextSizeControl() {
    const root =
      document.getElementById("hrms-app-shell") ||
      document.getElementById("nvqf-dashboard-root");
    const trigger = document.getElementById("nvqf-text-size-trigger");
    const dropdown = document.getElementById("nvqf-text-size-dropdown");
    const wrap = document.querySelector(".nvqf-text-size-control");

    if (!trigger || !dropdown) {
      return;
    }

    if (!root) {
      if (wrap) {
        wrap.style.display = "none";
      }
      return;
    }

    const saved = localStorage.getItem(NVQF_TEXT_SCALE_KEY) || "100";
    const valid = NVQF_TEXT_SCALE_VALUES.includes(saved) ? saved : "100";
    root.classList.remove(
      "nvqf-text-scale-90",
      "nvqf-text-scale-100",
      "nvqf-text-scale-112",
      "nvqf-text-scale-125"
    );
    root.classList.add("nvqf-text-scale-" + valid);
    document.querySelectorAll(".nvqf-text-size-check").forEach(function (icon) {
      icon.classList.toggle("opacity-0", icon.getAttribute("data-scale-icon") !== valid);
      icon.classList.toggle("text-primary", icon.getAttribute("data-scale-icon") === valid);
    });
    setTimeout(nvqfNotifyLayoutScaled, 0);

    trigger.addEventListener("click", function (e) {
      e.stopPropagation();
      const isHidden = dropdown.classList.contains("hidden");
      dropdown.classList.toggle("hidden", !isHidden);
    });
    document.addEventListener("click", function () {
      dropdown.classList.add("hidden");
    });
    dropdown.addEventListener("click", function (e) {
      e.stopPropagation();
    });
    document.querySelectorAll(".nvqf-text-size-opt").forEach(function (btn) {
      btn.addEventListener("click", function () {
        const scale = this.getAttribute("data-scale") || "100";
        root.classList.remove(
          "nvqf-text-scale-90",
          "nvqf-text-scale-100",
          "nvqf-text-scale-112",
          "nvqf-text-scale-125"
        );
        root.classList.add("nvqf-text-scale-" + scale);
        localStorage.setItem(NVQF_TEXT_SCALE_KEY, scale);
        document.querySelectorAll(".nvqf-text-size-check").forEach(function (icon) {
          icon.classList.toggle("opacity-0", icon.getAttribute("data-scale-icon") !== scale);
          icon.classList.toggle("text-primary", icon.getAttribute("data-scale-icon") === scale);
        });
        dropdown.classList.add("hidden");
        setTimeout(nvqfNotifyLayoutScaled, 0);
      });
    });
  }

  document.addEventListener("DOMContentLoaded", initNvqfTextSizeControl);
})();
