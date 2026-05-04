/**
 * Alpine.data component for NTN & FBR Registration step (Institute Registration).
 * Registered globally via alpine:init so it exists before Livewire morphs step HTML.
 */

const LABELS = {
    ntn_number: 'National Tax Number (NTN)',
    ntn_registration_certificate: 'NTN Registration Certificate',
    ntn_issue_date: 'NTN Issue Date',
    sales_tax_registration: 'Sales Tax Registration',
    sales_tax_number: 'Sales Tax Number (STRN)',
    sales_tax_certificate: 'Sales Tax Certificate',
    income_tax_returns: 'Income Tax Returns (Last 2 Years)',
    tax_clearance_certificate: 'Tax Clearance Certificate',
};

const DEFAULT_DATA = {
    ntn_number: null,
    ntn_registration_certificate_path: null,
    ntn_issue_date: null,
    sales_tax_registration: null,
    sales_tax_number: null,
    sales_tax_certificate_path: null,
    income_tax_returns_path: null,
    tax_clearance_certificate_path: null,
};

const TOUCHABLE_FIELDS = [
    'ntn_number', 'ntn_registration_certificate', 'ntn_issue_date',
    'sales_tax_registration', 'sales_tax_number', 'sales_tax_certificate',
    'income_tax_returns', 'tax_clearance_certificate',
];

const FILE_TO_DATA_KEY = {
    ntn_registration_certificate: 'ntn_registration_certificate_path',
    sales_tax_certificate: 'sales_tax_certificate_path',
    income_tax_returns: 'income_tax_returns_path',
    tax_clearance_certificate: 'tax_clearance_certificate_path',
};

function readInitial() {
    try {
        const el = document.getElementById('ntn-fbr-registration-initial');
        if (!el?.textContent) return null;
        return JSON.parse(el.textContent);
    } catch (_) {
        return null;
    }
}

export function registerNtnFbrRegistrationStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('ntnFbrRegistrationStep', () => ({
            isSaving: false,
            isFormValid: false,
            errors: {},
            serverErrors: {},
            touchedFields: new Set(),
            invalidSummary: [],
            _cleanup: null,
            _formListenerCleanup: null,
            _validationTimeout: null,
            _ocrPollTimer: null,
            _saveUrl: '',
            _ocrStatusUrl: '',
            _validateOcrUrl: '',
            ocrStatus: null,
            showOcrModal: false,
            ocrValidation: {
                errors: {},
                warnings: {},
                suggestions: {},
            },
            _ocrValidationTimeout: null,
            _isInitialLoad: true, // Track if this is initial page load
            data: { ...DEFAULT_DATA },

            setSaving(value) { this.isSaving = value; },

            parseDmyOrYmd(dateStr) {
                if (!dateStr) return null;
                const s = String(dateStr).trim();
                const dmy = s.match(/^(\d{2})-(\d{2})-(\d{4})$/);
                if (dmy) {
                    const [, dd, mm, yyyy] = dmy;
                    const d = new Date(`${yyyy}-${mm}-${dd}T00:00:00`);
                    return isNaN(d.getTime()) ? null : d;
                }
                const ymd = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
                if (ymd) {
                    const [, yyyy, mm, dd] = ymd;
                    const d = new Date(`${yyyy}-${mm}-${dd}T00:00:00`);
                    return isNaN(d.getTime()) ? null : d;
                }
                return null;
            },

            toDmy(raw) {
                const d = this.parseDmyOrYmd(raw);
                if (!d) return raw;
                const dd = String(d.getDate()).padStart(2, '0');
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const yyyy = String(d.getFullYear());
                return `${dd}-${mm}-${yyyy}`;
            },

            validateAllDebounced() {
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                this._validationTimeout = setTimeout(() => this.validateAll(false), 300);
            },

            init() {
                this.isSaving = false;
                this.isFormValid = false;
                this.serverErrors = {};
                const raw = readInitial();
                if (raw && typeof raw === 'object') this.data = { ...DEFAULT_DATA, ...raw };
                const saveUrl = this.$el?.dataset?.saveUrl;
                const ocrStatusUrl = this.$el?.dataset?.ocrStatusUrl;
                if (saveUrl) this._saveUrl = saveUrl;
                if (ocrStatusUrl) this._ocrStatusUrl = ocrStatusUrl;
                // Get validation URL from route (will be set in blade template)
                const validateOcrUrl = this.$el?.dataset?.validateOcrUrl;
                if (validateOcrUrl) this._validateOcrUrl = validateOcrUrl;

                window.__saveNtnFbrRegistrationAjax = () => this.save();

                const stepChangedHandler = (e) => {
                    this.isSaving = false;
                    if (e?.detail?.step === 'ntn_fbr_registration') {
                        this.$nextTick(() => {
                            this.validateAll(false);
                            this.fetchOcrStatus(false); // false = don't auto-validate on step change
                        });
                    } else {
                        this.stopOcrPolling();
                    }
                };
                window.addEventListener('step-changed', stepChangedHandler);
                this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);

                this.$nextTick(() => {
                    if (this.data.ntn_issue_date) this.data.ntn_issue_date = this.toDmy(this.data.ntn_issue_date);

                    this.$watch('data.sales_tax_registration', (v) => {
                        if (v !== 'Yes') {
                            this.data.sales_tax_number = null;
                            this.data.sales_tax_certificate_path = null;
                            delete this.serverErrors.sales_tax_number;
                            delete this.serverErrors.sales_tax_certificate;
                        }
                        this.validateAll(false);
                    });

                    const form = document.getElementById('ntn-fbr-registration-form');
                    if (!form) return;
                    const markTouched = (target) => {
                        if (!target?.name) return;
                        this.touchedFields.add(target.name);
                        if (this.serverErrors[target.name]) delete this.serverErrors[target.name];
                        if (this.serverErrors?.__form) delete this.serverErrors.__form;
                    };
                    const inputHandler = (e) => { markTouched(e.target); this.validateAllDebounced(); };
                    const blurHandler = (e) => { markTouched(e.target); this.validateAll(false); };
                    form.addEventListener('input', inputHandler, true);
                    form.addEventListener('change', inputHandler, true);
                    form.addEventListener('blur', blurHandler, true);
                    this._formListenerCleanup = () => {
                        form.removeEventListener('input', inputHandler, true);
                        form.removeEventListener('change', inputHandler, true);
                        form.removeEventListener('blur', blurHandler, true);
                    };

                    this.validateAll(false);
                    
                    // Check initial OCR status (will show modal if OCR is already processing)
                    // Use setTimeout to ensure component is fully initialized
                    this.$nextTick(() => {
                        setTimeout(() => {
                            this.fetchOcrStatus(false); // false = don't auto-validate on initial load
                            // Mark initial load as complete after first status check
                            setTimeout(() => {
                                this._isInitialLoad = false;
                            }, 1000);
                        }, 200);
                    });
                });

                this.$watch(() => JSON.stringify(this.data), () => this.validateAllDebounced());
            },

            $destroy() {
                if (this._cleanup) this._cleanup();
                if (this._formListenerCleanup) this._formListenerCleanup();
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                if (this._ocrValidationTimeout) clearTimeout(this._ocrValidationTimeout);
                this.stopOcrPolling();
                if (window.__saveNtnFbrRegistrationAjax) delete window.__saveNtnFbrRegistrationAjax;
            },

            getFileState(name) {
                const form = document.getElementById('ntn-fbr-registration-form');
                if (!form) return { hasSelected: false, hasCurrent: false };
                const el = form.querySelector(`input[type="file"][name="${name}"]`);
                const hasSelected = !!(el?.files?.length);
                const key = FILE_TO_DATA_KEY[name] || name;
                const hasCurrent = !!(this.data?.[key]);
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

            validateAll(markAllTouched = false) {
                const nextErrors = {};
                const allErrors = {};
                if (markAllTouched) TOUCHABLE_FIELDS.forEach((k) => this.touchedFields.add(k));

                const val = (k) => String(this.data[k] ?? '').trim();
                const shouldShow = (field) => markAllTouched || this.touchedFields.has(field);

                if (!val('ntn_number')) {
                    allErrors.ntn_number = 'NTN Number is required.';
                    if (shouldShow('ntn_number')) nextErrors.ntn_number = allErrors.ntn_number;
                } else if (!/^[0-9]{7}-[0-9]{1}$/.test(val('ntn_number'))) {
                    allErrors.ntn_number = 'NTN Number must be in format XXXXXXX-X (7 digits, dash, 1 digit).';
                    if (shouldShow('ntn_number')) nextErrors.ntn_number = allErrors.ntn_number;
                }

                if (!val('ntn_issue_date')) {
                    allErrors.ntn_issue_date = 'NTN Issue Date is required.';
                    if (shouldShow('ntn_issue_date')) nextErrors.ntn_issue_date = allErrors.ntn_issue_date;
                } else if (!this.parseDmyOrYmd(val('ntn_issue_date'))) {
                    allErrors.ntn_issue_date = 'NTN Issue Date must be dd-mm-yyyy.';
                    if (shouldShow('ntn_issue_date')) nextErrors.ntn_issue_date = allErrors.ntn_issue_date;
                }

                if (!val('sales_tax_registration')) {
                    allErrors.sales_tax_registration = 'Sales Tax Registration is required.';
                    if (shouldShow('sales_tax_registration')) nextErrors.sales_tax_registration = allErrors.sales_tax_registration;
                } else if (!['Yes', 'No'].includes(val('sales_tax_registration'))) {
                    allErrors.sales_tax_registration = 'Sales Tax Registration must be Yes or No.';
                    if (shouldShow('sales_tax_registration')) nextErrors.sales_tax_registration = allErrors.sales_tax_registration;
                }

                const stNtn = this.getFileState('ntn_registration_certificate');
                if (!stNtn.hasSelected && !stNtn.hasCurrent) {
                    allErrors.ntn_registration_certificate = 'NTN Registration Certificate is required.';
                    if (shouldShow('ntn_registration_certificate')) nextErrors.ntn_registration_certificate = allErrors.ntn_registration_certificate;
                }

                const stIncome = this.getFileState('income_tax_returns');
                if (!stIncome.hasSelected && !stIncome.hasCurrent) {
                    allErrors.income_tax_returns = 'Income Tax Returns is required.';
                    if (shouldShow('income_tax_returns')) nextErrors.income_tax_returns = allErrors.income_tax_returns;
                }

                if (val('sales_tax_registration') === 'Yes') {
                    if (!val('sales_tax_number')) {
                        allErrors.sales_tax_number = 'Sales Tax Number is required.';
                        if (shouldShow('sales_tax_number')) nextErrors.sales_tax_number = allErrors.sales_tax_number;
                    } else if (val('sales_tax_number').length > 20) {
                        allErrors.sales_tax_number = 'Sales Tax Number must not exceed 20 characters.';
                        if (shouldShow('sales_tax_number')) nextErrors.sales_tax_number = allErrors.sales_tax_number;
                    }
                    const stSales = this.getFileState('sales_tax_certificate');
                    if (!stSales.hasSelected && !stSales.hasCurrent) {
                        allErrors.sales_tax_certificate = 'Sales Tax Certificate is required when Sales Tax Registration is Yes.';
                        if (shouldShow('sales_tax_certificate')) nextErrors.sales_tax_certificate = allErrors.sales_tax_certificate;
                    }
                }

                const merged = { ...nextErrors, ...this.serverErrors };
                const visible = {};
                Object.entries(merged).forEach(([k, msg]) => {
                    if (k === '__form') { visible[k] = msg; return; }
                    if (markAllTouched || this.touchedFields.has(k)) visible[k] = msg;
                });
                this.errors = visible;
                
                // Debug logging for OCR validation errors
                if (Object.keys(this.serverErrors).length > 0) {
                    console.log('validateAll - serverErrors:', this.serverErrors);
                    console.log('validateAll - merged errors:', merged);
                    console.log('validateAll - visible errors:', visible);
                    console.log('validateAll - touchedFields:', Array.from(this.touchedFields));
                }
                const allMerged = { ...allErrors, ...this.serverErrors };
                this.isFormValid = Object.keys(allMerged).length === 0;
                this.invalidSummary = this.summarizeInvalid(allMerged);
                return this.isFormValid;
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
                    return payload?.status ?? null;
                } catch (_) {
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

                    // Stop polling if we get rate limit error
                    if (res.status === 429) {
                        console.warn('Rate limit reached, stopping OCR polling');
                        this.stopOcrPolling();
                        this.showOcrModal = false;
                        window.dispatchEvent(new CustomEvent('ocr-modal:close'));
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
                    // Check if we should show modal (either explicitly set or if OCR is processing)
                    const shouldShowModal = this.showOcrModal || 
                        (status && (status.overall_status === 'processing' || status.overall_status === 'pending'));
                    
                    if (status) {
                        const fileStatuses = {};
                        if (status.ntn_certificate) {
                            fileStatuses.ntn_certificate = status.ntn_certificate;
                        }
                        // Sales Tax Certificate - removed per requirements

                        // If we should show modal but it's not explicitly set, open it
                        if (shouldShowModal && !this.showOcrModal) {
                            this.showOcrModal = true;
                            window.dispatchEvent(new CustomEvent('ocr-modal:open', {
                                detail: {
                                    status: status.overall_status || 'processing',
                                    message: this.getOcrStatusMessage(status.overall_status),
                                    fileStatuses: fileStatuses,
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
                                }
                            }));
                        }

                        // If all files are completed, trigger validation ONLY if allowed
                        // On initial load, we just check status but don't auto-validate/navigate
                        if (status.overall_status === 'completed') {
                            this.stopOcrPolling();
                            this.showOcrModal = false; // Close modal since processing is done
                            // Only auto-validate if explicitly allowed (not on initial page load)
                            // Initial load should just check status, not trigger navigation
                            if (allowAutoValidate && !this._isInitialLoad) {
                                await this.validateOcrResults();
                            }
                            return;
                        }

                        // If any file failed, stop polling and show error
                        if (status.overall_status === 'failed') {
                            this.stopOcrPolling();
                            this.showOcrModal = true; // Ensure modal is shown for error
                            
                            // Get error message from file status
                            let errorMessage = null;
                            if (status.ntn_certificate && status.ntn_certificate.error) {
                                errorMessage = status.ntn_certificate.error;
                            }
                            
                            window.dispatchEvent(new CustomEvent('ocr-modal:update', {
                                detail: {
                                    status: 'failed',
                                    message: 'Document processing failed. Please try again.',
                                    error: errorMessage,
                                    canClose: true,
                                }
                            }));
                            return;
                        }
                    }
                    
                    // Continue polling ONLY if processing or pending
                    // Check both showOcrModal flag and actual status to determine if we should poll
                    const shouldContinuePolling = this.ocrStatus?.overall_status && 
                        (this.ocrStatus.overall_status === 'processing' || this.ocrStatus.overall_status === 'pending');
                    
                    if (shouldContinuePolling) {
                        // Only start new interval if one doesn't already exist
                        // When polling (after user action), allow auto-validation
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

                // Stop any polling before validation to prevent rate limiting
                this.stopOcrPolling();

                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const formData = new URLSearchParams();
                    formData.append('ntn_number', this.data.ntn_number || '');
                    formData.append('ntn_issue_date', this.data.ntn_issue_date || '');
                    // sales_tax_number validation removed per requirements

                    console.log('Validating OCR results with data:', {
                        ntn_number: this.data.ntn_number,
                        ntn_issue_date: this.data.ntn_issue_date,
                        sales_tax_number: this.data.sales_tax_number,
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
                        return false;
                    }

                    // Check validation result
                    if (payload.valid === true) {
                        // Validation passed - close modal and navigate
                        window.dispatchEvent(new CustomEvent('ocr-modal:close'));
                        this.showOcrModal = false;

                        if (payload.nextStep) {
                            window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { 
                                detail: { step: 'ntn_fbr_registration' } 
                            }));
                            window.dispatchEvent(new CustomEvent('step-changed', { 
                                detail: { step: payload.nextStep } 
                            }));
                        }
                        return true;
                    } else {
                        // Validation failed - show field errors
                        console.log('Validation failed, errors:', payload?.errors);
                        
                        // Update ocrValidation object from response
                        this.ocrValidation = {
                            errors: payload?.errors || {},
                            warnings: payload?.warnings || {},
                            suggestions: payload?.suggestions || {},
                        };
                        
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
                            // Mark field as touched so error will be displayed
                            this.touchedFields.add(field);
                        }

                        // Also show form-level error if present
                        if (payload?.message && !payload.valid) {
                            this.serverErrors.__form = payload.message;
                        }

                        // Close modal and show errors
                        window.dispatchEvent(new CustomEvent('ocr-modal:close'));
                        this.showOcrModal = false;
                        
                        // Force update errors display - mark all error fields as touched and refresh
                        // Call validateAll with true to ensure all fields are marked as touched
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
                    return false;
                }
            },

            fetchOcrValidationDebounced() {
                // Clear existing timeout
                if (this._ocrValidationTimeout) {
                    clearTimeout(this._ocrValidationTimeout);
                }
                // Debounce validation check - wait 1 second after user stops typing
                this._ocrValidationTimeout = setTimeout(() => {
                    // Only validate if OCR is completed
                    if (this.ocrStatus?.overall_status === 'completed') {
                        this.validateOcrResults();
                    }
                }, 1000);
            },

            applyOcrSuggestion(field, suggestion) {
                if (!suggestion || !suggestion.value) return;
                
                // Apply the suggested value
                if (field === 'ntn_number') {
                    this.data.ntn_number = suggestion.value;
                } else if (field === 'ntn_issue_date') {
                    this.data.ntn_issue_date = suggestion.value;
                }
                
                // Clear the suggestion after applying
                if (this.ocrValidation && this.ocrValidation.suggestions && this.ocrValidation.suggestions[field]) {
                    delete this.ocrValidation.suggestions[field];
                }
                
                // Clear any errors/warnings for this field
                if (this.ocrValidation && this.ocrValidation.errors && this.ocrValidation.errors[field]) {
                    delete this.ocrValidation.errors[field];
                }
                if (this.ocrValidation && this.ocrValidation.warnings && this.ocrValidation.warnings[field]) {
                    delete this.ocrValidation.warnings[field];
                }
                
                // Re-validate
                this.validateAll();
            },

            async save() {
                if (this.isSaving) return;
                this.serverErrors = {};
                if (!this.validateAll(true)) return;
                if (!this._saveUrl) return;

                this.isSaving = true;
                try {
                    const form = document.getElementById('ntn-fbr-registration-form');
                    if (!form) return;

                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const fd = new FormData();
                    for (const [k, v] of new FormData(form).entries()) {
                        if (k === 'ntn_number') fd.append(k, String(v || '').replace(/\s/g, ''));
                        else fd.append(k, v);
                    }

                    const res = await fetch(this._saveUrl, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                        },
                        body: fd,
                    });
                    const payload = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        const mapped = {};
                        if (payload?.errors) {
                            for (const [k, v] of Object.entries(payload.errors)) {
                                const msg = Array.isArray(v) ? (v[0] || 'Invalid value') : String(v || 'Invalid value');
                                if (k === 'file_upload') mapped.__form = msg;
                                else mapped[k] = msg;
                            }
                        } else if (payload?.message) {
                            mapped.__form = String(payload.message);
                        } else {
                            mapped.__form = 'Unable to save. Please try again.';
                        }
                        this.serverErrors = mapped;
                        Object.keys(mapped).forEach((k) => this.touchedFields.add(k));
                        this.validateAll(false);
                        return;
                    }

                    if (payload?.saved) {
                        if (payload.saved.ntn_registration_certificate) this.data.ntn_registration_certificate_path = payload.saved.ntn_registration_certificate;
                        if (payload.saved.sales_tax_certificate !== undefined) this.data.sales_tax_certificate_path = payload.saved.sales_tax_certificate;
                        if (payload.saved.income_tax_returns) this.data.income_tax_returns_path = payload.saved.income_tax_returns;
                        if (payload.saved.tax_clearance_certificate !== undefined) this.data.tax_clearance_certificate_path = payload.saved.tax_clearance_certificate;
                        Object.entries(payload.saved).forEach(([field, path]) => {
                            if (path) {
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path } }));
                            }
                        });
                    }

                    // Check if OCR processing is required
                    if (payload?.ocr_processing_required === true) {
                        // Stop any existing polling first
                        this.stopOcrPolling();
                        
                        // Show modal and start polling
                        this.showOcrModal = true;
                        const fileStatuses = {};
                        if (payload.files?.ntn_certificate) {
                            fileStatuses.ntn_certificate = { status: 'pending', message: 'NTN Certificate queued for processing...' };
                        }
                        // Sales Tax Certificate - removed per requirements

                        // Dispatch event immediately - modal component listens globally
                        // Use setTimeout to ensure DOM is ready
                        console.log('Dispatching OCR modal open event', { fileStatuses });
                        
                        // First, try to dispatch immediately
                        const event = new CustomEvent('ocr-modal:open', {
                            detail: {
                                status: 'processing',
                                message: 'Please wait while your uploaded documents are being verified...',
                                fileStatuses: fileStatuses,
                                canClose: false,
                            }
                        });
                        window.dispatchEvent(event);
                        console.log('Event dispatched immediately');
                        
                        // Also dispatch after a delay to ensure modal component is ready
                        setTimeout(() => {
                            window.dispatchEvent(new CustomEvent('ocr-modal:open', {
                                detail: {
                                    status: 'processing',
                                    message: 'Please wait while your uploaded documents are being verified...',
                                    fileStatuses: fileStatuses,
                                    canClose: false,
                                }
                            }));
                            console.log('Event dispatched after delay');
                            
                            // Verify modal is in DOM and check its state
                            setTimeout(() => {
                                // Use a reliable selector - look for the modal by its data attribute
                                const modalElement = document.querySelector('[data-ocr-modal="true"]');
                                if (modalElement) {
                                    console.log('Modal element found in DOM');
                                    // Try to access Alpine data
                                    if (window.Alpine && modalElement._x_dataStack) {
                                        const modalData = modalElement._x_dataStack[0];
                                        console.log('Modal Alpine data:', { 
                                            show: modalData?.show, 
                                            status: modalData?.status 
                                        });
                                    }
                                } else {
                                    // Only log as debug, not as warning since modal might not be rendered yet
                                    console.debug('Modal element not found in DOM yet (this is normal if modal hasn\'t been rendered)');
                                }
                            }, 100);
                        }, 300);

                        // Start polling immediately
                        // Start polling immediately (allow auto-validation since user clicked Save)
                        this._isInitialLoad = false; // User action, so not initial load anymore
                        await this.fetchOcrStatus(true); // true = allow auto-validation
                        // Continue polling every 5 seconds only if OCR is still processing
                        // fetchOcrStatus will stop polling automatically when completed
                        // Note: fetchOcrStatus now handles starting the interval itself
                    } else {
                        // OCR not required - stop any existing polling first
                        this.stopOcrPolling();
                        
                        // Check if OCR is already completed and validate
                        // If OCR was already completed, we need to validate before proceeding
                        const ocrStatus = await this.checkOcrStatus();
                        if (ocrStatus && ocrStatus.overall_status === 'completed') {
                            // OCR is complete, validate before proceeding
                            console.log('OCR already completed, validating before navigation');
                            const validationResult = await this.validateOcrResults();
                            // validateOcrResults handles navigation internally if valid
                            // If validation fails, errors are already displayed and it returns false
                            if (validationResult === false) {
                                // Validation failed, don't proceed
                                console.log('Validation failed, staying on page');
                                return;
                            }
                            // If validation passed, validateOcrResults already handled navigation
                            // No need to do anything else
                        } else if (payload?.nextStep) {
                            // No OCR processing needed and OCR not completed - proceed with normal navigation
                            window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'ntn_fbr_registration' } }));
                            window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: payload.nextStep } }));
                        }
                    }
                } finally {
                    this.isSaving = false;
                }
            },
        }));
    });
}
