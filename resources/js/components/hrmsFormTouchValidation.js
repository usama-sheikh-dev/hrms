/**
 * Registration-style touch (blur) validation for HRMS Filament forms.
 *
 * - Errors show only after a field is touched (blur/input/change) or submit is attempted.
 * - Required dropdowns participate via hidden wire:model inputs + bubbling input on select.
 * - Missing: footer + disabled Save still driven by the same validateAll().
 */
(function () {
    function isEmptyValue(value) {
        return (
            value === null ||
            typeof value === 'undefined' ||
            value === false ||
            value === '' ||
            (typeof value === 'string' && value.trim() === '')
        );
    }

    function wireKey(prefix, shortKey) {
        if (!shortKey) {
            return '';
        }
        if (String(shortKey).startsWith('data.') || String(shortKey).startsWith('form.')) {
            return String(shortKey);
        }
        return `${prefix}${shortKey}`;
    }

    function shortKeyFromWire(prefix, wireModel) {
        if (!wireModel) {
            return '';
        }
        const wm = String(wireModel);
        if (prefix && wm.startsWith(prefix)) {
            return wm.slice(prefix.length);
        }
        if (wm.startsWith('data.')) {
            return wm.slice(5);
        }
        if (wm.startsWith('form.')) {
            return wm.slice(5);
        }
        return wm;
    }

    /**
     * Livewire paths that participate in blur/touch validation.
     * Includes employee More-Actions module forms/repeaters (deputationRows, etc.).
     */
    function isTrackedWireModel(wm, wirePrefix) {
        if (!wm || typeof wm !== 'string') {
            return false;
        }
        const prefixes = [
            wirePrefix,
            'data.',
            'form.',
            'allocationRows.',
            'pendingDocumentTypes.',
            'pendingDocumentFiles.',
            'existingDocuments.',
            'existingDocumentReplacementFiles.',
            'educationForm.',
            'serviceRecordRows.',
            'trainingRows.',
            'deputationRows.',
            'disciplinaryRows.',
            'medicalReimbursementRows.',
            'deathCaseForm.',
            'houseRequisitionForm.',
            'extensionForm.',
            'chargeForm.',
            'postingForm.',
            'inactiveForm.',
            'deputationForm.',
        ];
        return prefixes.some((p) => p && wm.startsWith(p));
    }

    /**
     * @param {object} options
     * @param {string} options.formId
     * @param {Record<string,string>} [options.requiredFields] short keys => labels
     * @param {Record<string,string>} [options.personalRequiredFields] subset for tab Next / personal Missing
     * @param {string} [options.wirePrefix='data.']
     * @param {string} [options.errClass='hrms-form-ctl-err']
     * @param {string} [options.datasetGuard]
     * @param {string} [options.commitHookKey]
     * @param {string[]} [options.formIdsForCommit]
     * @param {(key:string, data:object, formEl:HTMLElement|null)=>boolean} [options.isFieldRequired]
     * @param {(key:string, label:string, data:object)=>string} [options.messageFor]
     * @param {(ctx:{data:object, formEl:HTMLElement|null, wire:object|null})=>Array<{key:string,label:string,value:any}>} [options.extraRequiredChecks]
     * @param {string} [options.wireDataKey='data'] Livewire property holding fields (data|form)
     * @param {string} [options.wirePrefix] defaults to `${wireDataKey}.`
     */
    window.createHrmsTouchForm = function createHrmsTouchForm(options) {
        const formId = options.formId || 'hrms-form';
        const requiredFields = options.requiredFields || {};
        const personalRequiredFields = options.personalRequiredFields || null;
        const wireDataKey = options.wireDataKey || 'data';
        const wirePrefix = options.wirePrefix || `${wireDataKey}.`;
        const errClass = options.errClass || 'hrms-form-ctl-err';
        const datasetGuard = options.datasetGuard || 'hrmsTouchFormBound';
        const commitHookKey = options.commitHookKey || '__hrmsTouchFormCommitHook';
        const formIdsForCommit = options.formIdsForCommit || [formId];
        const isFieldRequired =
            typeof options.isFieldRequired === 'function'
                ? options.isFieldRequired
                : () => true;
        const messageFor =
            typeof options.messageFor === 'function'
                ? options.messageFor
                : (_key, label) => `${label} is required.`;
        const extraRequiredChecks =
            typeof options.extraRequiredChecks === 'function' ? options.extraRequiredChecks : null;

        return {
            isFormValid: true,
            isPersonalFormValid: true,
            missingFieldLabels: [],
            missingPersonalFieldLabels: [],
            errors: {},
            touchedFields: new Set(),
            submitAttempted: false,
            _debounce: null,

            getMissingFieldLabels() {
                return this.missingFieldLabels || [];
            },

            getMissingPersonalFieldLabels() {
                return this.missingPersonalFieldLabels || [];
            },

            collectSnapshot() {
                if (!this.$wire || !this.$wire[wireDataKey]) {
                    return {};
                }
                return { ...this.$wire[wireDataKey] };
            },

            resolveRequiredFields(data, formEl, sourceFields) {
                const base = sourceFields || requiredFields;
                if (typeof options.resolveRequiredFields === 'function' && sourceFields === undefined) {
                    return options.resolveRequiredFields(data, formEl, { ...requiredFields }) || {};
                }

                const fields = { ...base };
                Object.keys(fields).forEach((key) => {
                    if (!isFieldRequired(key, data, formEl)) {
                        delete fields[key];
                    }
                });
                return fields;
            },

            validateAll(markAllTouched) {
                const formEl = document.getElementById(formId);
                const data = this.collectSnapshot();
                const fields = this.resolveRequiredFields(data, formEl);
                const next = {};
                const missing = [];
                const personalMissing = [];
                const personalKeySet = personalRequiredFields
                    ? new Set(Object.keys(this.resolveRequiredFields(data, formEl, personalRequiredFields)))
                    : null;

                if (markAllTouched) {
                    Object.keys(fields).forEach((key) => {
                        this.touchedFields.add(wireKey(wirePrefix, key));
                    });
                }

                Object.keys(fields).forEach((key) => {
                    const label = fields[key];
                    const value = data[key];
                    if (isEmptyValue(value)) {
                        const fullKey = wireKey(wirePrefix, key);
                        next[fullKey] = messageFor(key, label, data);
                        if (missing.indexOf(label) === -1) {
                            missing.push(label);
                        }
                        if (personalKeySet && personalKeySet.has(key) && personalMissing.indexOf(label) === -1) {
                            personalMissing.push(label);
                        }
                    }
                });

                if (extraRequiredChecks) {
                    const extras = extraRequiredChecks({
                        data,
                        formEl,
                        wire: this.$wire || null,
                    }) || [];
                    extras.forEach((item) => {
                        if (!item || !item.key || !item.label) {
                            return;
                        }
                        if (markAllTouched) {
                            this.touchedFields.add(item.key);
                        }
                        if (isEmptyValue(item.value)) {
                            next[item.key] = messageFor(item.key, item.label, data);
                            if (missing.indexOf(item.label) === -1) {
                                missing.push(item.label);
                            }
                        }
                    });
                }

                // Personal-only required map (Next tab) — include conditionals even if not in full map yet.
                if (personalRequiredFields) {
                    const personalFields = this.resolveRequiredFields(data, formEl, personalRequiredFields);
                    Object.keys(personalFields).forEach((key) => {
                        const label = personalFields[key];
                        if (isEmptyValue(data[key]) && personalMissing.indexOf(label) === -1) {
                            personalMissing.push(label);
                        }
                    });
                }

                this.errors = next;
                this.missingFieldLabels = missing;
                this.missingPersonalFieldLabels = personalRequiredFields ? personalMissing : missing;
                this.isFormValid = Object.keys(next).length === 0;
                this.isPersonalFormValid = personalRequiredFields
                    ? personalMissing.length === 0
                    : this.isFormValid;

                // Nested Documents panel proxies showErr; nudge it to re-render.
                if (formEl) {
                    formEl.dispatchEvent(
                        new CustomEvent('hrms-touch-validated', { bubbles: false })
                    );
                }

                return this.isFormValid;
            },

            validateAllDebounced() {
                if (this._debounce) {
                    clearTimeout(this._debounce);
                }
                this._debounce = setTimeout(() => this.validateAll(this.submitAttempted), 150);
            },

            showErr(key) {
                const fullKey = wireKey(wirePrefix, shortKeyFromWire(wirePrefix, key) || key);
                const touched =
                    this.touchedFields.has(fullKey) ||
                    this.touchedFields.has(key) ||
                    this.submitAttempted;
                if (!touched) {
                    return '';
                }
                return this.errors[fullKey] || this.errors[key] || '';
            },

            ctlErrClass(key) {
                return this.showErr(key) ? errClass : '';
            },

            markTouchedFromEvent(evt) {
                const form = document.getElementById(formId);
                const el = evt?.target;
                if (!el || !form?.contains(el)) {
                    return;
                }

                // Documents: deferred type inputs (no wire:model until Save).
                const pendingTypeKey = el.getAttribute?.('data-pending-doc-type');
                if (pendingTypeKey) {
                    this.touchedFields.add('pendingDocumentTypes.' + pendingTypeKey);
                    return;
                }
                const existingDocIndex = el.getAttribute?.('data-existing-doc-index');
                if (existingDocIndex !== null && existingDocIndex !== '') {
                    this.touchedFields.add(
                        'existingDocuments.' + existingDocIndex + '.documentType'
                    );
                    return;
                }
                // Documents: deferred file picker (native input until Save upload).
                const lwModel = el.getAttribute?.('data-lw-model');
                if (
                    lwModel &&
                    (lwModel.startsWith('pendingDocumentFiles.') ||
                        lwModel.startsWith('existingDocumentReplacementFiles.'))
                ) {
                    this.touchedFields.add(lwModel);
                    return;
                }

                const attrs = Array.from(el.attributes || []);
                for (let i = 0; i < attrs.length; i++) {
                    const attr = attrs[i];
                    if (!attr?.name || !attr.name.startsWith('wire:model')) {
                        continue;
                    }
                    const wm = attr.value;
                    if (wm && isTrackedWireModel(wm, wirePrefix)) {
                        this.touchedFields.add(wm);
                        return;
                    }
                }

                const ddRoot = el.closest?.('[x-data*="reusableDropdown"]');
                if (ddRoot && form.contains(ddRoot)) {
                    const hid = ddRoot.querySelector('input[type="hidden"]');
                    if (hid) {
                        const wm =
                            hid.getAttribute('wire:model.defer') ||
                            hid.getAttribute('wire:model.live') ||
                            hid.getAttribute('wire:model.blur') ||
                            hid.getAttribute('wire:model');
                        if (wm) {
                            this.touchedFields.add(wm);
                        }
                    }
                }

                const dateRoot = el.closest?.(
                    '[data-hrms-date-field], .flatpickr-input, .hrms-date-picker, .hrms-flatpickr-date-input'
                );
                if (dateRoot && form.contains(dateRoot)) {
                    const input =
                        dateRoot.matches?.('input')
                            ? dateRoot
                            : dateRoot.querySelector?.(
                                  'input.hrms-flatpickr-date-input, input[wire\\:model], input[wire\\:model\\.defer], input[wire\\:model\\.live], input[wire\\:model\\.blur]'
                              );
                    if (input) {
                        const attrs2 = Array.from(input.attributes || []);
                        for (let i = 0; i < attrs2.length; i++) {
                            const attr = attrs2[i];
                            if (attr?.name?.startsWith('wire:model') && attr.value) {
                                this.touchedFields.add(attr.value);
                                return;
                            }
                        }
                    }
                }
            },

            init() {
                const form = document.getElementById(formId);
                if (!form) {
                    return;
                }

                // Livewire remorphs recreate Alpine x-data; always point listeners at the live instance.
                form.__hrmsTouchApi = this;
                const api = () => form.__hrmsTouchApi;

                if (form.dataset[datasetGuard] !== '1') {
                    form.dataset[datasetGuard] = '1';

                    const onInteract = (evt) => {
                        const a = api();
                        if (!a) {
                            return;
                        }
                        a.markTouchedFromEvent(evt);
                        a.validateAllDebounced();
                    };

                    form.addEventListener('input', onInteract, true);
                    form.addEventListener('change', onInteract, true);
                    // File picker / flatpickr: opening counts as touch.
                    form.addEventListener(
                        'focusin',
                        (evt) => {
                            const el = evt?.target;
                            if (!el || typeof el.matches !== 'function') {
                                return;
                            }
                            if (
                                el.matches(
                                    'input.js-lw-file-picker[data-lw-model^="pendingDocumentFiles."], input.js-lw-file-picker[data-lw-model^="existingDocumentReplacementFiles."], input.hrms-flatpickr-date-input'
                                )
                            ) {
                                const a = api();
                                if (!a) {
                                    return;
                                }
                                a.markTouchedFromEvent(evt);
                                a.validateAllDebounced();
                            }
                        },
                        true
                    );
                    form.addEventListener(
                        'blur',
                        (evt) => {
                            const a = api();
                            if (!a) {
                                return;
                            }
                            a.markTouchedFromEvent(evt);
                            a.validateAll(!!a.submitAttempted);
                        },
                        true
                    );

                    form.addEventListener(
                        'hrms-flatpickr-change',
                        (evt) => {
                            const a = api();
                            if (!a) {
                                return;
                            }
                            a.markTouchedFromEvent(evt);
                            // Livewire date sync is often deferred — re-check after commit.
                            const run = () => a.validateAll(!!a.submitAttempted);
                            if (typeof a.$nextTick === 'function') {
                                a.$nextTick(run);
                            } else {
                                run();
                            }
                            setTimeout(run, 50);
                            setTimeout(run, 200);
                        },
                        true
                    );

                    form.addEventListener(
                        'submit',
                        (evt) => {
                            const a = api();
                            if (!a) {
                                return;
                            }
                            a.submitAttempted = true;
                            const ok = a.validateAll(true);
                            if (!ok) {
                                evt.preventDefault();
                                evt.stopImmediatePropagation();
                            }
                        },
                        true
                    );
                }

                // Always re-validate (including after Add row remorphs).
                this.$nextTick(() => {
                    this.validateAll(false);
                    setTimeout(() => this.validateAll(false), 200);
                    setTimeout(() => this.validateAll(false), 700);
                });

                if (typeof Livewire !== 'undefined' && typeof Livewire.hook === 'function' && !window[commitHookKey]) {
                    window[commitHookKey] = true;
                    Livewire.hook('commit', (payload) => {
                        const succeed = payload && typeof payload.succeed === 'function' ? payload.succeed : null;
                        if (!succeed) {
                            return;
                        }
                        succeed(() => {
                            requestAnimationFrame(() => {
                                formIdsForCommit.forEach((id) => {
                                    const el = document.getElementById(id);
                                    if (!el) {
                                        return;
                                    }
                                    let data = el.__hrmsTouchApi || null;
                                    try {
                                        if (!data && window.Alpine && typeof window.Alpine.$data === 'function') {
                                            data = window.Alpine.$data(el);
                                        }
                                    } catch (_) {
                                        /* ignore */
                                    }
                                    if (!data && el._x_dataStack && el._x_dataStack[0]) {
                                        data = el._x_dataStack[0];
                                    }
                                    if (data && typeof data.validateAll === 'function') {
                                        data.validateAll(!!data.submitAttempted);
                                    }
                                });
                            });
                        });
                    });
                }
            },
        };
    };
})();
