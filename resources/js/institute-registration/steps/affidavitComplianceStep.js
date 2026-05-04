/**
 * Alpine.data component for Affidavit & Compliance step (Institute Registration).
 * Registered globally via alpine:init so it exists before Livewire morphs step HTML.
 */

const LABELS = {
    affidavit_document: 'Affidavit Document (On Stamp Paper)',
    check_not_blacklisted: 'Not Blacklisted',
    check_follow_navttc_rules: 'Will Follow NAVTTC Rules',
    check_no_admission_without_registration: 'No Admission Without Registration',
    check_will_not_issue_own_certificates: 'Will Not Issue Own Certificates',
    check_maintain_quality_standards: 'Maintain Quality Standards',
    authorized_signatory_name: 'Authorized Signatory Name',
    signatory_designation: 'Signatory Designation',
    signatory_cnic: 'Signatory CNIC',
    signatory_cnic_copy_front: 'Signatory CNIC Copy (Front)',
    signatory_cnic_copy_back: 'Signatory CNIC Copy (Back)',
    board_directors_partners_list: 'Board of Directors/Partners List',
    directors_partners_cnics: 'Directors/Partners CNICs (All CNICs Compiled)',
};

const DEFAULT_DATA = {
    affidavit_document_path: null,
    check_not_blacklisted: false,
    check_follow_navttc_rules: false,
    check_no_admission_without_registration: false,
    check_will_not_issue_own_certificates: false,
    check_maintain_quality_standards: false,
    authorized_signatory_name: null,
    signatory_designation: null,
    signatory_cnic: null,
    signatory_cnic_copy_front_path: null,
    signatory_cnic_copy_back_path: null,
    board_directors_partners_list_path: null,
    directors_partners_cnics_path: null,
};

const TOUCHABLE_FIELDS = [
    'affidavit_document', 'check_not_blacklisted', 'check_follow_navttc_rules',
    'check_no_admission_without_registration', 'check_will_not_issue_own_certificates',
    'check_maintain_quality_standards', 'authorized_signatory_name', 'signatory_designation',
    'signatory_cnic', 'signatory_cnic_copy_front', 'signatory_cnic_copy_back',
    'board_directors_partners_list', 'directors_partners_cnics',
];

const REQUIRED_FILES = [
    ['affidavit_document', 'Affidavit Document'],
    ['signatory_cnic_copy_front', 'Signatory CNIC Copy (Front)'],
    ['signatory_cnic_copy_back', 'Signatory CNIC Copy (Back)'],
    ['board_directors_partners_list', 'Board of Directors/Partners List'],
    ['directors_partners_cnics', 'Directors/Partners CNICs'],
];

const CHECKBOX_FIELDS = [
    ['check_not_blacklisted', 'You must confirm that you are not blacklisted.'],
    ['check_follow_navttc_rules', 'You must confirm that you will follow NAVTTC rules.'],
    ['check_no_admission_without_registration', 'You must confirm no admission without registration.'],
    ['check_will_not_issue_own_certificates', 'You must confirm that you will not issue own certificates.'],
    ['check_maintain_quality_standards', 'You must confirm that you will maintain quality standards.'],
];

const FILE_TO_DATA_KEY = {
    affidavit_document: 'affidavit_document_path',
    signatory_cnic_copy_front: 'signatory_cnic_copy_front_path',
    signatory_cnic_copy_back: 'signatory_cnic_copy_back_path',
    board_directors_partners_list: 'board_directors_partners_list_path',
    directors_partners_cnics: 'directors_partners_cnics_path',
};

function readInitial() {
    try {
        const el = document.getElementById('affidavit-compliance-initial');
        if (!el?.textContent) return null;
        return JSON.parse(el.textContent);
    } catch (_) {
        return null;
    }
}

export function registerAffidavitComplianceStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('affidavitComplianceStep', () => ({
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
            _ocrStatusUrl: '',
            _validateOcrUrl: '',
            _ocrPollTimer: null,
            ocrStatus: null,
            showOcrModal: false,
            _isInitialLoad: true, // Track if this is initial page load
            data: { ...DEFAULT_DATA },

            setSaving(value) { this.isSaving = value; },

            getFileState(name) {
                const form = document.getElementById('affidavit-compliance-form');
                if (!form) return { hasSelected: false, hasCurrent: false };
                const el = form.querySelector(`input[type="file"][name="${name}"]`);
                const hasSelected = !!(el?.files?.length);
                const key = FILE_TO_DATA_KEY[name] || name;
                const hasCurrent = !!(this.data?.[key]);
                return { hasSelected, hasCurrent };
            },

            getInputValue(name) {
                const form = document.getElementById('affidavit-compliance-form');
                if (!form) return '';
                const el = form.querySelector(`[name="${name}"]`);
                return el ? String(el.value ?? '').trim() : '';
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

            validateAllDebounced() {
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                this._validationTimeout = setTimeout(() => this.validateAll(false), 300);
            },

            validateAll(markAllTouched = false) {
                const nextErrors = {};
                const allErrors = {};
                if (markAllTouched) TOUCHABLE_FIELDS.forEach((k) => this.touchedFields.add(k));

                const val = (k) => String(this.data[k] ?? '').trim();
                const shouldShow = (field) => markAllTouched || this.touchedFields.has(field);

                REQUIRED_FILES.forEach(([field, label]) => {
                    const st = this.getFileState(field);
                    if (!st.hasSelected && !st.hasCurrent) {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow(field)) nextErrors[field] = allErrors[field];
                    }
                });

                CHECKBOX_FIELDS.forEach(([field, msg]) => {
                    if (!this.data[field]) {
                        allErrors[field] = msg;
                        if (shouldShow(field)) nextErrors[field] = msg;
                    }
                });

                if (!val('authorized_signatory_name')) {
                    allErrors.authorized_signatory_name = 'Authorized Signatory Name is required.';
                    if (shouldShow('authorized_signatory_name')) nextErrors.authorized_signatory_name = allErrors.authorized_signatory_name;
                } else if (val('authorized_signatory_name').length > 255) {
                    allErrors.authorized_signatory_name = 'Authorized Signatory Name must not exceed 255 characters.';
                    if (shouldShow('authorized_signatory_name')) nextErrors.authorized_signatory_name = allErrors.authorized_signatory_name;
                }

                if (!val('signatory_designation')) {
                    allErrors.signatory_designation = 'Signatory Designation is required.';
                    if (shouldShow('signatory_designation')) nextErrors.signatory_designation = allErrors.signatory_designation;
                } else if (val('signatory_designation').length > 255) {
                    allErrors.signatory_designation = 'Signatory Designation must not exceed 255 characters.';
                    if (shouldShow('signatory_designation')) nextErrors.signatory_designation = allErrors.signatory_designation;
                }

                const rawCnic = this.getInputValue('signatory_cnic') || val('signatory_cnic');
                const cnicDigits = rawCnic.replace(/[^0-9]/g, '');
                if (!cnicDigits) {
                    allErrors.signatory_cnic = 'Signatory CNIC is required.';
                    if (shouldShow('signatory_cnic')) nextErrors.signatory_cnic = allErrors.signatory_cnic;
                } else if (cnicDigits.length !== 13) {
                    allErrors.signatory_cnic = 'Signatory CNIC must be 13 digits.';
                    if (shouldShow('signatory_cnic')) nextErrors.signatory_cnic = allErrors.signatory_cnic;
                }

                const merged = { ...nextErrors, ...this.serverErrors };
                const visible = {};
                Object.entries(merged).forEach(([k, msg]) => {
                    if (k === '__form') { visible[k] = msg; return; }
                    if (markAllTouched || this.touchedFields.has(k)) visible[k] = msg;
                });
                this.errors = visible;
                const allMerged = { ...allErrors, ...this.serverErrors };
                this.isFormValid = Object.keys(allMerged).length === 0;
                this.invalidSummary = this.summarizeInvalid(allMerged);
                return this.isFormValid;
            },

            init() {
                this.isSaving = false;
                this.isFormValid = false;
                this.serverErrors = {};
                const raw = readInitial();
                if (raw && typeof raw === 'object') {
                    this.data = { ...DEFAULT_DATA, ...raw };
                }
                const saveUrl = this.$el?.dataset?.saveUrl;
                if (saveUrl) this._saveUrl = saveUrl;
                
                const ocrStatusUrl = this.$el?.dataset?.ocrStatusUrl;
                if (ocrStatusUrl) this._ocrStatusUrl = ocrStatusUrl;
                
                const validateOcrUrl = this.$el?.dataset?.validateOcrUrl;
                if (validateOcrUrl) this._validateOcrUrl = validateOcrUrl;

                window.__saveAffidavitComplianceAjax = () => this.save();

                this.$nextTick(() => {
                    const form = document.getElementById('affidavit-compliance-form');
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
                });

                // Watch for signatory_cnic changes and clear server errors immediately
                this.$watch('data.signatory_cnic', () => {
                    // Clear server errors when signatory_cnic is modified
                    if (this.serverErrors.signatory_cnic) delete this.serverErrors.signatory_cnic;
                    if (this.serverErrors.__form) delete this.serverErrors.__form;
                    // Immediately validate to update isFormValid and enable Save button
                    this.validateAll();
                });
                
                this.$watch(() => JSON.stringify(this.data), () => this.validateAllDebounced());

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

                // Combined step-changed handler for both validation and OCR
                const stepChangedHandler = (e) => {
                    this.isSaving = false;
                    if (e?.detail?.step === 'affidavit_compliance') {
                        this.$nextTick(() => {
                            this.validateAll(false);
                            this.fetchOcrStatus(false);
                        });
                    } else {
                        this.stopOcrPolling();
                    }
                };
                window.addEventListener('step-changed', stepChangedHandler);
                this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);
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
                        let errorMessage = null;
                        
                        if (status.signatory_cnic_copy_front) {
                            fileStatuses.signatory_cnic_copy_front = status.signatory_cnic_copy_front;
                            // Get error message from file status if failed
                            if (status.signatory_cnic_copy_front.status === 'failed' && status.signatory_cnic_copy_front.error) {
                                errorMessage = status.signatory_cnic_copy_front.error;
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
                                    canClose: status.overall_status === 'failed',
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
                            if (status.signatory_cnic_copy_front && status.signatory_cnic_copy_front.error) {
                                errorMessage = status.signatory_cnic_copy_front.error;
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
                        // Ensure modal is shown if we're polling
                        if (!this.showOcrModal) {
                            this.showOcrModal = true;
                            const fileStatuses = {};
                            let errorMessage = null;
                            
                            if (this.ocrStatus.signatory_cnic_copy_front) {
                                fileStatuses.signatory_cnic_copy_front = this.ocrStatus.signatory_cnic_copy_front;
                                // Get error message from file status if failed
                                if (this.ocrStatus.signatory_cnic_copy_front.status === 'failed' && this.ocrStatus.signatory_cnic_copy_front.error) {
                                    errorMessage = this.ocrStatus.signatory_cnic_copy_front.error;
                                }
                            }
                            
                            window.dispatchEvent(new CustomEvent('ocr-modal:open', {
                                detail: {
                                    status: this.ocrStatus.overall_status || 'processing',
                                    message: this.getOcrStatusMessage(this.ocrStatus.overall_status),
                                    fileStatuses: fileStatuses,
                                    error: errorMessage,
                                    canClose: this.ocrStatus.overall_status === 'failed',
                                }
                            }));
                        }
                        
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
                    formData.append('signatory_cnic', this.data.signatory_cnic || '');

                    console.log('Validating OCR results with data:', {
                        signatory_cnic: this.data.signatory_cnic,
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
                                detail: { step: 'affidavit_compliance' } 
                            }));
                            window.dispatchEvent(new CustomEvent('step-changed', { 
                                detail: { step: payload.nextStep } 
                            }));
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
                            } else if (firstErrorField === '__form') {
                                // If only __form error, scroll to signatory_cnic field since that's what we're validating
                                const signatoryCnicElement = document.querySelector(`[name="signatory_cnic"]`);
                                if (signatoryCnicElement) {
                                    signatoryCnicElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                    signatoryCnicElement.focus();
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

            $destroy() {
                if (this._cleanup) this._cleanup();
                if (this._formListenerCleanup) this._formListenerCleanup();
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                this.stopOcrPolling();
                if (window.__saveAffidavitComplianceAjax) delete window.__saveAffidavitComplianceAjax;
            },

            async save() {
                if (this.isSaving) return;
                this.serverErrors = {};
                if (!this.validateAll(true)) return;
                if (!this._saveUrl) return;

                this.isSaving = true;
                try {
                    const form = document.getElementById('affidavit-compliance-form');
                    if (!form) return;

                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const fd = new FormData(form);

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
                        if (payload.saved.affidavit_document) this.data.affidavit_document_path = payload.saved.affidavit_document;
                        if (payload.saved.signatory_cnic_copy_front) this.data.signatory_cnic_copy_front_path = payload.saved.signatory_cnic_copy_front;
                        if (payload.saved.signatory_cnic_copy_back) this.data.signatory_cnic_copy_back_path = payload.saved.signatory_cnic_copy_back;
                        if (payload.saved.board_directors_partners_list) this.data.board_directors_partners_list_path = payload.saved.board_directors_partners_list;
                        if (payload.saved.directors_partners_cnics) this.data.directors_partners_cnics_path = payload.saved.directors_partners_cnics;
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
                        if (payload.files?.signatory_cnic_copy_front) {
                            fileStatuses.signatory_cnic_copy_front = { 
                                status: 'pending', 
                                message: 'Signatory CNIC Copy (Front) queued for processing...' 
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
                        // This ensures the modal is visible when we start fetching status
                        await new Promise(resolve => setTimeout(resolve, 100));
                        
                        // Start polling immediately (allow auto-validation since user clicked Save)
                        this._isInitialLoad = false; // User action, so not initial load anymore
                        await this.fetchOcrStatus(true); // true = allow auto-validation
                    } else {
                        // OCR not required - check if already completed
                        this.stopOcrPolling();
                        const ocrStatus = await this.checkOcrStatus();
                        if (ocrStatus && ocrStatus.overall_status === 'completed') {
                            console.log('OCR already completed, validating before navigation');
                            const validationResult = await this.validateOcrResults();
                            if (validationResult === false) {
                                console.log('Validation failed, staying on page');
                                return;
                            }
                        } else if (payload?.nextStep) {
                            // No OCR processing needed and OCR not completed - proceed with normal navigation
                            window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { 
                                detail: { step: 'affidavit_compliance' } 
                            }));
                            window.dispatchEvent(new CustomEvent('step-changed', { 
                                detail: { step: payload.nextStep } 
                            }));
                        }
                    }
                } finally {
                    this.isSaving = false;
                }
            },
        }));
    });
}
