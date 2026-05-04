/**
 * Alpine.data component for Firm Registration / Legal Status step (Institute Registration).
 * Reads form state from DOM (reusable components). Registered via alpine:init.
 */

const LABELS = {
    application_type_id: 'Application Type',
    legal_entity_type_id: 'Legal Entity Type',
    tevta_id: 'Registration Authority',
    trades: 'Qualification',
    registration_certificate: 'Registration Certificate',
    registration_number: 'Registration Number',
    registration_date: 'Registration Date',
    issuing_authority_id: 'Issuing Authority',
    certificate_of_incorporation: 'Certificate of Incorporation',
    memorandum_of_association: 'Memorandum of Association',
    articles_of_association: 'Articles of Association',
    partnership_deed: 'Partnership Deed',
    form_c_or_d: 'Form C or D',
    trust_deed: 'Trust Deed',
    affidavit: 'Affidavit',
    affidavit_text_confirmation: 'Affidavit Text Confirmation',
};

// Required documents are conditional on Legal Entity Type (see requiredDocKeysList and LEGAL_ENTITY_DOCUMENT_REQUIREMENTS).

/**
 * Alpine component for sector + qualification rows (sector-first flow).
 * Expects config: { sectorOptions: [], initialRows: [{ qualificationId, iscedId }], qualificationsBySectorUrl: string (base URL, append isced_id) }
 */
function sectorQualificationRows(config = {}) {
    const sectorOptions = Array.isArray(config.sectorOptions) ? config.sectorOptions : [];
    const initialRows = Array.isArray(config.initialRows) ? config.initialRows : [];
    const baseUrl = typeof config.qualificationsBySectorUrl === 'string' ? config.qualificationsBySectorUrl.replace(/\/$/, '') : '';

    const defaultRows = initialRows.length > 0
        ? initialRows.map((initial, i) => ({
            id: i + 1,
            sectorId: initial.iscedId != null ? String(initial.iscedId) : '',
            qualificationId: initial.qualificationId != null ? String(initial.qualificationId) : '',
            qualificationOptions: [],
            qualificationsLoading: true,
          }))
        : [{ id: 1, sectorId: '', qualificationId: '', qualificationOptions: [], qualificationsLoading: false }];

    return {
        sectorOptions,
        rows: defaultRows,
        _rowId: defaultRows.length,
        _restoreListenerCleanup: null,

        get tradesJson() {
            const ids = this.rows
                .map((r) => r.qualificationId && String(r.qualificationId).trim() ? parseInt(r.qualificationId, 10) : null)
                .filter((id) => id !== null && !Number.isNaN(id));
            return JSON.stringify(ids);
        },

        async fetchQualificationsForSector(iscedId) {
            if (!baseUrl || !iscedId) return [];
            try {
                const url = `${baseUrl}/${encodeURIComponent(iscedId)}`;
                const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const data = await res.json().catch(() => []);
                return Array.isArray(data) ? data : [];
            } catch (_) {
                return [];
            }
        },

        addRow(sectorId = '', qualificationId = '', qualificationOptions = []) {
            this._rowId += 1;
            this.rows.push({
                id: this._rowId,
                sectorId: sectorId || '',
                qualificationId: qualificationId || '',
                qualificationOptions: qualificationOptions || [],
                qualificationsLoading: false,
            });
        },

        removeRow(index) {
            if (this.rows.length <= 1) return;
            this.rows.splice(index, 1);
        },

        syncTradesInput() {},

        /** Load qualifications for the row's sector; keep saved qualification id if still valid. */
        async onSectorChange(index) {
            const row = this.rows[index];
            if (!row) return;
            const iscedId = row.sectorId && String(row.sectorId).trim() ? row.sectorId : null;
            if (!iscedId) {
                row.qualificationOptions = [];
                row.qualificationsLoading = false;
                return;
            }
            row.qualificationsLoading = true;
            try {
                const opts = await this.fetchQualificationsForSector(iscedId);
                row.qualificationOptions = opts;
                if (row.qualificationId) {
                    const stillValid = opts.some((o) => String(o.id) === String(row.qualificationId));
                    if (!stillValid) row.qualificationId = '';
                }
            } finally {
                row.qualificationsLoading = false;
            }
        },

        async reloadAllRowsFromServer() {
            await Promise.all(
                this.rows.map(async (_, index) => {
                    const row = this.rows[index];
                    if (!row?.sectorId) return;
                    row.qualificationsLoading = true;
                    try {
                        const opts = await this.fetchQualificationsForSector(row.sectorId);
                        row.qualificationOptions = opts;
                        if (row.qualificationId) {
                            const stillValid = opts.some((o) => String(o.id) === String(row.qualificationId));
                            if (!stillValid) row.qualificationId = '';
                        }
                    } finally {
                        row.qualificationsLoading = false;
                    }
                }),
            );
        },

        init() {
            Promise.all(
                this.rows.map(async (row, index) => {
                    if (!row.sectorId) return;
                    if (row.qualificationsLoading === undefined) row.qualificationsLoading = true;
                    try {
                        await this.onSectorChange(index);
                    } catch (_) {}
                }),
            );

            const onRestore = () => {
                this.$nextTick(() => this.reloadAllRowsFromServer());
            };
            window.addEventListener('firm-registration-firm-step-restore', onRestore);
            this._restoreListenerCleanup = () => window.removeEventListener('firm-registration-firm-step-restore', onRestore);
        },

        destroy() {
            if (this._restoreListenerCleanup) this._restoreListenerCleanup();
        },
    };
}

export function registerFirmRegistrationStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('sectorQualificationRows', sectorQualificationRows);
        window.Alpine.data('firmRegistrationStep', (config = {}) => ({
            isSaving: false,
            isFormValid: false,
            errors: {},
            serverErrors: {},
            touchedFields: new Set(),
            invalidSummary: [],
            _cleanup: null,
            _formListenerCleanup: null,
            _validationTimeout: null,
            _saveUrl: '',
            _legalEntitySyncTimers: [],
            _serverInitialRequiredDocKeys: Array.isArray(config.initialRequiredDocKeys) ? [...config.initialRequiredDocKeys] : [],
            _legalEntityHydrated: false,
            legalEntityTypeId: '',
            /** Plain array so Alpine reactivity updates Legal Documents visibility (getters are not reliably tracked). */
            requiredDocKeysList: Array.isArray(config.initialRequiredDocKeys) ? [...config.initialRequiredDocKeys] : [],

            resolveLivewire() {
                if (this.$wire) return this.$wire;
                const root = this.$el?.closest?.('[wire\\:id]');
                if (!root || typeof window.Livewire === 'undefined' || !window.Livewire.find) return null;
                const id = root.getAttribute('wire:id');
                if (!id) return null;
                try {
                    return window.Livewire.find(id);
                } catch (_) {
                    return null;
                }
            },

            computeRequiredDocKeysForLegalEntityId(idRaw) {
                const id = String(idRaw ?? '').trim();
                if (!id) return [];
                const byId = window.LEGAL_ENTITY_REQUIRED_DOCS_BY_TYPE_ID || {};
                if (Object.prototype.hasOwnProperty.call(byId, id)) {
                    const arr = byId[id];
                    return Array.isArray(arr) ? [...arr] : [];
                }
                const types = window.LEGAL_ENTITY_TYPES || [];
                const type = types.find((t) => String(t.id) === id);
                if (!type || !type.name) return [];
                const requirements = window.LEGAL_ENTITY_DOCUMENT_REQUIREMENTS || {};
                const nameLower = String(type.name).toLowerCase();
                const nameKey = Object.keys(requirements).find((k) => k.toLowerCase() === nameLower);
                return nameKey ? [...(requirements[nameKey] || [])] : [];
            },

            syncLegalEntityTypeId() {
                const form = document.getElementById('firm-registration-form');
                if (!form) return;
                let val = '';
                const lw = this.resolveLivewire();
                if (lw) {
                    try {
                        const w = lw.get('data.legal_entity_type_id');
                        if (w != null && w !== '') val = String(w).trim();
                    } catch (_) {}
                }
                if (!val) {
                    const el = form.querySelector('input[type="hidden"][name="legal_entity_type_id"]');
                    if (el) val = String(el.value ?? '').trim();
                }
                if (!val) {
                    const ds = this.$el?.dataset?.initialLegalEntityTypeId;
                    if (ds != null && String(ds).trim() !== '') val = String(ds).trim();
                }
                if (!val && typeof window.FIRM_REGISTRATION_INITIAL_LEGAL_ENTITY_TYPE_ID !== 'undefined' && window.FIRM_REGISTRATION_INITIAL_LEGAL_ENTITY_TYPE_ID != null) {
                    const g = String(window.FIRM_REGISTRATION_INITIAL_LEGAL_ENTITY_TYPE_ID).trim();
                    if (g !== '') val = g;
                }

                if (val) {
                    this._legalEntityHydrated = true;
                    this.legalEntityTypeId = val;
                    let computed = this.computeRequiredDocKeysForLegalEntityId(val);
                    if (computed.length === 0 && this._serverInitialRequiredDocKeys?.length) {
                        const sid = String(this.$el?.dataset?.initialLegalEntityTypeId ?? window.FIRM_REGISTRATION_INITIAL_LEGAL_ENTITY_TYPE_ID ?? '').trim();
                        if (sid && String(val) === sid) {
                            computed = [...this._serverInitialRequiredDocKeys];
                        }
                    }
                    this.requiredDocKeysList = computed;
                    return;
                }

                this.legalEntityTypeId = '';
                if (!this._legalEntityHydrated && this._serverInitialRequiredDocKeys?.length) {
                    this.requiredDocKeysList = [...this._serverInitialRequiredDocKeys];
                } else {
                    this.requiredDocKeysList = [];
                }
            },

            scheduleLegalEntitySync() {
                (this._legalEntitySyncTimers || []).forEach((id) => clearTimeout(id));
                this._legalEntitySyncTimers = [];
                const run = () => {
                    this.syncLegalEntityTypeId();
                    this.validateAll(false);
                };
                run();
                this.$nextTick(() => {
                    run();
                    [0, 50, 150, 300, 600, 1200].forEach((ms) => {
                        const t = setTimeout(run, ms);
                        this._legalEntitySyncTimers.push(t);
                    });
                });
            },

            setSaving(value) { this.isSaving = value; },

            setError(field, message) {
                if (message) this.errors[field] = message;
                else delete this.errors[field];
            },

            getValue(name) {
                const form = document.getElementById('firm-registration-form');
                const root = form || document;
                if (name === 'affidavit_text_confirmation') {
                    const lw = this.resolveLivewire();
                    if (lw) {
                        try {
                            const v = lw.get('data.affidavit_text_confirmation');
                            if (v === true || v === 1 || v === '1' || v === 'Yes' || v === 'yes') return '1';
                        } catch (_) {}
                    }
                }
                // Hidden Livewire-bound dropdowns: wire:model.defer can leave multiple inputs with the same name
                // (first empty, second filled) — querySelector only saw the empty one. Prefer any non-empty hidden.
                if (name === 'legal_entity_type_id' || name === 'tevta_id') {
                    const formEl = document.getElementById('firm-registration-form');
                    const hiddens = formEl?.querySelectorAll(`input[type="hidden"][name="${name}"]`) ?? [];
                    for (let i = 0; i < hiddens.length; i++) {
                        const hv = String(hiddens[i].value ?? '').trim();
                        if (hv !== '' && hv !== '0') return hv;
                    }
                    const lw = this.resolveLivewire();
                    if (lw) {
                        try {
                            const w = lw.get(`data.${name}`);
                            if (w !== null && w !== undefined && String(w).trim() !== '') {
                                return String(w).trim();
                            }
                        } catch (_) {}
                    }
                    return '';
                }
                const radioChecked = root.querySelector(`input[type="radio"][name="${name}"]:checked`);
                if (radioChecked) return radioChecked.value ?? '';
                const radioInputs = root.querySelectorAll(`input[type="radio"][name="${name}"]`);
                if (radioInputs.length > 0) return '';
                const checkbox = root.querySelector(`input[type="checkbox"][name="${name}"]`);
                if (checkbox) return checkbox.checked ? (checkbox.value ?? 'on') : '';
                const el = root.querySelector(`input[type="hidden"][name="${name}"]`) ?? root.querySelector(`[name="${name}"]`);
                return el ? String(el.value ?? '').trim() : '';
            },

            getMultiselectValue(name) {
                const form = document.getElementById('firm-registration-form');
                const hiddenInput = form?.querySelector(`input[type="hidden"][name="${name}"]`);
                if (!hiddenInput?.value) return [];
                try {
                    const parsed = JSON.parse(hiddenInput.value);
                    return Array.isArray(parsed) ? parsed : [];
                } catch (_) {
                    return [];
                }
            },

            getFileState(name) {
                const form = document.getElementById('firm-registration-form');
                if (!form) return { hasSelected: false, hasCurrent: false };
                const el = form.querySelector(`input[type="file"][name="${name}"]`);
                const hasSelected = !!(el?.files?.length);
                const attr = el?.getAttribute?.('data-current-name');
                let hasCurrent = !!(attr && String(attr).trim());
                if (!hasCurrent && typeof window.FIRM_REGISTRATION_SAVED_DOC_PATHS === 'object' && window.FIRM_REGISTRATION_SAVED_DOC_PATHS) {
                    const p = window.FIRM_REGISTRATION_SAVED_DOC_PATHS[name];
                    if (typeof p === 'string' && p.trim().length > 0) hasCurrent = true;
                }
                const lw = this.resolveLivewire();
                if (!hasCurrent && lw) {
                    try {
                        const path = lw.get(`data.${name}`);
                        if (typeof path === 'string' && path.trim().length > 0) hasCurrent = true;
                    } catch (_) {}
                }
                return { hasSelected, hasCurrent };
            },

            summarizeInvalid(nextInvalid) {
                const out = [];
                for (const key of Object.keys(nextInvalid || {})) {
                    if (key === '__form') continue;
                    out.push(LABELS[key] || key);
                    if (out.length >= 5) break;
                }
                return out;
            },

            shouldValidate(field) {
                if (this.touchedFields?.has(field)) return true;
                if (field === 'trades') {
                    const trades = this.getMultiselectValue('trades');
                    if (trades.length > 0) return true;
                    const initial = window.FIRM_REGISTRATION_INITIAL_TRADE_IDS;
                    return Array.isArray(initial) && initial.length > 0;
                }
                if (field === 'affidavit_text_confirmation') {
                    if (!this.requiredDocKeysList.includes('affidavit')) return false;
                    const affSt = this.getFileState('affidavit');
                    if (affSt.hasCurrent && !affSt.hasSelected) {
                        return false;
                    }
                }
                const value = this.getValue(field);
                if (value?.trim()) return true;
                if (field !== 'trades') {
                    const st = this.getFileState(field);
                    if (st.hasSelected || st.hasCurrent) return true;
                }
                return false;
            },

            validateAllDebounced() {
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                this._validationTimeout = setTimeout(() => this.validateAll(false), 300);
            },

            validateAll(strict = false) {
                const nextErrors = {};
                const allErrors = {};
                const serverErrors = { ...this.serverErrors };

                const requiredText = (field, label, extra = null) => {
                    const v = this.getValue(field).trim();
                    const shouldShow = strict || this.shouldValidate(field);
                    if (!v) {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow) {
                            this.setError(field, `${label} is required.`);
                            nextErrors[field] = allErrors[field];
                        }
                        return;
                    }
                    delete this.errors[field];
                    delete allErrors[field];
                    delete nextErrors[field];
                    if (extra && typeof extra === 'function') {
                        try {
                            extra(v, (msg) => {
                                allErrors[field] = msg;
                                if (shouldShow) { this.setError(field, msg); nextErrors[field] = msg; }
                            });
                        } catch (_) {}
                    }
                };

                const requiredSelect = (field, label) => {
                    let v = '';
                    const radioInputs = document.querySelectorAll(`input[type="radio"][name="${field}"]`);
                    if (radioInputs.length > 0) {
                        const checked = document.querySelector(`input[type="radio"][name="${field}"]:checked`);
                        v = checked ? String(checked.value ?? '').trim() : '';
                    } else {
                        v = this.getValue(field).trim();
                    }
                    const shouldShow = strict || this.shouldValidate(field);
                    if (!v || v === '0') {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow) { this.setError(field, `${label} is required.`); nextErrors[field] = allErrors[field]; }
                    } else {
                        delete this.errors[field];
                        delete allErrors[field];
                        delete nextErrors[field];
                    }
                };

                const requiredCheckbox = (field, label) => {
                    const checked = !!this.getValue(field);
                    const shouldShow = strict || this.shouldValidate(field);
                    if (!checked) {
                        allErrors[field] = `You must confirm ${label.toLowerCase()}.`;
                        if (shouldShow) { this.setError(field, allErrors[field]); nextErrors[field] = allErrors[field]; }
                    } else {
                        delete this.errors[field];
                        delete allErrors[field];
                        delete nextErrors[field];
                    }
                };

                requiredSelect('application_type_id', 'Application Type');
                requiredSelect('legal_entity_type_id', 'Legal Entity Type');
                requiredSelect('tevta_id', 'Registration Authority');

                const tradesFromDom = this.getMultiselectValue('trades');
                const hasTradesInDom = tradesFromDom?.length > 0;
                const hasInitialTrades = Array.isArray(window.FIRM_REGISTRATION_INITIAL_TRADE_IDS) && window.FIRM_REGISTRATION_INITIAL_TRADE_IDS.length > 0;
                const shouldShowTrades = strict || this.shouldValidate('trades');
                if (!hasTradesInDom) {
                    if (strict) {
                        allErrors.trades = 'At least one Qualification must be selected.';
                        if (shouldShowTrades) { this.setError('trades', allErrors.trades); nextErrors.trades = allErrors.trades; }
                    } else if (!hasInitialTrades) {
                        allErrors.trades = 'At least one Qualification must be selected.';
                        if (shouldShowTrades) { this.setError('trades', allErrors.trades); nextErrors.trades = allErrors.trades; }
                    } else {
                        delete this.errors.trades;
                        delete allErrors.trades;
                        delete nextErrors.trades;
                    }
                } else {
                    delete this.errors.trades;
                    delete allErrors.trades;
                    delete nextErrors.trades;
                }

                // Registration Details (optional - no required validation)
                delete this.errors.registration_certificate;
                delete allErrors.registration_certificate;
                delete nextErrors.registration_certificate;
                const regNum = (this.getValue('registration_number') || '').trim();
                if (regNum.length > 255) {
                    allErrors.registration_number = 'Registration Number must not exceed 255 characters.';
                    if (strict || this.shouldValidate('registration_number')) { this.setError('registration_number', allErrors.registration_number); nextErrors.registration_number = allErrors.registration_number; }
                } else {
                    delete this.errors.registration_number;
                    delete allErrors.registration_number;
                    delete nextErrors.registration_number;
                }
                const regDate = (this.getValue('registration_date') || '').trim();
                if (regDate && !/^(\d{2}-\d{2}-\d{4}|\d{4}-\d{2}-\d{2})$/.test(regDate)) {
                    allErrors.registration_date = 'Registration Date must be dd-mm-yyyy.';
                    if (strict || this.shouldValidate('registration_date')) { this.setError('registration_date', allErrors.registration_date); nextErrors.registration_date = allErrors.registration_date; }
                } else {
                    delete this.errors.registration_date;
                    delete allErrors.registration_date;
                    delete nextErrors.registration_date;
                }
                // Issuing Authority is optional
                delete this.errors.issuing_authority_id;
                delete allErrors.issuing_authority_id;
                delete nextErrors.issuing_authority_id;

                const docFields = ['certificate_of_incorporation', 'memorandum_of_association', 'articles_of_association', 'partnership_deed', 'form_c_or_d', 'trust_deed', 'affidavit'];
                docFields.forEach((field) => {
                    if (!this.requiredDocKeysList.includes(field)) {
                        delete this.errors[field];
                        delete allErrors[field];
                        delete nextErrors[field];
                    }
                });
                const requiredFiles = this.requiredDocKeysList.map((field) => [field, LABELS[field] || field]);
                for (const [field, label] of requiredFiles) {
                    const st = this.getFileState(field);
                    const shouldShow = strict || this.shouldValidate(field);
                    if (!st.hasSelected && !st.hasCurrent) {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow) { this.setError(field, allErrors[field]); nextErrors[field] = allErrors[field]; }
                    } else {
                        delete this.errors[field];
                        delete allErrors[field];
                        delete nextErrors[field];
                    }
                }

                if (this.requiredDocKeysList.includes('affidavit')) {
                    const affSt = this.getFileState('affidavit');
                    if (affSt.hasCurrent && !affSt.hasSelected) {
                        delete this.errors.affidavit_text_confirmation;
                        delete allErrors.affidavit_text_confirmation;
                        delete nextErrors.affidavit_text_confirmation;
                    } else {
                        requiredCheckbox('affidavit_text_confirmation', 'that the affidavit text is accurate');
                    }
                } else {
                    delete this.errors.affidavit_text_confirmation;
                    delete allErrors.affidavit_text_confirmation;
                    delete nextErrors.affidavit_text_confirmation;
                }

                this.applyErrorStyles();

                const merged = { ...nextErrors, ...serverErrors };
                const visible = {};
                Object.entries(merged).forEach(([k, msg]) => {
                    if (k === '__form') { visible[k] = msg; return; }
                    if (strict || this.touchedFields.has(k)) visible[k] = msg;
                });
                this.errors = visible;
                const allMerged = { ...allErrors, ...serverErrors };
                this.isFormValid = Object.keys(allMerged).length === 0;
                this.invalidSummary = this.summarizeInvalid(allMerged);
                return this.isFormValid;
            },

            applyErrorStyles() {
                const form = document.getElementById('firm-registration-form');
                if (!form) return;

                form.querySelectorAll('.js-client-invalid').forEach((el) => {
                    el.classList.remove('js-client-invalid', 'border-danger', 'ring-2', 'ring-red-500');
                });
                form.querySelectorAll('[data-client-error-for]').forEach((el) => el.remove());
                form.querySelectorAll('[data-client-error-global]').forEach((el) => el.remove());

                for (const [field, message] of Object.entries(this.errors)) {
                    if (field === '_') {
                        const wrap = form.querySelector('.space-y-3') || form.firstElementChild;
                        if (wrap) {
                            const msgEl = document.createElement('div');
                            msgEl.setAttribute('data-client-error-global', '1');
                            msgEl.className = 'rounded-md bg-danger-50 dark:bg-danger-900/20 px-4 py-3 text-danger-700 dark:text-danger-400 text-sm font-medium';
                            msgEl.textContent = message;
                            wrap.insertBefore(msgEl, wrap.firstChild);
                        }
                        continue;
                    }
                    if (field === 'trades') {
                        const container = form.querySelector('[data-sector-qualification-trades]');
                        if (container) {
                            container.classList.add('js-client-invalid', 'border-danger', 'ring-2', 'ring-red-500');
                            const existing = container.querySelector('[data-client-error-for="trades"]');
                            if (existing) existing.remove();
                            const msgEl = document.createElement('div');
                            msgEl.setAttribute('data-client-error-for', field);
                            msgEl.className = 'text-danger text-sm mt-1 block font-medium';
                            msgEl.textContent = message;
                            container.appendChild(msgEl);
                        }
                        continue;
                    }

                    const radioInputs = form.querySelectorAll(`input[type="radio"][name="${field}"]`);
                    if (radioInputs.length > 0) {
                        radioInputs.forEach((r) => r.classList.add('js-client-invalid', 'border-danger', 'ring-2', 'ring-red-500'));
                        const first = radioInputs[0];
                        const container = first.closest('[class*="col-span"]')?.parentElement?.parentElement;
                        if (container) {
                            const msgEl = document.createElement('div');
                            msgEl.setAttribute('data-client-error-for', field);
                            msgEl.className = 'text-danger text-sm mt-1 block font-medium';
                            msgEl.textContent = message;
                            container.appendChild(msgEl);
                        }
                        continue;
                    }

                    const hiddenInput = form.querySelector(`input[type="hidden"][name="${field}"]`);
                    if (hiddenInput) {
                        const dropdownContainer = hiddenInput.closest('[x-data*="reusableDropdown"]');
                        if (dropdownContainer) {
                            const button = dropdownContainer.querySelector('button[type="button"]');
                            if (button) {
                                button.classList.add('js-client-invalid', 'border-danger', 'ring-2', 'ring-red-500');
                                const msgEl = document.createElement('div');
                                msgEl.setAttribute('data-client-error-for', field);
                                msgEl.className = 'text-danger text-sm mt-1 block font-medium';
                                msgEl.textContent = message;
                                dropdownContainer.parentElement?.appendChild(msgEl);
                            }
                        }
                        continue;
                    }

                    const input = form.querySelector(`input[type="text"][name="${field}"], input[type="date"][name="${field}"], textarea[name="${field}"], input[type="file"][name="${field}"], input[type="checkbox"][name="${field}"]`);
                    if (!input) continue;

                    input.classList.add('js-client-invalid', 'border-danger', 'ring-2', 'ring-red-500');
                    const container = input.type === 'checkbox' ? form.querySelector(`label[for="${input.id}"]`)?.parentElement : input.parentElement;
                    if (container) {
                        const msgEl = document.createElement('div');
                        msgEl.setAttribute('data-client-error-for', field);
                        msgEl.className = 'text-danger text-sm mt-1 block font-medium';
                        msgEl.textContent = message;
                        container.appendChild(msgEl);
                    }
                }
            },

            init() {
                this.isSaving = false;
                this.isFormValid = false;
                this.serverErrors = {};
                const saveUrl = this.$el?.dataset?.saveUrl;
                if (saveUrl) this._saveUrl = saveUrl;

                window.__saveFirmRegistrationAjax = () => this.save();

                const stepChangedHandler = (e) => {
                    this.isSaving = false;
                    if (e?.detail?.step === 'firm_registration') {
                        this.scheduleLegalEntitySync();
                        window.dispatchEvent(new CustomEvent('firm-registration-firm-step-restore'));
                    }
                };
                const stepChangedFromServerHandler = (e) => {
                    if (e?.detail?.step === 'firm_registration') {
                        this.scheduleLegalEntitySync();
                        window.dispatchEvent(new CustomEvent('firm-registration-firm-step-restore'));
                    }
                };
                window.addEventListener('step-changed', stepChangedHandler);
                window.addEventListener('step-changed-from-server', stepChangedFromServerHandler);
                this._cleanup = () => {
                    window.removeEventListener('step-changed', stepChangedHandler);
                    window.removeEventListener('step-changed-from-server', stepChangedFromServerHandler);
                };

                this.$nextTick(() => {
                    const form = document.getElementById('firm-registration-form');
                    if (!form) return;

                    this.scheduleLegalEntitySync();
                    let legalEntityCleanup = () => {};
                    const legalEntityInput = form.querySelector('input[type="hidden"][name="legal_entity_type_id"]');
                    if (legalEntityInput) {
                        const syncLegal = () => this.syncLegalEntityTypeId();
                        legalEntityInput.addEventListener('input', syncLegal);
                        legalEntityInput.addEventListener('change', syncLegal);
                        legalEntityCleanup = () => {
                            legalEntityInput.removeEventListener('input', syncLegal);
                            legalEntityInput.removeEventListener('change', syncLegal);
                        };
                    }

                    const markTouched = (target) => {
                        if (!target?.name) return;
                        this.touchedFields.add(target.name);
                        delete this.serverErrors[target.name];
                    };

                    const inputHandler = (e) => { markTouched(e.target); this.validateAllDebounced(); };
                    const blurHandler = (e) => { markTouched(e.target); this.validateAll(false); };

                    form.addEventListener('input', inputHandler, true);
                    form.addEventListener('change', inputHandler, true);
                    form.addEventListener('blur', blurHandler, true);

                    const contactHandler = (e) => {
                        const { field, isValid, message } = e.detail || {};
                        this.touchedFields.add(field);
                        if (!isValid && message) this.setError(field, message);
                        else delete this.errors[field];
                        this.applyErrorStyles();
                        this.isFormValid = Object.keys(this.errors).length === 0;
                    };
                    form.addEventListener('contact-number-validated', contactHandler, true);

                    this._formListenerCleanup = () => {
                        legalEntityCleanup();
                        form.removeEventListener('input', inputHandler, true);
                        form.removeEventListener('change', inputHandler, true);
                        form.removeEventListener('blur', blurHandler, true);
                        form.removeEventListener('contact-number-validated', contactHandler, true);
                    };

                    this.validateAll(false);
                });

                this.$watch(() => {
                    const form = document.getElementById('firm-registration-form');
                    if (!form) return '';
                    const snapshot = {};
                    form.querySelectorAll('input, select, textarea').forEach((el) => {
                        if (el.name && el.type !== 'file') snapshot[el.name] = el.value;
                    });
                    return JSON.stringify(snapshot);
                }, () => this.validateAllDebounced());
            },

            $destroy() {
                (this._legalEntitySyncTimers || []).forEach((id) => clearTimeout(id));
                this._legalEntitySyncTimers = [];
                if (this._cleanup) this._cleanup();
                if (this._formListenerCleanup) this._formListenerCleanup();
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                if (window.__saveFirmRegistrationAjax) delete window.__saveFirmRegistrationAjax;
            },

            async save() {
                if (this.isSaving) return;
                this.serverErrors = {};
                if (!this.validateAll(true)) return;
                if (!this._saveUrl) return;

                this.isSaving = true;
                try {
                    const form = document.getElementById('firm-registration-form');
                    if (!form) return;

                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const fd = new FormData();
                    for (const [key, value] of new FormData(form).entries()) {
                        if (key === 'trades') {
                            try {
                                const arr = JSON.parse(value);
                                if (Array.isArray(arr)) arr.forEach((id) => fd.append('trades[]', id));
                            } catch (_) {}
                        } else {
                            fd.append(key, value);
                        }
                    }

                    // Overwrite Livewire-bound dropdown fields: FormData can pick an empty duplicate hidden input
                    // before Alpine/Livewire agree; getValue() resolves the real selection.
                    ['legal_entity_type_id', 'tevta_id'].forEach((field) => {
                        const v = this.getValue(field);
                        if (v) fd.set(field, v);
                    });

                    const res = await fetch(this._saveUrl, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                        },
                        body: fd,
                        credentials: 'same-origin',
                    });

                    const data = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        const mapped = {};
                        if (data?.errors) {
                            for (const [k, v] of Object.entries(data.errors)) {
                                mapped[k] = Array.isArray(v) ? v[0] : String(v);
                                this.touchedFields.add(k);
                            }
                        }
                        this.serverErrors = mapped;
                        this.errors = { ...this.errors, ...mapped };
                        this.applyErrorStyles();
                        this.isFormValid = false;
                        this.$nextTick(() => {
                            this.validateAll(false);
                            this.applyErrorStyles();
                        });
                        return;
                    }

                    if (data?.nextStep) {
                        const saved = data?.saved || {};
                        if (typeof window.FIRM_REGISTRATION_SAVED_DOC_PATHS !== 'object' || window.FIRM_REGISTRATION_SAVED_DOC_PATHS === null) {
                            window.FIRM_REGISTRATION_SAVED_DOC_PATHS = {};
                        }
                        ['registration_certificate', 'certificate_of_incorporation', 'memorandum_of_association', 'articles_of_association', 'partnership_deed', 'form_c_or_d', 'trust_deed', 'affidavit'].forEach((field) => {
                            if (saved[field]) {
                                window.FIRM_REGISTRATION_SAVED_DOC_PATHS[field] = saved[field];
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path: saved[field] } }));
                            }
                        });
                        window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'firm_registration' } }));
                        window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: data.nextStep } }));
                    }
                } catch (err) {
                    const message = err?.message === 'Failed to fetch'
                        ? 'Network error. Please check your connection and try again.'
                        : (err?.message || 'An error occurred while saving.');
                    this.serverErrors = { _: message };
                    this.errors = { ...this.errors, _: message };
                    this.applyErrorStyles();
                } finally {
                    this.isSaving = false;
                }
            },
        }));
    });
}
