/**
 * Alpine.data component for Principal step (Institute Registration).
 * Registered globally via alpine:init so it exists before Livewire morphs step HTML.
 */

const LABELS = {
    name: 'Principal Name',
    cnic: 'Principal CNIC',
    principal_cnic_front: 'Principal CNIC Copy (Front)',
    principal_cnic_back: 'Principal CNIC Copy (Back)',
    date_of_birth: 'Date of Birth',
    age: 'Age',
    gender: 'Gender',
    email: 'Email Address',
    mobile_phone: 'Mobile Number',
    telephone: 'Telephone Number',
    highest_qualification: 'Highest Qualification',
    field_of_study: 'Field of Study',
    degree_certificate_copy: 'Degree/Certificate Copy',
    professional_certifications: 'Professional Certifications',
    industry_experience: 'Industry Experience (Years)',
    teaching_experience: 'Teaching Experience (Years)',
    total_experience: 'Total Experience (Years)',
    experience_certificate: 'Experience Certificates',
    cv: 'Curriculum Vitae (CV)',
    profile_picture: 'Profile Picture',
    appointment_letter: 'Appointment Letter',
    joining_date: 'Joining Date',
};

const DEFAULT_DATA = {
    name: null,
    cnic: null,
    principal_cnic_front: null,
    principal_cnic_back: null,
    date_of_birth: null,
    age: null,
    gender: null,
    email: null,
    mobile_phone: null,
    telephone: null,
    highest_qualification: null,
    field_of_study: null,
    degree_certificate_copy: null,
    professional_certifications: null,
    industry_experience: null,
    teaching_experience: null,
    total_experience: null,
    experience_certificate: null,
    cv: null,
    profile_picture: null,
    appointment_letter: null,
    joining_date: null,
};

function readInitialData() {
    try {
        const el = document.getElementById('principal-head-initial');
        if (!el || !el.textContent) return null;
        return JSON.parse(el.textContent);
    } catch (_) {
        return null;
    }
}

function parseDmyOrYmd(dateStr) {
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
}

function toDmy(raw) {
    const d = parseDmyOrYmd(raw);
    if (!d) return raw;
    const dd = String(d.getDate()).padStart(2, '0');
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const yyyy = String(d.getFullYear());
    return `${dd}-${mm}-${yyyy}`;
}

export function registerPrincipalHeadStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('principalHeadStep', () => ({
            isSaving: false,
            isFormValid: false,
            errors: {},
            serverErrors: {},
            touchedFields: new Set(),
            invalidSummary: [],
            _cleanup: null,
            _validationTimeout: null,
            _formListenerCleanup: null,
            _saveUrl: '',
            _ocrStatusUrl: '',
            _validateOcrUrl: '',
            _ocrPollTimer: null,
            ocrStatus: null,
            showOcrModal: false,
            _isInitialLoad: true, // Track if this is initial page load
            data: { ...DEFAULT_DATA },

            setSaving(value) {
                this.isSaving = value;
            },

            getPrincipalScore() {
                const qual = String(this.data.highest_qualification || '').trim();
                const degreesHigherThanDAE = ['PhD', 'Masters', 'B.E./B.Tech', 'BS Engg.', 'Bachelors'];
                if (degreesHigherThanDAE.includes(qual)) return 5;
                if (qual.includes('DAE') || qual === 'DAE') return 3;
                return 0;
            },

            isPrincipalRangeActive(range) {
                const qual = String(this.data.highest_qualification || '').trim();
                const degreesHigherThanDAE = ['PhD', 'Masters', 'B.E./B.Tech', 'BS Engg.', 'Bachelors'];
                const isDegreeHigherThanDAE = degreesHigherThanDAE.includes(qual);
                if (range === 'btech_industry') return isDegreeHigherThanDAE;
                if (range === 'dae') return qual.includes('DAE') || qual === 'DAE';
                if (range === 'less') return qual && !qual.includes('DAE') && !isDegreeHigherThanDAE;
                return false;
            },

            getPrincipalScoreBadgeClass() {
                const score = this.getPrincipalScore();
                if (score >= 5) return 'border-success/30 bg-success/10 text-success';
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

            validateAllDebounced() {
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                this._validationTimeout = setTimeout(() => this.validateAll(), 300);
            },

            init() {
                this.isSaving = false;
                this.isFormValid = false;
                this.serverErrors = {};
                const raw = readInitialData();
                if (raw && typeof raw === 'object') {
                    this.data = { ...DEFAULT_DATA, ...raw };
                }
                const saveUrl = this.$el?.dataset?.saveUrl;
                if (saveUrl) this._saveUrl = saveUrl;
                
                const ocrStatusUrl = this.$el?.dataset?.ocrStatusUrl;
                if (ocrStatusUrl) this._ocrStatusUrl = ocrStatusUrl;
                
                const validateOcrUrl = this.$el?.dataset?.validateOcrUrl;
                if (validateOcrUrl) this._validateOcrUrl = validateOcrUrl;

                window.__savePrincipalHeadAjax = () => this.save();

                if (this.data.date_of_birth) this.data.date_of_birth = toDmy(this.data.date_of_birth);
                if (this.data.joining_date) this.data.joining_date = toDmy(this.data.joining_date);

                this.$watch('data.date_of_birth', () => {
                    this.recalcAge();
                    this.validateAllDebounced();
                });
                this.$watch('data.industry_experience', () => {
                    this.recalcTotalExperience();
                    this.validateAllDebounced();
                });
                this.$watch('data.teaching_experience', () => {
                    this.recalcTotalExperience();
                    this.validateAllDebounced();
                });
                
                // Watch for CNIC changes and clear server errors immediately
                this.$watch('data.cnic', () => {
                    // Clear server errors when CNIC is modified
                    if (this.serverErrors.cnic) delete this.serverErrors.cnic;
                    if (this.serverErrors.__form) delete this.serverErrors.__form;
                    // Immediately validate to update isFormValid and enable Save button
                    this.validateAll();
                });
                
                this.$watch(() => JSON.stringify(this.data), () => this.validateAllDebounced());

                this.recalcAge();
                this.recalcTotalExperience();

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

                this.$nextTick(() => {
                    const form = document.getElementById('principal-institute-details-form');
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
                    
                    const blurHandler = (e) => {
                        markTouched(e.target);
                        if (e.target?.dataset?.validationType) {
                            setTimeout(() => this.validateAll(), 100);
                        } else {
                            this.validateAll();
                        }
                    };

                    form.addEventListener('input', inputHandler, true);
                    form.addEventListener('change', inputHandler, true);
                    form.addEventListener('blur', blurHandler, true);

                    this._formListenerCleanup = () => {
                        form.removeEventListener('input', inputHandler, true);
                        form.removeEventListener('change', inputHandler, true);
                        form.removeEventListener('blur', blurHandler, true);
                    };

                    this.$nextTick(() => {
                        this.$nextTick(() => this.validateAll());
                    });
                });
            },

            $destroy() {
                if (this._cleanup) this._cleanup();
                if (this._formListenerCleanup) this._formListenerCleanup();
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                this.stopOcrPolling();
                if (window.__savePrincipalHeadAjax) delete window.__savePrincipalHeadAjax;
            },

            recalcAge() {
                const d = parseDmyOrYmd(this.data.date_of_birth);
                if (!d) {
                    this.data.age = null;
                    return;
                }
                const today = new Date();
                let age = today.getFullYear() - d.getFullYear();
                const monthDiff = today.getMonth() - d.getMonth();
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < d.getDate())) age--;
                this.data.age = Number.isFinite(age) ? String(age) : null;
            },

            recalcTotalExperience() {
                const industry = Number(this.data.industry_experience ?? 0);
                const teaching = Number(this.data.teaching_experience ?? 0);
                const total = (Number.isFinite(industry) ? industry : 0) + (Number.isFinite(teaching) ? teaching : 0);
                this.data.total_experience = String(total);
            },

            get qualificationScore() {
                const q = this.data.highest_qualification || '';
                const degreesHigherThanDAE = ['PhD', 'Masters', 'B.E./B.Tech', 'BS Engg.', 'Bachelors'];
                if (degreesHigherThanDAE.includes(q)) return 5;
                if (q === 'DAE') return 3;
                return 0;
            },

            setError(field, message) {
                if (message) this.errors[field] = message;
                else delete this.errors[field];
            },

            getValue(name) {
                const el = document.querySelector(`[name="${name}"]`);
                return el ? String(el.value ?? '') : '';
            },

            getFileState(name) {
                const el = document.querySelector(`input[type="file"][name="${name}"]`);
                const hasSelected = !!(el?.files?.length);
                const currentName = el?.getAttribute('data-current-name') || '';
                return { hasSelected, hasCurrent: !!currentName };
            },

            validateAll() {
                const nextErrors = {};
                const allErrors = {};
                const shouldValidate = (field) => {
                    if (this.touchedFields?.has(field)) return true;
                    if (field === 'total_experience') {
                        const it = this.touchedFields.has('industry_experience');
                        const tt = this.touchedFields.has('teaching_experience');
                        const iv = this.getValue('industry_experience').trim();
                        const tv = this.getValue('teaching_experience').trim();
                        const tot = this.getValue('total_experience').trim();
                        if (it || tt || iv || tv || tot) return true;
                    }
                    const v = this.getValue(field);
                    if (v?.trim()) return true;
                    const st = this.getFileState(field);
                    if (st.hasSelected || st.hasCurrent) return true;
                    return false;
                };

                const requiredText = (field, label, extra = null) => {
                    const v = this.getValue(field).trim();
                    const show = shouldValidate(field);
                    if (!v) {
                        allErrors[field] = `${label} is required.`;
                        if (show) nextErrors[field] = `${label} is required.`;
                        return;
                    }
                    if (extra) extra(v, show);
                };

                requiredText('name', 'Principal Name', (v, show) => {
                    if (v?.length > 255) {
                        allErrors['name'] = 'Principal Name must be at most 255 characters.';
                        if (show) nextErrors['name'] = allErrors['name'];
                    }
                });
                requiredText('cnic', 'Principal CNIC', (v, show) => {
                    const digits = String(v || '').replace(/\D/g, '');
                    if (digits && !/^[0-9]{13}$/.test(digits)) {
                        allErrors['cnic'] = 'Principal CNIC must be 13 digits.';
                        if (show) nextErrors['cnic'] = allErrors['cnic'];
                    }
                });
                requiredText('date_of_birth', 'Date of Birth', (v, show) => {
                    if (v && !/^(\d{2}-\d{2}-\d{4}|\d{4}-\d{2}-\d{2})$/.test(v)) {
                        allErrors['date_of_birth'] = 'Date of Birth must be dd-mm-yyyy.';
                        if (show) nextErrors['date_of_birth'] = allErrors['date_of_birth'];
                    }
                });
                requiredText('joining_date', 'Joining Date', (v, show) => {
                    if (v && !/^(\d{2}-\d{2}-\d{4}|\d{4}-\d{2}-\d{2})$/.test(v)) {
                        allErrors['joining_date'] = 'Joining Date must be dd-mm-yyyy.';
                        if (show) nextErrors['joining_date'] = allErrors['joining_date'];
                    }
                });
                requiredText('gender', 'Gender');
                requiredText('email', 'Email Address', (v, show) => {
                    if (v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
                        allErrors['email'] = 'Email Address must be valid.';
                        if (show) nextErrors['email'] = allErrors['email'];
                    }
                });

                const mobileDigits = (this.getValue('mobile_phone') || '').replace(/\D/g, '');
                if (!mobileDigits) {
                    allErrors['mobile_phone'] = 'Mobile Number is required.';
                    if (shouldValidate('mobile_phone')) nextErrors['mobile_phone'] = allErrors['mobile_phone'];
                } else if (mobileDigits.length !== 11) {
                    allErrors['mobile_phone'] = 'Mobile Number must be exactly 11 digits.';
                    if (shouldValidate('mobile_phone')) nextErrors['mobile_phone'] = allErrors['mobile_phone'];
                }

                const telephoneDigits = (this.getValue('telephone') || '').replace(/\D/g, '');
                if (telephoneDigits && telephoneDigits.length !== 10) {
                    allErrors['telephone'] = 'Telephone Number must be exactly 10 digits.';
                    if (shouldValidate('telephone')) nextErrors['telephone'] = allErrors['telephone'];
                }

                requiredText('highest_qualification', 'Highest Qualification');
                requiredText('field_of_study', 'Field of Study', (v, show) => {
                    if (v?.length > 255) {
                        allErrors['field_of_study'] = 'Field of Study must be at most 255 characters.';
                        if (show) nextErrors['field_of_study'] = allErrors['field_of_study'];
                    }
                });

                const intField = (field, label, min = 0) => {
                    const v = this.getValue(field).trim();
                    const show = shouldValidate(field);
                    if (!v) {
                        allErrors[field] = `${label} is required.`;
                        if (show) nextErrors[field] = allErrors[field];
                        return;
                    }
                    const n = Number(v);
                    if (!Number.isFinite(n) || !Number.isInteger(n)) {
                        allErrors[field] = `${label} must be an integer.`;
                        if (show) nextErrors[field] = allErrors[field];
                        return;
                    }
                    if (n < min) {
                        allErrors[field] = `${label} must be at least ${min}.`;
                        if (show) nextErrors[field] = allErrors[field];
                    }
                };
                intField('industry_experience', 'Industry Experience', 0);
                intField('teaching_experience', 'Teaching Experience', 0);
                intField('age', 'Age', 18);

                const total = Number(this.data.total_experience ?? 0);
                if (!Number.isFinite(total) || !Number.isInteger(total) || total < 0) {
                    allErrors['total_experience'] = 'Total Experience must be a non-negative integer.';
                    if (shouldValidate('total_experience')) nextErrors['total_experience'] = allErrors['total_experience'];
                }

                const requiredFiles = [
                    ['principal_cnic_front', 'Principal CNIC Copy (Front)'],
                    ['principal_cnic_back', 'Principal CNIC Copy (Back)'],
                    ['degree_certificate_copy', 'Degree/Certificate Copy'],
                    ['experience_certificate', 'Experience Certificates'],
                    ['cv', 'Curriculum Vitae (CV)'],
                    ['profile_picture', 'Profile Picture'],
                    ['appointment_letter', 'Appointment Letter'],
                ];
                for (const [field, label] of requiredFiles) {
                    const st = this.getFileState(field);
                    const hasExisting = typeof this.data[field] === 'string' && this.data[field].trim() !== '';
                    if (!st.hasSelected && !st.hasCurrent && !hasExisting) {
                        allErrors[field] = `${label} is required.`;
                        if (shouldValidate(field)) nextErrors[field] = allErrors[field];
                    }
                }

                const merged = { ...nextErrors, ...this.serverErrors };
                const filtered = {};
                for (const [k, msg] of Object.entries(merged)) {
                    if (this.touchedFields.has(k) || this.serverErrors[k]) filtered[k] = msg;
                }
                this.errors = filtered;
                const allMerged = { ...allErrors, ...this.serverErrors };
                this.isFormValid = Object.keys(allMerged).length === 0;
                this.invalidSummary = this.summarizeInvalid(allMerged);
                return this.isFormValid;
            },

            async save() {
                if (this.isSaving) return;
                this.serverErrors = {};
                if (!this.validateAll()) return;
                if (!this._saveUrl) return;

                this.isSaving = true;
                try {
                    const form = document.getElementById('principal-institute-details-form');
                    if (!form) return;

                    this.recalcAge();
                    this.recalcTotalExperience();

                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const fd = new FormData();
                    const extractDigits = (v) => String(v || '').replace(/\D/g, '');

                    for (const [key, value] of new FormData(form).entries()) {
                        if (key === 'cnic' || key === 'mobile_phone' || key === 'telephone') {
                            fd.append(key, extractDigits(value));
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
                        this.validateAll();
                        return;
                    }

                    if (payload?.saved) {
                        Object.entries(payload.saved).forEach(([field, path]) => {
                            if (field in this.data) this.data[field] = path;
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
                        if (payload.files?.principal_cnic_front) {
                            fileStatuses.principal_cnic_front = { status: 'pending', message: 'Principal CNIC Copy (Front) queued for processing...' };
                        }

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

                        // Give modal component time to process the event before starting polling
                        // This ensures the modal is visible when we start fetching status
                        await new Promise(resolve => setTimeout(resolve, 100));
                        
                        // Start polling immediately (allow auto-validation since user clicked Save)
                        this._isInitialLoad = false; // User action, so not initial load anymore
                        await this.fetchOcrStatus(true); // true = allow auto-validation
                        // Continue polling every 5 seconds only if OCR is still processing
                        // fetchOcrStatus will stop polling automatically when completed
                        // Note: fetchOcrStatus now handles starting the interval itself
                    } else {
                        // OCR not required - check if OCR is already completed and validate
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
                                detail: { step: 'principal_head' } 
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
                        if (status.principal_cnic_front) {
                            fileStatuses.principal_cnic_front = status.principal_cnic_front;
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
                } catch (error) {
                    console.error('Error fetching OCR status:', error);
                    this.ocrStatus = null;
                    this.stopOcrPolling();
                    return;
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
                        if (this.ocrStatus.principal_cnic_front) {
                            fileStatuses.principal_cnic_front = this.ocrStatus.principal_cnic_front;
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
                    formData.append('cnic', this.data.cnic || '');

                    console.log('Validating OCR results with data:', {
                        cnic: this.data.cnic,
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
                                detail: { step: 'principal_head' } 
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
                                // If only __form error, scroll to CNIC field since that's what we're validating
                                const cnicElement = document.querySelector(`[name="cnic"]`);
                                if (cnicElement) {
                                    cnicElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                    cnicElement.focus();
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
