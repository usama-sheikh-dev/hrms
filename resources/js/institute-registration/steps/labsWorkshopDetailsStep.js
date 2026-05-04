/**
 * Alpine.data component for Labs/Workshop Details step (Institute Registration).
 * Single form step: initial data from #labs-workshop-details-initial, save URL from data-save-url.
 */

const DEFAULT_DATA = {
    total_labs: null,
    lab_workshop_no: null,
    lab_floor: null,
    lab_type_id: null,
    student_capacity: null,
    lab_length: null,
    lab_width: null,
    equipment_condition: null,
    electricity_load: null,
    ventilation_system: null,
    validation_system: null,
    safety_equipment_available: [],
    lab_workshop_front: null,
    lab_env_view: null,
    lab_working_area_view: null,
    lab_safety_equipment_view: null,
    lab_maintenance_record: null,
};

const LABELS = {
    total_labs: 'Total Number of Labs',
    lab_workshop_no: 'Lab/Workshop Number',
    lab_floor: 'Lab Floor',
    lab_type_id: 'Lab Type',
    student_capacity: 'Student Capacity',
    lab_length: 'Lab Length (Feet)',
    lab_width: 'Lab Width (Feet)',
    equipment_condition: 'Equipment Condition',
    ventilation_system: 'Ventilation System',
    safety_equipment_available: 'Safety Equipment Available',
    lab_workshop_front: 'Lab/Workshop Front View',
    lab_env_view: 'Lab Equipment View',
    lab_working_area_view: 'Lab Working Area View',
    lab_safety_equipment_view: 'Lab Safety Equipment View',
};

export function registerLabsWorkshopDetailsStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('labsWorkshopDetailsStep', () => {
            const scriptEl = document.getElementById('labs-workshop-details-initial');
            let initial = DEFAULT_DATA;
            if (scriptEl?.textContent?.trim()) {
                try {
                    const parsed = JSON.parse(scriptEl.textContent);
                    if (parsed && typeof parsed === 'object') {
                        initial = { ...DEFAULT_DATA, ...parsed };
                    }
                } catch (_) {}
            }

            return {
                isSaving: false,
                isFormValid: false,
                errors: {},
                touchedFields: new Set(),
                invalidSummary: [],
                _cleanup: null,
                _validationTimeout: null,
                _formListenerCleanup: null,
                _saveUrl: '',
                data: { ...initial },

                get totalArea() {
                    const l = parseFloat(this.data.lab_length || 0);
                    const w = parseFloat(this.data.lab_width || 0);
                    return (l * w).toFixed(2);
                },
                get requiredArea() {
                    const cap = parseInt(this.data.student_capacity || 0, 10);
                    return (cap * 15).toFixed(2);
                },
                get availableArea() {
                    return this.totalArea;
                },
                get isCompliant() {
                    return parseFloat(this.totalArea || 0) >= parseFloat(this.requiredArea || 0);
                },

                getLabsScore() {
                    const count = parseInt(this.data.total_labs || 0, 10);
                    if (count >= 8) return 10;
                    if (count >= 5) return 8;
                    if (count >= 2) return 5;
                    if (count === 1) return 3;
                    return 0;
                },

                isLabsRangeActive(min, max) {
                    const count = parseInt(this.data.total_labs || 0, 10);
                    if (max === null || typeof max === 'undefined') {
                        return count >= min;
                    }
                    return count >= min && count <= max;
                },

                getLabsScoreBadgeClass() {
                    const score = this.getLabsScore();
                    if (score >= 10) return 'border-success/30 bg-success/10 text-success';
                    if (score >= 8) return 'border-warning/30 bg-warning/10 text-warning';
                    if (score >= 5) return 'border-warning/30 bg-warning/10 text-warning';
                    if (score >= 3) return 'border-warning/30 bg-warning/10 text-warning';
                    return 'border-danger/30 bg-danger/10 text-danger';
                },

                setSaving(v) { this.isSaving = v; },

                validateAllDebounced() {
                    if (this._validationTimeout) clearTimeout(this._validationTimeout);
                    this._validationTimeout = setTimeout(() => this.validateAll(false), 300);
                },

                getFileState(fieldName) {
                    const form = document.getElementById('labs-workshop-details-form');
                    if (!form) return { hasSelected: false, hasCurrent: false };
                    const el = form.querySelector(`input[type="file"][name="${fieldName}"]`);
                    const hasSelected = !!(el && el.files && el.files.length > 0);
                    const hasCurrent = !!(this.data && this.data[fieldName]);
                    return { hasSelected, hasCurrent };
                },

                summarizeInvalid(nextInvalid) {
                    const out = [];
                    for (const key of Object.keys(nextInvalid || {})) {
                        out.push(LABELS[key] || key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()));
                        if (out.length >= 5) break;
                    }
                    return out;
                },

                validateAll(strict = false) {
                    const nextInvalid = {};
                    const d = this.data || {};

                    if (!d.total_labs) nextInvalid.total_labs = 'Total Number of Labs is required.';
                    if (!d.lab_workshop_no) nextInvalid.lab_workshop_no = 'Lab/Workshop Number is required.';
                    if (!d.lab_floor) nextInvalid.lab_floor = 'Lab Floor is required.';
                    if (!d.lab_type_id) nextInvalid.lab_type_id = 'Lab Type is required.';

                    const cap = parseInt(d.student_capacity || '', 10);
                    if (!d.student_capacity) nextInvalid.student_capacity = 'Student Capacity is required.';
                    else if (!Number.isFinite(cap) || cap < 10 || cap > 30) nextInvalid.student_capacity = 'Student Capacity must be between 10 and 30.';

                    const len = parseFloat(d.lab_length || '');
                    if (!d.lab_length) nextInvalid.lab_length = 'Lab Length is required.';
                    else if (!Number.isFinite(len) || len < 15) nextInvalid.lab_length = 'Lab Length must be at least 15.';

                    const wid = parseFloat(d.lab_width || '');
                    if (!d.lab_width) nextInvalid.lab_width = 'Lab Width is required.';
                    else if (!Number.isFinite(wid) || wid < 15) nextInvalid.lab_width = 'Lab Width must be at least 15.';

                    if (!d.equipment_condition) nextInvalid.equipment_condition = 'Equipment Condition is required.';
                    if (!d.ventilation_system) nextInvalid.ventilation_system = 'Ventilation System is required.';

                    if (!Array.isArray(d.safety_equipment_available) || d.safety_equipment_available.length < 1) {
                        nextInvalid.safety_equipment_available = 'Select at least one Safety Equipment option.';
                    }

                    ['lab_workshop_front', 'lab_env_view', 'lab_working_area_view', 'lab_safety_equipment_view'].forEach((f) => {
                        const st = this.getFileState(f);
                        if (!st.hasSelected && !st.hasCurrent) nextInvalid[f] = `${f.replaceAll('_', ' ')} is required.`;
                    });

                    if (strict) {
                        this.errors = nextInvalid;
                    } else {
                        const visible = {};
                        Object.entries(nextInvalid).forEach(([k, v]) => {
                            if (this.touchedFields.has(k)) visible[k] = v;
                        });
                        this.errors = visible;
                    }

                    this.invalidSummary = this.summarizeInvalid(nextInvalid);
                    this.isFormValid = Object.keys(nextInvalid).length === 0;
                    return this.isFormValid;
                },

                async save() {
                    if (this.isSaving) return;
                    const form = document.getElementById('labs-workshop-details-form');
                    if (!form) return;

                    const url = this._saveUrl || form.closest('[data-save-url]')?.dataset?.saveUrl;
                    if (!url) return;

                    this.setSaving(true);
                    const ok = this.validateAll(true);
                    if (!ok) {
                        this.setSaving(false);
                        return;
                    }

                    try {
                        const fd = new FormData(form);
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                            body: fd,
                        });
                        const data = await res.json().catch(() => ({}));

                        if (!res.ok) {
                            if (res.status === 422 && data.errors) {
                                const mapped = {};
                                Object.entries(data.errors).forEach(([k, v]) => {
                                    mapped[k] = Array.isArray(v) ? v[0] : String(v);
                                });
                                this.errors = mapped;
                                Object.keys(mapped).forEach((k) => this.touchedFields.add(k));
                                this.validateAll(false);
                            }
                            return;
                        }

                        if (data?.nextStep) {
                            const saved = data?.saved || {};
                            Object.entries(saved).forEach(([field, path]) => {
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path } }));
                            });
                            window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'labs_workshop_details' } }));
                            window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: data.nextStep } }));
                        }
                    } finally {
                        this.setSaving(false);
                    }
                },

                init() {
                    this.isSaving = false;
                    this.isFormValid = false;
                    const saveUrl = this.$el?.dataset?.saveUrl;
                    if (saveUrl) this._saveUrl = saveUrl;

                    this.$nextTick(() => this.validateAll(false));

                    window.__saveLabsWorkshopDetailsAjax = () => this.save();

                    const stepChangedHandler = (e) => {
                        this.isSaving = false;
                        if (e.detail?.step === 'labs_workshop_details') {
                            this.$nextTick(() => this.validateAll(false));
                        }
                    };
                    window.addEventListener('step-changed', stepChangedHandler);
                    this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);

                    this.$nextTick(() => {
                        const form = document.getElementById('labs-workshop-details-form');
                        if (!form) return;

                        const markTouched = (target) => {
                            if (!target || !target.name) return;
                            if (target.name === 'safety_equipment_available[]') {
                                this.touchedFields.add('safety_equipment_available');
                                return;
                            }
                            this.touchedFields.add(target.name);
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
                    });

                    this.$watch(() => JSON.stringify(this.data), () => {
                        this.validateAllDebounced();
                    });
                },

                $destroy() {
                    if (this._cleanup) this._cleanup();
                    if (this._formListenerCleanup) this._formListenerCleanup();
                    if (this._validationTimeout) clearTimeout(this._validationTimeout);
                },
            };
        });
    });
}
