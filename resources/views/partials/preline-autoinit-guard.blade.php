{{--
  Preline registers window "load" autoInit for every component. After Livewire morphs,
  some collections hand undefined nodes into constructors (el.getAttribute → crash),
  which can leave UI loaders stuck. Also HSOverlay resize assumes $hsOverlayCollection
  is always an array — when it is undefined, Chrome throws:
  "Cannot read properties of undefined (reading 'length')".
--}}
<script>
(function () {
    var COLLECTION_KEYS = [
        '$hsAccordionCollection',
        '$hsCarouselCollection',
        '$hsCollapseCollection',
        '$hsComboBoxCollection',
        '$hsCopyMarkupCollection',
        '$hsDataTableCollection',
        '$hsDropdownCollection',
        '$hsInputNumberCollection',
        '$hsOverlayCollection',
        '$hsPinInputCollection',
        '$hsRemoveElementCollection',
        '$hsScrollspyCollection',
        '$hsSelectCollection',
        '$hsStepperCollection',
        '$hsStrongPasswordCollection',
        '$hsTabsCollection',
        '$hsTextareaAutoHeightCollection',
        '$hsThemeSwitchCollection',
        '$hsToggleCountCollection',
        '$hsTogglePasswordCollection',
        '$hsTooltipCollection',
        '$hsTreeViewCollection',
        '$hsLayoutSplitterCollection',
    ];

    function ensureCollections() {
        for (var i = 0; i < COLLECTION_KEYS.length; i++) {
            var key = COLLECTION_KEYS[i];
            if (! Array.isArray(window[key])) {
                window[key] = [];
            }
        }
    }

    function wrapAutoInit(owner, label) {
        if (! owner || typeof owner.autoInit !== 'function' || owner.autoInit.__hrmsSafe) {
            return;
        }
        var original = owner.autoInit.bind(owner);
        owner.autoInit = function () {
            ensureCollections();
            try {
                var args = Array.prototype.slice.call(arguments);
                if (args.length && Array.isArray(args[0])) {
                    args[0] = args[0].filter(function (el) {
                        return el && el.nodeType === 1 && typeof el.getAttribute === 'function' && el.isConnected;
                    });
                }
                return original.apply(owner, args);
            } catch (err) {
                if (typeof console !== 'undefined' && console.debug) {
                    console.debug('Preline autoInit skipped (' + label + '):', err);
                }
            }
        };
        owner.autoInit.__hrmsSafe = true;
    }

    function patchPrelineAutoInit() {
        ensureCollections();
        wrapAutoInit(window.HSStaticMethods, 'HSStaticMethods');
        Object.keys(window).forEach(function (key) {
            if (key.indexOf('HS') !== 0) {
                return;
            }
            wrapAutoInit(window[key], key);
        });
    }

    ensureCollections();
    patchPrelineAutoInit();
    // Components may finish registering after this script; patch again on next tick.
    setTimeout(patchPrelineAutoInit, 0);

    // HSOverlay resize handler reads window.$hsOverlayCollection.length without a null check.
    window.addEventListener('resize', ensureCollections, true);
    window.addEventListener('load', ensureCollections, true);

    // After Livewire morphs, collections can be wiped or left stale — re-ensure.
    document.addEventListener('livewire:init', function () {
        if (! window.Livewire || typeof window.Livewire.hook !== 'function') {
            return;
        }
        window.Livewire.hook('morph.updated', ensureCollections);
        window.Livewire.hook('commit', function ({ succeed }) {
            succeed(ensureCollections);
        });
    });
})();
</script>
