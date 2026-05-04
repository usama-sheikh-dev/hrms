/**
 * Alpine.data component for Layout Plan & Building Approval step (Institute Registration).
 * Registered globally via alpine:init so it exists before Livewire morphs step HTML.
 */

const LABELS = {
    building_approval_certificate: 'Building Approval Certificate',
    approved_layout_plan: 'Approved Layout Plan',
    total_building_area: 'Total Building Area (Sq. Ft.)',
    total_plot_area: 'Total Plot Area (Sq. Ft.)',
    number_of_floors: 'Number of Floors',
    building_age: 'Building Age (Years)',
    building_condition: 'Building Condition',
    building_type: 'Building Type',
    independent_entrance: 'Independent Entrance',
    emergency_exit_gates: 'Emergency Exit Gates',
    fire_safety_certificate: 'Fire Safety Certificate',
    structural_safety_certificate: 'Structural Safety Certificate',
};

const DEFAULT_DATA = {
    building_approval_certificate: null,
    approved_layout_plan: null,
    total_building_area: null,
    total_plot_area: null,
    number_of_floors: null,
    building_age: null,
    building_condition: null,
    building_type: null,
    independent_entrance: null,
    emergency_exit_gates: null,
    fire_safety_certificate: null,
    building_insurance: null,
    structural_safety_certificate: null,
};

const TOUCHABLE_FIELDS = [
    'building_approval_certificate', 'approved_layout_plan', 'total_building_area',
    'total_plot_area', 'number_of_floors', 'building_age', 'building_condition',
    'building_type', 'independent_entrance', 'emergency_exit_gates',
    'fire_safety_certificate', 'building_insurance', 'structural_safety_certificate',
];

const REQUIRED_FILES = [
    ['building_approval_certificate', 'Building Approval Certificate'],
    ['approved_layout_plan', 'Approved Layout Plan'],
    ['fire_safety_certificate', 'Fire Safety Certificate'],
    ['structural_safety_certificate', 'Structural Safety Certificate'],
];

const INT_FIELDS = [
    ['number_of_floors', 'Number of Floors', 1, 10],
    ['building_age', 'Building Age', 0, null],
    ['emergency_exit_gates', 'Emergency Exit Gates', 1, null],
];

function readInitial() {
    try {
        const el = document.getElementById('layout-plan-building-approval-initial');
        if (!el?.textContent) return null;
        return JSON.parse(el.textContent);
    } catch (_) {
        return null;
    }
}

export function registerLayoutPlanBuildingApprovalStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('layoutPlanBuildingApprovalStep', () => ({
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
            data: { ...DEFAULT_DATA },

            setSaving(value) { this.isSaving = value; },

            getFileState(name) {
                const form = document.getElementById('layout-plan-building-approval-form');
                if (!form) return { hasSelected: false, hasCurrent: false };
                const el = form.querySelector(`input[type="file"][name="${name}"]`);
                const hasSelected = !!(el?.files?.length);
                const hasCurrent = !!(this.data?.[name]);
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

            validateAllDebounced() {
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                this._validationTimeout = setTimeout(() => this.validateAll(false), 300);
            },

            validateAll(markAllTouched = false) {
                const nextErrors = {};
                const allErrors = {};
                if (markAllTouched) TOUCHABLE_FIELDS.forEach((k) => this.touchedFields.add(k));

                const val = (k) => String(this.data[k] ?? '').trim();
                const num = (k) => Number(val(k));
                const shouldShow = (field) => markAllTouched || this.touchedFields.has(field);

                if (!val('total_building_area')) {
                    allErrors.total_building_area = 'Total Building Area is required.';
                    if (shouldShow('total_building_area')) nextErrors.total_building_area = allErrors.total_building_area;
                } else if (!Number.isFinite(num('total_building_area'))) {
                    allErrors.total_building_area = 'Total Building Area must be a valid number.';
                    if (shouldShow('total_building_area')) nextErrors.total_building_area = allErrors.total_building_area;
                } else if (num('total_building_area') < 1000) {
                    allErrors.total_building_area = 'Total Building Area must be at least 1,000 sq. ft.';
                    if (shouldShow('total_building_area')) nextErrors.total_building_area = allErrors.total_building_area;
                }

                if (!val('total_plot_area')) {
                    allErrors.total_plot_area = 'Total Plot Area is required.';
                    if (shouldShow('total_plot_area')) nextErrors.total_plot_area = allErrors.total_plot_area;
                } else if (!Number.isFinite(num('total_plot_area'))) {
                    allErrors.total_plot_area = 'Total Plot Area must be a valid number.';
                    if (shouldShow('total_plot_area')) nextErrors.total_plot_area = allErrors.total_plot_area;
                } else if (num('total_plot_area') < 0) {
                    allErrors.total_plot_area = 'Total Plot Area must be at least 0.';
                    if (shouldShow('total_plot_area')) nextErrors.total_plot_area = allErrors.total_plot_area;
                }

                for (const [field, label, min, max] of INT_FIELDS) {
                    if (!val(field)) {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow(field)) nextErrors[field] = allErrors[field];
                    } else {
                        const n = Number(val(field));
                        if (!Number.isFinite(n) || !Number.isInteger(n)) {
                            allErrors[field] = `${label} must be a whole number.`;
                            if (shouldShow(field)) nextErrors[field] = allErrors[field];
                        } else if (n < min) {
                            allErrors[field] = `${label} must be at least ${min}.`;
                            if (shouldShow(field)) nextErrors[field] = allErrors[field];
                        } else if (max != null && n > max) {
                            allErrors[field] = `${label} cannot exceed ${max}.`;
                            if (shouldShow(field)) nextErrors[field] = allErrors[field];
                        }
                    }
                }

                const buildingCondition = val('building_condition');
                if (!buildingCondition) {
                    allErrors.building_condition = 'Building Condition is required.';
                    if (shouldShow('building_condition')) nextErrors.building_condition = allErrors.building_condition;
                } else if (!['Excellent', 'Good', 'Fair', 'Needs Repair'].includes(buildingCondition)) {
                    allErrors.building_condition = 'Building Condition must be Excellent, Good, Fair, or Needs Repair.';
                    if (shouldShow('building_condition')) nextErrors.building_condition = allErrors.building_condition;
                }

                const buildingType = val('building_type');
                if (!buildingType) {
                    allErrors.building_type = 'Building Type is required.';
                    if (shouldShow('building_type')) nextErrors.building_type = allErrors.building_type;
                } else if (!['Standalone', 'Plaza/Mall', 'Residential Converted'].includes(buildingType)) {
                    allErrors.building_type = 'Building Type must be Standalone, Plaza/Mall, or Residential Converted.';
                    if (shouldShow('building_type')) nextErrors.building_type = allErrors.building_type;
                }

                const independentEntrance = val('independent_entrance');
                if (!independentEntrance) {
                    allErrors.independent_entrance = 'Independent Entrance is required.';
                    if (shouldShow('independent_entrance')) nextErrors.independent_entrance = allErrors.independent_entrance;
                } else if (!['Yes', 'No'].includes(independentEntrance)) {
                    allErrors.independent_entrance = 'Independent Entrance must be Yes or No.';
                    if (shouldShow('independent_entrance')) nextErrors.independent_entrance = allErrors.independent_entrance;
                }

                REQUIRED_FILES.forEach(([field, label]) => {
                    const st = this.getFileState(field);
                    if (!st.hasSelected && !st.hasCurrent) {
                        allErrors[field] = `${label} is required.`;
                        if (shouldShow(field)) nextErrors[field] = allErrors[field];
                    }
                });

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

                window.__saveLayoutPlanBuildingApprovalAjax = () => this.save();

                const stepChangedHandler = (e) => {
                    this.isSaving = false;
                    if (e?.detail?.step === 'layout_plan_building_approval') {
                        this.$nextTick(() => this.validateAll(false));
                    }
                };
                window.addEventListener('step-changed', stepChangedHandler);
                this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);

                this.$nextTick(() => {
                    const form = document.getElementById('layout-plan-building-approval-form');
                    if (!form) return;
                    const markTouched = (target) => {
                        if (!target?.name) return;
                        this.touchedFields.add(target.name);
                        if (this.serverErrors[target.name]) delete this.serverErrors[target.name];
                        if (this.serverErrors?.__form) delete this.serverErrors.__form;
                    };
                    const inputHandler = (e) => { markTouched(e.target); this.validateAllDebounced(); };
                    const changeHandler = (e) => { markTouched(e.target); this.validateAllDebounced(); };
                    const blurHandler = (e) => { markTouched(e.target); this.validateAll(false); };
                    form.addEventListener('input', inputHandler, true);
                    form.addEventListener('change', changeHandler, true);
                    form.addEventListener('blur', blurHandler, true);
                    this._formListenerCleanup = () => {
                        form.removeEventListener('input', inputHandler, true);
                        form.removeEventListener('change', changeHandler, true);
                        form.removeEventListener('blur', blurHandler, true);
                    };
                    this.$nextTick(() => this.validateAll(false));
                });

                this.$watch(() => JSON.stringify(this.data), () => this.validateAllDebounced());
            },

            $destroy() {
                if (this._cleanup) this._cleanup();
                if (this._formListenerCleanup) this._formListenerCleanup();
                if (this._validationTimeout) clearTimeout(this._validationTimeout);
                if (window.__saveLayoutPlanBuildingApprovalAjax) delete window.__saveLayoutPlanBuildingApprovalAjax;
            },

            validateFileSizes() {
                const fileLimits = {
                    'building_approval_certificate': 5 * 1024 * 1024, // 5MB
                    'approved_layout_plan': 10 * 1024 * 1024, // 10MB
                    'fire_safety_certificate': 2 * 1024 * 1024, // 2MB
                    'building_insurance': 2 * 1024 * 1024, // 2MB
                    'structural_safety_certificate': 2 * 1024 * 1024, // 2MB
                };
                const fileLabels = {
                    'building_approval_certificate': 'Building Approval Certificate',
                    'approved_layout_plan': 'Approved Layout Plan',
                    'fire_safety_certificate': 'Fire Safety Certificate',
                    'building_insurance': 'Building Insurance',
                    'structural_safety_certificate': 'Structural Safety Certificate',
                };
                const errors = {};
                const form = document.getElementById('layout-plan-building-approval-form');
                if (!form) return true;

                for (const [field, maxSize] of Object.entries(fileLimits)) {
                    const input = form.querySelector(`input[type="file"][name="${field}"]`);
                    if (input && input.files && input.files.length > 0) {
                        const file = input.files[0];
                        if (file.size > maxSize) {
                            const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
                            const maxMB = (maxSize / (1024 * 1024)).toFixed(0);
                            errors[field] = `${fileLabels[field]} is too large (${sizeMB}MB). Maximum size is ${maxMB}MB.`;
                        }
                    }
                }

                if (Object.keys(errors).length > 0) {
                    this.serverErrors = errors;
                    Object.keys(errors).forEach((k) => this.touchedFields.add(k));
                    this.validateAll(false);
                    return false;
                }
                return true;
            },

            async save() {
                if (this.isSaving) return;
                this.serverErrors = {};
                if (!this.validateAll(true)) return;
                if (!this.validateFileSizes()) return;
                if (!this._saveUrl) return;

                this.isSaving = true;
                try {
                    const form = document.getElementById('layout-plan-building-approval-form');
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

                    // Handle 413 Content Too Large error specifically
                    if (res.status === 413) {
                        const payload = await res.json().catch(() => ({}));
                        const mapped = {};
                        if (payload?.errors) {
                            for (const [k, v] of Object.entries(payload.errors)) {
                                const msg = Array.isArray(v) ? (v[0] || 'File size limit exceeded') : String(v || 'File size limit exceeded');
                                if (k === '__form' || k === 'file_upload') {
                                    mapped.__form = msg;
                                } else {
                                    mapped[k] = msg;
                                }
                            }
                        } else {
                            mapped.__form = 'The total size of uploaded files exceeds the server limit (50MB). Please reduce file sizes. Individual limits: Building Approval Certificate (5MB), Approved Layout Plan (10MB), Fire Safety Certificate (2MB), Building Insurance (2MB), Structural Safety Certificate (2MB).';
                        }
                        this.serverErrors = mapped;
                        Object.keys(mapped).forEach((k) => this.touchedFields.add(k));
                        this.validateAll(false);
                        return;
                    }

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
                        Object.entries(payload.saved).forEach(([field, path]) => {
                            if (path) {
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path } }));
                            }
                        });
                    }

                    if (payload?.nextStep) {
                        window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'layout_plan_building_approval' } }));
                        window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: payload.nextStep } }));
                    }
                } finally {
                    this.isSaving = false;
                }
            },
        }));
    });
}
