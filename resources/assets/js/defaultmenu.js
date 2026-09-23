"use strict";

const ANIMATION_DURATION = 300;

/** Persisted sidebar rail width (desktop): "1" = collapsed strip, "0"/missing = expanded (default). */
const NVQF_SIDEBAR_RAIL_KEY = "nvqf.sidebar.railCollapsed";
const NVQF_SIDEBAR_TRANSITION_MS = 300;
let nvqfSidebarRailPreferenceReady = false;
let nvqfSidebarTransitionLock = false;

/** Throttle window resize work — avoids layout thrash / “Page unresponsive” */
let resizeMenuRafId = null;

/** Sidebar collapsed-rail tooltips — must be declared before boot IIFE (TDZ). */
let nvqfSidebarTooltipEl = null;
const nvqfSidebarTooltipBound = new WeakSet();
let nvqfSidebarTooltipDelegationBound = false;

function parseCssPx(val) {
  const n = parseFloat(String(val ?? "").trim());
  return Number.isFinite(n) ? n : 0;
}

/** Vertical icon/menu rail collapsed (narrow strip) — do not run horizontal main-menu scroll math */
function isVerticalSidebarCollapsed() {
  const html = document.documentElement;
  if (html.getAttribute("data-nav-layout") !== "vertical") {
    return false;
  }
  const t = html.getAttribute("data-toggled") || "";
  return (
    t === "icon-click-closed" ||
    t === "menu-click-closed" ||
    t === "icon-hover-closed" ||
    t === "menu-hover-closed"
  );
}

const sidebar = document.getElementById("sidebar");
let mainContentDiv = document.querySelector(".main-content");

const slideHasSub = document.querySelectorAll(".nav > ul > .slide.has-sub");

const firstLevelItems = document.querySelectorAll(
  ".nav > ul > .slide.has-sub > a"
);

const innerLevelItems = document.querySelectorAll(
  ".nav > ul > .slide.has-sub .slide.has-sub > a"
);

class PopperObject {
  instance = null;
  reference = null;
  popperTarget = null;

  constructor(reference, popperTarget) {
    this.init(reference, popperTarget);
  }

  init(reference, popperTarget) {
    this.reference = reference;
    this.popperTarget = popperTarget;
    this.instance = Popper.createPopper(this.reference, this.popperTarget, {
      placement: "bottom",
      strategy: "relative",
      resize: true,
      modifiers: [
        {
          name: "computeStyles",
          options: {
            adaptive: false,
          },
        },
      ],
    });

    document.addEventListener(
      "click",
      (e) => this.clicker(e, this.popperTarget, this.reference),
      false
    );

    /* Coalesce Popper updates — ResizeObserver can fire many times during sidebar width transitions and freezes the tab. */
    let popperRoRafId = null;
    const ro = new ResizeObserver(() => {
      if (popperRoRafId != null) {
        cancelAnimationFrame(popperRoRafId);
      }
      popperRoRafId = requestAnimationFrame(() => {
        popperRoRafId = null;
        try {
          this.instance.update();
        } catch (_) {
          /* instance disposed */
        }
      });
    });

    ro.observe(this.popperTarget);
    ro.observe(this.reference);
  }

  clicker(event, popperTarget, reference) {
    if (
      sidebar.classList.contains("collapsed") &&
      !popperTarget.contains(event.target) &&
      !reference.contains(event.target)
    ) {
      this.hide();
    }
  }

  hide() {
    // this.instance.state.elements.popper.style.visibility = "hidden";
  }
}

class Poppers {
  subMenuPoppers = [];

  constructor() {
    this.init();
  }

  init() {
    slideHasSub.forEach((element) => {
      this.subMenuPoppers.push(
        new PopperObject(element, element.lastElementChild)
      );
      this.closePoppers();
    });
  }

  togglePopper(target) {
    if (
      window.getComputedStyle(target).visibility === "hidden" &&
      window.getComputedStyle(target).visibility === undefined
    )
      target.style.visibility = "visible";
    else target.style.visibility = "hidden";
  }

  updatePoppers() {
    this.subMenuPoppers.forEach((element) => {
      element.instance.state.elements.popper.style.display = "none";
      element.instance.update();
    });
  }

  closePoppers() {
    this.subMenuPoppers.forEach((element) => {
      element.hide();
    });
  }
}

const slideUp = (target, duration = ANIMATION_DURATION) => {
  const { parentElement } = target;
  parentElement.classList.remove("open");
  target.style.transitionProperty = "height, margin, padding";
  target.style.transitionDuration = `${duration}ms`;
  target.style.boxSizing = "border-box";
  target.style.height = `${target.offsetHeight}px`;
  target.offsetHeight;
  target.style.overflow = "hidden";
  target.style.height = 0;
  target.style.paddingTop = 0;
  target.style.paddingBottom = 0;
  target.style.marginTop = 0;
  target.style.marginBottom = 0;
  window.setTimeout(() => {
    target.style.display = "none";
    target.style.removeProperty("height");
    target.style.removeProperty("padding-top");
    target.style.removeProperty("padding-bottom");
    target.style.removeProperty("margin-top");
    target.style.removeProperty("margin-bottom");
    target.style.removeProperty("overflow");
    target.style.removeProperty("transition-duration");
    target.style.removeProperty("transition-property");
  }, duration);

  const listItem = target.closest("li");
  if (listItem) {
    // Find the first sibling <ul> element
    const siblingUL = listItem.querySelector("ul");
    if (siblingUL) {
      siblingUL.classList.remove("force-left");
    }
  }
};
const slideDown = (target, duration = ANIMATION_DURATION) => {
  const { parentElement } = target;
  parentElement.classList.add("open");
  target.style.removeProperty("display");
  let { display } = window.getComputedStyle(target);
  if (display === "none") display = "block";
  target.style.display = display;
  const height = target.offsetHeight;
  target.style.overflow = "hidden";
  target.style.height = 0;
  target.style.paddingTop = 0;
  target.style.paddingBottom = 0;
  target.style.marginTop = 0;
  target.style.marginBottom = 0;
  target.offsetHeight;
  target.style.boxSizing = "border-box";
  target.style.transitionProperty = "height, margin, padding";
  target.style.transitionDuration = `${duration}ms`;
  target.style.height = `${height}px`;
  target.style.removeProperty("padding-top");
  target.style.removeProperty("padding-bottom");
  target.style.removeProperty("margin-top");
  target.style.removeProperty("margin-bottom");
  window.setTimeout(() => {
    target.style.removeProperty("height");
    target.style.removeProperty("overflow");
    target.style.removeProperty("transition-property");
    target.style.removeProperty("transition-duration");
  }, duration);

  let html = document.documentElement;

  const listItem = target.closest("li");
  // Get the position of the clicked element
  var dropdownRect = listItem.getBoundingClientRect();
  var dropdownWidth = target.getBoundingClientRect().width;

  // Calculate the right edge position
  var rightEdge = dropdownRect.right + dropdownWidth;
  var leftEdge = dropdownRect.left - dropdownWidth;

  if (html.getAttribute("dir") == "rtl") {
    if (leftEdge < 0) {
      target.classList.add('force-left');
    } else {
      if (listItem.closest('ul').classList.contains('force-left') && rightEdge < window.innerWidth) {
        target.classList.add('force-left');
      } else {
        // Reset classes and position if not moving out
        target.classList.remove('force-left');
      }
    }
  } else {
    // Check if moving out to the right
    if (rightEdge > window.innerWidth) {
      target.classList.add('force-left');
    } else {
      if (listItem.closest('ul').classList.contains('force-left') && leftEdge > 0) {
        target.classList.add('force-left');
      }
      // Check if moving out to the left
      else if (leftEdge < 0) {
        target.classList.remove('force-left');
      } else {
        // Reset classes and position if not moving out
        target.classList.remove('force-left');
      }
    }
  }
};
const slideToggle = (target, duration = ANIMATION_DURATION) => {
  let html = document.querySelector("html");
  if (
    !(
      (html.getAttribute("data-nav-style") === "menu-hover" &&
        html.getAttribute("data-toggled") === "menu-hover-closed" &&
        window.innerWidth >= 992) ||
      (html.getAttribute("data-nav-style") === "icon-hover" &&
        html.getAttribute("data-toggled") === "icon-hover-closed" &&
        window.innerWidth >= 992)
    ) &&
    target &&
    target.nodeType != 3
  ) {
    if (window.getComputedStyle(target).display === "none")
      return slideDown(target, duration);
    return slideUp(target, duration);
  }
};

const PoppersInstance = new Poppers();

/**
 * wait for the current animation to finish and update poppers position
 */
const updatePoppersTimeout = () => {
  setTimeout(() => {
    PoppersInstance.updatePoppers();
  }, ANIMATION_DURATION);
};

const defaultOpenMenus = document.querySelectorAll(".slide.has-sub.open");

defaultOpenMenus.forEach((element) => {
  element.lastElementChild.style.display = "block";
});
/**
 * handle top level submenu click
 */
firstLevelItems.forEach((element) => {
  element.addEventListener("click", () => {
    let html = document.querySelector("html");
    if ((html.getAttribute("data-nav-style") != "menu-hover" && html.getAttribute("data-nav-style") != "icon-hover") || window.innerWidth < 992 || ( !html.getAttribute("data-toggled") && html.getAttribute("data-nav-layout") != "horizontal")) {
      const parentMenu = element.closest(".nav.sub-open");
      if (parentMenu) {
        parentMenu
          .querySelectorAll(":scope > ul > .slide.has-sub > a")
          .forEach((el) => {
            // Close sibling menus only — never the clicked item before toggle,
            // or an open menu cannot be closed (slideUp then slideToggle re-opens it).
            if (el === element) {
              return;
            }
            const siblingMenu = el.nextElementSibling;
            if (
              siblingMenu &&
              (siblingMenu.style.display === "block" ||
                window.getComputedStyle(siblingMenu).display === "block")
            ) {
              slideUp(siblingMenu);
            }
          });
      }

      const submenu = element.nextElementSibling;
      if (!submenu) {
        return;
      }

      const isOpen =
        submenu.style.display === "block" ||
        window.getComputedStyle(submenu).display === "block";
      slideToggle(submenu);

      const parentSlide = element.closest(".slide.has-sub");
      if (parentSlide) {
        if (isOpen) {
          parentSlide.setAttribute("data-nvqf-user-collapsed", "1");
          element.setAttribute("aria-expanded", "false");
        } else {
          parentSlide.removeAttribute("data-nvqf-user-collapsed");
          element.setAttribute("aria-expanded", "true");
        }
      }
    }
  });
});

/**
 * handle inner submenu click
 */
innerLevelItems.forEach((element) => {
  let html = document.querySelector("html");
  // if ((html.getAttribute('data-nav-style') !== "menu-hover" || html.getAttribute('data-nav-style') !== "icon-hover") ) {
  element.addEventListener("click", () => {
   
    if ((html.getAttribute("data-nav-style") != "menu-hover" && html.getAttribute("data-nav-style") != "icon-hover") || window.innerWidth < 992 || ( !html.getAttribute("data-toggled") && html.getAttribute("data-nav-layout") != "horizontal")) {
      const innerMenu = element.closest(".slide-menu");
      if (innerMenu) {
        innerMenu
          .querySelectorAll(":scope .slide.has-sub > a")
          .forEach((el) => {
            if (el === element) {
              return;
            }
            const siblingMenu = el.nextElementSibling;
            if (
              siblingMenu &&
              siblingMenu.style.display === "block"
            ) {
              slideUp(siblingMenu);
            }
          });
      }
      slideToggle(element.nextElementSibling);
    }
  });
  // }
});

/**
 * menu styles
 */

let headerToggleBtn, WindowPreSize;
(() => {
  if (window.__nvqfDefaultMenuBooted) {
    return;
  }
  window.__nvqfDefaultMenuBooted = true;

  let html = document.querySelector("html");
  if (!html) return;
  
  // Attach click handler to ALL sidemenu-toggle buttons (header + sidebar footer)
  document.querySelectorAll(".sidemenu-toggle").forEach((btn) => {
    btn.addEventListener("click", toggleSidemenu);
  });
  
  let mainContent = document.querySelector(".main-content");
  if (mainContent) {
    if (window.innerWidth <= 992) {
      mainContent.addEventListener("click", menuClose);
    } else {
      mainContent.removeEventListener("click", menuClose);
    }
  }

  WindowPreSize = [window.innerWidth];
  setNavActive();
  if (mainContent) {
    if (
      html.getAttribute("data-nav-layout") === "horizontal" &&
      window.innerWidth >= 992
    ) {
      clearNavDropdown();
      mainContent.addEventListener("click", clearNavDropdown);
    } else {
      mainContent.removeEventListener("click", clearNavDropdown);
    }
  }

  window.addEventListener("resize", ResizeMenu);
  switcherArrowFn();

  if (
    !localStorage.getItem("xintralayout") &&
    !localStorage.getItem("xintranavstyles") &&
    !localStorage.getItem("xintraverticalstyles") &&
    !document.querySelector(".landing-body") &&
    document.querySelector("html").getAttribute("data-nav-layout") !==
    "horizontal"
  ) {
    // To enable sidemenu layout styles
    // iconTextFn();
    // detachedFn();
    // closedSidemenuFn();
    // doubletFn();
    if (
      !html.getAttribute("data-vertical-style") &&
      !html.getAttribute("data-nav-style")
    ) {
      iconOverayFn();
    }
  }
  
  toggleSidemenu();

  /* Initial toggleSidemenu() flips icon/menu-click to "closed"; undo for first paint when using click rails without vertical theme branch. */
  if (
    (!html.getAttribute("data-vertical-style") ||
      html.getAttribute("data-vertical-style") === "default") &&
    (html.getAttribute("data-nav-style") === "icon-click" ||
      html.getAttribute("data-nav-style") === "menu-click")
  ) {
    html.removeAttribute("data-toggled");
  }

  /* Prior sessions ran case "default" → iconOverayFn() and left overlay vertical style; strip it so rail toggle stays stable. */
  if (
    (html.getAttribute("data-nav-style") === "icon-click" ||
      html.getAttribute("data-nav-style") === "menu-click") &&
    html.getAttribute("data-vertical-style") === "overlay"
  ) {
    html.removeAttribute("data-vertical-style");
  }

  applyNvqfSidebarRailFromStorage();
  syncNvqfSidebarFooterToggle();

  if (
    (html.getAttribute("data-nav-style") === "menu-hover" ||
      html.getAttribute("data-nav-style") === "icon-hover") &&
    window.innerWidth >= 992
  ) {
    clearNavDropdown();
  }
  if (window.innerWidth < 992) {
    html.setAttribute("data-toggled", "close");
  }

  nvqfSidebarRailPreferenceReady = true;

  // Boot-time toggleSidemenu() closes every submenu (incl. Organization), then may
  // clear data-toggled so the rail looks expanded again — restore active parents.
  restoreActiveSidebarSubmenusAfterBoot();
})();

function isNvqfSidebarRailCollapsedState(toggledAttr) {
  return (
    toggledAttr === "icon-click-closed" ||
    toggledAttr === "menu-click-closed" ||
    toggledAttr === "icon-hover-closed" ||
    toggledAttr === "menu-hover-closed" ||
    toggledAttr === "close"
  );
}

function restoreActiveSidebarSubmenusAfterBoot() {
  const run = () => {
    const t = document.documentElement.getAttribute("data-toggled");
    if (isNvqfSidebarRailCollapsedState(t)) {
      return;
    }
    setNavActive();
    keepActiveSidebarSubmenusOpen();
  };
  run();
  requestAnimationFrame(run);
  window.setTimeout(run, 50);
  window.setTimeout(run, 200);
}
function resizeMenuImpl() {
  let html = document.querySelector("html");
  let mainContent = document.querySelector(".main-content");

  WindowPreSize.push(window.innerWidth);
  if (WindowPreSize.length > 2) {
    WindowPreSize.shift();
  }
  if (mainContent && WindowPreSize.length > 1) {
    if (
      WindowPreSize[WindowPreSize.length - 1] < 992 &&
      WindowPreSize[WindowPreSize.length - 2] >= 992
    ) {
      // less than 992;
      mainContent.addEventListener("click", menuClose);
      setNavActive();
      toggleSidemenu();
      mainContent.removeEventListener("click", clearNavDropdown);
    }

    if (
      WindowPreSize[WindowPreSize.length - 1] >= 992 &&
      WindowPreSize[WindowPreSize.length - 2] < 992
    ) {
      // greater than 992
      mainContent.removeEventListener("click", menuClose);
      toggleSidemenu();
      if (html.getAttribute("data-nav-layout") === "horizontal") {
        clearNavDropdown();
        mainContent.addEventListener("click", clearNavDropdown);
      } else {
        mainContent.removeEventListener("click", clearNavDropdown);
      }
      if (
        document.documentElement.getAttribute("data-vertical-style") ==
        "doublemenu"
      ) {
        if (document.querySelector(".double-menu-active")) {
          html.setAttribute("data-toggled", "double-menu-open");
        } else {
          html.setAttribute("data-toggled", "double-menu-close");
        }
      } else {
        html.removeAttribute("data-toggled");
      }
    }
  }
  checkHoriMenu();
  if (
    WindowPreSize[WindowPreSize.length - 1] >= 992 &&
    localStorage.xintranavstyles == "menu-click"
  ) {
    html.removeAttribute("data-toggled");
  }
}

export function ResizeMenu() {
  if (resizeMenuRafId != null) {
    cancelAnimationFrame(resizeMenuRafId);
  }
  resizeMenuRafId = requestAnimationFrame(() => {
    resizeMenuRafId = null;
    resizeMenuImpl();
    syncNvqfSidebarFooterToggle();
  });
}
function menuClose() {
  let html = document.querySelector("html");
  html.setAttribute("data-toggled", "close");
  const overlay = document.querySelector("#responsive-overlay");
  if (overlay) {
    overlay.classList.remove("active");
  }
}
export function toggleSidemenu() {
  let html = document.querySelector("html");
  if (!sidebar || !html) {
    return;
  }

  if (isNvqfDesktopRailNav()) {
    if (nvqfSidebarTransitionLock) {
      return;
    }
    beginNvqfSidebarTransition();
  }

  let sidemenuType = html.getAttribute("data-nav-layout");

  if (window.innerWidth >= 992) {
    if (sidemenuType === "vertical") {
      sidebar.removeEventListener("mouseenter", mouseEntered);
      sidebar.removeEventListener("mouseleave", mouseLeave);
      sidebar.removeEventListener("click", icontextOpen);
      if (mainContentDiv) {
        mainContentDiv.removeEventListener("click", icontextClose);
      }
      let sidemenulink = document.querySelectorAll(
        ".main-menu li > .side-menu__item"
      );
      sidemenulink.forEach((ele) =>
        ele.removeEventListener("click", doubleClickFn)
      );

      let verticalStyle = html.getAttribute("data-vertical-style");
      const navStyleEarly = html.getAttribute("data-nav-style");
      /* icon-click / menu-click rail uses only data-toggled (*-closed). Running overlay/icontext/etc.
         vertical branches first overwrites that state and breaks expand/collapse (and can thrash layout). */
      const skipVerticalStyleBranch =
        (navStyleEarly === "icon-click" || navStyleEarly === "menu-click") &&
        (!verticalStyle ||
          verticalStyle === "default" ||
          verticalStyle === "overlay");

      if (!skipVerticalStyleBranch) {
      switch (verticalStyle) {
        // closed
        case "closed":
          html.removeAttribute("data-nav-style");
          if (html.getAttribute("data-toggled") === "close-menu-close") {
            html.removeAttribute("data-toggled");
          } else {
            html.setAttribute("data-toggled", "close-menu-close");
          }
          break;
        // icon-overlay
        case "overlay":
          html.removeAttribute("data-nav-style");
          if (html.getAttribute("data-toggled") === "icon-overlay-close") {
            html.removeAttribute("data-toggled", "icon-overlay-close");
            sidebar.removeEventListener("mouseenter", mouseEntered);
            sidebar.removeEventListener("mouseleave", mouseLeave);
          } else {
            if (window.innerWidth >= 992) {
              html.setAttribute("data-toggled", "icon-overlay-close");
              
              sidebar.addEventListener("mouseenter", mouseEntered);
              sidebar.addEventListener("mouseleave", mouseLeave);
            } else {
              sidebar.removeEventListener("mouseenter", mouseEntered);
              sidebar.removeEventListener("mouseleave", mouseLeave);
            }
          }
          break;
        // icon-text
        case "icontext":
          html.removeAttribute("data-nav-style");
          if (html.getAttribute("data-toggled") === "icon-text-close") {
            html.removeAttribute("data-toggled", "icon-text-close");
            sidebar.removeEventListener("click", icontextOpen);
            mainContentDiv.removeEventListener("click", icontextClose);
          } else {
            html.setAttribute("data-toggled", "icon-text-close");
            if (window.innerWidth >= 992) {
              sidebar.addEventListener("click", icontextOpen);
              mainContentDiv.addEventListener("click", icontextClose);
            } else {
              sidebar.removeEventListener("click", icontextOpen);
              mainContentDiv.removeEventListener("click", icontextClose);
            }
          }
          break;
        // doublemenu
        case "doublemenu":
          html.removeAttribute("data-nav-style");
          if (html.getAttribute("data-toggled") === "double-menu-open") {
            html.setAttribute("data-toggled", "double-menu-close");
            if (document.querySelector(".slide-menu")) {
              let slidemenu = document.querySelectorAll(".slide-menu");
              slidemenu.forEach((e) => {
                if (e.classList.contains("double-menu-active")) {
                  e.classList.remove("double-menu-active");
                }
              });
            }
          } else {
            let sidemenu = document.querySelector(".side-menu__item.active");
            if (sidemenu) {
              html.setAttribute("data-toggled", "double-menu-open");
              if (sidemenu.nextElementSibling) {
                sidemenu.nextElementSibling.classList.add("double-menu-active");
              } else {
                document
                  .querySelector("html")
                  .setAttribute("data-toggled", "double-menu-close");
              }
            }
          }

          doublemenu();
          break;
        // detached
        case "detached":
          if (html.getAttribute("data-toggled") === "detached-close") {
            html.removeAttribute("data-toggled", "detached-close");
            sidebar.removeEventListener("mouseenter", mouseEntered);
            sidebar.removeEventListener("mouseleave", mouseLeave);
          } else {
            html.setAttribute("data-toggled", "detached-close");
            if (window.innerWidth >= 992) {
              sidebar.addEventListener("mouseenter", mouseEntered);
              sidebar.addEventListener("mouseleave", mouseLeave);
            } else {
              sidebar.removeEventListener("mouseenter", mouseEntered);
              sidebar.removeEventListener("mouseleave", mouseLeave);
            }
          }
          break;
        // default
        case "default":
          iconOverayFn();
          html.removeAttribute("data-toggled");
          break;
      }
      }
      let menuclickStyle = html.getAttribute("data-nav-style");
      switch (menuclickStyle) {
        case "menu-click":
          if (html.getAttribute("data-toggled") === "menu-click-closed") {
            html.removeAttribute("data-toggled");
            setNavActive();
            keepActiveSidebarSubmenusOpen();
          } else {
            closeOpenNvqfSidebarSubmenus();
            html.setAttribute("data-toggled", "menu-click-closed");
          }
          break;
        case "menu-hover":
          if (html.getAttribute("data-toggled") === "menu-hover-closed") {
            html.removeAttribute("data-toggled");
            setNavActive();
            keepActiveSidebarSubmenusOpen();
          } else {
            html.setAttribute("data-toggled", "menu-hover-closed");
            clearNavDropdown();
          }
          break;
        case "icon-click":
          if (html.getAttribute("data-toggled") === "icon-click-closed") {
            html.removeAttribute("data-toggled");
            setNavActive();
            keepActiveSidebarSubmenusOpen();
          } else {
            closeOpenNvqfSidebarSubmenus();
            html.setAttribute("data-toggled", "icon-click-closed");
          }
          break;
        case "icon-hover":
          if (html.getAttribute("data-toggled") === "icon-hover-closed") {
            html.removeAttribute("data-toggled");
            setNavActive();
            keepActiveSidebarSubmenusOpen();
          } else {
            html.setAttribute("data-toggled", "icon-hover-closed");
            clearNavDropdown();
          }
          break;
        //for making any horizontal style as default
        default:
      }
    }
  } else {
    if (html.getAttribute("data-toggled") === "close") {
      html.setAttribute("data-toggled", "open");
      let i = document.createElement("div");
      i.id = "responsive-overlay";
      setTimeout(() => {
        if (
          document.querySelector("html").getAttribute("data-toggled") == "open"
        ) {
          const ov = document.querySelector("#responsive-overlay");
          if (ov) {
            ov.classList.add("active");
            ov.addEventListener(
              "click",
              () => {
                ov.classList.remove("active");
                menuClose();
              },
              { once: true }
            );
          }
        }
        if (!window.__nvqfOverlayResizeBound) {
          window.__nvqfOverlayResizeBound = true;
          window.addEventListener("resize", function nvqfOverlayResizeToDesktop() {
            if (window.innerWidth >= 992) {
              const ov = document.querySelector("#responsive-overlay");
              if (ov) {
                ov.classList.remove("active");
              }
            }
          });
        }
      }, 100);
    } else {
      html.setAttribute("data-toggled", "close");
    }
  }
  if (!isNvqfDesktopRailNav()) {
    requestAnimationFrame(() => {
      syncNvqfSidebarFooterToggle();
    });
  }
}

function isNvqfDesktopRailNav() {
  const html = document.documentElement;
  return (
    window.innerWidth >= 992 &&
    html.getAttribute("data-nav-layout") === "vertical" &&
    ["icon-click", "menu-click", "icon-hover", "menu-hover"].includes(
      html.getAttribute("data-nav-style") || ""
    )
  );
}

function closeOpenNvqfSidebarSubmenus() {
  document.querySelectorAll(".slide.has-sub.open").forEach((slide) => {
    slide.classList.remove("open");
  });
  document.querySelectorAll(".slide-menu").forEach((menu) => {
    menu.style.display = "none";
  });
}

function finalizeNvqfSidebarTransition() {
  nvqfSidebarTransitionLock = false;
  document.documentElement.classList.remove("nvqf-sidebar-transitioning");
  syncNvqfSidebarFooterToggle();
}

function beginNvqfSidebarTransition() {
  if (!isNvqfDesktopRailNav()) {
    return;
  }

  nvqfSidebarTransitionLock = true;
  const html = document.documentElement;
  const rail = document.querySelector(".app-sidebar.nvqf-sidebar");
  html.classList.add("nvqf-sidebar-transitioning");

  if (!rail) {
    finalizeNvqfSidebarTransition();
    return;
  }

  let finished = false;
  const finish = () => {
    if (finished) {
      return;
    }
    finished = true;
    rail.removeEventListener("transitionend", onTransitionEnd);
    finalizeNvqfSidebarTransition();
  };
  const onTransitionEnd = (event) => {
    if (event.target === rail && event.propertyName === "width") {
      finish();
    }
  };

  rail.addEventListener("transitionend", onTransitionEnd);
  window.setTimeout(finish, NVQF_SIDEBAR_TRANSITION_MS + 50);
}

function applyNvqfSidebarRailFromStorage() {
  const html = document.documentElement;
  if (window.innerWidth < 992) {
    return;
  }
  let v;
  try {
    v = localStorage.getItem(NVQF_SIDEBAR_RAIL_KEY);
  } catch (e) {
    return;
  }
  if (v !== "1") {
    return;
  }
  const style = html.getAttribute("data-nav-style");
  const map = {
    "icon-click": "icon-click-closed",
    "menu-click": "menu-click-closed",
    "icon-hover": "icon-hover-closed",
    "menu-hover": "menu-hover-closed",
  };
  const attr = map[style];
  if (attr) {
    html.setAttribute("data-toggled", attr);
  }
}

function persistNvqfSidebarRailPreference() {
  if (!nvqfSidebarRailPreferenceReady) {
    return;
  }
  const html = document.documentElement;
  if (window.innerWidth < 992) {
    return;
  }
  const t = html.getAttribute("data-toggled");
  const collapsed =
    t === "menu-click-closed" ||
    t === "icon-click-closed" ||
    t === "menu-hover-closed" ||
    t === "icon-hover-closed";
  try {
    localStorage.setItem(NVQF_SIDEBAR_RAIL_KEY, collapsed ? "1" : "0");
  } catch (e) {
    /* private mode */
  }
}

function syncNvqfSidebarFooterToggle() {
  const btn = document.querySelector(".nvqf-sidebar-collapse-btn");
  const html = document.documentElement;
  if (!btn) {
    syncNvqfSidebarCollapsedTooltips();
    return;
  }
  let collapsed = false;
  if (window.innerWidth < 992) {
    collapsed = html.getAttribute("data-toggled") === "close";
  } else {
    const t = html.getAttribute("data-toggled");
    collapsed =
      t === "menu-click-closed" ||
      t === "icon-click-closed" ||
      t === "menu-hover-closed" ||
      t === "icon-hover-closed";
  }
  const exp = btn.querySelector(".nvqf-sidebar-collapse-icon--expanded");
  const clp = btn.querySelector(".nvqf-sidebar-collapse-icon--collapsed");
  if (exp && clp) {
    exp.classList.toggle("hidden", collapsed);
    clp.classList.toggle("hidden", !collapsed);
  }
  const title = collapsed ? "Show more information" : "Show less information";
  btn.setAttribute("title", title);
  btn.setAttribute("aria-label", title);
  persistNvqfSidebarRailPreference();
  syncNvqfSidebarCollapsedTooltips();
}

function isNvqfSidebarRailCollapsed() {
  if (window.innerWidth < 992) {
    return false;
  }
  const t = document.documentElement.getAttribute("data-toggled");
  if (
    t === "menu-click-closed" ||
    t === "icon-click-closed" ||
    t === "menu-hover-closed" ||
    t === "icon-hover-closed"
  ) {
    return true;
  }
  const rail = document.querySelector(".app-sidebar.nvqf-sidebar");
  if (rail) {
    const w = rail.getBoundingClientRect().width;
    return w > 0 && w <= 96;
  }
  return false;
}

function ensureNvqfSidebarTooltip() {
  if (!nvqfSidebarTooltipEl) {
    nvqfSidebarTooltipEl = document.createElement("div");
    nvqfSidebarTooltipEl.className = "nvqf-sidebar-menu-tooltip";
    nvqfSidebarTooltipEl.setAttribute("role", "tooltip");
    nvqfSidebarTooltipEl.setAttribute("aria-hidden", "true");
    document.body.appendChild(nvqfSidebarTooltipEl);
  }
  return nvqfSidebarTooltipEl;
}

function hideNvqfSidebarTooltip() {
  if (!nvqfSidebarTooltipEl) {
    return;
  }
  nvqfSidebarTooltipEl.classList.remove("is-visible");
  nvqfSidebarTooltipEl.setAttribute("aria-hidden", "true");
}

function showNvqfSidebarTooltip(anchor, label) {
  const tip = ensureNvqfSidebarTooltip();
  tip.textContent = label;
  tip.classList.add("is-visible");
  tip.setAttribute("aria-hidden", "false");
  const rect = anchor.getBoundingClientRect();
  const top = rect.top + rect.height / 2;
  const left = rect.right + 10;
  tip.style.top = `${Math.max(8, top)}px`;
  tip.style.left = `${left}px`;
  tip.style.transform = "translateY(-50%)";
}

function bindNvqfSidebarTooltip(item) {
  if (nvqfSidebarTooltipBound.has(item)) {
    return;
  }
  const labelEl = item.querySelector(".side-menu__label");
  if (!labelEl) {
    return;
  }
  const label = labelEl.textContent.trim();
  if (!label) {
    return;
  }

  nvqfSidebarTooltipBound.add(item);
  item.addEventListener("mouseenter", () => {
    if (!isNvqfSidebarRailCollapsed()) {
      return;
    }
    showNvqfSidebarTooltip(item, label);
  });
  item.addEventListener("mouseleave", hideNvqfSidebarTooltip);
  item.addEventListener("focus", () => {
    if (!isNvqfSidebarRailCollapsed()) {
      return;
    }
    showNvqfSidebarTooltip(item, label);
  });
  item.addEventListener("blur", hideNvqfSidebarTooltip);
}

function initNvqfSidebarCollapsedTooltips() {
  const sidebar = document.querySelector(".app-sidebar.nvqf-sidebar");
  if (!sidebar) {
    return;
  }

  sidebar
    .querySelectorAll(".main-menu .side-menu__item")
    .forEach((item) => {
      const labelEl = item.querySelector(".side-menu__label");
      if (labelEl) {
        const label = labelEl.textContent.trim();
        if (label) {
          item.setAttribute("data-nav-label", label);
        }
      }
      bindNvqfSidebarTooltip(item);
    });

  if (!nvqfSidebarTooltipDelegationBound) {
    nvqfSidebarTooltipDelegationBound = true;
    sidebar.addEventListener("mouseover", (event) => {
      const item = event.target.closest(".main-menu .side-menu__item");
      if (!item || !sidebar.contains(item)) {
        return;
      }
      if (!isNvqfSidebarRailCollapsed()) {
        hideNvqfSidebarTooltip();
        return;
      }
      const label =
        item.getAttribute("data-nav-label") ||
        item.querySelector(".side-menu__label")?.textContent.trim();
      if (label) {
        showNvqfSidebarTooltip(item, label);
      }
    });
    sidebar.addEventListener("mouseleave", (event) => {
      if (!event.relatedTarget || !sidebar.contains(event.relatedTarget)) {
        hideNvqfSidebarTooltip();
      }
    });
    const scrollEl = sidebar.querySelector("#sidebar-scroll");
    if (scrollEl) {
      scrollEl.addEventListener("scroll", hideNvqfSidebarTooltip, {
        passive: true,
      });
    }
  }

  if (!isNvqfSidebarRailCollapsed()) {
    hideNvqfSidebarTooltip();
  }
}

function syncNvqfSidebarCollapsedTooltips() {
  initNvqfSidebarCollapsedTooltips();
  if (!isNvqfSidebarRailCollapsed()) {
    hideNvqfSidebarTooltip();
  }
}

function scheduleNvqfSidebarCollapsedTooltips() {
  syncNvqfSidebarCollapsedTooltips();
  requestAnimationFrame(syncNvqfSidebarCollapsedTooltips);
}

if (typeof document !== "undefined") {
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", scheduleNvqfSidebarCollapsedTooltips);
  } else {
    scheduleNvqfSidebarCollapsedTooltips();
  }
  document.addEventListener("livewire:navigated", () => {
    scheduleNvqfSidebarCollapsedTooltips();
    // Fresh page context — allow Organization to auto-open again for the active route.
    document.querySelectorAll(".slide.has-sub[data-nvqf-user-collapsed]").forEach((slide) => {
      slide.removeAttribute("data-nvqf-user-collapsed");
    });
    // Re-open Organization (and other active parents) after Livewire/Filament navigates.
    setTimeout(() => {
      setNavActive();
      keepActiveSidebarSubmenusOpen();
    }, 0);
  });
}

function mouseEntered() {
  let html = document.querySelector("html");
  html.setAttribute("data-icon-overlay", "open");
}
function mouseLeave() {
  let html = document.querySelector("html");
  html.removeAttribute("data-icon-overlay");
}
function icontextOpen() {
  let html = document.querySelector("html");
  html.setAttribute("data-icon-text", "open");
}
function icontextClose() {
  let html = document.querySelector("html");
  html.removeAttribute("data-icon-text");
}
export function closedSidemenuFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-layout", "vertical");
  html.setAttribute("data-vertical-style", "closed");
  html.removeAttribute("data-nav-style", "");
  toggleSidemenu();
}
export function detachedFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-layout", "vertical");
  html.setAttribute("data-vertical-style", "detached");
  html.setAttribute("data-header-position", "fixed");
  html.removeAttribute("data-nav-style", "");
  toggleSidemenu();
}
export function iconTextFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-layout", "vertical");
  html.setAttribute("data-vertical-style", "icontext");
  html.removeAttribute("data-nav-style", "");
  toggleSidemenu();
}
export function iconOverayFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-layout", "vertical");
  html.setAttribute("data-vertical-style", "overlay");
  html.removeAttribute("data-nav-style", "");
  toggleSidemenu();
  setNavActive();
}
export function doubletFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-layout", "vertical");
  html.setAttribute("data-vertical-style", "doublemenu");
  html.removeAttribute("data-nav-style", "");
  toggleSidemenu();

  const menuSlideItem = document.querySelectorAll(
    ".main-menu > li > .side-menu__item"
  );

  // Create the tooltip element
  const tooltip = document.createElement("div");
  tooltip.className = "custome-tooltip";
  // tooltip.textContent = "This is a tooltip";

  // Set the CSS properties of the tooltip element
  tooltip.style.setProperty("position", "fixed");
  tooltip.style.setProperty("display", "none");
  tooltip.style.setProperty("padding", "0.5rem");
  tooltip.style.setProperty("font-weight", "500");
  tooltip.style.setProperty("font-size", "0.75rem");
  tooltip.style.setProperty("background-color", "rgb(15, 23 ,42)");
  tooltip.style.setProperty("color", "rgb(255, 255 ,255)");
  tooltip.style.setProperty("margin-inline-start", "135px");
  tooltip.style.setProperty("border-radius", "0.25rem");
  tooltip.style.setProperty("z-index", "99");
}
export function menuClickFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-style", "menu-click");
  html.removeAttribute("data-hor-style");
  html.removeAttribute("data-vertical-style");

  toggleSidemenu();
  if (html.getAttribute("data-nav-layout") === "vertical") {
    setNavActive();
  }
}
export function menuhoverFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-style", "menu-hover");
  html.removeAttribute("data-hor-style");
  html.removeAttribute("data-vertical-style");

  let hasSub = document.querySelectorAll(".slide.has-sub");
  hasSub.forEach((e) => {
    e.addEventListener("mouseenter", HoverToggleInnerMenuFn);
    e.addEventListener("mouseleave", HoverToggleInnerMenuRemoveForceFn);
  });
  toggleSidemenu();
  if (html.getAttribute("data-toggled") === "menu-hover-closed") {
    clearNavDropdown();
  }
}
export function iconClickFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-style", "icon-click");
  toggleSidemenu();
  if (html.getAttribute("data-nav-layout") === "vertical") {
    setNavActive();
  }
}
export function iconHoverFn() {
  let html = document.querySelector("html");
  html.setAttribute("data-nav-style", "icon-hover");
  toggleSidemenu();
  clearNavDropdown();
}
export function setNavActive() {
  const currentUrl = new URL(window.location.href);
  const currentPath = (currentUrl.pathname || "/").replace(/\/+$/, "") || "/";
  const sidemenuItems = document.querySelectorAll(".side-menu__item");

  /** @type {{ el: Element, linkUrl: URL, linkPath: string, hasQuery: boolean }[]} */
  const parsed = [];

  sidemenuItems.forEach((e) => {
    const href = e.getAttribute("href");
    if (!href || href.startsWith("javascript:") || href === "#") {
      return;
    }

    try {
      const linkUrl = new URL(href, window.location.origin);
      const linkPath = linkUrl.pathname.replace(/\/+$/, "") || "/";
      parsed.push({
        el: e,
        linkUrl,
        linkPath,
        hasQuery: [...linkUrl.searchParams.keys()].length > 0,
      });
    } catch (err) {
      // ignore invalid hrefs
    }
  });

  const linkQueryMatchesCurrent = (linkUrl) =>
    [...linkUrl.searchParams].every(
      ([key, value]) => currentUrl.searchParams.get(key) === value
    );

  // Drop prior active state on these items so query siblings (Employee vs House vs Medical) stay exclusive.
  parsed.forEach(({ el }) => {
    el.classList.remove("active");
    if (el.parentElement?.classList.contains("slide")) {
      el.parentElement.classList.remove("active");
    }
  });

  parsed.forEach(({ el, linkUrl, linkPath, hasQuery }) => {
    // Exact match or nested route under this menu item (e.g. /admin/wings/12/edit).
    const pathMatch =
      currentPath === linkPath ||
      (linkPath !== "/" && currentPath.startsWith(linkPath + "/"));

    if (!pathMatch) {
      return;
    }

    // Same pathname can have sibling items distinguished by query (?focus=...).
    // Links with query must match those params; bare links yield when a query sibling matches.
    let isMatch = false;
    if (hasQuery) {
      isMatch = linkQueryMatchesCurrent(linkUrl);
    } else {
      const siblingTakesPrecedence = parsed.some(
        (other) =>
          other.hasQuery &&
          other.linkPath === linkPath &&
          linkQueryMatchesCurrent(other.linkUrl)
      );
      isMatch = !siblingTakesPrecedence;
    }

    if (!isMatch) {
      return;
    }

    el.classList.add("active");
    if (el.parentElement) {
      el.parentElement.classList.add("active");
    }

    // Walk up and keep every parent submenu open (Organization → Wings, etc.).
    let node = el.parentElement;
    while (node && !node.classList.contains("main-menu")) {
      if (node.classList.contains("has-sub")) {
        node.classList.add("open", "active");
        const trigger = node.querySelector(":scope > .side-menu__item");
        if (trigger) {
          trigger.classList.add("active");
        }
        const submenu = node.querySelector(":scope > .slide-menu");
        if (submenu) {
          submenu.style.display = "block";
        }
      }
      if (node.classList.contains("slide-menu")) {
        node.classList.add("active");
        node.style.display = "block";
        const prev = node.previousElementSibling;
        if (prev) {
          prev.classList.add("active");
        }
      }
      node = node.parentElement;
    }
  });

  keepActiveSidebarSubmenusOpen();
}

/**
 * Open has-sub parents that have an active child (boot / Livewire navigate restore).
 * Same idea as registration_sys setNavActive — does not lock the menu open after the user toggles it.
 */
export function keepActiveSidebarSubmenusOpen() {
  document.querySelectorAll(".main-menu > .slide.has-sub").forEach((slide) => {
    // User explicitly collapsed this parent — do not force it back open.
    if (slide.getAttribute("data-nvqf-user-collapsed") === "1") {
      return;
    }

    const hasActiveChild = !!slide.querySelector(
      ":scope > .slide-menu .slide.active, :scope > .slide-menu .side-menu__item.active"
    );

    if (!hasActiveChild) {
      return;
    }

    slide.classList.add("open", "active");
    const trigger = slide.querySelector(":scope > .side-menu__item");
    if (trigger) {
      trigger.classList.add("active");
      trigger.setAttribute("aria-expanded", "true");
    }
    const menu = slide.querySelector(":scope > .slide-menu");
    if (menu) {
      menu.style.display = "block";
    }
  });
}

let element = document.querySelector(".slide.has-sub.open.active")
if (element && document.querySelector(".child3 .side-menu__item.active")) {
  element.closest('ul.slide-menu').style.display = "block"
  element.closest('ul.slide-menu').closest('li.slide.has-sub').classList.add('open')
  element.closest('ul.slide-menu').closest('li.slide.has-sub').querySelector('.side-menu__item').classList.add('active')
  element.closest('ul.slide-menu').closest('li.slide.has-sub').querySelector('.child2 .has-sub.active')?.classList.add("open")
}
document.querySelector(".slide.has-sub.active .slide.has-sub.active")?.classList.add("open")
keepActiveSidebarSubmenusOpen();
export function clearNavDropdown() {
  let sidemenus = document.querySelectorAll("ul.slide-menu");
  sidemenus.forEach((e) => {
    let parent = e.closest("ul");
    if (parent) {
      let hasParent = parent.closest("ul.main-menu");
      let guard = 0;
      while (hasParent && parent && guard++ < 64) {
        parent.classList.add("active");
        slideUp(parent);
        const next =
          parent.parentElement && parent.parentElement.closest
            ? parent.parentElement.closest("ul")
            : null;
        parent = next;
        if (!parent) {
          break;
        }
        const parentNotMain = parent.closest("ul:not(.main-menu)");
        if (!parentNotMain) {
          break;
        }
        hasParent = parent.closest("ul.main-menu");
      }
    }
  });
}
function switcherArrowFn() {
  let slideLeft = document.querySelector(".slide-left");
  let slideRight = document.querySelector(".slide-right");
  if (!slideLeft || !slideRight) {
    return;
  }

  // used to remove is-expanded class and remove class on clicking arrow buttons
  function slideClick() {
    const menuRoot =
      document.querySelector("#sidebar .main-menu") ||
      document.querySelector(".app-sidebar .main-menu") ||
      document.querySelector(".main-menu");
    if (!menuRoot) {
      return;
    }
    menuRoot.querySelectorAll(".slide").forEach((element) => {
      if (element.classList.contains("is-expanded")) {
        element.classList.remove("is-expanded");
      }
    });
    menuRoot.querySelectorAll(".slide-menu").forEach((element) => {
      if (element.classList.contains("open")) {
        element.classList.remove("open");
        element.style.display = "none";
      }
    });
  }

  checkHoriMenu();

  function verticalMenuHasNoHorizontalOverflow(menuNav, mainContainer1) {
    const html = document.documentElement;
    if (html.getAttribute("data-nav-layout") !== "vertical") {
      return false;
    }
    return menuNav.scrollWidth <= mainContainer1.offsetWidth;
  }

  slideLeft.addEventListener("click", () => {
    if (window.innerWidth >= 992 && isVerticalSidebarCollapsed()) {
      return;
    }
    let menuNav = document.querySelector(".main-menu");
    let mainContainer1 = document.querySelector(".main-sidebar");
    if (!menuNav || !mainContainer1) {
      return;
    }
    if (verticalMenuHasNoHorizontalOverflow(menuNav, mainContainer1)) {
      return;
    }
    let marginLeftValue = Math.ceil(
      parseCssPx(window.getComputedStyle(menuNav).marginLeft)
    );
    let marginRightValue = Math.ceil(
      parseCssPx(window.getComputedStyle(menuNav).marginRight)
    );
    let mainContainer1Width = mainContainer1.offsetWidth;
    if (menuNav.scrollWidth > mainContainer1.offsetWidth) {
      if (!(document.querySelector("html").getAttribute("dir") === "rtl")) {
        if (
          marginLeftValue < 0 &&
          !(Math.abs(marginLeftValue) < mainContainer1Width)
        ) {
          menuNav.style.marginRight = "0px";
          const nextLeft =
            parseCssPx(menuNav.style.marginLeft) + Math.abs(mainContainer1Width);
          menuNav.style.marginLeft = Number.isFinite(nextLeft) ? nextLeft + "px" : "0px";
          slideRight.classList.remove("hidden");
        } else if (marginLeftValue >= 0) {
          menuNav.style.marginLeft = "0px";
          slideLeft.classList.add("hidden");
          slideRight.classList.remove("hidden");
        } else {
          menuNav.style.marginLeft = "0px";
          slideLeft.classList.add("hidden");
          slideRight.classList.remove("hidden");
        }
      } else {
        if (
          marginRightValue < 0 &&
          !(Math.abs(marginRightValue) < mainContainer1Width)
        ) {
          menuNav.style.marginLeft = "0px";
          const nextRight =
            parseCssPx(menuNav.style.marginRight) + Math.abs(mainContainer1Width);
          menuNav.style.marginRight = Number.isFinite(nextRight)
            ? nextRight + "px"
            : "0px";
          slideRight.classList.remove("hidden");
        } else if (marginRightValue >= 0) {
          menuNav.style.marginRight = "0px";
          slideLeft.classList.add("hidden");
          slideRight.classList.remove("hidden");
        } else {
          menuNav.style.marginRight = "0px";
          slideLeft.classList.add("hidden");
          slideRight.classList.remove("hidden");
        }
      }
    } else {
      menuNav.style.marginLeft = "0px";
      menuNav.style.marginRight = "0px";
      slideLeft.classList.add("hidden");
    }

    let element = document.querySelector(".main-menu > .slide.open");
    let element1 = document.querySelector(".main-menu > .slide.open >ul");
    if (element) {
      element.classList.remove("open");
    }
    if (element1) {
      element1.style.display = "none";
    }

    slideClick();
    return;
    //
  });
  slideRight.addEventListener("click", () => {
    if (window.innerWidth >= 992 && isVerticalSidebarCollapsed()) {
      return;
    }
    let menuNav = document.querySelector(".main-menu");
    let mainContainer1 = document.querySelector(".main-sidebar");
    if (!menuNav || !mainContainer1) {
      return;
    }
    if (verticalMenuHasNoHorizontalOverflow(menuNav, mainContainer1)) {
      return;
    }
    let marginLeftValue = Math.ceil(
      parseCssPx(window.getComputedStyle(menuNav).marginLeft)
    );
    let marginRightValue = Math.ceil(
      parseCssPx(window.getComputedStyle(menuNav).marginRight)
    );
    let check = menuNav.scrollWidth - mainContainer1.offsetWidth;
    let mainContainer1Width = mainContainer1.offsetWidth;

    if (menuNav.scrollWidth > mainContainer1.offsetWidth) {
      if (!(document.querySelector("html").getAttribute("dir") === "rtl")) {
        if (Math.abs(check) > Math.abs(marginLeftValue)) {
          menuNav.style.marginRight = "0px";
          if (
            !(Math.abs(check) > Math.abs(marginLeftValue) + mainContainer1Width)
          ) {
            mainContainer1Width = Math.abs(check) - Math.abs(marginLeftValue);
            slideRight.classList.add("hidden");
          }
          const nextLeft =
            parseCssPx(menuNav.style.marginLeft) - Math.abs(mainContainer1Width);
          menuNav.style.marginLeft = Number.isFinite(nextLeft)
            ? nextLeft + "px"
            : "0px";
          slideLeft.classList.remove("hidden");
        }
      } else {
        if (Math.abs(check) > Math.abs(marginRightValue)) {
          menuNav.style.marginLeft = "0px";
          if (
            !(
              Math.abs(check) >
              Math.abs(marginRightValue) + mainContainer1Width
            )
          ) {
            mainContainer1Width = Math.abs(check) - Math.abs(marginRightValue);
            slideRight.classList.add("hidden");
          }
          const nextRight =
            parseCssPx(menuNav.style.marginRight) - Math.abs(mainContainer1Width);
          menuNav.style.marginRight = Number.isFinite(nextRight)
            ? nextRight + "px"
            : "0px";
          slideLeft.classList.remove("hidden");
        }
      }
    }

    let element = document.querySelector(".main-menu > .slide.open");
    let element1 = document.querySelector(".main-menu > .slide.open >ul");
    if (element) {
      element.classList.remove("open");
    }
    if (element1) {
      element1.style.display = "none";
    }

    slideClick();
    return;
  });
}
export function checkHoriMenu() {
  let menuNav = document.querySelector(".main-menu");
  let mainContainer1 = document.querySelector(".main-sidebar");
  let slideLeft = document.querySelector(".slide-left");
  let slideRight = document.querySelector(".slide-right");
  if (!menuNav || !mainContainer1 || !slideLeft || !slideRight) {
    return;
  }
  if (
    document.documentElement.getAttribute("data-nav-layout") === "vertical" &&
    window.innerWidth >= 992 &&
    isVerticalSidebarCollapsed()
  ) {
    menuNav.style.marginLeft = "0px";
    menuNav.style.marginRight = "0px";
    slideLeft.classList.add("hidden");
    slideRight.classList.add("hidden");
    return;
  }
  let marginLeftValue = Math.ceil(
    parseCssPx(window.getComputedStyle(menuNav).marginLeft)
  );
  let marginRightValue = Math.ceil(
    parseCssPx(window.getComputedStyle(menuNav).marginRight)
  );
  let check = menuNav.scrollWidth - mainContainer1.offsetWidth;
  // Show/Hide the arrows
  if (menuNav.scrollWidth > mainContainer1.offsetWidth) {
    slideRight.classList.remove("hidden");
    slideLeft.classList.add("hidden");
  } else {
    slideRight.classList.add("hidden");
    slideLeft.classList.add("hidden");
    menuNav.style.marginLeft = "0px";
    menuNav.style.marginRight = "0px";
  }
  if (
    document.querySelector("html").getAttribute("data-nav-layout") ===
    "horizontal" &&
    window.innerWidth > 992
  ) {
    let activeMenus = document.querySelectorAll(".slide.has-sub.open > ul");
    activeMenus.forEach((e) => {
      let target = e;
      let html = document.documentElement;

      const listItem = target.closest("li");
      // Get the position of the clicked element
      var dropdownRect = listItem.getBoundingClientRect();
      var dropdownWidth = target.getBoundingClientRect().width;

      // Calculate the right edge position
      var rightEdge = dropdownRect.right + dropdownWidth;
      var leftEdge = dropdownRect.left - dropdownWidth;

      if (html.getAttribute("dir") == "rtl") {
        
        // Check if moving out to the right
        if (e.classList.contains("child1")) {
          if (dropdownRect.left < 0) {
            clearNavDropdown();
          }
        }
        if (leftEdge < 0) {
          target.classList.add('force-left');
        } else {
          if (listItem.closest('ul').classList.contains('force-left') && rightEdge < window.innerWidth) {
            target.classList.add('force-left');
          } else {
            // Reset classes and position if not moving out
            target.classList.remove('force-left');
          }
        }
      } else {
        // Check if moving out to the right
        if (e.classList.contains("child1")) {
          if (dropdownRect.right > window.innerWidth) {
            clearNavDropdown();
          }
        }
        if (rightEdge > window.innerWidth) {
          target.classList.add('force-left');
        } else {
          if (listItem.closest('ul').classList.contains('force-left') && leftEdge > 0) {
            target.classList.add('force-left');
          }
          // Check if moving out to the left
          else if (leftEdge < 0) {
            target.classList.remove('force-left');
          } else {
            // Reset classes and position if not moving out
            target.classList.remove('force-left');
          }
        }
      }
    });
    let leftForceItem = document.querySelector(
      ".slide-menu.active.force-left"
    );
    if (leftForceItem) {
      if (document.querySelector("html").getAttribute("dir") != "rtl") {
        let check =
          leftForceItem.getBoundingClientRect().right;
        if (check < innerWidth) {
          leftForceItem.classList.remove("force-left");
        }
        else if (leftForceItem.getBoundingClientRect().left < 0) {
          if (
            (document.documentElement.getAttribute("data-nav-style") == "menu-hover" ||
              document.documentElement.getAttribute("data-nav-style") == "icon-hover") ||
            window.innerWidth > 992
          ) {
            leftForceItem.classList.remove("force-left");
          }
        }
      } else {
        let check =
          leftForceItem.getBoundingClientRect().left -
          leftForceItem.parentElement.closest(".slide-menu")?.clientWidth -
          leftForceItem.getBoundingClientRect().width;
        if (check > 0) {
          if (
            (document.documentElement.getAttribute("data-nav-style") == "menu-hover" ||
              document.documentElement.getAttribute("data-nav-style") == "icon-hover") ||
            window.innerWidth > 992
          ) {
            leftForceItem.classList.remove("force-left");
          }
        }
      }
    }

    let elements = document.querySelectorAll(".main-menu .has-sub ul");
    elements.forEach((e) => {
      if (isElementVisible(e)) {
        let ele = e.getBoundingClientRect();
        if (document.documentElement.getAttribute("dir") == "rtl") {
          if (ele.left < 0) {
            if (e.classList.contains("child1")) {
              e.classList.remove("force-left");
            } else {
              e.classList.add("force-left");
            }
          }
        } else {
          if (ele.right > innerWidth) {
            if (e.classList.contains("child1")) {
              e.classList.remove("force-left");
            } else {
              e.classList.add("force-left");
            }
          }
        }
      }
    });
  }
  if (!(document.querySelector("html").getAttribute("dir") === "rtl")) {
    // LTR check the width and adjust the menu in screen
    if (menuNav.scrollWidth > mainContainer1.offsetWidth) {
      if (Math.abs(check) < Math.abs(marginLeftValue)) {
        menuNav.style.marginLeft = -check + "px";
        slideLeft.classList.remove("hidden");
        slideRight.classList.add("hidden");
      }
    }
    if (marginLeftValue == 0) {
      slideLeft.classList.add("hidden");
    } else {
      slideLeft.classList.remove("hidden");
    }
  } else {
    // RTL check the width and adjust the menu in screen
    if (menuNav.scrollWidth > mainContainer1.offsetWidth) {
      if (Math.abs(check) < Math.abs(marginRightValue)) {
        menuNav.style.marginRight = -check + "px";
        slideLeft.classList.remove("hidden");
        slideRight.classList.add("hidden");
      }
    }
    if (marginRightValue == 0) {
      slideLeft.classList.add("hidden");
    } else {
      slideLeft.classList.remove("hidden");
    }
  }
  if (marginLeftValue != 0 || marginRightValue != 0) {
    slideLeft.classList.remove("hidden");
  }
}
function isElementVisible(element) {
  const computedStyle = window.getComputedStyle(element);
  return computedStyle.display != "none";
}
function HoverToggleInnerMenuRemoveForceFn(event) {
  let element = event.currentTarget;
  let target = element.querySelector("ul");
  target.classList.remove("force-left");
}
//
function HoverToggleInnerMenuFn(event) {
  let html = document.documentElement;
  let element = event.currentTarget;
  let target = element.querySelector("ul");
  if (element &&html.getAttribute("data-nav-layout") == "horizontal" && (html.getAttribute("data-nav-style") == "menu-hover" || html.getAttribute("data-nav-style") == "icon-hover")) {
    const listItem = element.closest("li");
    // Get the position of the clicked element
    var dropdownRect = listItem.getBoundingClientRect();
    var dropdownWidth = target.getBoundingClientRect().width;

    // Calculate the right edge position
    var rightEdge = dropdownRect.right + dropdownWidth;
    var leftEdge = dropdownRect.left - dropdownWidth;

    if (html.getAttribute("dir") == "rtl") {
      if (leftEdge < 0) {
        target.classList.add('force-left');
      } else {
        if (listItem.closest('ul').classList.contains('force-left') && rightEdge < window.innerWidth) {
          target.classList.add('force-left');
        } else {
          // Reset classes and position if not moving out
          target.classList.remove('force-left');
        }
      }
    } else {
      // Check if moving out to the right
      if (rightEdge > window.innerWidth) {
        target.classList.add('force-left');
      } else {
        if (listItem.closest('ul').classList.contains('force-left') && leftEdge > 0) {
          target.classList.add('force-left');
        }
        // Check if moving out to the left
        else if (leftEdge < 0) {
          target.classList.remove('force-left');
        } else {
          // Reset classes and position if not moving out
          target.classList.remove('force-left');
        }
      }
    }
  }
}

["switcher-icon-click", "switcher-icon-hover", "switcher-horizontal"].map(
  (element) => {
    if (document.getElementById(element)) {
      document.getElementById(element).addEventListener("click", () => {
        let menuNav = document.querySelector(".main-menu");
        let mainContainer1 = document.querySelector(".main-sidebar");
        setTimeout(() => {
          if (menuNav.offsetWidth > mainContainer1.offsetWidth) {
            document.getElementById("slide-right").classList.remove("hidden");
          } else {
            document.getElementById("slide-right").classList.add("hidden");
          }
        }, 100);
      });
    }
  }
);

// double-menu click toggle start
function doublemenu() {
  if (window.innerWidth >= 992) {
    let html = document.querySelector("html");
    let sidemenulink = document.querySelectorAll(
      ".main-menu > li > .side-menu__item"
    );
    sidemenulink.forEach((ele) => {
      ele.addEventListener("click", doubleClickFn);
    });
  }
}
function doubleClickFn() {
  var $this = this;
  let html = document.querySelector("html");
  var checkElement = $this.nextElementSibling;
  if (checkElement) {
    if (!checkElement.classList.contains("double-menu-active")) {
      if (document.querySelector(".slide-menu")) {
        let slidemenu = document.querySelectorAll(".slide-menu");
        slidemenu.forEach((e) => {
          if (e.classList.contains("double-menu-active")) {
            e.classList.remove("double-menu-active");
            html.setAttribute("data-toggled", "double-menu-close");
          }
        });
      }
      checkElement.classList.add("double-menu-active");
      html.setAttribute("data-toggled", "double-menu-open");
    }
  }
}
// double-menu click toggle end

window.addEventListener("pagehide", () => {
  let mainContent = document.querySelector(".main-content");
  if (mainContent) {
    mainContent.removeEventListener("click", clearNavDropdown);
  }
  window.removeEventListener("resize", ResizeMenu);
  let sidemenulink = document.querySelectorAll(
    ".main-menu li > .side-menu__item"
  );
  if (sidemenulink) {
    sidemenulink.forEach((ele) =>
      ele.removeEventListener("click", doubleClickFn)
    );
  }
});

// for menu scroll to top active page
let customScrollTop = () => {
  document.querySelectorAll(".side-menu__item").forEach((ele) => {
    if (ele.classList.contains("active")) {
      let elemRect = ele.getBoundingClientRect();
      if (
        ele.children[0] &&
        ele.parentElement.classList.contains("has-sub") &&
        elemRect.top > 435
      ) {
        ele.scrollIntoView({ behavior: "smooth" });
      }
    }
  });
};
setTimeout(() => {
  customScrollTop();
}, 300);
// for menu scroll to top active page

// for menu click active close
(function bindMainContentSlideMenuCloser() {
  const main = document.querySelector(".main-content");
  if (!main) {
    return;
  }
  main.addEventListener("click", () => {
    const html = document.documentElement;
    const t = html.getAttribute("data-toggled");
    if (t !== "menu-click-closed" && t !== "icon-click-closed") {
      return;
    }
    document.querySelectorAll(".slide-menu").forEach((ele) => {
      ele.style.display = "none";
    });
  });
})();
// for menu click active close