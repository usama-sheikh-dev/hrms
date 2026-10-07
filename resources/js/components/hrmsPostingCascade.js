/**
 * Apply posting org-cascade updates without remorphing the whole Edit Employee page.
 * Server calls skipRender() and pushes a small JSON payload here.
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

    const setTextInput = (wireModel, value) => {
        const input = root.querySelector(
            `input[wire\\:model.live="${wireModel}"], input[wire\\:model.defer="${wireModel}"], input[wire\\:model="${wireModel}"]`
        );
        if (! input) {
            return;
        }
        const next = value == null ? '' : String(value);
        if (String(input.value) !== next) {
            input.value = next;
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
        // Readonly display fields (employment type label) often mirror via Alpine/sibling.
        const wrap = input.closest('.col-span-12, [class*="col-span"]') || input.parentElement;
        const visible = wrap?.querySelector('input:not([type="hidden"]), .form-control');
        if (visible && visible !== input && visible.hasAttribute('readonly')) {
            visible.value = next;
        }
    };

    const findDropdownRoot = (wireModel) => {
        const input = root.querySelector(
            `input[wire\\:model.live="${wireModel}"], input[wire\\:model.defer="${wireModel}"]`
        );
        if (! input) {
            return null;
        }
        return input.closest('[data-dropdown-options]') || input.closest('[x-data]');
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

        const input = dd.querySelector('input[type="hidden"][x-ref="hiddenInput"], input[type="hidden"]');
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

    if (payload.designations) {
        applyDropdown('postingForm.designationId', payload.designations, payload.designationId);
    }

    const levels = payload.levels && typeof payload.levels === 'object' ? payload.levels : {};
    Object.keys(levels).forEach((level) => {
        const meta = levels[level] || {};
        const slot = root.querySelector(`[data-hrms-posting-level="${level}"]`);
        if (slot) {
            slot.style.display = meta.visible ? '' : 'none';
        }
        if (meta.wireModel) {
            applyDropdown(meta.wireModel, meta.options || [], meta.value ?? '');
        }
    });

    const adminPool = !! payload.adminPool;
    root.querySelectorAll('[data-hrms-posting-admin-pool]').forEach((el) => {
        el.style.display = adminPool ? '' : 'none';
    });
    root.querySelectorAll('[data-hrms-posting-org-fields]').forEach((el) => {
        el.style.display = adminPool ? 'none' : '';
    });

    if (Object.prototype.hasOwnProperty.call(payload, 'timeScaleAllowed')) {
        root.querySelectorAll('[data-hrms-posting-time-scale]').forEach((el) => {
            el.style.display = payload.timeScaleAllowed ? '' : 'none';
        });
    }
};

export default window.hrmsApplyPostingCascade;
