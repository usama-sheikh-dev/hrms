"use strict";

import {ResizeMenu, toggleSidemenu, closedSidemenuFn, detachedFn, iconTextFn, iconOverayFn,
    doubletFn, menuClickFn, menuhoverFn, iconClickFn, iconHoverFn, 
    setNavActive, clearNavDropdown, 
    checkHoriMenu, } from './defaultmenu'

let mainContent;
(function () {
    let html = document.querySelector('html');
    if (!html) return;
    
    mainContent = document.querySelector('.main-content');
    // mainContent is optional - Filament doesn't have this class

    // Wait for switcher to be available before initializing
    function initSwitcher() {
        const switcher = document.querySelector("#hs-overlay-switcher");
        if (switcher) {
            localStorageBackup2();
            switcherClick();
            checkOptions();
            setTimeout(() => {
                checkOptions();
            }, 1000);
            return true;
        }
        return false;
    }
    
    // Try immediately
    if (!initSwitcher()) {
        // If not available, wait for DOMContentLoaded
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                if (!initSwitcher()) {
                    // Retry after a delay
                    setTimeout(initSwitcher, 500);
                }
            });
        } else {
            // DOM already loaded, retry after a delay
            setTimeout(function() {
                if (!initSwitcher()) {
                    setTimeout(initSwitcher, 1000);
                }
            }, 100);
        }
    }
})();

// Helper function to safely set checked state
function safeSetChecked(selector, checked) {
    const el = document.querySelector(selector);
    if (el) {
        el.checked = checked;
        return true;
    }
    return false;
}

function switcherClick() {
    // Check if switcher exists first
    const switcher = document.querySelector("#hs-overlay-switcher");
    if (!switcher) {
        console.warn('Switcher not found, skipping initialization');
        return;
    }
    
    let html = document.querySelector('html');
    if (!html) return;
    
    // Use event delegation on the switcher container for better reliability
    // This works even if buttons are added dynamically
    // Store reference to handler so we can remove it later if needed
    switcher._headerChangeHandler = function(e) {
        const target = e.target;
        if (!target || !target.id) return;
        
        // Handle header color changes - apply immediately and force re-apply
        if (target.id === 'switcher-header-light' && target.checked) {
            html.setAttribute('data-header-styles', 'light');
            localStorage.setItem("xintraHeader", 'light');
            // Force multiple re-applications to ensure it sticks
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'light');
            }, 10);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'light');
            }, 50);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'light');
            }, 200);
        } else if (target.id === 'switcher-header-dark' && target.checked) {
            html.setAttribute('data-header-styles', 'dark');
            localStorage.setItem("xintraHeader", 'dark');
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'dark');
            }, 10);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'dark');
            }, 50);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'dark');
            }, 200);
        } else if (target.id === 'switcher-header-primary' && target.checked) {
            html.setAttribute('data-header-styles', 'color');
            localStorage.setItem("xintraHeader", 'color');
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'color');
            }, 10);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'color');
            }, 50);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'color');
            }, 200);
        } else if (target.id === 'switcher-header-gradient' && target.checked) {
            html.setAttribute('data-header-styles', 'gradient');
            localStorage.setItem("xintraHeader", 'gradient');
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'gradient');
            }, 10);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'gradient');
            }, 50);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'gradient');
            }, 200);
        } else if (target.id === 'switcher-header-transparent' && target.checked) {
            html.setAttribute('data-header-styles', 'transparent');
            localStorage.setItem("xintraHeader", 'transparent');
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'transparent');
            }, 10);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'transparent');
            }, 50);
            setTimeout(() => {
                html.setAttribute('data-header-styles', 'transparent');
            }, 200);
        }
    };
    
    switcher.addEventListener('change', switcher._headerChangeHandler, true);
    
    // Query all elements - they might be null if switcher is not fully loaded
    // But we'll add individual listeners only if they exist
    const lightBtn = document.querySelector('#switcher-light-theme');
    const darkBtn = document.querySelector('#switcher-dark-theme');
    const ltrBtn = document.querySelector('#switcher-ltr');
    const rtlBtn = document.querySelector('#switcher-rtl');
    const verticalBtn = document.querySelector('#switcher-vertical');
    const horiBtn = document.querySelector('#switcher-horizontal');
    const boxedBtn = document.querySelector('#switcher-boxed');
    const fullwidthBtn = document.querySelector('#switcher-full-width');
    const fixedMenuBtn = document.querySelector('#switcher-menu-fixed');
    const scrollMenuBtn = document.querySelector('#switcher-menu-scroll');
    const fixedHeaderBtn = document.querySelector('#switcher-header-fixed');
    const scrollHeaderBtn = document.querySelector('#switcher-header-scroll');
    const lightHeaderBtn = document.querySelector('#switcher-header-light');
    const darkHeaderBtn = document.querySelector('#switcher-header-dark');
    const colorHeaderBtn = document.querySelector('#switcher-header-primary');
    const gradientHeaderBtn = document.querySelector('#switcher-header-gradient');
    const transparentHeaderBtn = document.querySelector('#switcher-header-transparent');
    const lightMenuBtn = document.querySelector('#switcher-menu-light');
    const darkMenuBtn = document.querySelector('#switcher-menu-dark');
    const colorMenuBtn = document.querySelector('#switcher-menu-primary');
    const gradientMenuBtn = document.querySelector('#switcher-menu-gradient');
    const transparentMenuBtn = document.querySelector('#switcher-menu-transparent');
    const regular = document.querySelector('#switcher-regular');
    const classic = document.querySelector('#switcher-classic');
    const modern = document.querySelector('#switcher-modern');
    const defaultBtn = document.querySelector('#switcher-default-menu');
    const menuClickBtn = document.querySelector('#switcher-menu-click');
    const menuHoverBtn = document.querySelector('#switcher-menu-hover');
    const iconClickBtn = document.querySelector('#switcher-icon-click');
    const iconHoverBtn = document.querySelector('#switcher-icon-hover');
    const closedBtn = document.querySelector('#switcher-closed-menu');
    const iconTextBtn = document.querySelector('#switcher-icontext-menu');
    const overlayBtn = document.querySelector('#switcher-icon-overlay');
    const doubleBtn = document.querySelector('#switcher-double-menu');
    const detachedBtn = document.querySelector('#switcher-detached');
    const resetBtn = document.querySelector('#resetbtn');
    const primaryDefaultColor1Btn = document.querySelector('#switcher-primary');
    const primaryDefaultColor2Btn = document.querySelector('#switcher-primary1');
    const primaryDefaultColor3Btn = document.querySelector('#switcher-primary2');
    const primaryDefaultColor4Btn = document.querySelector('#switcher-primary3');
    const primaryDefaultColor5Btn = document.querySelector('#switcher-primary4');
    const bgDefaultColor1Btn = document.querySelector('#switcher-background');
    const bgDefaultColor2Btn = document.querySelector('#switcher-background1');
    const bgDefaultColor3Btn = document.querySelector('#switcher-background2');
    const bgDefaultColor4Btn = document.querySelector('#switcher-background3');
    const bgDefaultColor5Btn = document.querySelector('#switcher-background4');
    const bgImage1Btn = document.querySelector('#switcher-bg-img');
    const bgImage2Btn = document.querySelector('#switcher-bg-img1');
    const bgImage3Btn = document.querySelector('#switcher-bg-img2');
    const bgImage4Btn = document.querySelector('#switcher-bg-img3');
    const bgImage5Btn = document.querySelector('#switcher-bg-img4');
    const ResetAll = document.querySelector('#reset-all');
    const loaderEnable = document.querySelector('#switcher-loader-enable');
    const loaderDisable = document.querySelector('#switcher-loader-disable');

   // primary theme
  if (primaryDefaultColor1Btn) {
    primaryDefaultColor1Btn.addEventListener(
      "click",
      () => {
        localStorage.setItem("primaryRGB", "118, 71, 229");
        localStorage.setItem("primaryRGB1", "118 71 229");
        html.style.setProperty("--primary-rgb", `118, 71, 229`);
        html.style.setProperty("--primary", `118 71 229`);
        updateColors();
      }
    );
  }
  if (primaryDefaultColor2Btn) {
    primaryDefaultColor2Btn.addEventListener(
      "click",
      () => {
        localStorage.setItem("primaryRGB", "63, 75, 236");
        localStorage.setItem("primaryRGB1", "63 75 236");
        html.style.setProperty("--primary-rgb", `63, 75, 236`);
        html.style.setProperty("--primary", `63 75 236`);
        updateColors();
      }
    );
  }
  if (primaryDefaultColor3Btn) {
    primaryDefaultColor3Btn.addEventListener(
      "click",
      () => {
        localStorage.setItem("primaryRGB", "55, 125, 206");
        localStorage.setItem("primaryRGB1", "55 125 206");
        html.style.setProperty("--primary-rgb", `55, 125, 206`);
        html.style.setProperty("--primary", `55 125 206`);
        updateColors();
      }
    );
  }
  if (primaryDefaultColor4Btn) {
    primaryDefaultColor4Btn.addEventListener(
      "click",
      () => {
        localStorage.setItem("primaryRGB", "1, 159, 162");
        localStorage.setItem("primaryRGB1", "1 159 162");
        html.style.setProperty("--primary-rgb", `1, 159, 162`);
        html.style.setProperty("--primary", `1 159 162`);
        updateColors();
      }
    );
  }
  if (primaryDefaultColor5Btn) {
    primaryDefaultColor5Btn.addEventListener(
      "click",
      () => {
        localStorage.setItem("primaryRGB", "139, 149, 4");
        localStorage.setItem("primaryRGB1", "139 149 4");
        html.style.setProperty("--primary-rgb", `139, 149, 4`);
        html.style.setProperty("--primary", `139 149 4`);
        updateColors();
      }
    );
  }

   // Background theme
  if (bgDefaultColor1Btn) {
    bgDefaultColor1Btn.addEventListener("click", () => {
    localStorage.setItem("darkBgRGB", "17 31 96");
    localStorage.setItem("bodyBgRGB", "12 23 91");
    localStorage.setItem("xintraMenu","dark");
    localStorage.setItem("xintraHeader","dark");
    html.classList.add("dark");
    html.classList.remove("light");
    html.setAttribute("data-menu-styles", "dark");
    html.setAttribute("data-header-styles", "dark");
    document.querySelector('html').style.setProperty('--light', "17 31 96");
    document.querySelector('html').style.setProperty('--input-border', "rgba(255,255,255,0.1)");
    document.querySelector('html').style.setProperty('--gray-3', "rgba(255,255,255,0.1)");
    localStorage.setItem("--light", "17 31 96");  
    localStorage.removeItem("hs_theme"); 
    document
      .querySelector("html")
      .style.setProperty("--body-bg", localStorage.bodyBgRGB);
    document
      .querySelector("html")
      .style.setProperty("--dark-bg", localStorage.darkBgRGB);
    const darkTheme = document.querySelector("#switcher-dark-theme");
    const menuDark = document.querySelector("#switcher-menu-dark");
    const headerDark = document.querySelector("#switcher-header-dark");
    if (darkTheme) darkTheme.checked = true;
    if (menuDark) menuDark.checked = true;
    if (headerDark) headerDark.checked = true;
  });
  }
  if (bgDefaultColor2Btn) {
    bgDefaultColor2Btn.addEventListener("click", () => {
    localStorage.setItem("darkBgRGB", "57 16 120");
    localStorage.setItem("bodyBgRGB", "50 11 110");
    localStorage.setItem("xintraMenu","dark");
    localStorage.setItem("xintraHeader","dark");
    html.classList.add("dark");
    html.classList.remove("light");
    html.setAttribute("data-menu-styles", "dark");
    html.setAttribute("data-header-styles", "dark");
    document.querySelector('html').style.setProperty('--light', "57 16 120");
    document.querySelector('html').style.setProperty('--input-border', "rgba(255,255,255,0.1)");
    document.querySelector('html').style.setProperty('--gray-3', "rgba(255,255,255,0.1)");
    localStorage.setItem("--light", "57 16 120");
    localStorage.removeItem("hs_theme");
    document
      .querySelector("html")
      .style.setProperty("--body-bg", localStorage.bodyBgRGB);
    document
      .querySelector("html")
      .style.setProperty("--dark-bg", localStorage.darkBgRGB);
    const darkTheme2 = document.querySelector("#switcher-dark-theme");
    const menuDark2 = document.querySelector("#switcher-menu-dark");
    const headerDark2 = document.querySelector("#switcher-header-dark");
    if (darkTheme2) darkTheme2.checked = true;
    if (menuDark2) menuDark2.checked = true;
    if (headerDark2) headerDark2.checked = true;
  });
  }
  if (bgDefaultColor3Btn) {
    bgDefaultColor3Btn.addEventListener("click", () => {
    localStorage.setItem("darkBgRGB", "27 101 133");
    localStorage.setItem("bodyBgRGB", "8 81 113");
    localStorage.setItem("xintraMenu","dark");
    localStorage.setItem("xintraHeader","dark");
    html.classList.add("dark");
    html.classList.remove("light");
    html.setAttribute("data-menu-styles", "dark");
    html.setAttribute("data-header-styles", "dark");
    document.querySelector('html').style.setProperty('--light', "27 101 133");
    document.querySelector('html').style.setProperty('--input-border', "rgba(255,255,255,0.1)");
    document.querySelector('html').style.setProperty('--gray-3', "rgba(255,255,255,0.1)");
    localStorage.setItem("--light", "27 101 133");
    localStorage.removeItem("hs_theme");
    document
      .querySelector("html")
      .style.setProperty("--body-bg", localStorage.bodyBgRGB);
    document
      .querySelector("html")
      .style.setProperty("--dark-bg", localStorage.darkBgRGB);
    const darkTheme3 = document.querySelector("#switcher-dark-theme");
    const menuDark3 = document.querySelector("#switcher-menu-dark");
    const headerDark3 = document.querySelector("#switcher-header-dark");
    if (darkTheme3) darkTheme3.checked = true;
    if (menuDark3) menuDark3.checked = true;
    if (headerDark3) headerDark3.checked = true;
  });
  }
  if (bgDefaultColor4Btn) {
    bgDefaultColor4Btn.addEventListener("click", () => {
    localStorage.setItem("darkBgRGB", "8 99 75");
    localStorage.setItem("bodyBgRGB", "3 81 60");
    localStorage.setItem("xintraMenu","dark");
    localStorage.setItem("xintraHeader","dark");
    html.classList.add("dark");
    html.classList.remove("light");
    html.setAttribute("data-menu-styles", "dark");
    html.setAttribute("data-header-styles", "dark");
    document.querySelector('html').style.setProperty('--light', "8 99 75");
    document.querySelector('html').style.setProperty('--input-border', "rgba(255,255,255,0.1)");
    document.querySelector('html').style.setProperty('--gray-3', "rgba(255,255,255,0.1)");
    localStorage.setItem("--light", "8 99 75");
    localStorage.removeItem("hs_theme");
    document
      .querySelector("html")
      .style.setProperty("--body-bg", localStorage.bodyBgRGB);
    document
      .querySelector("html")
      .style.setProperty("--dark-bg", localStorage.darkBgRGB);
    const darkTheme4 = document.querySelector("#switcher-dark-theme");
    const menuDark4 = document.querySelector("#switcher-menu-dark");
    const headerDark4 = document.querySelector("#switcher-header-dark");
    if (darkTheme4) darkTheme4.checked = true;
    if (menuDark4) menuDark4.checked = true;
    if (headerDark4) headerDark4.checked = true;
  });
  }
  if (bgDefaultColor5Btn) {
    bgDefaultColor5Btn.addEventListener("click", () => {
    localStorage.setItem("darkBgRGB", "84 89 4");
    localStorage.setItem("bodyBgRGB", "73 78 1");
    localStorage.setItem("xintraMenu","dark");
    localStorage.setItem("xintraHeader","dark");
    html.classList.add("dark");
    html.classList.remove("light");
    html.setAttribute("data-menu-styles", "dark");
    html.setAttribute("data-header-styles", "dark");
    document.querySelector('html').style.setProperty('--light', "84 89 4");
    document.querySelector('html').style.setProperty('--input-border', "rgba(255,255,255,0.1)");
    document.querySelector('html').style.setProperty('--gray-3', "rgba(255,255,255,0.1)");
    localStorage.setItem("--light", "84 89 4");
    localStorage.removeItem("hs_theme");
    document
      .querySelector("html")
      .style.setProperty("--body-bg", localStorage.bodyBgRGB);
    document
      .querySelector("html")
      .style.setProperty("--dark-bg", localStorage.darkBgRGB);
    const darkTheme5 = document.querySelector("#switcher-dark-theme");
    const menuDark5 = document.querySelector("#switcher-menu-dark");
    const headerDark5 = document.querySelector("#switcher-header-dark");
    if (darkTheme5) darkTheme5.checked = true;
    if (menuDark5) menuDark5.checked = true;
    if (headerDark5) headerDark5.checked = true;
  });
  }

    // Bg image
    if (bgImage1Btn) {
      bgImage1Btn.addEventListener("click", () => {
        html.setAttribute("bg-img", "bgimg1");
        localStorage.setItem("bgimg", "bgimg1");
      });
    }
    if (bgImage2Btn) {
      bgImage2Btn.addEventListener("click", () => {
        html.setAttribute("bg-img", "bgimg2");
        localStorage.setItem("bgimg", "bgimg2");
      });
    }
    if (bgImage3Btn) {
      bgImage3Btn.addEventListener("click", () => {
        html.setAttribute("bg-img", "bgimg3");
        localStorage.setItem("bgimg", "bgimg3");
      });
    }
    if (bgImage4Btn) {
      bgImage4Btn.addEventListener("click", () => {
        html.setAttribute("bg-img", "bgimg4");
        localStorage.setItem("bgimg", "bgimg4");
      });
    }
    if (bgImage5Btn) {
      bgImage5Btn.addEventListener("click", () => {
        html.setAttribute("bg-img", "bgimg5");
        localStorage.setItem("bgimg", "bgimg5");
      });
    }

    /* Light Layout Start */
    if (lightBtn) {
      lightBtn.addEventListener('click', () => {
        lightFn();
        localStorage.setItem("xintraHeader", 'light');
        localStorage.removeItem("bodylightRGB")
        localStorage.removeItem("bodyBgRGB")
        localStorage.removeItem("xintraMenu")
        if (html.getAttribute('data-nav-layout') === 'horizontal') {
            html.setAttribute('data-header-styles', 'light');
        }
    });
    }
    /* Light Layout End */

    /* Dark Layout Start */
    if (darkBtn) {
      darkBtn.addEventListener('click', () => {
        darkFn();
        localStorage.setItem("xintraMenu", 'dark');
        localStorage.setItem("xintraHeader", 'dark');
        if (html.getAttribute('data-nav-layout') === 'horizontal') {
            html.setAttribute('data-header-styles', 'dark');
        }
    });
    }
    /* Dark Layout End */

    /* Light Menu Start */
    if (lightMenuBtn) {
      lightMenuBtn.addEventListener('click', () => {
        html.setAttribute('data-menu-styles', 'light');
        localStorage.setItem("xintraMenu", 'light');
    });
    }
    /* Light Menu End */

   /* Color Menu Start */
    if (colorMenuBtn) {
      colorMenuBtn.addEventListener('click', () => {
        html.setAttribute('data-menu-styles', 'color');
        localStorage.setItem("xintraMenu", 'color');
    });
    }
    /* Color Menu End */

    /* Dark Menu Start */
    if (darkMenuBtn) {
      darkMenuBtn.addEventListener('click', () => {
        html.setAttribute('data-menu-styles', 'dark');
        localStorage.setItem("xintraMenu", 'dark');
    });
    }
    /* Dark Menu End */

    /* Gradient Menu Start */
    if (gradientMenuBtn) {
      gradientMenuBtn.addEventListener('click', () => {
        html.setAttribute('data-menu-styles', 'gradient');
        localStorage.setItem("xintraMenu", 'gradient');
    });
    }
    /* Gradient Menu End */

    /* Transparent Menu Start */
    if (transparentMenuBtn) {
      transparentMenuBtn.addEventListener('click', () => {
        html.setAttribute('data-menu-styles', 'transparent');
        localStorage.setItem("xintraMenu", 'transparent');
    });
    }
    /* Transparent Menu End */

    /* Light Header Start */
    if (lightHeaderBtn) {
      lightHeaderBtn.addEventListener('click', () => {
        html.setAttribute('data-header-styles', 'light');
        localStorage.setItem("xintraHeader", 'light');
        // Force multiple re-applications to ensure it sticks in Filament
        setTimeout(() => html.setAttribute('data-header-styles', 'light'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'light'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'light'), 100);
        setTimeout(() => html.setAttribute('data-header-styles', 'light'), 200);
        setTimeout(() => html.setAttribute('data-header-styles', 'light'), 500);
      });
      // Also listen for change event (radio buttons trigger both)
      lightHeaderBtn.addEventListener('change', () => {
        html.setAttribute('data-header-styles', 'light');
        localStorage.setItem("xintraHeader", 'light');
        setTimeout(() => html.setAttribute('data-header-styles', 'light'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'light'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'light'), 100);
      });
    }
    /* Light Header End */

    /* Color Header Start */
    if (colorHeaderBtn) {
      colorHeaderBtn.addEventListener('click', () => {
        html.setAttribute('data-header-styles', 'color');
        localStorage.setItem("xintraHeader", 'color');
        setTimeout(() => html.setAttribute('data-header-styles', 'color'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'color'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'color'), 100);
        setTimeout(() => html.setAttribute('data-header-styles', 'color'), 200);
        setTimeout(() => html.setAttribute('data-header-styles', 'color'), 500);
      });
      colorHeaderBtn.addEventListener('change', () => {
        html.setAttribute('data-header-styles', 'color');
        localStorage.setItem("xintraHeader", 'color');
        setTimeout(() => html.setAttribute('data-header-styles', 'color'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'color'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'color'), 100);
      });
    }
    /* Color Header End */

    /* Dark Header Start */
    if (darkHeaderBtn) {
      darkHeaderBtn.addEventListener('click', () => {
        html.setAttribute('data-header-styles', 'dark');
        localStorage.setItem("xintraHeader", 'dark');
        setTimeout(() => html.setAttribute('data-header-styles', 'dark'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'dark'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'dark'), 100);
        setTimeout(() => html.setAttribute('data-header-styles', 'dark'), 200);
        setTimeout(() => html.setAttribute('data-header-styles', 'dark'), 500);
      });
      darkHeaderBtn.addEventListener('change', () => {
        html.setAttribute('data-header-styles', 'dark');
        localStorage.setItem("xintraHeader", 'dark');
        setTimeout(() => html.setAttribute('data-header-styles', 'dark'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'dark'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'dark'), 100);
      });
    }
    /* Dark Header End */

    /* Gradient Header Start */
    if (gradientHeaderBtn) {
      gradientHeaderBtn.addEventListener('click', () => {
        html.setAttribute('data-header-styles', 'gradient');
        localStorage.setItem("xintraHeader", 'gradient');
        setTimeout(() => html.setAttribute('data-header-styles', 'gradient'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'gradient'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'gradient'), 100);
        setTimeout(() => html.setAttribute('data-header-styles', 'gradient'), 200);
        setTimeout(() => html.setAttribute('data-header-styles', 'gradient'), 500);
      });
      gradientHeaderBtn.addEventListener('change', () => {
        html.setAttribute('data-header-styles', 'gradient');
        localStorage.setItem("xintraHeader", 'gradient');
        setTimeout(() => html.setAttribute('data-header-styles', 'gradient'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'gradient'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'gradient'), 100);
      });
    }
    /* Gradient Header End */

    /* Transparent Header Start */
    if (transparentHeaderBtn) {
      transparentHeaderBtn.addEventListener('click', () => {
        html.setAttribute('data-header-styles', 'transparent');
        localStorage.setItem("xintraHeader", 'transparent');
        setTimeout(() => html.setAttribute('data-header-styles', 'transparent'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'transparent'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'transparent'), 100);
        setTimeout(() => html.setAttribute('data-header-styles', 'transparent'), 200);
        setTimeout(() => html.setAttribute('data-header-styles', 'transparent'), 500);
      });
      transparentHeaderBtn.addEventListener('change', () => {
        html.setAttribute('data-header-styles', 'transparent');
        localStorage.setItem("xintraHeader", 'transparent');
        setTimeout(() => html.setAttribute('data-header-styles', 'transparent'), 10);
        setTimeout(() => html.setAttribute('data-header-styles', 'transparent'), 50);
        setTimeout(() => html.setAttribute('data-header-styles', 'transparent'), 100);
      });
    }
    /* Transparent Header End */

    /* Full Width Layout Start */
    if (fullwidthBtn) {
      fullwidthBtn.addEventListener('click', () => {
        html.setAttribute('data-width', 'fullwidth');
        localStorage.setItem("xintrafullwidth", true);
        localStorage.removeItem("xintraboxed");
        localStorage.removeItem("xintradefaultwidth");
    });
    }
    /* Full Width Layout End */

    /* Boxed Layout Start */
    if (boxedBtn) {
      boxedBtn.addEventListener('click', () => {
        html.setAttribute('data-width', 'boxed');
        localStorage.setItem("xintraboxed", true);
        localStorage.removeItem("xintrafullwidth");
        localStorage.removeItem("xintradefaultwidth");
        checkHoriMenu()
    });
    }
    /* Boxed Layout End */

    /* Regular page style Start */
    if (regular) {
      regular.addEventListener('click', () => {
        html.setAttribute('data-page-style', 'regular');
        localStorage.setItem("xintraregular", true);
        localStorage.removeItem("xintraclassic");
        localStorage.removeItem("xintramodern");
    });
    }
    /* Regular page style End */

    /* Classic page style Start */
    if (classic) {
      classic.addEventListener('click', () => {
        html.setAttribute('data-page-style', 'classic');
        localStorage.setItem("xintraclassic", true);
        localStorage.removeItem("xintramodern");
        localStorage.removeItem("xintraregular");
        // localStorage.removeItem("xintramodern");
    });
    }
    /* Classic page style End */

    // /* modern page style Start */
    if (modern) {
      modern.addEventListener('click', () => {
        html.setAttribute('data-page-style', 'modern');
        localStorage.setItem("xintramodern", true);
        localStorage.removeItem("xintraregular");
        localStorage.removeItem("xintraclassic");
    });
    }
    // /* modern page style End */

    /* Header-Position Styles Start */
    if (fixedHeaderBtn) {
      fixedHeaderBtn.addEventListener('click', () => {
        html.setAttribute('data-header-position', 'fixed');
        localStorage.setItem("xintraheaderfixed", true);
        localStorage.removeItem("xintraheaderscrollable");
    });
    }

    if (scrollHeaderBtn) {
      scrollHeaderBtn.addEventListener('click', () => {
        html.setAttribute('data-header-position', 'scrollable');
        localStorage.setItem("xintraheaderscrollable", true);
        localStorage.removeItem("xintraheaderfixed");
    });
    }
    /* Header-Position Styles End */

    /* Menu-Position Styles Start */
    if (fixedMenuBtn) {
      fixedMenuBtn.addEventListener('click', () => {
        html.setAttribute('data-menu-position', 'fixed');
        localStorage.setItem("xintramenufixed", true);
        localStorage.removeItem("xintramenuscrollable");
    });
    }

    if (scrollMenuBtn) {
      scrollMenuBtn.addEventListener('click', () => {
        html.setAttribute('data-menu-position', 'scrollable');
        localStorage.setItem("xintramenuscrollable", true);
        localStorage.removeItem("xintramenufixed");
    });
    }
    /* Menu-Position Styles End */

    /* Default Sidemenu Start */
    if (defaultBtn) {
      defaultBtn.addEventListener('click', () => {
        html.setAttribute('data-vertical-style', 'default');
        html.setAttribute('data-nav-layout', 'vertical')
        toggleSidemenu();
        localStorage.removeItem("xintraverticalstyles");
        document.querySelectorAll(".main-menu>li.open").forEach((ele)=>{
            if(!ele.classList.contains('active')){
                ele.classList.remove('open')
                ele.querySelector('ul').style.display = 'none'
            }
        })
    });
    }
    /* Default Sidemenu End */

    /* Closed Sidemenu Start */
    if (closedBtn) {
      closedBtn.addEventListener('click', () => {
        closedSidemenuFn();
        localStorage.setItem("xintraverticalstyles", 'closed');
        document.querySelectorAll(".main-menu>li.open").forEach((ele)=>{
            if(!ele.classList.contains('active')){
                ele.classList.remove('open')
                ele.querySelector('ul').style.display = 'none'
            }
        })
    });
    }
    /* Closed Sidemenu End */

    /* Hover Submenu Start */
    if (detachedBtn) {
      detachedBtn.addEventListener('click', () => {
        detachedFn();
        localStorage.setItem("xintraverticalstyles", 'detached');
    });
    }
    /* Hover Submenu End */

    /* Icon Text Sidemenu Start */
    if (iconTextBtn) {
      iconTextBtn.addEventListener('click', () => {
        iconTextFn();
        localStorage.setItem("xintraverticalstyles", 'icontext');
    });
    }
    /* Icon Text Sidemenu End */

    /* Icon Overlay Sidemenu Start */
    if (overlayBtn) {
      overlayBtn.addEventListener('click', () => {
        iconOverayFn();
        localStorage.setItem("xintraverticalstyles", 'overlay');
        document.querySelectorAll(".main-menu>li.open").forEach((ele)=>{
            if(!ele.classList.contains('active')){
                ele.classList.remove('open')
                ele.querySelector('ul').style.display = 'none'
            }
        })
    });
    }
    /* Icon Overlay Sidemenu End */

    /* doublemenu Sidemenu Start */
    if (doubleBtn) {
      doubleBtn.addEventListener('click', () => {
        doubletFn();
        localStorage.setItem("xintraverticalstyles", 'doublemenu');
    });
    }
    /* doublemenu Sidemenu End */

    /* Menu Click Sidemenu Start */
    if (menuClickBtn) {
      menuClickBtn.addEventListener('click', () => {
        html.removeAttribute('data-vertical-style');
        menuClickFn();
        localStorage.setItem("xintranavstyles", 'menu-click');
        localStorage.removeItem("xintraverticalstyles");
        document.querySelectorAll(".main-menu>li.open").forEach((ele)=>{
            if(!ele.classList.contains('active')){
                ele.classList.remove('open')
                ele.querySelector('ul').style.display = 'none'
            }
        })
        if(document.querySelector("html").getAttribute("data-nav-layout")=='horizontal'){
            const mainMenu = document.querySelector(".main-menu");
            if (mainMenu) {
              mainMenu.style.marginLeft = "0px";
              mainMenu.style.marginRight = "0px";
            }
            ResizeMenu()
        }
    });
    }
    /* Menu Click Sidemenu End */

    /* Menu Hover Sidemenu Start */
    if (menuHoverBtn) {
      menuHoverBtn.addEventListener('click', () => {
        html.removeAttribute('data-vertical-style');
        menuhoverFn();
        localStorage.setItem("xintranavstyles", 'menu-hover');
        localStorage.removeItem("xintraverticalstyles");

        if(document.querySelector("html").getAttribute("data-nav-layout")=='horizontal'){
            const mainMenu = document.querySelector(".main-menu");
            if (mainMenu) {
              mainMenu.style.marginLeft = "0px";
              mainMenu.style.marginRight = "0px";
            }
            ResizeMenu()
        }
    });
    }
    /* Menu Hover Sidemenu End */

    /* icon Click Sidemenu Start */
    if (iconClickBtn) {
      iconClickBtn.addEventListener('click', () => {
        html.removeAttribute('data-vertical-style');
        iconClickFn();
        localStorage.setItem("xintranavstyles", 'icon-click');
        localStorage.removeItem("xintraverticalstyles");

        if(document.querySelector("html").getAttribute("data-nav-layout")=='horizontal'){
            const mainMenu = document.querySelector(".main-menu");
            if (mainMenu) {
              mainMenu.style.marginLeft = "0px";
              mainMenu.style.marginRight = "0px";
            }
            ResizeMenu()
            document.querySelector("#slide-left").classList.add("d-none")
        }
        document.querySelectorAll(".main-menu>li.open").forEach((ele)=>{
            if(!ele.classList.contains('active')){
                ele.classList.remove('open')
                ele.querySelector('ul').style.display = 'none'
            }
        })
    });
    }
    /* icon Click Sidemenu End */

    /* icon hover Sidemenu Start */
    if (iconHoverBtn) {
      iconHoverBtn.addEventListener('click', () => {
        html.removeAttribute('data-vertical-style');
        iconHoverFn();
        localStorage.setItem("xintranavstyles", 'icon-hover');
        localStorage.removeItem("xintraverticalstyles");

        if(document.querySelector("html").getAttribute("data-nav-layout")=='horizontal'){
            const mainMenu = document.querySelector(".main-menu");
            if (mainMenu) {
              mainMenu.style.marginLeft = "0px";
              mainMenu.style.marginRight = "0px";
            }
            ResizeMenu()
            document.querySelector("#slide-left").classList.add("d-none")
        }
    });
    }
    /* icon hover Sidemenu End */

    /* Sidemenu start*/
    if (verticalBtn) {
      verticalBtn.addEventListener('click', () => {
        let mainContent = document.querySelector('.main-content');
        // local storage
        localStorage.removeItem("xintralayout");
        localStorage.setItem("xintraverticalstyles", 'default');
        verticalFn();
        setNavActive();
        if (mainContent && typeof clearNavDropdown === 'function') {
          try {
            mainContent.removeEventListener('click', clearNavDropdown);
          } catch(e) {
            // Silently fail
          }
        }

        //
        const mainMenu = document.querySelector(".main-menu");
        if (mainMenu) {
          mainMenu.style.marginLeft = "0px";
          mainMenu.style.marginRight = "0px";
        }

        document.querySelectorAll(".slide").forEach((element) => {
            if (
              element.classList.contains("open") &&
              !element.classList.contains("active")
            ) {
              element.querySelector("ul").style.display = "none";
            }
        });
    });
    }
    /* Sidemenu end */

    /* horizontal start*/
    if (horiBtn) {
      horiBtn.addEventListener('click', () => {
        let mainContent = document.querySelector('.main-content');
        html.removeAttribute('data-vertical-style');
        //    local storage
        localStorage.setItem("xintralayout", 'horizontal');
        localStorage.removeItem("xintraverticalstyles");

        horizontalClickFn();
        clearNavDropdown();
        if (mainContent) {
          mainContent.addEventListener('click', clearNavDropdown);
        }
    });
    }
    /* horizontal end*/

    /* rtl start */
    if (rtlBtn) {
      rtlBtn.addEventListener('click', () => {
        localStorage.setItem("xintrartl", true);
        localStorage.removeItem("xintraltr");
        rtlFn();
        if (document.querySelector(".noUi-target")) {
            console.log("working");
            document.querySelectorAll(".noUi-origin").forEach((e) => {
              e.classList.add("!transform-none");
            });
        }
    });
    }
    /* rtl end */

    /* ltr start */
    if (ltrBtn) {
      ltrBtn.addEventListener('click', () => {
        //    local storage
        localStorage.setItem("xintraltr", true);
        localStorage.removeItem("xintrartl");
        ltrFn();
        if (document.querySelector(".noUi-target")) {
            document.querySelectorAll(".noUi-origin").forEach((e) => {
              e.classList.add("!transform-none");
            });
          }
    });
    }
    /* ltr end */

    // reset all start
    if (ResetAll) {
      ResetAll.addEventListener('click', () => {
        ResetAllFn();
        setNavActive();
        const htmlEl = document.querySelector("html");
        if (htmlEl) {
            htmlEl.setAttribute("data-menu-styles","dark");
            htmlEl.setAttribute("data-width", "fullwidth");
        }
        safeSetChecked('#switcher-menu-dark', true);
        document.querySelectorAll(".slide").forEach((element) => {
            if (
              element.classList.contains("open") &&
              !element.classList.contains("active")
            ) {
              element.querySelector("ul").style.display = "none";
            }
        });
    });
    }
    // reset all end

    /* loader start */
    if (loaderEnable) {
      loaderEnable.onclick = ()=>{
        document.querySelector("html").setAttribute("loader","enable");
        localStorage.setItem("loaderEnable","true")
      }
    }

    if (loaderDisable) {
      loaderDisable.onclick = ()=>{
        document.querySelector("html").setAttribute("loader","disable");
        localStorage.setItem("loaderEnable","false")
      }
    }
    /* loader end */
}

function ltrFn() {
    let html = document.querySelector('html');
    if (!html) return;
    html.setAttribute("dir", "ltr");
    safeSetChecked('#switcher-ltr', true);
    checkOptions();
}

function rtlFn() {
    let html = document.querySelector('html');
    html.setAttribute("dir", "rtl");
    checkOptions();
}

function lightFn() {
    let html = document.querySelector('html');
    if (!html) return;
    
    html.setAttribute('class', 'light');
    html.classList.remove('dark'); // Ensure dark class is removed for Filament
    html.setAttribute('data-header-styles', 'light');
    html.setAttribute('data-menu-styles', 'dark');
    if(localStorage.getItem("xintralayout") == "horizontal"){
        html.setAttribute('data-menu-styles', 'light');
    }
    if(!localStorage.getItem('primaryRGB')){
        html.setAttribute('style','')
    }
    safeSetChecked('#switcher-light-theme', true);
    safeSetChecked('#switcher-menu-dark', true);
    safeSetChecked('#switcher-menu-light', false);
    safeSetChecked('#switcher-header-light', true);
    updateColors()
    localStorage.removeItem("xintradarktheme");
    localStorage.removeItem("xintrabgColor");
    localStorage.removeItem("xintraheaderbg");
    localStorage.removeItem("xintrabgwhite");
    localStorage.removeItem("xintramenubg");
    localStorage.removeItem("hs_theme");
    // Sync with Filament's theme system
    localStorage.setItem('theme', 'light');
    checkOptions();
    html.style.removeProperty('--body-bg-rgb');
    html.style.removeProperty('--body-bg-rgb2');
    html.style.removeProperty("--body-bg");
    html.style.removeProperty("--dark-bg");
    html.style.removeProperty("--light");
    html.style.removeProperty("--form-control-bg");
    html.style.removeProperty("--input-border");

    safeSetChecked("#switcher-background4", false);
    safeSetChecked("#switcher-background3", false);
    safeSetChecked("#switcher-background2", false);
    safeSetChecked("#switcher-background1", false);
    safeSetChecked("#switcher-background", false);
    safeSetChecked('#switcher-menu-dark', true);
    safeSetChecked('#switcher-menu-light', false);
    safeSetChecked('#switcher-header-light', true);
    
    // Trigger Filament's theme update if available
    if (typeof loadDarkMode === 'function') {
        setTimeout(loadDarkMode, 50);
    }
}

function darkFn() {
    let html = document.querySelector('html');
    if (!html) return;
    
    html.setAttribute('class', 'dark');
    html.classList.add('dark'); // Ensure dark class is added for Filament
    html.setAttribute('data-header-styles', 'dark');
    html.setAttribute('data-menu-styles', 'dark');
    if(!localStorage.getItem('primaryRGB')){
        html.setAttribute('style','')
    }
    safeSetChecked('#switcher-menu-dark', true);
    safeSetChecked('#switcher-header-dark', true);
    html.style.removeProperty('--body-bg-rgb');
    html.style.removeProperty('--body-bg-rgb2');
    html.style.removeProperty("--body-bg");
    html.style.removeProperty("--dark-bg");
    html.style.removeProperty('--light');
    html.style.removeProperty('--form-control-bg');
    html.style.removeProperty('--input-border');
    updateColors()
    localStorage.setItem("xintradarktheme", true);
    localStorage.removeItem("xintralighttheme");
    localStorage.removeItem("bodyBgRGB");
    localStorage.removeItem("xintrabgColor");
    localStorage.removeItem("xintraheaderbg");
    localStorage.removeItem("xintrabgwhite");
    localStorage.removeItem("xintramenubg");
    localStorage.removeItem("hs_theme");
    // Sync with Filament's theme system
    localStorage.setItem('theme', 'dark');
    checkOptions();

    safeSetChecked("#switcher-background4", false);
    safeSetChecked("#switcher-background3", false);
    safeSetChecked("#switcher-background2", false);
    safeSetChecked("#switcher-background1", false);
    safeSetChecked("#switcher-background", false);
    safeSetChecked('#switcher-menu-dark', true);
    safeSetChecked('#switcher-header-dark', true);
    
    // Trigger Filament's theme update if available
    if (typeof loadDarkMode === 'function') {
        setTimeout(loadDarkMode, 50);
    }
}

function verticalFn() {
    let html = document.querySelector('html');
    if (!html) return;
    
    html.setAttribute('data-nav-layout', 'vertical');
    html.setAttribute('data-vertical-style', 'overlay');
    html.removeAttribute('data-nav-style');
    localStorage.removeItem('xintranavstyles');
    html.removeAttribute('data-toggled');
    safeSetChecked('#switcher-vertical', true);
    safeSetChecked('#switcher-menu-click', false);
    safeSetChecked('#switcher-menu-hover', false);
    safeSetChecked('#switcher-icon-click', false);
    safeSetChecked('#switcher-icon-hover', false);
    checkOptions();
    if (!localStorage.xintraHeader) {
        html.setAttribute("data-header-styles", "light")
    }
}

function horizontalClickFn() {
    let html = document.querySelector('html');
    if (!html) return;
    
    safeSetChecked('#switcher-horizontal', true);
    safeSetChecked('#switcher-menu-click', true);
    html.setAttribute('data-nav-layout', 'horizontal');
    html.removeAttribute('data-vertical-style');
    if (!html.getAttribute('data-nav-style')) {
        html.setAttribute('data-nav-style', 'menu-click');
    }
    if (!localStorage.xintraMenu && !localStorage.bodylightRGB) {
        html.setAttribute("data-menu-styles", "dark");
        safeSetChecked('#switcher-menu-dark', true);
        checkOptions();
    }
    checkOptions();
    checkHoriMenu();
}

function ResetAllFn() {
    let html = document.querySelector('html');
    if(localStorage.getItem("xintralayout")=="horizontal"){
        const mainMenu = document.querySelector(".main-menu");
        if (mainMenu) {
          mainMenu.style.display = "block";
        }
    }
    checkOptions();

    // clearing localstorage
    localStorage.clear();

    // reseting to light
    lightFn();

    //To reset the light-rgb
    document.querySelector('html').removeAttribute("style")

    // clearing attibutes
    // removing header, menu, pageStyle & boxed
    html.removeAttribute('data-nav-style');
    html.removeAttribute('data-menu-position');
    html.removeAttribute('data-header-position');
    html.removeAttribute('data-width');
    html.removeAttribute('data-page-style');

    // removing theme styles
    html.removeAttribute('bg-img');

    // clear primary & bg color
    html.style.removeProperty(`--primary`);
    html.style.removeProperty(`--body-bg-rgb`);

    // reseting to ltr
    ltrFn();

    // reseting to horizontal (default)
    horizontalClickFn();
    // Note: mainContent might not exist in Filament, so check before removing listener
    if (mainContent && typeof clearNavDropdown === 'function') {
      try {
        mainContent.removeEventListener('click', clearNavDropdown);
      } catch(e) {
        // Silently fail if listener doesn't exist
      }
    }

    // reseting page style
    const switcherClassic = document.querySelector('#switcher-classic');
    const switcherModern = document.querySelector('#switcher-modern');
    const switcherRegular = document.querySelector('#switcher-regular');
    if (switcherClassic) switcherClassic.checked = false;
    if (switcherModern) switcherModern.checked = false;
    if (switcherRegular) switcherRegular.checked = true;

    // reseting layout width styles
    const switcherFullWidth = document.querySelector('#switcher-full-width');
    const switcherBoxed = document.querySelector('#switcher-boxed');
    if (switcherFullWidth) switcherFullWidth.checked = true;
    if (switcherBoxed) switcherBoxed.checked = false;

    // reseting menu position styles
    const switcherMenuFixed = document.querySelector('#switcher-menu-fixed');
    const switcherMenuScroll = document.querySelector('#switcher-menu-scroll');
    if (switcherMenuFixed) switcherMenuFixed.checked = true;
    if (switcherMenuScroll) switcherMenuScroll.checked = false;

    // reseting header position styles
    const switcherHeaderFixed = document.querySelector('#switcher-header-fixed');
    const switcherHeaderScroll = document.querySelector('#switcher-header-scroll');
    if (switcherHeaderFixed) switcherHeaderFixed.checked = true;
    if (switcherHeaderScroll) switcherHeaderScroll.checked = false;

    // reseting sidemenu layout styles
    const switcherDefaultMenu = document.querySelector('#switcher-default-menu');
    if (switcherDefaultMenu) switcherDefaultMenu.checked = true;
    const switcherClosedMenu = document.querySelector('#switcher-closed-menu');
    if (switcherClosedMenu) switcherClosedMenu.checked = false;
    const switcherIcontextMenu = document.querySelector('#switcher-icontext-menu');
    if (switcherIcontextMenu) switcherIcontextMenu.checked = false;
    const switcherIconOverlay = document.querySelector('#switcher-icon-overlay');
    if (switcherIconOverlay) switcherIconOverlay.checked = false;
    const switcherDetached = document.querySelector('#switcher-detached');
    if (switcherDetached) switcherDetached.checked = false;
    const switcherDoubleMenu = document.querySelector('#switcher-double-menu');
    if (switcherDoubleMenu) switcherDoubleMenu.checked = false;

    // resetting theme primary
    safeSetChecked("#switcher-primary", false);
    safeSetChecked("#switcher-primary1", false);
    safeSetChecked("#switcher-primary2", false);
    safeSetChecked("#switcher-primary3", false);
    safeSetChecked("#switcher-primary4", false);

    // resetting theme background
    safeSetChecked("#switcher-background", false);
    safeSetChecked("#switcher-background1", false);
    safeSetChecked("#switcher-background2", false);
    safeSetChecked("#switcher-background3", false);
    safeSetChecked("#switcher-background4", false);


    // reseting chart colors
    updateColors();

    // to reset horizontal menu scroll
    const mainMenu = document.querySelector(".main-menu");
    if (mainMenu) {
      mainMenu.style.marginLeft = "0px";
      mainMenu.style.marginRight = "0px";
    }

}

function checkOptions() {
    let html = document.querySelector('html');
    if (!html) return;

    // dark
    if (localStorage.getItem('xintradarktheme')) {
        safeSetChecked('#switcher-dark-theme', true);
    }

    // horizontal (default) or vertical
    if (localStorage.getItem('xintralayout') === "vertical") {
        safeSetChecked('#switcher-vertical', true);
    }
    else {
        // Default to horizontal if no localStorage value or if it's horizontal
        safeSetChecked('#switcher-horizontal', true);
        safeSetChecked('#switcher-menu-click', true);
    }

    //RTL
    if (localStorage.getItem('xintrartl')) {
        safeSetChecked('#switcher-rtl', true);
    }
    else {
        safeSetChecked('#switcher-ltr', true);
    }

    // Restore header style from localStorage
    const savedHeaderStyle = localStorage.getItem('xintraHeader');
    if (savedHeaderStyle && html) {
        // Apply the saved header style to HTML element
        html.setAttribute('data-header-styles', savedHeaderStyle);
        
        // Set the appropriate radio button
        if (savedHeaderStyle === "light") {
            const lightHeader = document.querySelector('#switcher-header-light');
            if (lightHeader) lightHeader.checked = true;
        } else if (savedHeaderStyle === "color") {
            const colorHeader = document.querySelector('#switcher-header-primary');
            if (colorHeader) colorHeader.checked = true;
        } else if (savedHeaderStyle === "gradient") {
            const gradientHeader = document.querySelector('#switcher-header-gradient');
            if (gradientHeader) gradientHeader.checked = true;
        } else if (savedHeaderStyle === "dark") {
            const darkHeader = document.querySelector('#switcher-header-dark');
            if (darkHeader) darkHeader.checked = true;
        } else if (savedHeaderStyle === "transparent") {
            const transparentHeader = document.querySelector('#switcher-header-transparent');
            if (transparentHeader) transparentHeader.checked = true;
        }
    }

    // light menu
    if (localStorage.getItem('xintraMenu') === 'light') {
        safeSetChecked('#switcher-menu-light', true);
    }

    // color menu
    if (localStorage.getItem('xintraMenu') === 'color') {
        safeSetChecked('#switcher-menu-primary', true);
    }

    // gradient menu
    if (localStorage.getItem('xintraMenu') === 'gradient') {
        safeSetChecked('#switcher-menu-gradient', true);
    }

    // dark menu
    if (localStorage.getItem('xintraMenu') === 'dark') {
        safeSetChecked('#switcher-menu-dark', true);
    }
    // transparent menu
    if (localStorage.getItem('xintraMenu') === 'transparent') {
        safeSetChecked('#switcher-menu-transparent', true);
    }

    //boxed
    if (localStorage.getItem('xintraboxed')) {
        safeSetChecked('#switcher-boxed', true);
    }

     //fullwidth
     if (localStorage.getItem('xintrafullwidth')) {
        safeSetChecked('#switcher-full-width', true);
    }

    //scrollable
    if (localStorage.getItem('xintraheaderscrollable')) {
        safeSetChecked('#switcher-header-scroll', true);
    }
    if (localStorage.getItem('xintramenuscrollable')) {
        safeSetChecked('#switcher-menu-scroll', true);
    }

    //fixed
    if (localStorage.getItem('xintraheaderfixed')) {
        safeSetChecked('#switcher-header-fixed', true);
    }
    if (localStorage.getItem('xintramenufixed')) {
        safeSetChecked('#switcher-menu-fixed', true);
    }

    //classic
    if (localStorage.getItem('xintraclassic')) {
        safeSetChecked('#switcher-classic', true);
    }

    // //modern
    if (localStorage.getItem('xintramodern')) {
        safeSetChecked('#switcher-modern', true);
    }

    // sidemenu layout style
    if (localStorage.xintraverticalstyles) {
        let verticalStyles = localStorage.getItem('xintraverticalstyles');
        switch (verticalStyles) {
            case 'default':
                safeSetChecked('#switcher-default-menu', true);
                break;
            case 'closed':
                safeSetChecked('#switcher-closed-menu', true);
                break;
            case 'icontext':
                safeSetChecked('#switcher-icontext-menu', true);
                break;
            case 'overlay':
                safeSetChecked('#switcher-icon-overlay', true);
                break;
            case 'detached':
                safeSetChecked('#switcher-detached', true);
                break;
            case 'doublemenu':
                safeSetChecked('#switcher-double-menu', true);
                break;
            default:
                safeSetChecked('#switcher-default-menu', true);
                break;
        }
    }
    // navigation menu style
    if (localStorage.xintranavstyles) {
        let navStyles = localStorage.getItem('xintranavstyles');
        switch (navStyles) {
            case 'menu-click':
                safeSetChecked('#switcher-menu-click', true);
                break;
            case 'menu-hover':
                safeSetChecked('#switcher-menu-hover', true);
                break;
            case 'icon-click':
                safeSetChecked('#switcher-icon-click', true);
                break;
            case 'icon-hover':
                safeSetChecked('#switcher-icon-hover', true);
                break;
        }
    }

    // loader
    if(localStorage.loaderEnable != "true"){
        safeSetChecked("#switcher-loader-disable", true);
    }
}

// chart colors
let myVarVal,primaryRGB
function updateColors() {
    'use strict'
    // Safely get primaryRGB - check if documentElement exists and property is available
    try {
        if (document.documentElement) {
            const computedStyle = getComputedStyle(document.documentElement);
            if (computedStyle) {
                primaryRGB = computedStyle.getPropertyValue('--primary-rgb');
                if (primaryRGB) {
                    primaryRGB = primaryRGB.trim();
                }
            }
        }
    } catch(e) {
        // If getComputedStyle fails, use default or localStorage
        primaryRGB = null;
    }
    
    // If primaryRGB is empty or null, try to get from localStorage or use default
    if (!primaryRGB || primaryRGB === '') {
        primaryRGB = localStorage.getItem("primaryRGB") || '118, 71, 229';
    }

    //get variable
    myVarVal = localStorage.getItem("primaryRGB") || primaryRGB;
    if (document.querySelector("#salesOverview") !== null) {
        salesOverview();
    }
    if (document.querySelector("#sale-value") !== null) {
        saleValue();
    }
    if (document.querySelector("#earnings") !== null) {
        Earnings();
    }
    if (document.querySelector("#total-visitors") !== null) {
        visitors();
    }
    if (document.querySelector("#crypto") !== null) {
        cryptoCurrency();
    }
    if (document.querySelector("#subscriptionOverview") !== null) {
        subOverview();
    }
    if (document.querySelector("#candidates-chart") !== null) {
        Candidates();
    }
    if (document.querySelector("#nft-balance-chart") !== null) {
        nftBalane();
    }
    if (document.querySelector("#report") !== null) {
        targetReport();
    }
    if (document.querySelector("#views") !== null) {
        pageviews();
    }
    if (document.querySelector("#sessions") !== null) {
        Sessions();
    }
    if (document.querySelector("#analytics-bouncerate") !== null) {
        bounceRate();
    }
    if (document.querySelector("#audienceReport") !== null) {
        audienceReport();
    }
    if (document.querySelector("#country-sessions") !== null) {
        countrySessions();
    }
    if (document.querySelector("#session-users") !== null) {
        userSession();
    }
    if (document.querySelector("#projectAnalysis") !== null) {
        projectAnalysis();
    }
    if (document.querySelector("#crm-total-customers") !== null) {
        crmtotalCustomers();
    }
    if (document.querySelector("#crm-revenue-analytics") !== null) {
        revenueAnalytics();
    }
    if (document.querySelector("#crm-profits-earned") !== null) {
        crmProfitsearned();
    }
    if (document.querySelector("#leads-source") !== null) {
        leads(myVarVal);
    }
    if (document.querySelector("#performanceReport") !== null) {
        hrmperformanceReport();
    }
    if (document.querySelector("#jobs-summary") !== null) {
        JobsSummary();
    }
    if (document.querySelector("#total-invested") !== null) {
        stockstotalInvested();
    }
   
    if (document.querySelector("#courses-earnings") !== null) {
        earningsReport();
    }
    if (document.querySelector("#course-payouts") !== null) {
        coursePayouts();
    }
    if (document.querySelector("#waterTrack") !== null) {
        waterTrack();
    }
}

// Only call updateColors after DOM is ready and documentElement exists
// This prevents errors when documentElement is not yet available
(function() {
    function safeUpdateColors() {
        if (document.documentElement) {
            try {
                updateColors();
            } catch(e) {
                // Silently fail if updateColors encounters an error
                console.warn('updateColors failed:', e);
            }
        }
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(safeUpdateColors, 100);
        });
    } else {
        setTimeout(safeUpdateColors, 100);
    }
})();

// Initialize color pickers - same as index page but with retry for Filament
function initColorPickersNow() {
    if (!document.querySelector("#hs-overlay-switcher")) {
        return false;
    }
  
    //switcher color pickers
    const pickrContainerPrimary = document.querySelector(
      ".pickr-container-primary"
    );
    const themeContainerPrimary = document.querySelector(
      ".theme-container-primary"
    );
    const pickrContainerBackground = document.querySelector(
      ".pickr-container-background"
    );
    const themeContainerBackground = document.querySelector(
      ".theme-container-background"
    );
    
    // Only initialize if containers exist and Pickr is loaded
    if (!pickrContainerPrimary || !themeContainerPrimary || !pickrContainerBackground || !themeContainerBackground || typeof Pickr === 'undefined') {
        return false;
    }
    
    // Check if already initialized to prevent duplicate initialization
    // Pickr adds a button element, so check for that
    if (pickrContainerPrimary.querySelector('button.pcr-button')) {
        return true;
    }

    /* for theme primary */
    const nanoThemes = [
      [
        "nano",
        {
          defaultRepresentation: "RGB",
          components: {
            preview: true,
            opacity: false,
            hue: true,

            interaction: {
              hex: false,
              rgba: true,
              hsva: false,
              input: true,
              clear: false,
              save: false,
            },
          },
        },
      ],
    ];
    const nanoButtons = [];
    let nanoPickr = null;
    for (const [theme, config] of nanoThemes) {
      const button = document.createElement("button");
      button.innerHTML = theme;
      nanoButtons.push(button);

      button.addEventListener("click", () => {
        const el = document.createElement("p");
        pickrContainerPrimary.appendChild(el);

        /* Delete previous instance */
        if (nanoPickr) {
          nanoPickr.destroyAndRemove();
        }

        /* Apply active class */
        for (const btn of nanoButtons) {
          btn.classList[btn === button ? "add" : "remove"]("active");
        }

        /* Get saved color from localStorage or use default - but don't apply default to page */
        let defaultColor = "#5c67f7";
        if (localStorage.primaryRGB) {
          // Convert localStorage RGB to hex for display in picker
          const rgb = localStorage.primaryRGB.split(',').map(c => parseInt(c.trim()));
          if (rgb.length === 3) {
            defaultColor = `#${rgb.map(c => c.toString(16).padStart(2, '0')).join('')}`;
          }
        }

        /* Create fresh instance */
        nanoPickr = new Pickr(
          Object.assign(
            {
              el,
              theme,
              default: defaultColor,
            },
            config
          )
        );

        /* Set events - match index page exactly */
        // Track initialization to prevent applying default color
        let pickrInitialized = false;
        
        nanoPickr.on("init", () => {
          // After Pickr initializes, set saved color if exists
          if (localStorage.primaryRGB) {
            const rgb = localStorage.primaryRGB.split(',').map(c => parseInt(c.trim()));
            if (rgb.length === 3) {
              // Set color silently (won't trigger changestop)
              nanoPickr.setColor(`rgb(${rgb[0]}, ${rgb[1]}, ${rgb[2]})`, false);
            }
          }
          // Mark as initialized after a brief delay
          setTimeout(() => {
            pickrInitialized = true;
          }, 200);
        });
        
        nanoPickr.on("changestop", (source, instance) => {
          // Only apply color if:
          // 1. Pickr is fully initialized, AND
          // 2. Either there's a saved color (user is changing it) OR this is user interaction
          if (!pickrInitialized) {
            // Still initializing - check if this is the default color being set
            const currentColor = instance.getColor().toHEXA().toString().toLowerCase();
            const defaultHex = "#5c67f7";
            
            // If it's the default color and no saved color exists, don't apply it
            if (currentColor === defaultHex && !localStorage.primaryRGB) {
              return; // Don't apply default blue color
            }
            
            // If there's a saved color, main.js should have already applied it
            // So if we get here during init, it might be legit - allow it
            if (localStorage.primaryRGB) {
              pickrInitialized = true; // Allow this change
            } else {
              return; // Skip default color application
            }
          }
          
          let color = instance.getColor().toRGBA();
          let html = document.querySelector("html");
          html.style.setProperty(
            "--primary",
            `${Math.floor(color[0])} ${Math.floor(color[1])} ${Math.floor(
              color[2]
            )}`
          );
          html.style.setProperty(
            "--primary-rgb",
            `${Math.floor(color[0])} ,${Math.floor(color[1])}, ${Math.floor(
              color[2]
            )}`
          );
          /* theme color picker */
          localStorage.setItem(
            "primaryRGB",
            `${Math.floor(color[0])}, ${Math.floor(color[1])}, ${Math.floor(
              color[2]
            )}`
          );
          localStorage.setItem(
            "primaryRGB1",
            `${Math.floor(color[0])} ${Math.floor(color[1])} ${Math.floor(
              color[2]
            )}`
          );
          updateColors();
        });
      });

      themeContainerPrimary.appendChild(button);
    }
    nanoButtons[0].click();
    /* for theme primary */

    /* for theme background */
    const nanoThemes1 = [
      [
        "nano",
        {
          defaultRepresentation: "RGB",
          components: {
            preview: true,
            opacity: false,
            hue: true,

            interaction: {
              hex: false,
              rgba: true,
              hsva: false,
              input: true,
              clear: false,
              save: false,
            },
          },
        },
      ],
    ];
    const nanoButtons1 = [];
    let nanoPickr1 = null;
    for (const [theme, config] of nanoThemes1) {
      const button = document.createElement("button");
      button.innerHTML = theme;
      nanoButtons1.push(button);

      button.addEventListener("click", () => {
        const el = document.createElement("p");
        pickrContainerBackground.appendChild(el);

        /* Delete previous instance */
        if (nanoPickr1) {
          nanoPickr1.destroyAndRemove();
        }

        /* Apply active class */
        for (const btn of nanoButtons1) {
          btn.classList[btn === button ? "add" : "remove"]("active");
        }

        /* Get saved color from localStorage or use default - but don't apply default to page */
        let defaultColor1 = "#5c67f7";
        if (localStorage.bodyBgRGB) {
          // Convert localStorage RGB to hex for display in picker
          const rgb = localStorage.bodyBgRGB.trim().split(/\s+/).map(c => parseInt(c));
          if (rgb.length === 3) {
            // Subtract 14 to get the original picker color
            const originalRgb = rgb.map(c => Math.max(0, Math.min(255, c - 14)));
            defaultColor1 = `#${originalRgb.map(c => c.toString(16).padStart(2, '0')).join('')}`;
          }
        }

        /* Create fresh instance */
        nanoPickr1 = new Pickr(
          Object.assign(
            {
              el,
              theme,
              default: defaultColor1,
            },
            config
          )
        );

        /* Set events - match index page exactly */
        // Track initialization to prevent applying default color
        let pickrInitialized1 = false;
        
        nanoPickr1.on("init", () => {
          // After Pickr initializes, set saved color if exists
          if (localStorage.bodyBgRGB) {
            const rgb = localStorage.bodyBgRGB.trim().split(/\s+/).map(c => parseInt(c));
            if (rgb.length === 3) {
              // Subtract 14 to get original color for picker
              const originalRgb = rgb.map(c => Math.max(0, Math.min(255, c - 14)));
              // Set color silently (won't trigger changestop)
              nanoPickr1.setColor(`rgb(${originalRgb[0]}, ${originalRgb[1]}, ${originalRgb[2]})`, false);
            }
          }
          // Mark as initialized after a brief delay
          setTimeout(() => {
            pickrInitialized1 = true;
          }, 200);
        });
        
        nanoPickr1.on("changestop", (source, instance) => {
          // Only apply color if Pickr is fully initialized
          if (!pickrInitialized1) {
            // Still initializing - check if this is the default color being set
            const currentColor = instance.getColor().toHEXA().toString().toLowerCase();
            const defaultHex = "#5c67f7";
            
            // If it's the default color and no saved color exists, don't apply it
            if (currentColor === defaultHex && !localStorage.bodyBgRGB) {
              return; // Don't apply default blue color
            }
            
            // If there's a saved color, main.js should have already applied it
            if (localStorage.bodyBgRGB) {
              pickrInitialized1 = true; // Allow this change
            } else {
              return; // Skip default color application
            }
          }
          
          let color = instance.getColor().toRGBA();
          let html = document.querySelector("html");
          html.style.setProperty(
            "--body-bg",
            `${Math.floor(color[0] + 14)}
             ${Math.floor(color[1] + 14)}
              ${Math.floor(color[2] + 14)}`
          );
          html.style.setProperty(
            "--dark-bg",
            `
            ${Math.floor(color[0])}
            ${Math.floor(color[1])}
            ${Math.floor(color[2])}
            `
          );
          html.style.setProperty(
            "--light",
            `
            ${Math.floor(color[0] + 5)}
            ${Math.floor(color[1] + 5)}
            ${Math.floor(color[2] + 5)}
            `
          );
          localStorage.removeItem("bgtheme");
          updateColors();
          html.classList.add("dark");
          html.classList.remove("light");
          html.setAttribute("data-menu-styles", "dark");
          html.setAttribute("data-header-styles", "transparent");
          const darkThemeBtn = document.querySelector("#switcher-dark-theme");
          if (darkThemeBtn) darkThemeBtn.checked = true;
          localStorage.setItem(
            "bodyBgRGB",
            `${Math.floor(color[0] + 14)}
             ${Math.floor(color[1] + 14)}
              ${Math.floor(color[2] + 14)}`
          );
          localStorage.setItem(
            "--light",
            `${Math.floor(color[0] + 5)}
             ${Math.floor(color[1] + 5)}
              ${Math.floor(color[2] + 5)}`
          );
          localStorage.setItem(
            "darkBgRGB",
            `${Math.floor(color[0])} ${Math.floor(color[1])} ${Math.floor(
              color[2]
            )}`
          );
        });
      });
      themeContainerBackground.appendChild(button);
    }
    nanoButtons1[0].click();
    /* for theme background */
    
    return true;
}

// Try to initialize immediately (like index page)
if (document.querySelector("#hs-overlay-switcher")) {
    // Try immediately
    if (!initColorPickersNow()) {
        // If not ready, wait for DOM and retry
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(function() {
                    if (!initColorPickersNow()) {
                        // Final retry after a delay
                        setTimeout(initColorPickersNow, 1000);
                    }
                }, 100);
            });
        } else {
            // DOM already loaded, retry after a short delay
            setTimeout(function() {
                if (!initColorPickersNow()) {
                    setTimeout(initColorPickersNow, 1000);
                }
            }, 100);
        }
    }
}

// Also initialize when switcher is opened (for Filament/Livewire)
document.addEventListener('click', function(e) {
    if (e.target.closest('[data-hs-overlay="#hs-overlay-switcher"]')) {
        setTimeout(initColorPickersNow, 300);
    }
}, true);

// Re-initialize after Livewire navigation
if (typeof Livewire !== 'undefined') {
    document.addEventListener('livewire:navigated', function() {
        setTimeout(initColorPickersNow, 500);
    });
}

function localStorageBackup2(){
    if (localStorage.bodyBgRGB || localStorage.bodylightRGB){
        safeSetChecked('#switcher-dark-theme', true);
        safeSetChecked('#switcher-menu-dark', true);
        safeSetChecked('#switcher-header-dark', true);
    }

    if (localStorage.bodyBgRGB) {
        if(localStorage.bodyBgRGB == "12 23 91"){
            safeSetChecked("#switcher-background", true);
        }
        if(localStorage.bodyBgRGB == "50 11 110"){
            safeSetChecked("#switcher-background1", true);
        }
        if(localStorage.bodyBgRGB == "8 81 113"){
            safeSetChecked("#switcher-background2", true);
        }
        if(localStorage.bodyBgRGB == "3 81 60"){
            safeSetChecked("#switcher-background3", true);
        }
        if(localStorage.bodyBgRGB == "73 78 1"){
            safeSetChecked("#switcher-background4", true);
        }
    }

    if (localStorage.primaryRGB) {
        if(localStorage.primaryRGB == "118, 71, 229"){
            safeSetChecked("#switcher-primary", true);
        }
        if(localStorage.primaryRGB == "63, 75, 236"){
            safeSetChecked("#switcher-primary1", true);
        }
        if(localStorage.primaryRGB == "55, 125, 206"){
            safeSetChecked("#switcher-primary2", true);
        }
        if(localStorage.primaryRGB == "1, 159, 162"){
            safeSetChecked("#switcher-primary3", true);
        }
        if(localStorage.primaryRGB == "139, 149, 4"){
            safeSetChecked("#switcher-primary4", true);
        }
    }

    if(localStorage.loaderEnable == "true"){
        safeSetChecked("#switcher-loader-enable", true);
    }
}
