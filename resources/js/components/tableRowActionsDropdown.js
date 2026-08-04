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
    const HS_OPEN_CLASS = 'hs-dropdown-open';

    /** Ignore toggle clicks briefly after modal/backdrop teardown (click-through). */
    let suppressToggleUntil = 0;
    /** Prevent open→close double-fire from duplicate listeners / synthetic clicks. */
    let toggleLockUntil = 0;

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
        menu.style.opacity = '';
        menu.style.visibility = '';
        menu.style.display = '';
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
        menu.style.opacity = '1';
        menu.style.visibility = 'visible';
        menu.style.display = 'block';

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

        root.classList.add('open', HS_OPEN_CLASS);
        root.setAttribute(OPEN_ATTR, '');

        const menu = menuEl(root);
        if (menu) {
            menu.classList.remove('hidden');
            menu.classList.add('block');
            menu.style.opacity = '1';
            menu.style.visibility = 'visible';
            menu.style.display = 'block';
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

        root.classList.remove('open', HS_OPEN_CLASS);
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

    /**
     * Prepare dropdown roots without force-closing open menus.
     */
    function initTableRowActionsDropdowns(root) {
        const scope = root?.querySelectorAll ? root : document;

        scope.querySelectorAll(SELECTOR).forEach((el) => {
            prepareElement(el);

            if (!isOpen(el)) {
                const menu = menuEl(el);
                if (menu && !menu.classList.contains('hidden')) {
                    menu.classList.add('hidden');
                    menu.classList.remove('block');
                }
            } else {
                positionMenuFixed(el);
            }
        });

        return scope.querySelectorAll(SELECTOR).length;
    }

    function scheduleInit(root) {
        window.setTimeout(() => initTableRowActionsDropdowns(root || document), 0);
    }

    function suppressTogglesBriefly(ms = 350) {
        suppressToggleUntil = Date.now() + ms;
        closeAllExcept(null);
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
                    e.stopImmediatePropagation();

                    if (Date.now() < suppressToggleUntil || Date.now() < toggleLockUntil) {
                        return;
                    }

                    const root = toggle.closest(SELECTOR);
                    const wasOpen = isOpen(root);

                    closeAllExcept(null);

                    if (!wasOpen) {
                        openDropdown(root);
                        toggleLockUntil = Date.now() + 250;
                    }

                    return;
                }

                // Choosing a menu item (More, Edit, etc.): close menu, let Livewire handle the click.
                const menuAction = e.target.closest?.(
                    `${SELECTOR} .ti-dropdown-item, ${SELECTOR} .hs-dropdown-menu a, ${SELECTOR} .hs-dropdown-menu button`
                );
                if (menuAction) {
                    closeAllExcept(null);
                    suppressTogglesBriefly(300);
                    return;
                }

                if (!e.target.closest?.(SELECTOR)) {
                    // Backdrop / modal close often sits under the cursor; don't let that
                    // immediately re-open Actions via click-through.
                    if (
                        e.target.closest?.(
                            '[wire\\:click*="closeEmployeeActionModal"], .fi-modal-close-btn, [data-employee-action-modal]'
                        )
                    ) {
                        suppressTogglesBriefly(400);
                        return;
                    }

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

            Livewire.hook('commit', ({ commit, respond }) => {
                const calls = commit?.calls || [];
                const touchesModal = calls.some((call) => {
                    const method = call?.method || call?.[0] || '';
                    return (
                        method === 'closeEmployeeActionModal' ||
                        method === 'closeInactiveModal' ||
                        method === 'openMoreActionsModal' ||
                        method === 'selectEmployeeMoreAction' ||
                        method === 'backToEmployeeMoreActionsPicker' ||
                        method === 'openInactiveModal'
                    );
                });

                if (!touchesModal) {
                    return;
                }

                respond(() => {
                    suppressTogglesBriefly(400);
                    scheduleInit(document);
                });
            });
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
