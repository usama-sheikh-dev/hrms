/**
 * Alpine.data component for Lease Agreement / Ownership step (Institute Registration).
 * Registered globally via alpine:init so it exists before Livewire morphs step HTML.
 */

const LABELS = {
    ownership_status_id: 'Ownership Status',
    ownership_deed: 'Ownership Deed',
    property_registration_document: 'Property Registration Document',
    lease_agreement: 'Lease Agreement',
    lease_start_date: 'Lease Start Date',
    lease_end_date: 'Lease End Date',
    lease_duration: 'Lease Duration',
    lessor_name: 'Lessor Name',
    lessor_cnic: 'Lessor CNIC',
    lessor_contact: 'Lessor Contact',
    monthly_annual_rent: 'Monthly/Annual Rent',
    rental_agreement_registration: 'Rental Agreement Registration',
};

const DEFAULT_DATA = {
    ownership_status_id: null,
    ownership_deed: null,
    property_registration_document: null,
    lease_agreement: null,
    lease_start_date: null,
    lease_end_date: null,
    lease_duration: null,
    lessor_name: null,
    lessor_cnic: null,
    lessor_contact: null,
    monthly_annual_rent: null,
    rental_agreement_registration: null,
};

const TOUCHABLE_FIELDS = [
    'ownership_status_id', 'ownership_deed', 'property_registration_document',
    'lease_agreement', 'lease_start_date', 'lease_end_date', 'lease_duration',
    'lessor_name', 'lessor_cnic', 'lessor_contact', 'monthly_annual_rent',
    'rental_agreement_registration',
];

function readInitial() {
    try {
        const el = document.getElementById('lease-agreement-initial');
        if (!el?.textContent) return null;
        return JSON.parse(el.textContent);
    } catch (_) {
        return null;
    }
}

export function registerLeaseAgreementStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('leaseAgreementStep', () => ({
            isSaving: false,
            isFormValid: false,
            errors: {},
            serverErrors: {},
            touchedFields: new Set(),
            invalidSummary: [],
            _validationTimeout: null,
            _cleanup: null,
            _formListenerCleanup: null,
            _saveUrl: '',
            _ocrStatusUrl: '',
            _validateOcrUrl: '',
            _ocrPollTimer: null,
            ocrStatus: null,
            showOcrModal: false,
            _isInitialLoad: true, // Track if this is initial page load
            ownedId: null,
            leasedId: null,
            data: { ...DEFAULT_DATA },

            setSaving(v) { this.isSaving = v; },

            extractDigits(value) {
                return String(value || '').replace(/[^0-9]/g, '');
            },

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

            recalcLeaseDuration() {
                const isLeased = this.leasedId != null && String(this.data.ownership_status_id || '') === String(this.leasedId);
                if (!isLeased) {
                    this.data.lease_duration = null;
                    return;
                }
                const start = this.parseDmyOrYmd(this.data.lease_start_date);
                const end = this.parseDmyOrYmd(this.data.lease_end_date);
                if (!start || !end) {
                    this.data.lease_duration = null;
                    return;
                }
                const diffMs = end.getTime() - start.getTime();
                if (!Number.isFinite(diffMs) || diffMs < 0) {
                    this.data.lease_duration = null;
                    return;
                }
                const days = diffMs / (1000 * 60 * 60 * 24);
                const years = Math.round((days / 365.25) * 100) / 100;
                this.data.lease_duration = Number.isFinite(years) ? String(years) : null;
            },

            getLeaseYearsInt() {
                const isLeased = this.leasedId != null && String(this.data.ownership_status_id || '') === String(this.leasedId);
                if (!isLeased) return null;
                const start = this.parseDmyOrYmd(this.data.lease_start_date);
                const end = this.parseDmyOrYmd(this.data.lease_end_date);
                if (!start || !end) return null;
                let years = end.getFullYear() - start.getFullYear();
                const endMonth = end.getMonth();
                const startMonth = start.getMonth();
                const endDay = end.getDate();
                const startDay = start.getDate();
                if (endMonth < startMonth || (endMonth === startMonth && endDay < startDay)) years -= 1;
                return years < 0 ? null : years;
            },

            getOwnershipScore() {
                const isOwned = this.ownedId != null && String(this.data.ownership_status_id || '') === String(this.ownedId);
                if (isOwned) return 8;
                const isLeased = this.leasedId != null && String(this.data.ownership_status_id || '') === String(this.leasedId);
                if (!isLeased) return 0;
                const leaseYears = this.getLeaseYearsInt();
                if (leaseYears === null) return 0;
                if (leaseYears > 5) return 5;
                if (leaseYears > 3) return 3;
                return 0;
            },

            isOwnershipRangeActive(range) {
                const isOwned = this.ownedId != null && String(this.data.ownership_status_id || '') === String(this.ownedId);
                const isLeased = this.leasedId != null && String(this.data.ownership_status_id || '') === String(this.leasedId);
                const leaseYears = this.getLeaseYearsInt();
                if (range === 'owned') return isOwned;
                if (range === 'leased_5plus') return isLeased && leaseYears != null && leaseYears > 5;
                if (range === 'leased_3to5') return isLeased && leaseYears != null && leaseYears > 3 && leaseYears <= 5;
                if (range === 'leased_under3') return isLeased && (leaseYears == null || leaseYears <= 3);
                return false;
            },

            getOwnershipScoreBadgeClass() {
                const score = this.getOwnershipScore();
                if (score >= 8) return 'border-success/30 bg-success/10 text-success';
                if (score >= 5) return 'border-warning/30 bg-warning/10 text-warning';
                if (score >= 3) return 'border-warning/30 bg-warning/10 text-warning';
                return 'border-danger/30 bg-danger/10 text-danger';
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

            getFileState(fieldName) {
                const form = document.getElementById('lease-agreement-form');
                if (!form) return { hasSelected: false, hasCurrent: false };
                const el = form.querySelector(`input[type="file"][name="${fieldName}"]`);
                const hasSelected = !!(el?.files?.length);
                const hasCurrent = !!(this.data?.[fieldName]);
                return { hasSelected, hasCurrent };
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
                const ownedId = this.ownedId;
                const leasedId = this.leasedId;
                const isOwned = ownedId != null && String(this.data.ownership_status_id || '') === String(ownedId);
                const isLeased = leasedId != null && String(this.data.ownership_status_id || '') === String(leasedId);

                if (!val('ownership_status_id')) {
                    allErrors.ownership_status_id = 'Ownership Status is required.';
                    if (shouldShow('ownership_status_id')) nextErrors.ownership_status_id = allErrors.ownership_status_id;
                }

                if (isOwned) {
                    const st1 = this.getFileState('ownership_deed');
                    if (!st1.hasSelected && !st1.hasCurrent) {
                        allErrors.ownership_deed = 'Ownership Deed is required.';
                        if (shouldShow('ownership_deed')) nextErrors.ownership_deed = allErrors.ownership_deed;
                    }
                    const st2 = this.getFileState('property_registration_document');
                    if (!st2.hasSelected && !st2.hasCurrent) {
                        allErrors.property_registration_document = 'Property Registration Document is required.';
                        if (shouldShow('property_registration_document')) nextErrors.property_registration_document = allErrors.property_registration_document;
                    }
                }

                if (isLeased) {
                    const st3 = this.getFileState('lease_agreement');
                    if (!st3.hasSelected && !st3.hasCurrent) {
                        allErrors.lease_agreement = 'Lease Agreement is required.';
                        if (shouldShow('lease_agreement')) nextErrors.lease_agreement = allErrors.lease_agreement;
                    }
                    const st4 = this.getFileState('rental_agreement_registration');
                    if (!st4.hasSelected && !st4.hasCurrent) {
                        allErrors.rental_agreement_registration = 'Rental Agreement Registration is required.';
                        if (shouldShow('rental_agreement_registration')) nextErrors.rental_agreement_registration = allErrors.rental_agreement_registration;
                    }
                    if (!val('lease_start_date')) {
                        allErrors.lease_start_date = 'Lease Start Date is required.';
                        if (shouldShow('lease_start_date')) nextErrors.lease_start_date = allErrors.lease_start_date;
                    } else if (!this.parseDmyOrYmd(val('lease_start_date'))) {
                        allErrors.lease_start_date = 'Lease Start Date must be in dd-mm-yyyy format.';
                        if (shouldShow('lease_start_date')) nextErrors.lease_start_date = allErrors.lease_start_date;
                    }
                    if (!val('lease_end_date')) {
                        allErrors.lease_end_date = 'Lease End Date is required.';
                        if (shouldShow('lease_end_date')) nextErrors.lease_end_date = allErrors.lease_end_date;
                    } else if (!this.parseDmyOrYmd(val('lease_end_date'))) {
                        allErrors.lease_end_date = 'Lease End Date must be in dd-mm-yyyy format.';
                        if (shouldShow('lease_end_date')) nextErrors.lease_end_date = allErrors.lease_end_date;
                    }
                    const duration = Number(val('lease_duration'));
                    if (!val('lease_duration')) {
                        allErrors.lease_duration = 'Lease Duration is required.';
                        if (shouldShow('lease_duration')) nextErrors.lease_duration = allErrors.lease_duration;
                    } else if (!Number.isFinite(duration) || duration < 3) {
                        allErrors.lease_duration = 'Lease duration must be at least 3 years.';
                        if (shouldShow('lease_duration')) nextErrors.lease_duration = allErrors.lease_duration;
                    }
                    if (!val('lessor_name')) {
                        allErrors.lessor_name = 'Lessor Name is required.';
                        if (shouldShow('lessor_name')) nextErrors.lessor_name = allErrors.lessor_name;
                    } else if (val('lessor_name').length > 255) {
                        allErrors.lessor_name = 'Lessor Name must be at most 255 characters.';
                        if (shouldShow('lessor_name')) nextErrors.lessor_name = allErrors.lessor_name;
                    }
                    const cnicDigits = this.extractDigits(val('lessor_cnic'));
                    if (!cnicDigits) {
                        allErrors.lessor_cnic = 'Lessor CNIC is required.';
                        if (shouldShow('lessor_cnic')) nextErrors.lessor_cnic = allErrors.lessor_cnic;
                    } else if (cnicDigits.length !== 13) {
                        allErrors.lessor_cnic = 'Lessor CNIC must be exactly 13 digits.';
                        if (shouldShow('lessor_cnic')) nextErrors.lessor_cnic = allErrors.lessor_cnic;
                    }
                    const contactDigits = this.extractDigits(val('lessor_contact'));
                    if (!contactDigits) {
                        allErrors.lessor_contact = 'Lessor Contact is required.';
                        if (shouldShow('lessor_contact')) nextErrors.lessor_contact = allErrors.lessor_contact;
                    } else if (contactDigits.length !== 11) {
                        allErrors.lessor_contact = 'Lessor Contact must be exactly 11 digits.';
                        if (shouldShow('lessor_contact')) nextErrors.lessor_contact = allErrors.lessor_contact;
                    }
                    if (!val('monthly_annual_rent')) {
                        allErrors.monthly_annual_rent = 'Monthly/Annual Rent is required.';
                        if (shouldShow('monthly_annual_rent')) nextErrors.monthly_annual_rent = allErrors.monthly_annual_rent;
                    } else {
                        const rent = Number(val('monthly_annual_rent'));
                        if (!Number.isFinite(rent) || rent < 0) {
                            allErrors.monthly_annual_rent = 'Monthly/Annual Rent must be at least 0.';
                            if (shouldShow('monthly_annual_rent')) nextErrors.monthly_annual_rent = allErrors.monthly_annual_rent;
                        }
                    }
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
                if (raw?.data && typeof raw.data === 'object') {
                    this.data = { ...DEFAULT_DATA, ...raw.data };
                }
                if (raw?.ownedId != null) this.ownedId = raw.ownedId;
                if (raw?.leasedId != null) this.leasedId = raw.leasedId;
                const saveUrl = this.$el?.dataset?.saveUrl;
                if (saveUrl) this._saveUrl = saveUrl;
                
                const ocrStatusUrl = this.$el?.dataset?.ocrStatusUrl;
                if (ocrStatusUrl) this._ocrStatusUrl = ocrStatusUrl;
                
                const validateOcrUrl = this.$el?.dataset?.validateOcrUrl;
                if (validateOcrUrl) this._validateOcrUrl = validateOcrUrl;

                window.__saveLeaseAgreementAjax = () => this.save();

                this.$nextTick(() => {
                    const toDmy = (raw) => {
                        const d = this.parseDmyOrYmd(raw);
                        if (!d) return raw;
                        const dd = String(d.getDate()).padStart(2, '0');
                        const mm = String(d.getMonth() + 1).padStart(2, '0');
                        const yyyy = String(d.getFullYear());
                        return `${dd}-${mm}-${yyyy}`;
                    };
                    if (this.data.lease_start_date) this.data.lease_start_date = toDmy(this.data.lease_start_date);
                    if (this.data.lease_end_date) this.data.lease_end_date = toDmy(this.data.lease_end_date);
                    this.recalcLeaseDuration();
                    this.validateAll(false);

                    this.$watch('data.lease_start_date', () => { this.recalcLeaseDuration(); this.validateAllDebounced(); });
                    this.$watch('data.lease_end_date', () => { this.recalcLeaseDuration(); this.validateAllDebounced(); });
                    this.$watch('data.ownership_status_id', () => {
                        this.serverErrors = {};
                        this.errors = {};
                        this.touchedFields.clear();
                        this.recalcLeaseDuration();
                        this.validateAll(false);
                    });
                    
                    // Watch for lessor_cnic changes and clear server errors immediately
                    this.$watch('data.lessor_cnic', () => {
                        // Clear server errors when lessor_cnic is modified
                        if (this.serverErrors.lessor_cnic) delete this.serverErrors.lessor_cnic;
                        if (this.serverErrors.__form) delete this.serverErrors.__form;
                        // Immediately validate to update isFormValid and enable Save button
                        this.validateAll();
                    });
                    
                    this.$watch(() => JSON.stringify(this.data), () => this.validateAllDebounced());
                });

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

                const stepChangedHandler = (e) => {
                    this.isSaving = false;
                    if (e?.detail?.step === 'lease_agreement') {
                        this.$nextTick(() => {
                            this.recalcLeaseDuration();
                            this.validateAll(false);
                            this.fetchOcrStatus();
                        });
                    } else {
                        this.stopOcrPolling();
                    }
                };
                window.addEventListener('step-changed', stepChangedHandler);
                this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);

                this.$nextTick(() => {
                    const form = document.getElementById('lease-agreement-form');
                    if (!form) return;
                    const markTouched = (target) => {
                        if (!target?.name) return;
                        this.touchedFields.add(target.name);
                        if (this.serverErrors[target.name]) delete this.serverErrors[target.name];
                        // Clear __form error when user modifies any field
                        if (this.serverErrors?.__form) delete this.serverErrors.__form;
                    };
                    
                    const inputHandler = (e) => {
                        markTouched(e.target);
                        // Immediately validate to update isFormValid when server errors are cleared
                        this.validateAll();
                    };
                    
                    const changeHandler = (e) => {
                        markTouched(e.target);
                        this.validateAllDebounced();
                    };
                    
                    const blurHandler = (e) => {
                        markTouched(e.target);
                        this.validateAll(false);
                    };
                    form.addEventListener('input', inputHandler, true);
                    form.addEventListener('change', changeHandler, true);
                    form.addEventListener('blur', blurHandler, true);
                    this._formListenerCleanup = () => {
                        form.removeEventListener('input', inputHandler, true);
                        form.removeEventListener('change', changeHandler, true);
                        form.removeEventListener('blur', blurHandler, true);
                    };
                });
            },

            $destroy() {
                if (this._cleanup) this._cleanup();
                if (this._formListenerCleanup) this._formListenerCleanup();
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                this.stopOcrPolling();
                if (window.__saveLeaseAgreementAjax) delete window.__saveLeaseAgreementAjax;
            },

            async save() {
                if (this.isSaving) return;
                this.serverErrors = {};
                if (!this.validateAll(true)) return;
                if (!this._saveUrl) return;

                this.isSaving = true;
                try {
                    const form = document.getElementById('lease-agreement-form');
                    if (!form) return;

                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const fd = new FormData();
                    for (const [key, value] of new FormData(form).entries()) {
                        if (key === 'lessor_cnic' || key === 'lessor_contact') {
                            fd.append(key, this.extractDigits(value));
                        } else {
                            fd.append(key, value);
                        }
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
                        Object.entries(payload.saved).forEach(([field, value]) => { this.data[field] = value; });
                        ['ownership_deed', 'property_registration_document', 'lease_agreement', 'rental_agreement_registration'].forEach((f) => {
                            if (payload.saved[f]) {
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field: f, path: payload.saved[f] } }));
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
                        if (payload.files?.lease_agreement) {
                            fileStatuses.lease_agreement = { 
                                status: 'pending', 
                                message: 'Lease Agreement queued for processing...' 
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
                                detail: { step: 'lease_agreement' } 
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

            stopOcrPolling() {
                if (this._ocrPollTimer) {
                    clearInterval(this._ocrPollTimer);
                    this._ocrPollTimer = null;
                }
            },

            async checkOcrStatus() {
                // Fetch OCR status once without starting polling
                this.stopOcrPolling();
                if (!this._ocrStatusUrl) return null;
                
                try {
                    const res = await fetch(this._ocrStatusUrl, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    
                    if (!res.ok) return null;
                    
                    const payload = await res.json().catch(() => ({}));
                    this.ocrStatus = payload?.status || null;
                    return this.ocrStatus;
                } catch (error) {
                    console.error('Error checking OCR status:', error);
                    return null;
                }
            },

            async fetchOcrStatus(allowAutoValidate = true) {
                this.stopOcrPolling();
                if (!this._ocrStatusUrl) return;
                
                try {
                    const res = await fetch(this._ocrStatusUrl, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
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
                        if (status.lease_agreement) {
                            fileStatuses.lease_agreement = status.lease_agreement;
                        }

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
                            window.dispatchEvent(new CustomEvent('ocr-modal:update', {
                                detail: {
                                    status: 'failed',
                                    message: 'Document processing failed. Please try again.',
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
                            if (this.ocrStatus.lease_agreement) {
                                fileStatuses.lease_agreement = this.ocrStatus.lease_agreement;
                            }
                            window.dispatchEvent(new CustomEvent('ocr-modal:open', {
                                detail: {
                                    status: this.ocrStatus.overall_status || 'processing',
                                    message: this.getOcrStatusMessage(this.ocrStatus.overall_status),
                                    fileStatuses: fileStatuses,
                                    canClose: false,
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
                    formData.append('lessor_cnic', this.data.lessor_cnic || '');

                    console.log('Validating OCR results with data:', {
                        lessor_cnic: this.data.lessor_cnic,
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
                                detail: { step: 'lease_agreement' } 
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
                                // If only __form error, scroll to lessor_cnic field since that's what we're validating
                                const lessorCnicElement = document.querySelector(`[name="lessor_cnic"]`);
                                if (lessorCnicElement) {
                                    lessorCnicElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                    lessorCnicElement.focus();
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
        }));
    });
}
