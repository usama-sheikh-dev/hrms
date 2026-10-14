/**
 * Apply posting org-cascade updates without remorphing the whole Edit Employee page.
 * Server calls skipRender() and pushes a small JSON payload here.
 *
 * Do not use querySelector with wire:model.live — the "." in the attribute name is
 * invalid in CSS attribute selectors and throws SyntaxError.
 */
window.hrmsApplyPostingCascade = function hrmsApplyPostingCascade(payload) {
    if (! payload || typeof payload !== 'object') {
        return;
    }

    const root = document.getElementById('hrms-module-posting-form')
        || document.querySelector('[data-hrms-posting-cascade-root]');
    if (! root) {
        return;
    }

    const findByWireModel = (wireModel) => {
        const target = String(wireModel || '');
        if (! target) {
            return null;
        }
        const nodes = root.querySelectorAll('input, textarea, select');
        for (const el of nodes) {
            for (const attr of el.attributes) {
                const name = attr.name || '';
                if ((name === 'wire:model' || name.startsWith('wire:model.')) && attr.value === target) {
                    return el;
                }
            }
        }
        return null;
    };

    const setTextInput = (wireModel, value) => {
        const input = findByWireModel(wireModel);
        if (! input) {
            return;
        }
        const next = value == null ? '' : String(value);
        if (String(input.value) !== next) {
            input.value = next;
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
        const wrap = input.closest('.col-span-12, [class*="col-span"]') || input.parentElement;
        const visible = wrap?.querySelector('input:not([type="hidden"]), .form-control');
        if (visible && visible !== input && visible.hasAttribute('readonly')) {
            visible.value = next;
        }
    };

    const findDropdownRoot = (wireModel) => {
        const input = findByWireModel(wireModel);
        if (! input) {
            return null;
        }
        return input.closest('[data-dropdown-options]') || input.closest('[x-data]');
    };

    const setDropdownValue = (wireModel, value) => {
        const dd = findDropdownRoot(wireModel);
        if (! dd) {
            return;
        }
        const next = value == null || value === '' ? '' : String(value);
        const input = dd.querySelector('input[type="hidden"]');
        if (input && String(input.value) !== next) {
            input.value = next;
        }
        try {
            const stack = dd._x_dataStack || [];
            for (const data of stack) {
                if (! data) {
                    continue;
                }
                if (Object.prototype.hasOwnProperty.call(data, 'selectedValue')) {
                    data.selectedValue = next;
                }
                if (typeof data.setSelectedTitle === 'function') {
                    data.setSelectedTitle(next);
                } else if (Object.prototype.hasOwnProperty.call(data, 'selectedTitle') && next === '') {
                    data.selectedTitle = '';
                }
                break;
            }
        } catch (_) {}
    };

    const applyDropdown = (wireModel, options, value) => {
        const dd = findDropdownRoot(wireModel);
        if (! dd) {
            return;
        }
        const list = Array.isArray(options) ? options : [];
        try {
            dd.dataset.dropdownOptions = JSON.stringify(list);
        } catch (_) {}

        const input = dd.querySelector('input[type="hidden"]');
        if (input) {
            const next = value == null || value === '' ? '' : String(value);
            if (String(input.value) !== next) {
                input.value = next;
            }
        }

        try {
            const stack = dd._x_dataStack || [];
            for (const data of stack) {
                if (data && typeof data.refreshFromDom === 'function') {
                    data.refreshFromDom();
                    break;
                }
                if (data && typeof data.mergeOptionsFromDataset === 'function') {
                    data.mergeOptionsFromDataset();
                    if (typeof data.syncSelectedFromLivewire === 'function') {
                        data.syncSelectedFromLivewire();
                    }
                    break;
                }
            }
        } catch (_) {}
    };

    if (Object.prototype.hasOwnProperty.call(payload, 'employeeTypeName')) {
        setTextInput('postingForm.employeeTypeName', payload.employeeTypeName);
    }
    if (Object.prototype.hasOwnProperty.call(payload, 'duration')) {
        setTextInput('postingForm.duration', payload.duration);
    }

    if (Array.isArray(payload.designations)) {
        applyDropdown('postingForm.designationId', payload.designations, payload.designationId);
    } else if (Object.prototype.hasOwnProperty.call(payload, 'designationId')) {
        setDropdownValue('postingForm.designationId', payload.designationId);
    }

    const syncReportingEmptyMessages = (level, slot, meta) => {
        if (! slot) {
            return;
        }
        const visible = !! meta.visible;
        const optionsEmpty = Array.isArray(meta.options) && meta.options.length === 0;

        if (level === 'reporting_org_type') {
            const emptyEl = slot.querySelector('[data-hrms-posting-reporting-empty]');
            const hintEl = slot.querySelector('[data-hrms-posting-reporting-hint]');
            if (emptyEl) {
                emptyEl.style.display = visible && optionsEmpty ? '' : 'none';
            }
            if (hintEl) {
                hintEl.style.display = visible && Array.isArray(meta.options) && ! optionsEmpty ? '' : 'none';
            }
        }

        if (level === 'reporting_seat') {
            const emptyEl = slot.querySelector('[data-hrms-posting-reporting-seat-empty]');
            if (emptyEl) {
                emptyEl.style.display = visible && optionsEmpty ? '' : 'none';
            }
        }
    };

    /**
     * Sync required asterisk after skipRender cascade (create starts with empty officeScope,
     * so Blade baked required=false; Edit prefills so asterisks already match).
     */
    const syncRequiredMarker = (wireModel, required) => {
        const dd = findDropdownRoot(wireModel);
        if (! dd) {
            return;
        }
        const next = !! required;
        let syncedAlpine = false;
        try {
            const stack = dd._x_dataStack || [];
            for (const data of stack) {
                if (data && Object.prototype.hasOwnProperty.call(data, 'required')) {
                    data.required = next;
                    syncedAlpine = true;
                    break;
                }
            }
        } catch (_) {}

        // DOM fallback if Alpine stack is unavailable (wire:ignore / remorph edge cases).
        if (! syncedAlpine) {
            const star = dd.querySelector('[data-hrms-required-star]');
            if (star) {
                star.style.display = next ? '' : 'none';
            }
        }
    };

    const levels = payload.levels && typeof payload.levels === 'object' ? payload.levels : {};
    Object.keys(levels).forEach((level) => {
        const meta = levels[level] || {};
        const slot = root.querySelector(`[data-hrms-posting-level="${level}"]`);
        if (slot) {
            slot.style.display = meta.visible ? '' : 'none';
        }
        if (! meta.wireModel) {
            return;
        }
        // null/omitted options = visibility + value only (skip vacant-seat rebuild).
        if (Array.isArray(meta.options)) {
            applyDropdown(meta.wireModel, meta.options, meta.value ?? '');
            syncReportingEmptyMessages(level, slot, meta);
        } else if (Object.prototype.hasOwnProperty.call(meta, 'value')) {
            setDropdownValue(meta.wireModel, meta.value ?? '');
            if (! meta.visible) {
                syncReportingEmptyMessages(level, slot, { ...meta, options: [] });
            }
        }

        if (Object.prototype.hasOwnProperty.call(meta, 'required')) {
            syncRequiredMarker(meta.wireModel, meta.required);
        } else {
            // Default: required when visible (org cascade levels).
            syncRequiredMarker(meta.wireModel, !! meta.visible);
        }
    });

    const adminPool = !! payload.adminPool;
    root.querySelectorAll('[data-hrms-posting-admin-pool]').forEach((el) => {
        el.style.display = adminPool ? '' : 'none';
    });
    root.querySelectorAll('[data-hrms-posting-org-fields]').forEach((el) => {
        el.style.display = adminPool ? 'none' : '';
    });

    if (Object.prototype.hasOwnProperty.call(payload, 'opsPayScaleName')) {
        setTextInput('postingForm.opsPayScaleName', payload.opsPayScaleName);
    }

    if (Array.isArray(payload.opsDesignations)) {
        applyDropdown('postingForm.opsDesignationId', payload.opsDesignations, payload.opsDesignationId);
    } else if (Object.prototype.hasOwnProperty.call(payload, 'opsDesignationId')) {
        setDropdownValue('postingForm.opsDesignationId', payload.opsDesignationId);
    }

    const clearOpsLoading = (el) => {
        try {
            const stack = el._x_dataStack || [];
            for (const data of stack) {
                if (data && Object.prototype.hasOwnProperty.call(data, 'loading')) {
                    data.loading = false;
                    break;
                }
            }
        } catch (_) {}
    };

    if (Object.prototype.hasOwnProperty.call(payload, 'opsAllowed')) {
        root.querySelectorAll('[data-hrms-posting-ops]').forEach((el) => {
            el.style.display = payload.opsAllowed ? '' : 'none';
            if (! payload.opsAllowed) {
                try {
                    const stack = el._x_dataStack || [];
                    for (const data of stack) {
                        if (data && Object.prototype.hasOwnProperty.call(data, 'enabled')) {
                            data.enabled = false;
                        }
                        if (data && Object.prototype.hasOwnProperty.call(data, 'loading')) {
                            data.loading = false;
                        }
                    }
                } catch (_) {}
                setDropdownValue('postingForm.opsDesignationId', '');
            } else {
                // OPS pay scale / designation lists applied — stop the in-box loader.
                clearOpsLoading(el);
            }
        });
    } else if (
        Object.prototype.hasOwnProperty.call(payload, 'opsPayScaleName')
        || Array.isArray(payload.opsDesignations)
    ) {
        root.querySelectorAll('[data-hrms-posting-ops]').forEach(clearOpsLoading);
    }

    // Re-run Missing / touch validation after cascade show/hide (create starts empty;
    // newly visible org fields must enter the required set via isFieldRequired + DOM).
    const revalidatePostingTouch = () => {
        const touchHost = root.closest('.hrms-module-touch-form')
            || document.querySelector('.hrms-module-touch-form')
            || document.getElementById('hrms-module-posting-form');
        const api = touchHost && touchHost.__hrmsTouchApi;
        if (! api || typeof api.validateAll !== 'function') {
            return;
        }
        api.validateAll(!! api.submitAttempted);
    };
    revalidatePostingTouch();
    setTimeout(revalidatePostingTouch, 50);
    setTimeout(revalidatePostingTouch, 200);
};

export default window.hrmsApplyPostingCascade;
