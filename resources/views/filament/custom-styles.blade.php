<!-- ICONS CSS -->
<link href="{{ asset('build/assets/icon-fonts/icons.css') }}" rel="stylesheet" data-navigate-track="reload">

<!-- APP SCSS -->
<link
    rel="stylesheet"
    href="{{ Vite::asset('resources/sass/app.scss') }}"
    data-navigate-track="reload"
/>

<!-- APP CSS -->
<link
    rel="stylesheet"
    href="{{ Vite::asset('resources/css/app.css') }}"
    data-navigate-track="reload"
/>

<!-- NODE WAVES CSS -->
<link href="{{ asset('build/assets/libs/node-waves/waves.min.css') }}" rel="stylesheet" data-navigate-track="reload">

<!-- SIMPLEBAR CSS -->
<link rel="stylesheet" href="{{ asset('build/assets/libs/simplebar/simplebar.min.css') }}" data-navigate-track="reload">

<!-- COLOR PICKER CSS -->
<link rel="stylesheet" href="{{ asset('build/assets/libs/flatpickr/flatpickr.min.css') }}" data-navigate-track="reload">
<link rel="stylesheet" href="{{ asset('build/assets/libs/@simonwep/pickr/themes/nano.min.css') }}" data-navigate-track="reload">

<!-- Choices Css -->
<link rel="stylesheet" href="{{ asset('build/assets/libs/choices.js/public/assets/styles/choices.min.css') }}" data-navigate-track="reload">

<!-- Auto Complete CSS -->
<link rel="stylesheet" href="{{ asset('build/assets/libs/@tarekraafat/autocomplete.js/css/autoComplete.css') }}" data-navigate-track="reload">

<!-- CUSTOM FILAMENT STYLES -->
<style>
    /* Hide dashboard heading */
    .fi-header-heading,
    .fi-header {
        display: none !important;
    }
    
    /* Ensure full width layout */
    .fi-main {
        max-width: 100% !important;
        width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    
    .fi-main-ctn {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    
    /* Full width for page content */
    .fi-page-content {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    
    /* Remove any container padding/margin that limits width */
    .fi-page-main {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    
    /* Ensure container-fluid uses full width */
    .main-content.app-content {
        width: 100% !important;
        max-width: 100% !important;
    }
    
    .main-content .container-fluid {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 1rem !important;
        padding-right: 1rem !important;
    }
    
    /* Remove Filament's default page padding */
    .fi-page {
        padding: 0 !important;
        min-height: calc(100vh - 200px) !important;
    }
    
    /* Full width for layout */
    .fi-layout {
        width: 100% !important;
    }
    
    /* Ensure content doesn't go under footer */
    .fi-page-main {
        padding-bottom: 4rem !important;
        margin-bottom: 0 !important;
        min-height: calc(100vh - 250px) !important;
    }
    
    /* Proper spacing for main content */
    .main-content.app-content {
        min-height: auto !important;
        padding-bottom: 6rem !important;
        margin-bottom: 0 !important;
        position: relative !important;
    }
    
    /* Ensure container has proper spacing */
    .main-content .container-fluid {
        padding-bottom: 4rem !important;
        margin-bottom: 3rem !important;
        position: relative !important;
    }
    
    /* Ensure page wrapper has proper spacing */
    .page {
        min-height: 100vh !important;
        display: flex !important;
        flex-direction: column !important;
    }
    
    /* Main content area should take available space */
    .main-content {
        flex: 1 !important;
        padding-bottom: 6rem !important;
    }
    
    /* Fix for Filament page content wrapper */
    .fi-page-content {
        padding-bottom: 4rem !important;
        min-height: calc(100vh - 300px) !important;
    }
    
    /* Ensure proper layout structure */
    .fi-main {
        padding-bottom: 4rem !important;
        min-height: calc(100vh - 200px) !important;
    }
    
    /* Ensure main container has proper spacing */
    .fi-main-ctn {
        padding-bottom: 4rem !important;
    }
    
    /* Prevent content overflow */
    .fi-body {
        overflow-x: hidden !important;
    }
    
    /* Hide Filament navigation tabs */
    .fi-topbar,
    .fi-topbar-nav,
    .fi-navigation,
    .fi-sidebar,
    .fi-sidebar-nav,
    nav[aria-label="Main navigation"],
    .fi-topbar-item,
    .fi-navigation-item {
        display: none !important;
    }
    
    /* Hide Filament top navigation bar */
    .fi-topbar-container,
    .fi-topbar-content {
        display: none !important;
    }
    
    /* Fix header position - always stay at top - CRITICAL */
    .app-header {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        z-index: 100 !important;
        transform: translateZ(0) !important;
        will-change: auto !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    /* Prevent sticky.js from moving header */
    .app-header.sticky,
    .app-header.sticky-pin,
    .app-header[class*="sticky"] {
        position: fixed !important;
        top: 0 !important;
        transform: translateZ(0) !important;
        margin-top: 0 !important;
    }
    
    /* Prevent layout shifts during Livewire updates */
    [wire\:id] {
        contain: layout style paint !important;
    }
    
    /* Ensure main content doesn't cause header to shift */
    .main-content {
        contain: layout style !important;
    }
    
    /* Ensure main content has proper spacing below fixed header */
    .main-content.app-content {
        margin-top: 4.25rem !important;
        padding-top: 0 !important;
    }
    
    /* Prevent page wrapper from affecting header */
    .page {
        padding-top: 0 !important;
        margin-top: 0 !important;
    }
    
    /* Ensure body doesn't cause shifts */
    body {
        padding-top: 0 !important;
        margin-top: 0 !important;
    }

</style>

<script>
    // COMPLETE OVERRIDE - Prevent header from moving EVER
    (function() {
        // Override sticky.js function BEFORE it loads
        const originalStickyFn = window.stickyFn;
        
        function forceHeaderFixed() {
            const header = document.getElementById('header');
            if (header) {
                // Use requestAnimationFrame for smooth updates
                requestAnimationFrame(function() {
                    // Force all position-related styles
                    header.style.cssText += 'position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; z-index: 100 !important; transform: translateZ(0) !important; margin-top: 0 !important; margin-bottom: 0 !important; padding-top: 0 !important;';
                    
                    // Remove problematic classes
                    if (header.classList.contains('sticky-pin')) {
                        header.classList.remove('sticky-pin');
                    }
                    
                    // Force rect position
                    const rect = header.getBoundingClientRect();
                    if (rect.top !== 0) {
                        header.style.top = '0px';
                    }
                });
            }
        }
        
        // Override sticky.js scroll handler
        const originalAddEventListener = window.addEventListener;
        window.addEventListener = function(type, listener, options) {
            if (type === 'scroll' && listener && listener.toString().includes('stickyFn')) {
                // Don't add the sticky scroll listener for header
                const header = document.getElementById('header');
                if (header) {
                    // Add our own scroll handler that does nothing to header
                    return originalAddEventListener.call(this, type, function(e) {
                        forceHeaderFixed();
                        // Don't call original listener
                    }, options);
                }
            }
            return originalAddEventListener.call(this, type, listener, options);
        };
        
        // Apply header fix on key events only (much more performant)
        const applyHeaderFix = () => {
            requestAnimationFrame(forceHeaderFixed);
        };
        
        // Apply on page load
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', applyHeaderFix);
        } else {
            applyHeaderFix();
        }
        
        // Apply on window resize and scroll (throttled)
        let resizeTimeout;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(applyHeaderFix, 100);
        });
        
        // Livewire hooks (only when actually needed)
        document.addEventListener('livewire:init', function() {
            Livewire.hook('morph.updated', applyHeaderFix);
        });
        
        if (window.Livewire) {
            Livewire.hook('morph.updating', () => forceHeaderFixed());
            Livewire.hook('morph.updated', () => {
                requestAnimationFrame(forceHeaderFixed);
                requestAnimationFrame(() => requestAnimationFrame(forceHeaderFixed));
            });
        }
        
        // MutationObserver - watch everything
        const observer = new MutationObserver(function() {
            forceHeaderFixed();
        });
        
        // Observe header and all ancestors
        function observeHeader() {
            const header = document.getElementById('header');
            if (header) {
                observer.observe(header, {
                    attributes: true,
                    attributeFilter: ['class', 'style'],
                    childList: true,
                    subtree: false
                });
                
                // Observe parent chain
                let parent = header.parentElement;
                let depth = 0;
                while (parent && depth < 3) {
                    observer.observe(parent, {
                        attributes: true,
                        childList: true,
                        subtree: false
                    });
                    parent = parent.parentElement;
                    depth++;
                }
            } else {
                setTimeout(observeHeader, 50);
            }
        }
        
        observeHeader();
        
        // All event listeners
        ['scroll', 'resize', 'touchmove', 'wheel'].forEach(function(event) {
            window.addEventListener(event, forceHeaderFixed, { passive: true, capture: true });
        });
    })();

    // NOTIFICATION DEBUGGER
    document.addEventListener('livewire:init', () => {
        Livewire.on('notification-sent', (event) => {
            console.log('Notification received on frontend:', event);
        });
    });
</script>
