/**
 * Alpine.data component for Bank Account & Financial Details step (Institute Registration).
 * Initial data from #bank-account-financial-initial, save URL from data-save-url.
 * Uses requestSubmit() for Save (with optional score modal); save() and finalSubmit() for redirect flow.
 */

const DEFAULT_DATA = {
    bank_id: null,
    branch_name: null,
    branch_code: null,
    account_title: null,
    account_number: null,
    iban_number: null,
    account_type: null,
    bank_statement: null,
    bank_account_certificate: null,
    account_opening_date: null,
    minimum_balance: null,
    budget_allocation_document: null,
};

const LABELS = {
    bank_id: 'Bank Name',
    branch_name: 'Branch Name',
    branch_code: 'Branch Code',
    account_title: 'Account Title',
    account_number: 'Account Number',
    iban_number: 'IBAN Number',
    account_type: 'Account Type',
    bank_statement: 'Bank Statement (Last 3 Months)',
    bank_account_certificate: 'Bank Account Certificate',
    account_opening_date: 'Account Opening Date',
    minimum_balance: 'Minimum Balance (Last 3 Months)',
    budget_allocation_document: 'Budget Allocation Document',
};

const FILE_FIELDS = ['bank_statement', 'bank_account_certificate', 'budget_allocation_document'];

function extractDigits(value) {
    return String(value || '').replace(/[^0-9]/g, '');
}
function cleanIban(value) {
    return String(value || '').replace(/\s/g, '').toUpperCase();
}

export function registerBankAccountFinancialDetailsStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('stepBankAccountFinancialDetails', () => {
            const scriptEl = document.getElementById('bank-account-financial-initial');
            let initial = { ...DEFAULT_DATA };
            if (scriptEl?.textContent?.trim()) {
                try {
                    const parsed = JSON.parse(scriptEl.textContent);
                    if (parsed && typeof parsed === 'object') {
                        initial = { ...DEFAULT_DATA, ...parsed };
                    }
                } catch (_) {}
            }

            return {
                data: JSON.parse(JSON.stringify(initial)),
                isSaving: false,
                isFormValid: false,
                errors: {},
                serverErrors: {},
                touchedFields: new Set(),
                invalidSummary: [],
                _cleanup: null,
                _validationTimeout: null,
                _confirmListener: null,
                _confirmRequestId: 'submit-application',
                _saveUrl: '',
                _ocrStatusUrl: '',
                _validateOcrUrl: '',
                _ocrPollTimer: null,
                ocrStatus: null,
                showOcrModal: false,
                _isInitialLoad: true, // Track if this is initial page load
                _isValidating: false, // Prevent multiple simultaneous validation calls
                /** Set by change handler when user selects/clears budget file so badge updates reactively. */
                _budgetDocFileSelected: false,

                /** Reactive highlight state so :class updates when balance/budget changes */
                financialScore: 0,
                financialScoreBadgeClass: '',
                rangeActive5mBudget: false,
                rangeActive4m: false,
                rangeActive2to3m: false,
                rangeActive1m: false,
                rangeActiveInsufficient: false,

                setSaving(value) { this.isSaving = value; },

                updateFinancialHighlight() {
                    this.financialScore = this.getFinancialScore();
                    this.financialScoreBadgeClass = this.getFinancialScoreBadgeClass();
                    this.rangeActive5mBudget = this.isFinancialRangeActive('5m_budget');
                    this.rangeActive4m = this.isFinancialRangeActive('4m');
                    this.rangeActive2to3m = this.isFinancialRangeActive('2to3m');
                    this.rangeActive1m = this.isFinancialRangeActive('1m');
                    this.rangeActiveInsufficient = this.isFinancialRangeActive('insufficient');
                },

                /** True if budget allocation doc is saved OR user has selected a file (so score updates before save). */
                hasBudgetAllocationDocument() {
                    const st = this.getFileState('budget_allocation_document');
                    return this._budgetDocFileSelected || st.hasSelected || st.hasCurrent || !!(this.data.budget_allocation_document && String(this.data.budget_allocation_document).trim());
                },

                /** data.minimum_balance is in PKR; return equivalent millions for scoring/display. */
                getMinimumBalanceMillions() {
                    return parseFloat(this.data.minimum_balance || 0) / 1e6;
                },

                getFinancialScore() {
                    const minBalanceMillions = this.getMinimumBalanceMillions();
                    const hasBudgetAllocation = this.hasBudgetAllocationDocument();
                    if (minBalanceMillions >= 5 && hasBudgetAllocation) return 10;
                    if (minBalanceMillions >= 4) return 8;
                    if (minBalanceMillions >= 2) return 5;
                    if (minBalanceMillions >= 1) return 2;
                    return 0;
                },

                isFinancialRangeActive(range) {
                    const minBalanceMillions = this.getMinimumBalanceMillions();
                    const hasBudgetAllocation = this.hasBudgetAllocationDocument();
                    if (range === '5m_budget') return minBalanceMillions >= 5 && hasBudgetAllocation;
                    if (range === '4m') return minBalanceMillions >= 4 && minBalanceMillions < 5;
                    if (range === '2to3m') return minBalanceMillions >= 2 && minBalanceMillions < 4;
                    if (range === '1m') return minBalanceMillions >= 1 && minBalanceMillions < 2;
                    if (range === 'insufficient') return minBalanceMillions < 1 || !this.data.minimum_balance;
                    return false;
                },

                getFinancialScoreBadgeClass() {
                    const score = this.getFinancialScore();
                    if (score >= 10) return 'border-success/30 bg-success/10 text-success';
                    if (score >= 8) return 'border-warning/30 bg-warning/10 text-warning';
                    if (score >= 5) return 'border-warning/30 bg-warning/10 text-warning';
                    if (score >= 2) return 'border-warning/30 bg-warning/10 text-warning';
                    return 'border-danger/30 bg-danger/10 text-danger';
                },

                /** value is in PKR; display as X.XX M PKR. */
                formatBalance(value) {
                    if (value === null || value === undefined || value === '') return 'Not entered';
                    const pkr = parseFloat(value);
                    if (!Number.isFinite(pkr)) return 'Invalid';
                    const millions = pkr / 1e6;
                    if (Math.abs(millions) >= 1e9 || (Math.abs(millions) > 0 && Math.abs(millions) < 1e-6)) {
                        return millions.toLocaleString('en-PK', { maximumFractionDigits: 2, minimumFractionDigits: 0 }) + ' M PKR';
                    }
                    return millions.toFixed(2) + ' M PKR';
                },

                summarizeInvalid(nextInvalid) {
                    const out = [];
                    for (const key of Object.keys(nextInvalid || {})) {
                        if (key === '__form') continue;
                        out.push(LABELS[key] || key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()));
                        if (out.length >= 5) break;
                    }
                    return out;
                },

                validateAllDebounced() {
                    if (this._validationTimeout) clearTimeout(this._validationTimeout);
                    this._validationTimeout = setTimeout(() => this.validateAll(false), 300);
                },

                getFileState(name) {
                    const form = document.getElementById('bank-account-financial-form');
                    const el = form?.querySelector(`input[type="file"][name="${name}"]`);
                    const hasSelected = !!(el && el.files && el.files.length > 0);
                    const currentName = el?.getAttribute('data-current-name') || '';
                    const hasCurrent = !!currentName || (typeof this.data[name] === 'string' && this.data[name].trim() !== '');
                    return { hasSelected, hasCurrent };
                },

                validateAll(markAllTouched = false) {
                    const nextErrors = {};
                    const form = document.getElementById('bank-account-financial-form');
                    if (!form) return false;

                    if (markAllTouched) {
                        ['bank_id', 'branch_name', 'branch_code', 'account_title', 'account_number', 'iban_number', 'account_type', 'bank_statement', 'bank_account_certificate', 'account_opening_date', 'minimum_balance', 'budget_allocation_document'].forEach((k) => this.touchedFields.add(k));
                    }

                    const val = (k) => (this.data[k] ?? '').toString().trim();
                    const digitsOnly = (k) => val(k).replace(/[^0-9]/g, '');
                    const num = (k) => Number(val(k));

                    const requiredText = (field, label, extra = null) => {
                        const v = val(field);
                        if (!v) { nextErrors[field] = `${label} is required.`; return; }
                        if (extra) extra(v);
                    };
                    const requiredNumber = (field, label, min = 0) => {
                        const v = val(field);
                        if (!v) { nextErrors[field] = `${label} is required.`; return; }
                        const n = num(field);
                        if (!Number.isFinite(n)) { nextErrors[field] = `${label} must be a valid number.`; return; }
                        if (n < min) nextErrors[field] = `${label} must be at least ${min}.`;
                    };

                    requiredText('bank_id', 'Bank Name');
                    requiredText('branch_name', 'Branch Name', (v) => { if (v.length > 255) nextErrors.branch_name = 'Branch Name must be at most 255 characters.'; });
                    requiredText('branch_code', 'Branch Code', () => {
                        if (!/^\d+$/.test(digitsOnly('branch_code'))) nextErrors.branch_code = 'Branch Code must contain only digits.';
                        if (digitsOnly('branch_code').length > 10) nextErrors.branch_code = 'Branch Code must be at most 10 characters.';
                    });
                    requiredText('account_title', 'Account Title', (v) => { if (v.length > 255) nextErrors.account_title = 'Account Title must be at most 255 characters.'; });
                    requiredText('account_number', 'Account Number', () => {
                        if (!/^\d+$/.test(digitsOnly('account_number'))) nextErrors.account_number = 'Account Number must contain only digits.';
                        if (digitsOnly('account_number').length > 20) nextErrors.account_number = 'Account Number must be at most 20 characters.';
                    });
                    requiredText('iban_number', 'IBAN Number', (v) => {
                        const cleaned = v.replace(/\s/g, '');
                        if (cleaned.length < 16 || cleaned.length > 24) nextErrors.iban_number = 'IBAN Number must be between 16 and 24 characters.';
                        if (!/^[A-Z0-9]+$/i.test(cleaned)) nextErrors.iban_number = 'IBAN Number must contain only letters and numbers.';
                    });
                    requiredText('account_type', 'Account Type');
                    requiredText('account_opening_date', 'Account Opening Date', (v) => {
                        if (!/^(\d{2}-\d{2}-\d{4}|\d{4}-\d{2}-\d{2})$/.test(v)) nextErrors.account_opening_date = 'Account Opening Date must be in dd-mm-yyyy format.';
                    });
                    requiredNumber('minimum_balance', 'Minimum Balance (PKR)', 1000000);

                    const requiredFiles = [['bank_statement', 'Bank Statement'], ['bank_account_certificate', 'Bank Account Certificate'], ['budget_allocation_document', 'Budget Allocation Document']];
                    for (const [field, label] of requiredFiles) {
                        const st = this.getFileState(field);
                        if (!st.hasSelected && !st.hasCurrent) nextErrors[field] = `${label} is required.`;
                    }

                    const merged = { ...nextErrors, ...this.serverErrors };
                    const filtered = {};
                    for (const [k, msg] of Object.entries(merged)) {
                        if (k === '__form') { filtered[k] = msg; continue; }
                        if (markAllTouched || this.touchedFields.has(k)) filtered[k] = msg;
                    }
                    this.errors = filtered;
                    this.invalidSummary = this.summarizeInvalid(merged);
                    this.isFormValid = Object.keys(merged).length === 0;
                    return this.isFormValid;
                },

                buildFormData() {
                    const form = document.getElementById('bank-account-financial-form');
                    if (!form) return null;
                    const fd = new FormData();
                    const entries = new FormData(form);
                    for (const [key, value] of entries.entries()) {
                        if (key === 'branch_code' || key === 'account_number') fd.append(key, extractDigits(value));
                        else if (key === 'iban_number') fd.append(key, cleanIban(value));
                        else fd.append(key, value);
                    }
                    return fd;
                },

                async save() {
                    if (this.isSaving) return;
                    this.serverErrors = {};
                    const ok = this.validateAll(true);
                    if (!ok) return;

                    const form = document.getElementById('bank-account-financial-form');
                    const url = this._saveUrl || form?.closest('[data-save-url]')?.dataset?.saveUrl;
                    if (!form || !url) return;

                    this.isSaving = true;
                    try {
                        const fd = this.buildFormData();
                        const res = await fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: fd });
                        const payload = await res.json().catch(() => ({}));

                        if (!res.ok) {
                            if (res.status === 422 && payload?.errors) {
                                const flat = {};
                                for (const [k, v] of Object.entries(payload.errors)) {
                                    flat[k] = Array.isArray(v) ? (v[0] || 'Invalid value') : (v || 'Invalid value');
                                }
                                if (flat.file_upload) { flat.__form = flat.file_upload; delete flat.file_upload; }
                                this.serverErrors = flat;
                            } else this.serverErrors = { __form: payload?.message || 'Save failed. Please try again.' };
                            this.validateAll();
                            this.isSaving = false;
                            return;
                        }

                        const saved = payload?.saved || {};
                        for (const field of FILE_FIELDS) {
                            if (saved[field]) {
                                this.data[field] = saved[field];
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path: saved[field] } }));
                            }
                        }
                        window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'bank_account_financial_details' } }));
                        if (payload?.nextStep) window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: payload.nextStep } }));
                        if (payload?.redirectUrl) setTimeout(() => { window.location.href = payload.redirectUrl; }, 300);
                        this.isSaving = false;
                    } catch (e) {
                        this.serverErrors = { __form: 'Network error. Please try again.' };
                        this.validateAll();
                        this.isSaving = false;
                    }
                },

                async requestSubmit() {
                    if (this.isSaving) return;
                    this.serverErrors = {};
                    const ok = this.validateAll(true);
                    if (!ok) return;

                    const form = document.getElementById('bank-account-financial-form');
                    const url = this._saveUrl || form?.closest('[data-save-url]')?.dataset?.saveUrl;
                    if (!form || !url) return;

                    this.isSaving = true;
                    try {
                        const fd = this.buildFormData();
                        const res = await fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: fd });
                        const payload = await res.json().catch(() => ({}));

                        if (!res.ok) {
                            if (res.status === 422 && payload?.errors) {
                                const flat = {};
                                for (const [k, v] of Object.entries(payload.errors)) {
                                    flat[k] = Array.isArray(v) ? (v[0] || 'Invalid value') : (v || 'Invalid value');
                                }
                                if (flat.file_upload) { flat.__form = flat.file_upload; delete flat.file_upload; }
                                this.serverErrors = flat;
                            } else this.serverErrors = { __form: payload?.message || 'Save failed. Please try again.' };
                            this.validateAll();
                            this.isSaving = false;
                            return;
                        }

                        const saved = payload?.saved || {};
                        for (const field of FILE_FIELDS) {
                            if (saved[field]) {
                                this.data[field] = saved[field];
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path: saved[field] } }));
                            }
                        }
                        window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'bank_account_financial_details' } }));

                        // Check if OCR processing is required
                        if (payload?.ocr_processing_required === true) {
                            // Stop any existing polling first
                            this.stopOcrPolling();
                            
                            // Show modal and start polling
                            this.showOcrModal = true;
                            const fileStatuses = {};
                            if (payload.files?.bank_statement) {
                                fileStatuses.bank_statement = { 
                                    status: 'pending', 
                                    message: 'Bank Statement queued for processing...' 
                                };
                            }

                            // Dispatch modal open event
                            window.dispatchEvent(new CustomEvent('ocr-modal:open', {
                                detail: {
                                    status: 'processing',
                                    message: 'Please wait while your uploaded documents are being verified...',
                                    fileStatuses: fileStatuses,
                                    canClose: false,
                                }
                            }));
                            
                            setTimeout(() => {
                                window.dispatchEvent(new CustomEvent('ocr-modal:open', {
                                    detail: {
                                        status: 'processing',
                                        message: 'Please wait while your uploaded documents are being verified...',
                                        fileStatuses: fileStatuses,
                                        canClose: false,
                                    }
                                }));
                            }, 300);

                            // Give modal component time to process the event before starting polling
                            await new Promise(resolve => setTimeout(resolve, 100));
                            
                            // Start polling immediately (allow auto-validation since user clicked Submit)
                            this._isInitialLoad = false; // User action, so not initial load anymore
                            await this.fetchOcrStatus(true); // true = allow auto-validation
                            
                            this.isSaving = false;
                            return; // Don't proceed with submission flow until OCR validation completes
                        } else {
                            // OCR not required - check if already completed
                            this.stopOcrPolling();
                            const ocrStatus = await this.checkOcrStatus();
                            if (ocrStatus && ocrStatus.overall_status === 'completed') {
                                console.log('OCR already completed, validating before submission');
                                const validationResult = await this.validateOcrResults();
                                if (validationResult === false) {
                                    console.log('Validation failed, staying on page');
                                    this.isSaving = false;
                                    return;
                                }
                                // Validation passed - continue with submission flow
                            }
                            
                            this.isSaving = false;
                            if (payload?.redirectUrl) {
                                const rid = this._confirmRequestId + '-' + Date.now();
                                window.dispatchEvent(new CustomEvent('score-preview-submission-modal:open', { detail: { id: rid, redirectUrl: payload.redirectUrl } }));
                            } else {
                                const rid = this._confirmRequestId + '-' + Date.now();
                                const handler = (e) => {
                                    if (e?.detail?.id !== rid) return;
                                    window.removeEventListener('score-preview-submission-modal:result', handler);
                                    if (e?.detail?.accepted) this.finalSubmit();
                                };
                                window.addEventListener('score-preview-submission-modal:result', handler);
                                window.dispatchEvent(new CustomEvent('score-preview-submission-modal:open', { detail: { id: rid } }));
                            }
                        }
                    } catch (e) {
                        this.serverErrors = { __form: 'Network error. Please try again.' };
                        this.validateAll();
                        this.isSaving = false;
                    }
                },

                async finalSubmit() {
                    if (this.isSaving) return;
                    const form = document.getElementById('bank-account-financial-form');
                    const url = this._saveUrl || form?.closest('[data-save-url]')?.dataset?.saveUrl;
                    if (!form || !url) return;

                    this.isSaving = true;
                    try {
                        const fd = this.buildFormData();
                        const res = await fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: fd });
                        const payload = await res.json().catch(() => ({}));

                        if (!res.ok) {
                            if (res.status === 422 && payload?.errors) {
                                const flat = {};
                                for (const [k, v] of Object.entries(payload.errors)) {
                                    flat[k] = Array.isArray(v) ? (v[0] || 'Invalid value') : (v || 'Invalid value');
                                }
                                if (flat.file_upload) { flat.__form = flat.file_upload; delete flat.file_upload; }
                                this.serverErrors = flat;
                            } else this.serverErrors = { __form: payload?.message || 'Submission failed. Please try again.' };
                            this.validateAll();
                            this.isSaving = false;
                            return;
                        }

                        const saved = payload?.saved || {};
                        for (const field of FILE_FIELDS) {
                            if (saved[field]) {
                                this.data[field] = saved[field];
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path: saved[field] } }));
                            }
                        }
                        window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'bank_account_financial_details' } }));
                        if (payload?.redirectUrl) setTimeout(() => { window.location.href = payload.redirectUrl; }, 300);
                        else if (payload?.nextStep) window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: payload.nextStep } }));
                        this.isSaving = false;
                    } catch (e) {
                        this.serverErrors = { __form: 'Network error during submission. Please try again.' };
                        this.validateAll();
                        this.isSaving = false;
                    }
                },

                init() {
                    this.isSaving = false;
                    this.isFormValid = false;
                    this.serverErrors = {};
                    this._saveUrl = this.$el?.dataset?.saveUrl || '';
                    
                    const ocrStatusUrl = this.$el?.dataset?.ocrStatusUrl;
                    if (ocrStatusUrl) this._ocrStatusUrl = ocrStatusUrl;
                    
                    const validateOcrUrl = this.$el?.dataset?.validateOcrUrl;
                    if (validateOcrUrl) this._validateOcrUrl = validateOcrUrl;

                    window.__requestSubmitBankAccountFinancialDetails = () => this.requestSubmit();

                    this._confirmListener = (e) => {
                        if (e?.detail?.id !== this._confirmRequestId) return;
                        if (e?.detail?.accepted) this.save();
                    };
                    window.addEventListener('confirmation-modal:result', this._confirmListener);

                    this.$nextTick(() => {
                        const form = document.getElementById('bank-account-financial-form');
                        if (!form) return;
                        const normalizeName = (name) => (name && name.endsWith('[]')) ? name.slice(0, -2) : name;
                        const markTouched = (evt) => {
                            const name = normalizeName(evt?.target?.name);
                            if (name) { this.touchedFields.add(name); delete this.serverErrors[name]; }
                            if (evt?.target?.type === 'file' && normalizeName(evt.target.name) === 'budget_allocation_document') {
                                this._budgetDocFileSelected = !!(evt.target.files && evt.target.files.length > 0);
                                this.updateFinancialHighlight();
                            }
                        };
                        const inputHandler = (evt) => { markTouched(evt); this.validateAllDebounced(); };
                        const blurHandler = (evt) => { markTouched(evt); this.validateAll(false); };
                        form.addEventListener('input', inputHandler, true);
                        form.addEventListener('change', inputHandler, true);
                        form.addEventListener('blur', blurHandler, true);
                        const formCleanup = () => {
                            form.removeEventListener('input', inputHandler, true);
                            form.removeEventListener('change', inputHandler, true);
                            form.removeEventListener('blur', blurHandler, true);
                            if (this._validationTimeout) { clearTimeout(this._validationTimeout); this._validationTimeout = null; }
                        };
                        
                        // Combined step-changed handler for both validation and OCR
                        const stepChangedHandler = (e) => {
                            this.isSaving = false;
                            if (e?.detail?.step === 'bank_account_financial_details') {
                                this.$nextTick(() => {
                                    this.validateAll(false);
                                    this.fetchOcrStatus(false);
                                });
                            } else {
                                this.stopOcrPolling();
                            }
                        };
                        window.addEventListener('step-changed', stepChangedHandler);
                        
                        this._cleanup = () => {
                            formCleanup();
                            window.removeEventListener('step-changed', stepChangedHandler);
                        };
                        
                        this.$nextTick(() => this.validateAll(false));
                    });

                    // Watch for bank field changes and clear server errors immediately (only for OCR validated fields)
                    this.$watch('data.account_number', () => {
                        if (this.serverErrors.account_number) delete this.serverErrors.account_number;
                        if (this.serverErrors.__form) delete this.serverErrors.__form;
                        this.validateAll();
                    });
                    this.$watch('data.iban_number', () => {
                        if (this.serverErrors.iban_number) delete this.serverErrors.iban_number;
                        if (this.serverErrors.__form) delete this.serverErrors.__form;
                        this.validateAll();
                    });

                    this.$watch(() => JSON.stringify(this.data), () => {
                        this.validateAllDebounced();
                        this.updateFinancialHighlight();
                    });
                    this.$watch(() => [this.data.minimum_balance, this._budgetDocFileSelected], () => this.updateFinancialHighlight());
                    this.updateFinancialHighlight();

                    // Check initial OCR status (will show modal if OCR is already processing)
                    this.$nextTick(() => {
                        setTimeout(() => {
                            this.fetchOcrStatus(false); // false = don't auto-validate on initial load
                            // Mark initial load as complete after first status check
                            setTimeout(() => {
                                this._isInitialLoad = false;
                            }, 1000);
                        }, 200);
                    });

                },

                stopOcrPolling() {
                    if (this._ocrPollTimer) {
                        clearInterval(this._ocrPollTimer);
                        this._ocrPollTimer = null;
                    }
                },

                async checkOcrStatus() {
                    if (!this._ocrStatusUrl) {
                        return null;
                    }
                    try {
                        const res = await fetch(this._ocrStatusUrl, {
                            method: 'GET',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        });
                        const payload = await res.json().catch(() => ({}));
                        this.ocrStatus = payload?.status || null;
                        return this.ocrStatus;
                    } catch (error) {
                        console.error('Error checking OCR status:', error);
                        return null;
                    }
                },

                async fetchOcrStatus(allowAutoValidate = true) {
                    if (!this._ocrStatusUrl) {
                        this.ocrStatus = null;
                        this.stopOcrPolling();
                        return;
                    }
                    try {
                        const res = await fetch(this._ocrStatusUrl, {
                            method: 'GET',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        });

                        if (res.status === 429) {
                            console.warn('Rate limit reached, stopping OCR polling');
                            this.stopOcrPolling();
                            this.showOcrModal = true; // Keep modal open to show error
                            window.dispatchEvent(new CustomEvent('ocr-modal:update', {
                                detail: {
                                    status: 'failed',
                                    message: 'Too many requests. Please wait a moment and try again.',
                                    error: 'Rate limit reached. Please wait a few seconds before trying again.',
                                    canClose: true,
                                }
                            }));
                            // Also set server error so it shows in the form
                            this.serverErrors.__form = 'Too many requests. Please wait a moment and try again.';
                            this.validateAll(true);
                            return;
                        }

                        if (!res.ok) {
                            console.error('OCR status check failed:', res.status, res.statusText);
                            this.stopOcrPolling();
                            return;
                        }

                        const payload = await res.json().catch(() => ({}));
                        const status = payload?.status ?? null;
                        this.ocrStatus = status;

                        // Update modal with file statuses
                        const shouldShowModal = this.showOcrModal || 
                            (status && (status.overall_status === 'processing' || status.overall_status === 'pending'));
                        
                        if (status) {
                            const fileStatuses = {};
                            let errorMessage = null;
                            
                            if (status.bank_statement) {
                                fileStatuses.bank_statement = status.bank_statement;
                                // Get error message from file status if failed
                                if (status.bank_statement.status === 'failed' && status.bank_statement.error) {
                                    errorMessage = status.bank_statement.error;
                                }
                            }

                            // If we should show modal but it's not explicitly set, open it
                            if (shouldShowModal && !this.showOcrModal) {
                                this.showOcrModal = true;
                                window.dispatchEvent(new CustomEvent('ocr-modal:open', {
                                    detail: {
                                        status: status.overall_status || 'processing',
                                        message: this.getOcrStatusMessage(status.overall_status),
                                        fileStatuses: fileStatuses,
                                        error: errorMessage,
                                        canClose: false,
                                    }
                                }));
                            } else if (this.showOcrModal) {
                                // Update existing modal
                                window.dispatchEvent(new CustomEvent('ocr-modal:update', {
                                    detail: {
                                        status: status.overall_status || 'processing',
                                        message: this.getOcrStatusMessage(status.overall_status),
                                        fileStatuses: fileStatuses,
                                        error: errorMessage,
                                    }
                                }));
                            }

                            // If all files are completed, trigger validation ONLY if allowed
                            if (status.overall_status === 'completed') {
                                this.stopOcrPolling();
                                this.showOcrModal = false;
                                // Only validate if not already validating and allowed
                                if (allowAutoValidate && !this._isInitialLoad && !this._isValidating) {
                                    await this.validateOcrResults();
                                }
                                return;
                            }

                            // If any file failed, stop polling and show error
                            if (status.overall_status === 'failed') {
                                this.stopOcrPolling();
                                this.showOcrModal = true;
                                
                                // Get error message from file status
                                let errorMsg = null;
                                if (status.bank_statement && status.bank_statement.error) {
                                    errorMsg = status.bank_statement.error;
                                }
                                
                                window.dispatchEvent(new CustomEvent('ocr-modal:update', {
                                    detail: {
                                        status: 'failed',
                                        message: 'Document processing failed. Please try again.',
                                        error: errorMsg,
                                        canClose: true,
                                    }
                                }));
                                return;
                            }
                        }
                        
                        // Continue polling ONLY if processing or pending
                        const shouldContinuePolling = this.ocrStatus?.overall_status && 
                            (this.ocrStatus.overall_status === 'processing' || this.ocrStatus.overall_status === 'pending');
                        
                        if (shouldContinuePolling) {
                            // Ensure modal is shown if we're polling
                            if (!this.showOcrModal) {
                                this.showOcrModal = true;
                                const fileStatuses = {};
                                let errorMsg = null;
                                
                                if (this.ocrStatus.bank_statement) {
                                    fileStatuses.bank_statement = this.ocrStatus.bank_statement;
                                    if (this.ocrStatus.bank_statement.status === 'failed' && this.ocrStatus.bank_statement.error) {
                                        errorMsg = this.ocrStatus.bank_statement.error;
                                    }
                                }
                                
                                window.dispatchEvent(new CustomEvent('ocr-modal:open', {
                                    detail: {
                                        status: this.ocrStatus.overall_status || 'processing',
                                        message: this.getOcrStatusMessage(this.ocrStatus.overall_status),
                                        fileStatuses: fileStatuses,
                                        error: errorMsg,
                                        canClose: this.ocrStatus.overall_status === 'failed',
                                    }
                                }));
                            }
                            
                            // Only start new interval if one doesn't already exist
                            if (!this._ocrPollTimer) {
                                this._ocrPollTimer = setInterval(() => this.fetchOcrStatus(true), 5000);
                            }
                        } else {
                            // Stop polling if conditions not met
                            this.stopOcrPolling();
                        }
                    } catch (error) {
                        console.error('Error fetching OCR status:', error);
                        this.ocrStatus = null;
                        this.stopOcrPolling();
                        return;
                    }
                },

                getOcrStatusMessage(overallStatus) {
                    const messages = {
                        'processing': 'Processing your documents...',
                        'pending': 'Queued for processing...',
                        'completed': 'Documents processed successfully. Validating...',
                        'failed': 'Document processing failed. Please try again.',
                    };
                    return messages[overallStatus] || 'Please wait while your uploaded documents are being verified...';
                },

                async validateOcrResults() {
                    if (!this._validateOcrUrl) {
                        console.error('Validation URL not found');
                        return false;
                    }

                    // Prevent multiple simultaneous validation calls
                    if (this._isValidating) {
                        console.log('Validation already in progress, skipping...');
                        return false;
                    }

                    // Stop any polling before validation to prevent rate limiting
                    this.stopOcrPolling();
                    
                    // Set validating flag
                    this._isValidating = true;

                    try {
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                        const formData = new URLSearchParams();
                        formData.append('iban_number', this.data.iban_number || '');

                        console.log('Validating OCR results with data:', {
                            iban_number: this.data.iban_number,
                        });

                        const res = await fetch(this._validateOcrUrl, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'Content-Type': 'application/x-www-form-urlencoded',
                                ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                            },
                            body: formData.toString(),
                        });

                        // Stop polling if we get rate limit error
                        if (res.status === 429) {
                            console.warn('Rate limit reached during validation');
                            this.stopOcrPolling();
                            this.serverErrors.__form = 'Too many requests. Please wait a moment and try again.';
                            this.validateAll(true);
                            // Close modal and show error
                            window.dispatchEvent(new CustomEvent('ocr-modal:close'));
                            this.showOcrModal = false;
                            this._isValidating = false;
                            return false;
                        }

                        const payload = await res.json().catch(() => ({}));

                        console.log('OCR Validation Response:', payload);

                        if (!res.ok) {
                            // Handle validation errors
                            const errors = payload?.errors || {};
                            this.serverErrors = {};
                            for (const [field, errorData] of Object.entries(errors)) {
                                if (typeof errorData === 'object' && errorData.message) {
                                    this.serverErrors[field] = errorData.message;
                                } else if (Array.isArray(errorData)) {
                                    this.serverErrors[field] = errorData[0];
                                } else {
                                    this.serverErrors[field] = String(errorData);
                                }
                                this.touchedFields.add(field);
                            }
                            if (payload?.message) {
                                this.serverErrors.__form = payload.message;
                            }

                            // Close modal and show errors
                            window.dispatchEvent(new CustomEvent('ocr-modal:close'));
                            this.showOcrModal = false;
                            this.validateAll(true);
                            this._isValidating = false;
                            return false;
                        }

                        // Check validation result
                        if (payload.valid === true) {
                            // Validation passed - close modal
                            window.dispatchEvent(new CustomEvent('ocr-modal:close'));
                            this.showOcrModal = false;
                            this._isValidating = false;

                            // If redirectUrl is provided, proceed with submission flow
                            if (payload.redirectUrl) {
                                // All steps complete and validation passed - ready for submission
                                // Trigger the score preview modal or redirect
                                const rid = this._confirmRequestId + '-' + Date.now();
                                window.dispatchEvent(new CustomEvent('score-preview-submission-modal:open', { 
                                    detail: { id: rid, redirectUrl: payload.redirectUrl } 
                                }));
                                return true;
                            } else if (payload.nextStep) {
                                // Navigate to missing step
                                window.dispatchEvent(new CustomEvent('step-changed', { 
                                    detail: { step: payload.nextStep } 
                                }));
                                return true;
                            }
                            return true;
                        } else {
                            // Validation failed - show field errors
                            console.log('Validation failed, errors:', payload?.errors);
                            const errors = payload?.errors || {};
                            this.serverErrors = {};
                            for (const [field, errorData] of Object.entries(errors)) {
                                if (typeof errorData === 'object' && errorData.message) {
                                    this.serverErrors[field] = errorData.message;
                                } else if (Array.isArray(errorData)) {
                                    this.serverErrors[field] = errorData[0];
                                } else {
                                    this.serverErrors[field] = String(errorData);
                                }
                                this.touchedFields.add(field);
                            }

                            // Also show form-level error if present
                            if (payload?.message && !payload.valid) {
                                this.serverErrors.__form = payload.message;
                            }

                            // Close modal and show errors
                            window.dispatchEvent(new CustomEvent('ocr-modal:close'));
                            this.showOcrModal = false;
                            
                            // Force update errors display
                            this.validateAll(true);
                            
                            // Scroll to first error field
                            this.$nextTick(() => {
                                const firstErrorField = Object.keys(this.serverErrors)[0];
                                if (firstErrorField && firstErrorField !== '__form') {
                                    const errorElement = document.querySelector(`[name="${firstErrorField}"]`);
                                    if (errorElement) {
                                        errorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                        errorElement.focus();
                                    }
                                }
                            });
                            this._isValidating = false;
                            return false;
                        }
                    } catch (error) {
                        console.error('Validation error:', error);
                        window.dispatchEvent(new CustomEvent('ocr-modal:update', {
                            detail: {
                                status: 'failed',
                                message: 'An error occurred during validation. Please try again.',
                                error: error.message,
                                canClose: true,
                            }
                        }));
                        this._isValidating = false;
                        return false;
                    } finally {
                        // Ensure flag is reset even if there's an unexpected error
                        setTimeout(() => {
                            this._isValidating = false;
                        }, 1000);
                    }
                },

                destroy() {
                    if (this._cleanup) { this._cleanup(); this._cleanup = null; }
                    if (this._confirmListener) {
                        window.removeEventListener('confirmation-modal:result', this._confirmListener);
                        this._confirmListener = null;
                    }
                    this.stopOcrPolling();
                    if (window.__requestSubmitBankAccountFinancialDetails) delete window.__requestSubmitBankAccountFinancialDetails;
                },

                $destroy() {
                    this.destroy();
                },
            };
        });
    });
}
