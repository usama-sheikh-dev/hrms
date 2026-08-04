(function () {
  "use strict";

  /* page loader */
  function hideLoader() {
    const loader = document.getElementById("loader");
    if (loader) {
      loader.classList.add("loader-disable");
    }
  }

  window.addEventListener("load", hideLoader);
  /* page loader */


  /* popover  */
  const popoverTriggerList = document.querySelectorAll(
    '[data-bs-toggle="popover"]'
  );
  if (popoverTriggerList.length > 0 && typeof bootstrap !== 'undefined') {
    const popoverList = [...popoverTriggerList].map(
      (popoverTriggerEl) => new bootstrap.Popover(popoverTriggerEl)
    );
  }

  /* breadcrumb date range picker */
  const daterangeEl = document.querySelector("#daterange");
  if (daterangeEl && typeof flatpickr !== 'undefined') {
    flatpickr("#daterange", {
      mode: "range",
      dateFormat: "Y-m-d",
      defaultDate: ["2024-05-01", "2024-05-30"]
    });
  }
  /* breadcrumb date range picker */

  /* Choices JS */
  document.addEventListener("DOMContentLoaded", function () {
    var genericExamples = document.querySelectorAll("[data-trigger]");
    for (let i = 0; i < genericExamples.length; ++i) {
      var element = genericExamples[i];
      if (element && typeof Choices !== 'undefined') {
        new Choices(element, {
          allowHTML: true,
          placeholderValue: "This is a placeholder set in the config",
          searchPlaceholderValue: "Search",
        });
      }
    }
  });
  /* Choices JS */

  /* footer year */
  const yearEl = document.getElementById("year");
  if (yearEl) {
    yearEl.innerHTML = new Date().getFullYear();
  }
  /* footer year */

  /* node waves */
  if (typeof Waves !== 'undefined') {
    Waves.attach(".btn-wave", ["waves-light"]);
    Waves.init();
  }
  /* node waves */

  /* card with close button */
  let DIV_BOX = ".box";
  let boxRemoveBtn = document.querySelectorAll(
    '[data-bs-toggle="box-remove"]'
  );
  boxRemoveBtn.forEach((ele) => {
    ele.addEventListener("click", function (e) {
      e.preventDefault();
      let $this = this;
      let box = $this.closest(DIV_BOX);
      if (box) {
        box.remove();
      }
      return false;
    });
  });
  /* card with close button */

  /* card with fullscreen */
  let boxFullscreenBtn = document.querySelectorAll(
    '[data-bs-toggle="box-fullscreen"]'
  );
  boxFullscreenBtn.forEach((ele) => {
    ele.addEventListener("click", function (e) {
      let $this = this;
      let box = $this.closest(DIV_BOX);
      if (box) {
        box.classList.toggle("box-fullscreen");
        box.classList.remove("box-collapsed");
      }
      e.preventDefault();
      return false;
    });
  });
  /* card with fullscreen */

  /* count-up — only when elements exist; never poll every 10ms forever */
  const countUpNodes = document.querySelectorAll(".count-up");
  if (countUpNodes.length) {
    var countUpI = 1;
    var countUpTimer = setInterval(() => {
      var anyActive = false;
      countUpNodes.forEach((ele) => {
        const target = Number(ele.getAttribute("data-count") || 0);
        if (ele && target >= countUpI) {
          anyActive = true;
          countUpI = countUpI + 1;
          ele.innerText = String(countUpI);
        }
      });
      if (!anyActive || countUpI > 100000) {
        clearInterval(countUpTimer);
      }
    }, 50);
  }
  /* count-up */

  /* back to top */
  const scrollToTop = document.querySelector(".scrollToTop");
  if (scrollToTop) {
    const $rootElement = document.documentElement;
    const $body = document.body;
    window.onscroll = () => {
      const scrollTop = window.scrollY || window.pageYOffset;
      const clientHt = $rootElement.scrollHeight - $rootElement.clientHeight;
      if (window.scrollY > 100) {
        scrollToTop.style.display = "flex";
      } else {
        scrollToTop.style.display = "none";
      }
    };
    scrollToTop.onclick = () => {
      window.scrollTo(0, 0);
    };
  }
  /* back to top */

  /* header dropdowns scroll */
  var myHeadernotification = document.getElementById("header-notification-scroll");
  if (myHeadernotification && typeof SimpleBar !== 'undefined') {
    try {
      new SimpleBar(myHeadernotification, { autoHide: true });
    } catch(e) {
      // Silently fail
    }
  }

  var myHeaderCart = document.getElementById("header-cart-items-scroll");
  if (myHeaderCart && typeof SimpleBar !== 'undefined') {
    try {
      new SimpleBar(myHeaderCart, { autoHide: true });
    } catch(e) {
      // Silently fail
    }
  }
  /* header dropdowns scroll */

  const headerSearchEl = document.querySelector("#header-search");
  if (headerSearchEl && typeof autoComplete !== 'undefined') {
    const autoCompleteJS = new autoComplete({
      selector: "#header-search",
      data: {
        src: [
          "What is the meaning of life?",
          "How does gravity work?",
          "Why is the sky blue?",
          "What is the capital of France?",
          "Who painted the Mona Lisa?",
          "What is the speed of light?",
          "Why do we dream?",
          "How do birds fly?",
          "What is the largest mammal?",
          "Why do leaves change color in the fall?"
        ],
        cache: true,
      },
      resultItem: {
        highlight: true
      },
      events: {
        input: {
          selection: (event) => {
            const selection = event.detail.selection.value;
            autoCompleteJS.input.value = selection;
          }
        }
      }
    });
  }
})();

/* full screen */
var elem = document.documentElement;
window.openFullscreen = function() {
  if (!document.fullscreenElement && !document.webkitFullscreenElement && !document.msFullscreenElement) {
    requestFullscreen();
  } else {
    exitFullscreen();
  }
}
function requestFullscreen() {
  if (elem.requestFullscreen) {
    elem.requestFullscreen();
  } else if (elem.webkitRequestFullscreen) {
    elem.webkitRequestFullscreen();
  } else if (elem.msRequestFullscreen) {
    elem.msRequestFullscreen();
  }
}
function exitFullscreen() {
  if (document.exitFullscreen) {
    document.exitFullscreen();
  } else if (document.webkitExitFullscreen) {
    document.webkitExitFullscreen();
  } else if (document.msExitFullscreen) {
    document.msExitFullscreen();
  }
}
// Listen for fullscreen change event
document.addEventListener("fullscreenchange", handleFullscreenChange);
function handleFullscreenChange() {
  let open = document.querySelector(".full-screen-open");
  let close = document.querySelector(".full-screen-close");
  
  if (!open || !close) return;

  if (document.fullscreenElement || document.webkitFullscreenElement || document.msFullscreenElement) {
    // Update icon for fullscreen mode
    close.classList.add("block");
    close.classList.remove("hidden");
    open.classList.add("hidden");
  } else {
    // Update icon for non-fullscreen mode
    close.classList.remove("block");
    open.classList.remove("hidden");
    close.classList.add("hidden");
    open.classList.add("block");
  }
}
/* full screen */

/* toggle switches */
let customSwitch = document.querySelectorAll(".toggle");
customSwitch.forEach((e) =>
  e.addEventListener("click", () => {
    e.classList.toggle("on");
  })
);
/* toggle switches */

/* header dropdown close button */

/* for cart dropdown */
const headerbtn = document.querySelectorAll(".dropdown-item-close");
if (headerbtn.length > 0) {
  headerbtn.forEach((button) => {
    button.addEventListener("click", (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (button.parentNode && button.parentNode.parentNode && button.parentNode.parentNode.parentNode && button.parentNode.parentNode.parentNode.parentNode) {
        button.parentNode.parentNode.parentNode.parentNode.parentNode.remove();
      }
      const cartData = document.getElementById("cart-data");
      const cartBadge = document.getElementById("cart-icon-badge");
      if (cartData) {
        cartData.innerText = `${document.querySelectorAll(".dropdown-item-close").length} `;
      }
      if (cartBadge) {
        cartBadge.innerText = `${document.querySelectorAll(".dropdown-item-close").length}`;
      }
      if (document.querySelectorAll(".dropdown-item-close").length == 0) {
        let elementHide = document.querySelector(".empty-header-item");
        let elementShow = document.querySelector(".empty-item");
        if (elementHide) elementHide.classList.add("hidden");
        if (elementShow) elementShow.classList.remove("hidden");
      }
    });
  });
}
/* for cart dropdown */

/* for notifications dropdown */
const headerbtn1 = document.querySelectorAll(".dropdown-item-close1");
if (headerbtn1.length > 0) {
  headerbtn1.forEach((button) => {
    button.addEventListener("click", (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (button.parentNode && button.parentNode.parentNode && button.parentNode.parentNode.parentNode) {
        button.parentNode.parentNode.parentNode.parentNode.remove();
      }
      const notifData = document.getElementById("notifiation-data");
      if (notifData) {
        notifData.innerText = `${document.querySelectorAll(".dropdown-item-close1").length} Unread`;
      }
      if (document.querySelectorAll(".dropdown-item-close1").length == 0) {
        let elementHide1 = document.querySelector(".empty-header-item1");
        let elementShow1 = document.querySelector(".empty-item1");
        if (elementHide1) elementHide1.classList.add("hidden");
        if (elementShow1) elementShow1.classList.remove("hidden");
      }
    });
  });
}
/* for notifications dropdown */
