/**
 * Registry table row "Actions" dropdowns — lightweight toggle (no Preline HSDropdown).
 *
 * Menus use position:fixed while open so they are not clipped by table overflow containers.
 */
(function () {
    const SELECTOR = '[data-table-actions-dropdown]';
    const OPEN_ATTR = 'data-table-actions-open';
    const PREVENT_AUTO_INIT_CLASS = '--prevent-on-load-init';
    const FIXED_MENU_CLASS = 'table-actions-dropdown-menu--fixed';

    function menuEl(root) {
        return root?.querySelector?.('.hs-dropdown-menu, .ti-dropdown-menu');
    }

    function toggleEl(root) {
        return root?.querySelector?.('.hs-dropdown-toggle, .ti-dropdown-toggle');
    }

    function isOpen(root) {
        return root?.hasAttribute?.(OPEN_ATTR) ?? false;
    }

    function resetMenuPosition(menu) {
        if (!menu) {
            return;
        }

        menu.classList.remove(FIXED_MENU_CLASS);
        menu.style.position = '';
        menu.style.top = '';
        menu.style.left = '';
        menu.style.right = '';
        menu.style.bottom = '';
        menu.style.minWidth = '';
        menu.style.zIndex = '';
        menu.style.marginTop = '';
    }

    function positionMenuFixed(root) {
        const toggle = toggleEl(root);
        const menu = menuEl(root);
        if (!toggle || !menu) {
            return;
        }

        menu.classList.add(FIXED_MENU_CLASS);
        menu.style.position = 'fixed';
        menu.style.zIndex = '1100';
        menu.style.minWidth = `${Math.max(toggle.offsetWidth, 128)}px`;
        menu.style.marginTop = '0';

        const rect = toggle.getBoundingClientRect();
        const menuHeight = menu.offsetHeight || 120;
        const gap = 4;
        const spaceBelow = window.innerHeight - rect.bottom;

        if (spaceBelow < menuHeight + gap && rect.top > menuHeight + gap) {
            menu.style.top = `${rect.top - menuHeight - gap}px`;
        } else {
            menu.style.top = `${rect.bottom + gap}px`;
        }

        menu.style.left = 'auto';
        menu.style.right = `${Math.max(8, window.innerWidth - rect.right)}px`;
    }

    function openDropdown(root) {
        if (!root) {
            return;
        }

        root.classList.add('open');
        root.setAttribute(OPEN_ATTR, '');

        const menu = menuEl(root);
        if (menu) {
            menu.classList.remove('hidden');
            menu.classList.add('block');
        }

        const toggle = toggleEl(root);
        toggle?.setAttribute('aria-expanded', 'true');

        requestAnimationFrame(() => {
            if (isOpen(root)) {
                positionMenuFixed(root);
            }
        });
    }

    function closeDropdown(root) {
        if (!root) {
            return;
        }

        root.classList.remove('open');
        root.removeAttribute(OPEN_ATTR);

        const menu = menuEl(root);
        resetMenuPosition(menu);
        if (menu) {
            menu.classList.add('hidden');
            menu.classList.remove('block');
        }

        const toggle = toggleEl(root);
        toggle?.setAttribute('aria-expanded', 'false');
    }

    function closeAllExcept(exceptRoot) {
        document.querySelectorAll(SELECTOR).forEach((el) => {
            if (exceptRoot && el === exceptRoot) {
                return;
            }
            closeDropdown(el);
        });
    }

    function repositionOpenMenus() {
        document.querySelectorAll(`${SELECTOR}[${OPEN_ATTR}]`).forEach((root) => {
            positionMenuFixed(root);
        });
    }

    function prepareElement(el) {
        el.classList.add(PREVENT_AUTO_INIT_CLASS);

        try {
            window.HSDropdown?.getInstance?.(el, true)?.destroy?.();
        } catch (_) {
            /* ignore */
        }
    }

    function initTableRowActionsDropdowns(root) {
        const scope = root?.querySelectorAll ? root : document;

        scope.querySelectorAll(SELECTOR).forEach((el) => {
            prepareElement(el);
            closeDropdown(el);
        });

        return scope.querySelectorAll(SELECTOR).length;
    }

    function scheduleInit(root) {
        window.setTimeout(() => initTableRowActionsDropdowns(root || document), 0);
    }

    if (!window.__tableRowActionsDropdownBound) {
        window.__tableRowActionsDropdownBound = true;

        document.addEventListener(
            'click',
            (e) => {
                const toggle = e.target.closest?.(
                    `${SELECTOR} .hs-dropdown-toggle, ${SELECTOR} .ti-dropdown-toggle`
                );

                if (toggle) {
                    e.preventDefault();
                    e.stopPropagation();

                    const root = toggle.closest(SELECTOR);
                    const wasOpen = isOpen(root);

                    closeAllExcept(null);

                    if (!wasOpen) {
                        openDropdown(root);
                    }

                    return;
                }

                if (!e.target.closest?.(SELECTOR)) {
                    closeAllExcept(null);
                }
            },
            true
        );

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeAllExcept(null);
            }
        });

        window.addEventListener('resize', repositionOpenMenus);

        document.addEventListener(
            'scroll',
            () => {
                if (document.querySelector(`${SELECTOR}[${OPEN_ATTR}]`)) {
                    repositionOpenMenus();
                }
            },
            true
        );
    }

    function bindLivewire() {
        if (typeof Livewire === 'undefined') {
            return;
        }

        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', () => scheduleInit(document));
        });
    }

    document.addEventListener('livewire:navigated', () => scheduleInit(document));

    bindLivewire();

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => scheduleInit(document));
    } else {
        scheduleInit(document);
    }

    window.initTableRowActionsDropdowns = initTableRowActionsDropdowns;
})();
