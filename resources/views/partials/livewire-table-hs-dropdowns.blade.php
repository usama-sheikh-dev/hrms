{{-- After Livewire: re-bind Preline only for hs-dropdown inside table tbody (action menus). --}}
<script>
(function () {
    var debounceTimer = null;
    var hooksAttached = false;

    function isSyncableTableDropdown(el) {
        return el
            && el.nodeType === 1
            && el.isConnected
            && typeof el.getAttribute === 'function'
            && !el.hasAttribute('data-table-actions-dropdown')
            && !el.classList.contains('--prevent-on-load-init');
    }

    function syncTableActionDropdowns() {
        try {
            var list = Array.from(document.querySelectorAll('table tbody .hs-dropdown')).filter(isSyncableTableDropdown);
            if (!list.length) {
                return;
            }
            list.forEach(function (el) {
                try {
                    if (typeof HSDropdown !== 'undefined' && typeof HSDropdown.getInstance === 'function') {
                        var inst = HSDropdown.getInstance(el);
                        if (inst && typeof inst.destroy === 'function') {
                            inst.destroy();
                        }
                    }
                } catch (e) { /* ignore */ }
                if (!el.parentNode) {
                    return;
                }
                var clone = el.cloneNode(true);
                el.parentNode.replaceChild(clone, el);
            });
            // Only re-init filtered dropdowns. Never call global HSStaticMethods.autoInit() —
            // it walks the whole page and throws on detached/orphan Preline nodes after morph
            // (getAttribute of undefined), which can leave Livewire tab loaders stuck.
            var fresh = Array.from(document.querySelectorAll('table tbody .hs-dropdown')).filter(isSyncableTableDropdown);
            if (!fresh.length) {
                return;
            }
            if (typeof HSStaticMethods !== 'undefined' && HSStaticMethods.dropdown && typeof HSStaticMethods.dropdown.autoInit === 'function') {
                HSStaticMethods.dropdown.autoInit(fresh);
            }
        } catch (err) {
            console.debug('Table hs-dropdown sync skipped:', err);
        }
    }

    function scheduleSync() {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        debounceTimer = setTimeout(function () {
            debounceTimer = null;
            syncTableActionDropdowns();
        }, 150);
    }

    function attachLivewireHooks() {
        if (hooksAttached || typeof Livewire === 'undefined') {
            return;
        }
        hooksAttached = true;

        Livewire.on('filters-reset', function () {
            setTimeout(function () {
                document.querySelectorAll('[x-data*="reusableDropdown"]').forEach(function (dropdown) {
                    if (!dropdown || !dropdown.__x || !dropdown.__x.$data) {
                        return;
                    }
                    var data = dropdown.__x.$data;
                    if (typeof data.clearWireSelection === 'function') {
                        data.clearWireSelection();
                        return;
                    }
                    data.selectedValue = null;
                    data.selectedTitle = '';
                    var hidden = dropdown.querySelector('input[type="hidden"]');
                    if (hidden) {
                        hidden.value = '';
                        hidden.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });
            }, 50);
        });

        Livewire.hook('commit', function (ref) {
            var respond = ref.respond;
            respond(function () {
                scheduleSync();
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        syncTableActionDropdowns();
    });

    window.addEventListener('user-list-row-deleted', function () {
        scheduleSync();
    });

    document.addEventListener('livewire:init', attachLivewireHooks);
    if (typeof Livewire !== 'undefined' && Livewire.initialized) {
        attachLivewireHooks();
    }
})();
</script>
