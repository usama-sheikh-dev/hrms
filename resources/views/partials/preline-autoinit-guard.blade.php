{{--
  Preline registers window "load" autoInit for every component. After Livewire morphs,
  some collections hand undefined nodes into constructors (el.getAttribute → crash),
  which can leave UI loaders stuck. Wrap autoInit safely before the load event runs.
--}}
<script>
(function () {
    function wrapAutoInit(owner, label) {
        if (!owner || typeof owner.autoInit !== 'function' || owner.autoInit.__hrmsSafe) {
            return;
        }
        var original = owner.autoInit.bind(owner);
        owner.autoInit = function () {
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
        wrapAutoInit(window.HSStaticMethods, 'HSStaticMethods');
        Object.keys(window).forEach(function (key) {
            if (key.indexOf('HS') !== 0) {
                return;
            }
            wrapAutoInit(window[key], key);
        });
    }

    patchPrelineAutoInit();
    // Components may finish registering after this script; patch again on next tick.
    setTimeout(patchPrelineAutoInit, 0);
})();
</script>
