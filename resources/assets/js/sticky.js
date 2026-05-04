
"use strict";
(() => {
  function stickyFn() {
    var navbar = document.getElementById("sidebar");
    var navbar1 = document.getElementById("header");
    
    // Check if elements exist before accessing their properties
    if (!navbar || !navbar1) {
      return; // Exit early if elements don't exist
    }
    
    if (window.scrollY >= 75) {
      navbar.classList.add("sticky-pin")
      navbar1.classList.add("sticky-pin")
    } else {
      navbar.classList.remove("sticky-pin");
      navbar1.classList.remove("sticky-pin");
    }
  }
  
  // Only set up event listeners if elements exist
  window.addEventListener('DOMContentLoaded', function() {
    var navbar = document.getElementById("sidebar");
    var navbar1 = document.getElementById("header");
    
    if (navbar && navbar1) {
      window.addEventListener('scroll', stickyFn);
      stickyFn(); // Call once on load
    }
  });
})();

