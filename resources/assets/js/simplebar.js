(function () {
    "use strict";

    // Only initialize if element exists and SimpleBar is loaded
    var myElement = document.getElementById('sidebar-scroll');
    if (myElement && typeof SimpleBar !== 'undefined') {
        try {
            new SimpleBar(myElement, { autoHide: true });
        } catch(e) {
            // Silently fail if element is not suitable for SimpleBar
            console.warn('SimpleBar initialization skipped:', e);
        }
    }

})();
