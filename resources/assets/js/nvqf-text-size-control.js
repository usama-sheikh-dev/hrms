/**
 * NVQF header dropdowns: System Switcher + Text size (mutual exclusivity).
 * Scales #hrms-app-shell (font-size) and/or #nvqf-dashboard-root (zoom) — one primary target.
 */
(function () {
  "use strict";

  const HEADER_DROPDOWNS = [
    {
      wrapSelector: ".nvqf-system-switcher-dropdown",
      menuId: "nvqfSystemSwitcherMenu",
      triggerId: "nvqfSystemSwitcherToggle",
    },
    {
      wrapSelector: ".nvqf-text-size-control",
      menuId: "nvqf-text-size-dropdown",
      triggerId: "nvqf-text-size-trigger",
    },
  ];

  const NVQF_TEXT_SCALE_KEY = "nvqf-dashboard-text-scale";
  const NVQF_TEXT_SCALE_VALUES = ["90", "100", "112", "125"];
  const NVQF_TEXT_SCALE_CLASSES = NVQF_TEXT_SCALE_VALUES.map(function (v) {
    return "nvqf-text-scale-" + v;
  });

  function getDropdown(entry) {
    const wrap = document.querySelector(entry.wrapSelector);
    if (!wrap) {
      return null;
    }
    const menu = document.getElementById(entry.menuId);
    const trigger = document.getElementById(entry.triggerId);
    if (!menu || !trigger) {
      return null;
    }
    return { wrap, menu, trigger };
  }

  function closeDropdown(dd) {
    if (!dd) {
      return;
    }
    dd.menu.classList.add("hidden");
    dd.trigger.setAttribute("aria-expanded", "false");
  }

  function openDropdown(dd) {
    if (!dd) {
      return;
    }
    dd.menu.classList.remove("hidden");
    dd.trigger.setAttribute("aria-expanded", "true");
  }

  function closeAllHeaderDropdowns(exceptWrapSelector) {
    HEADER_DROPDOWNS.forEach(function (entry) {
      if (exceptWrapSelector && entry.wrapSelector === exceptWrapSelector) {
        return;
      }
      closeDropdown(getDropdown(entry));
    });
  }

  function toggleHeaderDropdown(entry) {
    const dd = getDropdown(entry);
    if (!dd) {
      return;
    }
    const willOpen = dd.menu.classList.contains("hidden");
    if (willOpen) {
      closeAllHeaderDropdowns(entry.wrapSelector);
      openDropdown(dd);
    } else {
      closeDropdown(dd);
    }
  }

  /** Dashboard uses zoom on #nvqf-dashboard-root; other pages use font-size on shell. Never both. */
  function nvqfTextScaleTargets() {
    const dash = document.getElementById("nvqf-dashboard-root");
    if (dash) {
      return [dash];
    }
    const shell = document.getElementById("hrms-app-shell");
    return shell ? [shell] : [];
  }

  function nvqfTextScaleTarget() {
    return nvqfTextScaleTargets()[0] || null;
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
    nvqfTextScaleTargets().forEach(function (el) {
      el.classList.add("nvqf-text-scale-" + valid);
    });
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
    }, 50);
  }

  function nvqfSyncTextScaleFromStorage() {
    var root = nvqfTextScaleTarget();
    var wrap = document.querySelector(".nvqf-text-size-control");

    if (!root) {
      if (wrap) {
        wrap.style.display = "none";
      }
      closeAllHeaderDropdowns();
      return;
    }

    if (wrap) {
      wrap.style.display = "";
    }

    var saved = localStorage.getItem(NVQF_TEXT_SCALE_KEY) || "100";
    nvqfApplyTextScale(saved);
  }

  function bindInteractionsOnce() {
    if (window.__nvqfHeaderDropdownsBound) {
      return;
    }
    window.__nvqfHeaderDropdownsBound = true;

    document.addEventListener("click", function (e) {
      const opt = e.target.closest(".nvqf-text-size-opt");
      if (opt) {
        e.preventDefault();
        e.stopPropagation();
        const scale = opt.getAttribute("data-scale") || "100";
        nvqfApplyTextScale(scale);
        localStorage.setItem(NVQF_TEXT_SCALE_KEY, scale);
        closeAllHeaderDropdowns();
        nvqfNotifyLayoutScaled();
        return;
      }

      for (let i = 0; i < HEADER_DROPDOWNS.length; i++) {
        const entry = HEADER_DROPDOWNS[i];
        const dd = getDropdown(entry);
        if (!dd) {
          continue;
        }
        if (e.target === dd.trigger || dd.trigger.contains(e.target)) {
          e.preventDefault();
          e.stopPropagation();
          toggleHeaderDropdown(entry);
          return;
        }
      }

      const insideAny = HEADER_DROPDOWNS.some(function (entry) {
        const dd = getDropdown(entry);
        return dd && dd.wrap.contains(e.target);
      });
      if (!insideAny) {
        closeAllHeaderDropdowns();
      }
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        closeAllHeaderDropdowns();
      }
    });
  }

  function boot() {
    bindInteractionsOnce();
    nvqfSyncTextScaleFromStorage();
  }

  window.nvqfCloseHeaderDropdowns = closeAllHeaderDropdowns;
  window.HrmsApplyTextScaleFromStorage = nvqfSyncTextScaleFromStorage;
  window.HrmsApplyTextScale = nvqfApplyTextScale;

  document.addEventListener("DOMContentLoaded", boot);
  document.addEventListener("livewire:navigated", boot);
})();
