/**
 * Alpine.data component for Administrative & Support Staff step (Institute Registration).
 * Registered globally via alpine:init. Loads/saves staff via API; no step-form save URL.
 */

const SCORING_DESIGNATIONS = {
    'Lab Assistant': 1,
    'Receptionist': 1,
    'Accountant': 1,
    'Admin Officer': 1,
    'Sweeper': 1,
};

const REQUIRED_DESIGNATIONS = ['Lab Assistant', 'Receptionist', 'Accountant', 'Admin Officer', 'Sweeper'];

function emptyStaff() {
    return {
        id: null,
        staff_member_name: null,
        staff_cnic: null,
        designation: null,
        gender_id: null,
        qualification: null,
        father_name: null,
        dob: null,
        experience: null,
        photo: null,
        email: null,
        mobile_number: null,
        join_date: null,
        employment_type: null,
        salary: null,
        cv: null,
        appointment_letter: null,
        cnic_front: null,
        cnic_back: null,
        job_description: null,
        staff_score: null,
    };
}

function emptyTeacher() {
    return {
        id: null,
        staff_member_name: null,
        staff_cnic: null,
        gender_id: null,
        qualification: null,
        father_name: null,
        dob: null,
        experience: null,
        photo: null,
        email: null,
        mobile_number: null,
        join_date: null,
        employment_type: null,
        salary: null,
        cv: null,
        appointment_letter: null,
        cnic_front: null,
        cnic_back: null,
        job_description: null,
    };
}

const LABELS = {
    staff_member_name: 'Staff Member Name',
    employment_type: 'Employment Type',
    staff_cnic: 'Staff CNIC',
    designation: 'Designation',
    gender_id: 'Gender',
    cv_resume: 'CV/Resume',
    qualification: 'Qualification',
    father_name: 'Father Name',
    dob: 'Date of Birth',
    experience: 'Experience',
    teacher_photo: 'Photo',
    appointment_letter: 'Appointment Letter',
    email: 'Email',
    mobile_number: 'Mobile Number',
    cnic_front: 'CNIC Copy (Front)',
    cnic_back: 'CNIC Copy (Back)',
    join_date: 'Joining Date',
    job_description: 'Job Description',
};

const REQUIRED_FILES = [
    ['cv_resume', 'CV/Resume'],
    ['appointment_letter', 'Appointment Letter'],
    ['cnic_front', 'CNIC Copy (Front)'],
    ['cnic_back', 'CNIC Copy (Back)'],
    ['job_description', 'Job Description'],
];

const FILE_TO_MODEL_KEY = {
    cv_resume: 'cv',
    appointment_letter: 'appointment_letter',
    cnic_front: 'cnic_front',
    cnic_back: 'cnic_back',
    job_description: 'job_description',
    teacher_photo: 'photo',
};

function summarizeInvalid(nextInvalid) {
    const out = [];
    for (const key of Object.keys(nextInvalid || {})) {
        if (key === '__form') continue;
        out.push(LABELS[key] || key);
        if (out.length >= 5) break;
    }
    return out;
}

export function registerAdministrativeStaffStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('administrativeStaffStep', () => ({
            isSaving: false,
            isFormValid: false,
            errors: {},
            serverErrors: {},
            touchedFields: new Set(),
            invalidSummary: [],
            _validationTimeout: null,
            _formListenerCleanup: null,
            savedStaff: [],
            editingStaff: null,
            _cleanup: null,
            _staffBaseUrl: '',
            savedTeachers: [],
            editingTeacher: null,
            teacherErrors: {},
            isSavingTeacher: false,
            _teacherBaseUrl: '',
            _teacherLookupUrl: '',
            teacherTradesCount: 0,
            teacherTradeOptions: [],
            /** Full-card refresh (e.g. after step navigation); not used during single-row save. */
            loadingStaffList: false,
            loadingTeachersList: false,
            _refreshListsSeq: 0,

            setError(field, message) {
                if (message) this.errors[field] = message;
                else delete this.errors[field];
            },

            _digits(value) {
                return String(value || '').replace(/[^0-9]/g, '');
            },

            getForm() {
                return document.getElementById('staff-editor-form');
            },

            getValue(name) {
                const form = this.getForm();
                if (!form) return '';
                const radioChecked = form.querySelector(`input[type="radio"][name="${name}"]:checked`);
                if (radioChecked) return String(radioChecked.value ?? '').trim();
                const radioInputs = form.querySelectorAll(`input[type="radio"][name="${name}"]`);
                if (radioInputs.length > 0) return '';
                const el = form.querySelector(`[name="${name}"]`);
                return el ? String(el.value ?? '').trim() : '';
            },

            getFileState(name) {
                const form = this.getForm();
                if (!form) return { hasSelected: false, hasCurrent: false };
                const el = form.querySelector(`input[type="file"][name="${name}"]`);
                const hasSelected = !!(el?.files?.length);
                const key = FILE_TO_MODEL_KEY[name] || name;
                const hasCurrent = !!(this.editingStaff?.[key]);
                return { hasSelected, hasCurrent };
            },

            shouldValidate(field) {
                if (this.touchedFields?.has(field)) return true;
                const v = this.getValue(field);
                if (v?.trim()) return true;
                const file = REQUIRED_FILES.some(([f]) => f === field);
                if (file) {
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

                const shouldShow = (field) => strict || this.shouldValidate(field);
                const val = (field) => this.getValue(field).trim();

                const requiredText = (field, label, extra = null) => {
                    const v = val(field);
                    if (!v) {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow(field)) nextErrors[field] = allErrors[field];
                        return;
                    }
                    if (extra && typeof extra === 'function') {
                        try {
                            extra(v, (msg) => {
                                allErrors[field] = msg;
                                if (shouldShow(field)) nextErrors[field] = msg;
                            });
                        } catch (_) {}
                    }
                };

                const requiredSelect = (field, label) => {
                    const v = val(field);
                    if (!v || v === '0') {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow(field)) nextErrors[field] = allErrors[field];
                    }
                };

                requiredText('staff_member_name', 'Staff Member Name', (v, setErr) => {
                    if (v.length > 255) setErr('Staff Member Name must not exceed 255 characters.');
                });
                requiredSelect('employment_type', 'Employment Type');

                const rawCnic = val('staff_cnic') || String(this.editingStaff?.staff_cnic || '').trim();
                const cnicDigits = rawCnic.replace(/[^0-9]/g, '');
                if (!cnicDigits) {
                    allErrors.staff_cnic = 'Staff CNIC is required.';
                    if (shouldShow('staff_cnic')) nextErrors.staff_cnic = allErrors.staff_cnic;
                } else if (cnicDigits.length !== 13) {
                    allErrors.staff_cnic = 'Staff CNIC must be 13 digits.';
                    if (shouldShow('staff_cnic')) nextErrors.staff_cnic = allErrors.staff_cnic;
                }

                requiredSelect('designation', 'Designation');
                requiredSelect('qualification', 'Qualification');

                const isTeacher = val('designation') === 'Teacher';
                if (isTeacher) {
                    requiredText('father_name', 'Father Name', (v, setErr) => {
                        if (v.length > 255) setErr('Father Name must not exceed 255 characters.');
                    });
                    const dobVal = val('dob');
                    if (!dobVal || !dobVal.trim()) {
                        allErrors.dob = 'Date of Birth is required for Teacher.';
                        if (shouldShow('dob')) nextErrors.dob = allErrors.dob;
                    } else if (!/^(\d{2}-\d{2}-\d{4}|\d{4}-\d{2}-\d{2})$/.test(dobVal.trim())) {
                        allErrors.dob = 'Date of Birth must be dd-mm-yyyy or yyyy-mm-dd.';
                        if (shouldShow('dob')) nextErrors.dob = allErrors.dob;
                    }
                    requiredText('experience', 'Experience', (v, setErr) => {
                        if (v.length > 255) setErr('Experience must not exceed 255 characters.');
                    });
                    const isCreate = !this.editingStaff?.id;
                    if (isCreate) {
                        const photoSt = this.getFileState('teacher_photo');
                        if (!photoSt.hasSelected && !photoSt.hasCurrent) {
                            allErrors.teacher_photo = 'Photo is required for Teacher.';
                            if (shouldShow('teacher_photo')) nextErrors.teacher_photo = allErrors.teacher_photo;
                        }
                    }
                }

                const email = val('email');
                if (email) {
                    const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
                    if (!ok) {
                        allErrors.email = 'Please enter a valid email address.';
                        if (shouldShow('email')) nextErrors.email = allErrors.email;
                    }
                }

                const rawMobile = val('mobile_number') || String(this.editingStaff?.mobile_number || '').trim();
                const mobileDigits = rawMobile.replace(/[^0-9]/g, '');
                if (!mobileDigits) {
                    allErrors.mobile_number = 'Mobile Number is required.';
                    if (shouldShow('mobile_number')) nextErrors.mobile_number = allErrors.mobile_number;
                } else if (mobileDigits.length !== 11) {
                    allErrors.mobile_number = 'Mobile Number must be 11 digits.';
                    if (shouldShow('mobile_number')) nextErrors.mobile_number = allErrors.mobile_number;
                }

                requiredText('join_date', 'Joining Date', (v, setErr) => {
                    if (!/^(\d{2}-\d{2}-\d{4}|\d{4}-\d{2}-\d{2})$/.test(v)) setErr('Joining Date must be dd-mm-yyyy.');
                });

                for (const [field, label] of REQUIRED_FILES) {
                    const st = this.getFileState(field);
                    if (!st.hasSelected && !st.hasCurrent) {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow(field)) nextErrors[field] = allErrors[field];
                    }
                }

                // Merge visible client errors and server errors
                const merged = { ...nextErrors, ...this.serverErrors };
                const visible = {};
                Object.entries(merged).forEach(([k, msg]) => {
                    if (k === '__form') { visible[k] = msg; return; }
                    if (strict || this.touchedFields.has(k) || this.serverErrors[k] || this.shouldValidate(k)) visible[k] = msg;
                });
                this.errors = visible;

                const allMerged = { ...allErrors, ...this.serverErrors };
                const keys = Object.keys(allMerged).filter((k) => k !== '__form');
                this.isFormValid = keys.length === 0 && !allMerged.__form;
                this.invalidSummary = summarizeInvalid(allMerged);
                return this.isFormValid;
            },

            _teardownEditorListeners() {
                if (this._formListenerCleanup) {
                    this._formListenerCleanup();
                    this._formListenerCleanup = null;
                }
            },

            _setupEditorListeners() {
                this._teardownEditorListeners();
                const form = this.getForm();
                if (!form) return;

                const markTouched = (target) => {
                    if (!target?.name) return;
                    this.touchedFields.add(target.name);
                    if (this.serverErrors[target.name]) delete this.serverErrors[target.name];
                    if (this.serverErrors?.__form) delete this.serverErrors.__form;
                };

                const inputHandler = (e) => {
                    markTouched(e.target);
                    this.validateAllDebounced();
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
                    try {
                        form.removeEventListener('input', inputHandler, true);
                        form.removeEventListener('change', changeHandler, true);
                        form.removeEventListener('blur', blurHandler, true);
                    } catch (_) {}
                };

                this.$nextTick(() => this.validateAll(false));
            },

            calculateStaffScore(designation) {
                const d = String(designation || '').trim().toLowerCase();
                for (const [key, value] of Object.entries(SCORING_DESIGNATIONS)) {
                    if (d === key.toLowerCase()) return value;
                }
                return 0;
            },

            getAdminStaffTotalScore() {
                const found = new Set();
                if (Array.isArray(this.savedStaff)) {
                    this.savedStaff.forEach((member) => {
                        const designation = String(member?.designation || '').trim().toLowerCase();
                        REQUIRED_DESIGNATIONS.forEach((req) => {
                            const r = String(req).toLowerCase();
                            if (designation && designation.includes(r)) found.add(req);
                        });
                    });
                }
                return found.size;
            },

            hasRequiredDesignation(designation) {
                if (!Array.isArray(this.savedStaff)) return false;
                const target = String(designation || '').toLowerCase();
                return this.savedStaff.some((member) => {
                    const d = String(member?.designation || '').trim().toLowerCase();
                    return d && d.includes(target);
                });
            },

            getAdminStaffScoreBadgeClass() {
                const score = this.getAdminStaffTotalScore();
                if (score >= 5) return 'border-success/30 bg-success/10 text-success';
                if (score >= 3) return 'border-warning/30 bg-warning/10 text-warning';
                if (score >= 1) return 'border-warning/30 bg-warning/10 text-warning';
                return 'border-danger/30 bg-danger/10 text-danger';
            },

            getMissingTeacherQualifications() {
                if (!Array.isArray(this.teacherTradeOptions) || this.teacherTradeOptions.length === 0) {
                    return [];
                }
                const teacherQualifications = new Set(
                    (Array.isArray(this.savedTeachers) ? this.savedTeachers : [])
                        .map((t) => String(t?.qualification ?? '').trim())
                        .filter(Boolean),
                );

                return this.teacherTradeOptions.filter((trade) => {
                    const id = String(trade?.id ?? '').trim();
                    return id !== '' && !teacherQualifications.has(id);
                });
            },

            getProceedNextErrors() {
                const messages = [];
                if (!Array.isArray(this.savedStaff) || this.savedStaff.length < 1) {
                    messages.push('Add at least 1 staff member.');
                }
                const missing = this.getMissingTeacherQualifications();
                if (missing.length > 0) {
                    const names = missing.map((q) => String(q?.name ?? '').trim()).filter(Boolean);
                    messages.push(`Add teacher for these qualifications: ${names.join(', ')}`);
                }
                return messages;
            },

            canProceedNext() {
                return this.getProceedNextErrors().length === 0 && !this.loadingStaffList && !this.loadingTeachersList;
            },

            async _parseResponseBody(response) {
                const contentType = response?.headers?.get('content-type') || '';
                if (contentType.includes('application/json')) return await response.json();
                const text = await response.text();
                return { message: text };
            },

            _notify(type, title, message) {
                if (window.showCustomToaster) {
                    window.showCustomToaster({ type, title, message });
                    return;
                }
                console[type === 'danger' ? 'error' : 'log'](title, message);
            },

            async loadStaff() {
                if (!this._staffBaseUrl) return;
                try {
                    const response = await fetch(this._staffBaseUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    });
                    const data = await this._parseResponseBody(response);
                    if (!response.ok) {
                        if (response.status === 401 || response.status === 419) {
                            this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                        }
                        return;
                    }
                    if (data?.ok && Array.isArray(data.staff)) {
                        this.savedStaff = [...data.staff];
                    }
                } catch (e) {
                    console.error('Failed to load staff:', e);
                }
            },

            async loadTeachers() {
                if (!this._teacherBaseUrl) return;
                try {
                    const response = await fetch(this._teacherBaseUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    });
                    const data = await this._parseResponseBody(response);
                    if (!response.ok) return;
                    if (data?.ok && Array.isArray(data.teachers)) {
                        this.savedTeachers = [...data.teachers];
                    }
                } catch (e) {
                    console.error('Failed to load teachers:', e);
                }
            },

            /**
             * Reload both lists (used on mount and when returning to this step).
             * Livewire may finish after the initial `step-changed` event, so we also listen for `step-changed-from-server`.
             */
            async refreshLists() {
                const seq = ++this._refreshListsSeq;
                this.loadingStaffList = true;
                this.loadingTeachersList = true;
                try {
                    await Promise.all([this.loadStaff(), this.loadTeachers()]);
                } finally {
                    if (seq === this._refreshListsSeq) {
                        this.loadingStaffList = false;
                        this.loadingTeachersList = false;
                    }
                }
            },

            async lookupTeacherByCnic(detail) {
                if (!detail?.digits || String(detail.digits).replace(/[^0-9]/g, '').length !== 13) return;
                if (!this.editingTeacher || this.editingTeacher.id) return;
                if (!this._teacherLookupUrl) return;
                try {
                    const url = `${this._teacherLookupUrl}?cnic=${encodeURIComponent(detail.digits)}`;
                    const response = await fetch(url, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    });
                    const data = await this._parseResponseBody(response);
                    if (!response.ok || !data?.ok || !data?.teacher) return;
                    const t = data.teacher;
                    this.editingTeacher.staff_member_name = t.staff_member_name ?? this.editingTeacher.staff_member_name;
                    this.editingTeacher.father_name = t.father_name ?? this.editingTeacher.father_name;
                    if (t.gender_id != null) this.editingTeacher.gender_id = t.gender_id;
                    this.editingTeacher.dob = t.dob ?? this.editingTeacher.dob;
                    this.editingTeacher.qualification = t.qualification ?? this.editingTeacher.qualification;
                    this.editingTeacher.email = t.email ?? this.editingTeacher.email;
                    this.editingTeacher.mobile_number = t.mobile_number ?? this.editingTeacher.mobile_number;
                    this.editingTeacher.experience = t.experience ?? this.editingTeacher.experience;
                    // Sync gender dropdown display (it binds to hidden input; trigger sync after model update)
                    this.$nextTick(() => {
                        const form = document.getElementById('teacher-editor-form');
                        const genderInput = form?.querySelector('input[name="gender_id"]');
                        if (genderInput) {
                            genderInput.dispatchEvent(new Event('input', { bubbles: true }));
                            genderInput.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                    this._notify('success', 'Teacher found', 'Form filled with data from existing teacher record.');
                } catch (e) {
                    console.error('Lookup teacher by CNIC:', e);
                }
            },

            _emptyClientErrors() {
                return this._allValidatedFields.reduce((acc, f) => ({ ...acc, [f]: null }), {});
            },

            _emptyTouched() {
                return this._allValidatedFields.reduce((acc, f) => ({ ...acc, [f]: false }), {});
            },

            startNewStaff() {
                this.editingStaff = { ...emptyStaff() };
                this.isFormValid = false;
                this.errors = {};
                this.serverErrors = {};
                this.touchedFields = new Set();
                this.invalidSummary = [];
                this.$nextTick(() => {
                    this.initJoinDatePickers();
                    this._setupEditorListeners();
                });
            },

            editStaff(member) {
                this.editingStaff = JSON.parse(JSON.stringify(member));
                this.isFormValid = false;
                this.errors = {};
                this.serverErrors = {};
                this.touchedFields = new Set();
                this.invalidSummary = [];
                this.$nextTick(() => {
                    this.initJoinDatePickers();
                    this._setupEditorListeners();
                });
            },

            cancelEdit() {
                this.editingStaff = null;
                this.errors = {};
                this.serverErrors = {};
                this.touchedFields = new Set();
                this.invalidSummary = [];
                this.isFormValid = false;
                this._teardownEditorListeners();
            },

            startNewTeacher() {
                this.editingTeacher = { ...emptyTeacher() };
                this.teacherErrors = {};
                this.$nextTick(() => this.initTeacherJoinDatePickers());
            },

            editTeacher(member) {
                this.editingTeacher = JSON.parse(JSON.stringify(member));
                this.teacherErrors = {};
                this.$nextTick(() => this.initTeacherJoinDatePickers());
            },

            cancelEditTeacher() {
                this.editingTeacher = null;
                this.teacherErrors = {};
                try {
                    const form = document.getElementById('teacher-editor-form');
                    if (form) {
                        const input = form.querySelector('input.js-teacher-join-date');
                        if (input?._flatpickr) input._flatpickr.destroy();
                    }
                } catch (_) {}
            },

            validateTeacherForm() {
                const form = document.getElementById('teacher-editor-form');
                if (!form) return false;
                const err = {};
                const get = (name) => {
                    const el = form.querySelector(`[name="${name}"]`);
                    if (!el) return '';
                    if (el.type === 'radio') {
                        const c = form.querySelector(`input[name="${name}"]:checked`);
                        return c ? String(c.value || '').trim() : '';
                    }
                    return String(el.value ?? '').trim();
                };
                const getFile = (name) => form.querySelector(`input[type="file"][name="${name}"]`)?.files?.length > 0;
                const hasCurrent = (key) => !!(this.editingTeacher && this.editingTeacher[key]);

                if (!get('staff_member_name')) err.staff_member_name = 'Teacher name is required.';
                if (!get('employment_type')) err.employment_type = 'Employment Type is required.';
                const cnicDigits = (get('staff_cnic') || String(this.editingTeacher?.staff_cnic || '')).replace(/[^0-9]/g, '');
                if (!cnicDigits) err.staff_cnic = 'CNIC is required.';
                else if (cnicDigits.length !== 13) err.staff_cnic = 'CNIC must be 13 digits.';
                if (!get('gender_id') || get('gender_id') === '0') err.gender_id = 'Gender is required.';
                if (!get('qualification') || get('qualification') === '0') err.qualification = 'Qualification (Trade) is required.';
                if (!get('father_name')) err.father_name = 'Father Name is required.';
                const dob = get('dob');
                if (!dob) err.dob = 'Date of Birth is required.';
                else if (!/^(\d{2}-\d{2}-\d{4}|\d{4}-\d{2}-\d{2})$/.test(dob)) err.dob = 'Date of Birth must be dd-mm-yyyy.';
                if (!get('experience')) err.experience = 'Experience is required.';
                if (!this.editingTeacher?.id && !getFile('teacher_photo') && !hasCurrent('photo')) err.teacher_photo = 'Photo is required.';
                const mobileDigits = (get('mobile_number') || String(this.editingTeacher?.mobile_number || '')).replace(/[^0-9]/g, '');
                if (!mobileDigits) err.mobile_number = 'Mobile Number is required.';
                else if (mobileDigits.length !== 11) err.mobile_number = 'Mobile Number must be 11 digits.';
                const jd = get('join_date');
                if (!jd) err.join_date = 'Joining Date is required.';
                else if (!/^(\d{2}-\d{2}-\d{4}|\d{4}-\d{2}-\d{2})$/.test(jd)) err.join_date = 'Joining Date must be dd-mm-yyyy.';
                for (const [fileKey] of REQUIRED_FILES) {
                    const st = getFile(fileKey) || hasCurrent(FILE_TO_MODEL_KEY[fileKey] || fileKey);
                    if (!st) err[fileKey] = (LABELS[fileKey] || fileKey) + ' is required.';
                }
                if (!getFile('teacher_photo') && !hasCurrent('photo') && !this.editingTeacher?.id) err.teacher_photo = 'Photo is required.';
                this.teacherErrors = err;
                return Object.keys(err).length === 0;
            },

            async saveTeacher() {
                if (this.isSavingTeacher) return;
                if (!this.validateTeacherForm()) return;
                if (this.teacherTradesCount === 0) {
                    this._notify('danger', 'Cannot add teacher', 'Complete and save the Firm Registration step and select at least one qualification (trade) before adding teachers.');
                    return;
                }

                this.isSavingTeacher = true;
                this.teacherErrors = {};
                try {
                    const form = document.getElementById('teacher-editor-form');
                    if (!form) {
                        this.isSavingTeacher = false;
                        return;
                    }
                    const formData = new FormData(form);
                    const extractDigits = (v) => String(v || '').replace(/[^0-9]/g, '');
                    if (this.editingTeacher?.staff_cnic) formData.set('staff_cnic', extractDigits(this.editingTeacher.staff_cnic));
                    if (this.editingTeacher?.mobile_number) formData.set('mobile_number', extractDigits(this.editingTeacher.mobile_number));

                    const isUpdate = !!this.editingTeacher?.id;
                    const base = (this._teacherBaseUrl || '').replace(/\/+$/, '');
                    const url = isUpdate ? `${base}/${this.editingTeacher.id}` : base;
                    if (isUpdate) formData.append('_method', 'PATCH');

                    const csrf =
                        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                        form.querySelector('input[name="_token"]')?.value ||
                        '';
                    const response = await fetch(url, {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json',
                            ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                        },
                    });
                    const data = await this._parseResponseBody(response);

                    if (!response.ok) {
                        if (response.status === 401 || response.status === 419) {
                            this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                            this.isSavingTeacher = false;
                            return;
                        }
                        if (response.status === 422 && data.errors) {
                            const mapped = {};
                            for (const [k, v] of Object.entries(data.errors || {})) {
                                mapped[k] = Array.isArray(v) ? v[0] : String(v);
                            }
                            this.teacherErrors = mapped;
                        } else {
                            this._notify('danger', 'Error', data?.message || 'An error occurred while saving. Please try again.');
                        }
                        this.isSavingTeacher = false;
                        return;
                    }

                    if (data.ok && data.teacher) {
                        if (isUpdate) {
                            const idx = this.savedTeachers.findIndex((t) => t.id === data.teacher.id);
                            if (idx !== -1) this.savedTeachers[idx] = data.teacher;
                            else await this.loadTeachers();
                        } else {
                            this.savedTeachers.push(data.teacher);
                        }
                    } else {
                        await this.loadTeachers();
                    }
                    this.editingTeacher = null;
                    this.teacherErrors = {};
                    this.cancelEditTeacher();
                    this._notify('success', 'Success', isUpdate ? 'Teacher updated successfully.' : 'Teacher saved successfully.');
                } catch (e) {
                    console.error('Save teacher error:', e);
                    this._notify('danger', 'Error', 'An error occurred while saving. Please try again.');
                } finally {
                    this.isSavingTeacher = false;
                }
            },

            async deleteTeacher(id) {
                return new Promise((resolve) => {
                    const confirmId = 'delete-teacher-' + id + '-' + Date.now();
                    const handleResult = (e) => {
                        if (e.detail.id === confirmId) {
                            window.removeEventListener('confirmation-modal:result', handleResult);
                            if (e.detail.accepted) this._performDeleteTeacher(id).then(() => resolve());
                            else resolve();
                        }
                    };
                    window.addEventListener('confirmation-modal:result', handleResult);
                    window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
                        detail: {
                            id: confirmId,
                            title: 'Delete Teacher',
                            message: 'Are you sure you want to delete this teacher? This action cannot be undone.',
                            acceptText: 'Delete',
                            cancelText: 'Cancel',
                            variant: 'danger',
                        },
                    }));
                });
            },

            async _performDeleteTeacher(id) {
                if (!this._teacherBaseUrl) return;
                const base = (this._teacherBaseUrl || '').replace(/\/+$/, '');
                const url = `${base}/${id}`;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || document.getElementById('teacher-editor-form')?.querySelector('input[name="_token"]')?.value || null;
                if (!csrfToken) {
                    this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                    return;
                }
                try {
                    const response = await fetch(url, {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    });
                    const data = await this._parseResponseBody(response);
                    if (!response.ok) {
                        if (response.status === 401 || response.status === 419) {
                            this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                            return;
                        }
                        this._notify('danger', 'Delete failed', data?.message || 'An error occurred while deleting.');
                        return;
                    }
                    this.savedTeachers = this.savedTeachers.filter((t) => t.id !== id);
                    await this.loadTeachers();
                    this._notify('success', 'Success', 'Teacher deleted successfully.');
                } catch (e) {
                    console.error('Delete teacher error:', e);
                    this._notify('danger', 'Delete failed', 'An error occurred while deleting.');
                }
            },

            initTeacherJoinDatePickers() {
                if (typeof flatpickr === 'undefined') return;
                const form = document.getElementById('teacher-editor-form');
                if (!form) return;
                const input = form.querySelector('input.js-teacher-join-date');
                if (!input || input._flatpickr) return;
                try {
                    flatpickr(input, {
                        dateFormat: 'd-m-Y',
                        allowInput: true,
                        maxDate: 'today',
                        onChange: (selectedDates, dateStr) => {
                            input.value = dateStr;
                            if (this.editingTeacher) this.editingTeacher.join_date = dateStr;
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                        },
                    });
                } catch (_) {}
            },

            async saveStaff() {
                if (this.isSaving) return;

                this.serverErrors = {};
                if (!this.validateAll(true)) return;

                this.isSaving = true;
                this.errors = {};

                try {
                    const form = document.getElementById('staff-editor-form');
                    if (!form) {
                        this.isSaving = false;
                        return;
                    }

                    const formData = new FormData(form);
                    const extractDigits = (v) => String(v || '').replace(/[^0-9]/g, '');
                    if (this.editingStaff) {
                        if (this.editingStaff.staff_cnic) formData.set('staff_cnic', extractDigits(this.editingStaff.staff_cnic));
                        if (this.editingStaff.mobile_number) formData.set('mobile_number', extractDigits(this.editingStaff.mobile_number));
                    }

                    const isUpdate = this.editingStaff?.id;
                    const url = isUpdate ? `${this._staffBaseUrl}/${this.editingStaff.id}` : this._staffBaseUrl;
                    if (isUpdate) formData.append('_method', 'PATCH');

                    const response = await fetch(url, {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    });

                    const data = await this._parseResponseBody(response);

                    if (!response.ok) {
                        if (response.status === 401 || response.status === 419) {
                            this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                            this.isSaving = false;
                            return;
                        }
                        if (response.status === 422 && data.errors) {
                            const mapped = {};
                            for (const [k, v] of Object.entries(data.errors || {})) {
                                if (Array.isArray(v)) mapped[k] = v[0];
                                else mapped[k] = String(v);
                            }
                            this.serverErrors = mapped;
                            Object.keys(mapped).forEach((k) => this.touchedFields.add(k));
                            this.validateAll(false);
                        } else {
                            this._notify('danger', 'Error', data?.message || 'An error occurred while saving. Please try again.');
                        }
                        this.isSaving = false;
                        return;
                    }

                    if (data.ok && data.staff) {
                        if (isUpdate) {
                            const index = this.savedStaff.findIndex((s) => s.id === data.staff.id);
                            if (index !== -1) this.savedStaff[index] = data.staff;
                            else await this.loadStaff();
                        } else {
                            this.savedStaff.push(data.staff);
                        }
                    } else {
                        await this.loadStaff();
                    }

                    this.editingStaff = null;
                    this.errors = {};
                    this.serverErrors = {};
                    this.touchedFields = new Set();
                    this.invalidSummary = [];
                    this.isFormValid = false;
                    this._teardownEditorListeners();
                    this._notify('success', 'Success', isUpdate ? 'Staff member updated successfully.' : 'Staff member saved successfully.');
                } catch (e) {
                    console.error('Save error:', e);
                    this._notify('danger', 'Error', 'An error occurred while saving. Please try again.');
                } finally {
                    this.isSaving = false;
                }
            },

            async deleteStaff(id) {
                return new Promise((resolve) => {
                    const confirmId = 'delete-staff-' + id + '-' + Date.now();
                    const handleResult = (e) => {
                        if (e.detail.id === confirmId) {
                            window.removeEventListener('confirmation-modal:result', handleResult);
                            if (e.detail.accepted) this._performDelete(id).then(() => resolve());
                            else resolve();
                        }
                    };
                    window.addEventListener('confirmation-modal:result', handleResult);
                    window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
                        detail: {
                            id: confirmId,
                            title: 'Delete Staff Member',
                            message: 'Are you sure you want to delete this staff member? This action cannot be undone.',
                            acceptText: 'Delete',
                            cancelText: 'Cancel',
                            variant: 'danger',
                        },
                    }));
                });
            },

            async _performDelete(id) {
                if (!this._staffBaseUrl) return;
                try {
                    const url = `${this._staffBaseUrl}/${id}`;
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || document.getElementById('staff-editor-form')?.querySelector('input[name="_token"]')?.value || null;
                    if (!csrfToken) {
                        this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                        return;
                    }

                    const response = await fetch(url, {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });

                    const data = await this._parseResponseBody(response);

                    if (!response.ok) {
                        if (response.status === 401 || response.status === 419) {
                            this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                            return;
                        }
                        const msg = (typeof data?.message === 'string' && !data.message.includes('<html')) ? data.message : 'An error occurred while deleting. Please try again.';
                        this._notify('danger', 'Delete failed', msg);
                        return;
                    }

                    this.savedStaff = this.savedStaff.filter((s) => s.id !== id);
                    await this.loadStaff();
                    this._notify('success', 'Success', 'Staff member deleted successfully.');
                } catch (e) {
                    console.error('Delete error:', e);
                    this._notify('danger', 'Delete failed', 'An error occurred while deleting. Please try again.');
                }
            },

            proceedNext() {
                if (!this.canProceedNext()) return;
                window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'administrative_staff' } }));
                window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: 'classrooms_details' } }));
            },

            initJoinDatePickers() {
                if (typeof flatpickr === 'undefined') return;
                const form = document.getElementById('staff-editor-form');
                if (!form) return;
                const input = form.querySelector('input.js-staff-join-date');
                if (!input || input._flatpickr) return;
                try {
                    flatpickr(input, {
                        dateFormat: 'd-m-Y',
                        allowInput: true,
                        maxDate: 'today',
                        onChange: (selectedDates, dateStr) => {
                            input.value = dateStr;
                            if (this.editingStaff) this.editingStaff.join_date = dateStr;
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                        },
                    });
                } catch (_) {}
            },

            async init() {
                this.isSaving = false;
                this.editingStaff = null;
                this.isFormValid = false;
                this.errors = {};
                this.serverErrors = {};
                this.touchedFields = new Set();
                this.invalidSummary = [];
                const baseUrl = this.$el?.dataset?.staffBaseUrl;
                if (baseUrl) this._staffBaseUrl = baseUrl.replace(/\/+$/, '');

                const teacherBaseUrl = this.$el?.dataset?.teacherBaseUrl;
                if (teacherBaseUrl) this._teacherBaseUrl = teacherBaseUrl.replace(/\/+$/, '');
                const teacherLookupUrl = this.$el?.dataset?.teacherLookupUrl;
                if (teacherLookupUrl) this._teacherLookupUrl = teacherLookupUrl.replace(/\/+$/, '');
                const teacherTrades = this.$el?.dataset?.teacherTradesCount;
                this.teacherTradesCount = typeof teacherTrades !== 'undefined' ? parseInt(teacherTrades, 10) : 0;
                if (isNaN(this.teacherTradesCount)) this.teacherTradesCount = 0;
                const teacherTradeOptionsJson = this.$el?.dataset?.teacherTradeOptions;
                if (teacherTradeOptionsJson) {
                    try {
                        const parsed = JSON.parse(teacherTradeOptionsJson);
                        this.teacherTradeOptions = Array.isArray(parsed) ? parsed : [];
                    } catch (_) {
                        this.teacherTradeOptions = [];
                    }
                }

                await this.refreshLists();

                // Attach/detach editor listeners when editor opens/closes
                this.$watch('editingStaff', (val) => {
                    if (val) this.$nextTick(() => this._setupEditorListeners());
                    else this._teardownEditorListeners();
                });

                // Staff step is not mounted when `step-changed` fires (Livewire has not morphed yet).
                // Listen for Livewire completion so lists refresh after Back from Classrooms / tab sync.
                const stepChangedFromServerHandler = (e) => {
                    this.isSaving = false;
                    this.isSavingTeacher = false;
                    if (e?.detail?.step !== 'administrative_staff') {
                        return;
                    }
                    this.$nextTick(() => {
                        window.requestAnimationFrame(() => {
                            setTimeout(() => this.refreshLists(), 0);
                        });
                    });
                };
                window.addEventListener('step-changed-from-server', stepChangedFromServerHandler);
                this._cleanup = () => {
                    window.removeEventListener('step-changed-from-server', stepChangedFromServerHandler);
                    this._teardownEditorListeners();
                };
            },

            $destroy() {
                if (this._cleanup) this._cleanup();
                try {
                    const staffForm = document.getElementById('staff-editor-form');
                    if (staffForm) {
                        const input = staffForm.querySelector('input.js-staff-join-date');
                        if (input?._flatpickr) input._flatpickr.destroy();
                    }
                    const teacherForm = document.getElementById('teacher-editor-form');
                    if (teacherForm) {
                        const teacherInput = teacherForm.querySelector('input.js-teacher-join-date');
                        if (teacherInput?._flatpickr) teacherInput._flatpickr.destroy();
                    }
                } catch (_) {}
            },
        }));
    });
}
