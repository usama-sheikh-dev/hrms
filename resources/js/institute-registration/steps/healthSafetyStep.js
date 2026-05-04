/**
 * Alpine.data component for Health & Safety step (Institute Registration).
 * Single form step: initial data from #health-safety-initial, save URL from data-save-url.
 * Supports serverErrors and errors.__form for upload errors.
 */

const DEFAULT_DATA = {
    health_facility_type: null,
    dispensary_room_available: null,
    dispensary_photo: null,
    first_aid_kit: null,
    first_aid_kit_photo: null,
    first_aid_supplies_checklist: [],
    medical_staff_available: null,
    medical_staff_name: null,
    medical_staff_qualification: null,
    medical_staff_certificate: null,
    medical_monitoring_tools: [],
    fire_extinguishers_count: null,
    fire_extinguisher_photos: null,
    fire_extinguisher_type: [],
    fire_safety_training: null,
    fire_safety_training_certificate: null,
    emergency_exit_plan: null,
    safety_signage_photos: null,
    electrical_safety_certificate: null,
    emergency_contact_numbers: null,
};

const LABELS = {
    health_facility_type: 'Health Facility Type',
    dispensary_room_available: 'Dispensary Room Available',
    dispensary_photo: 'Dispensary Photo',
    first_aid_kit: 'First Aid Kit',
    first_aid_kit_photo: 'First Aid Kit Photo',
    first_aid_supplies_checklist: 'First Aid Supplies Checklist',
    medical_staff_available: 'Medical Staff Available',
    medical_staff_name: 'Medical Staff Name',
    medical_staff_qualification: 'Medical Staff Qualification',
    medical_staff_certificate: 'Medical Staff Certificate',
    fire_extinguishers_count: 'Fire Extinguishers Count',
    fire_extinguisher_photos: 'Fire Extinguisher Photos',
    fire_extinguisher_type: 'Fire Extinguisher Type',
    fire_safety_training: 'Fire Safety Training',
    fire_safety_training_certificate: 'Fire Safety Training Certificate',
    emergency_exit_plan: 'Emergency Exit Plan',
    safety_signage_photos: 'Safety Signage Photos',
    electrical_safety_certificate: 'Electrical Safety Certificate',
    emergency_contact_numbers: 'Emergency Contact Numbers',
};

export function registerHealthSafetyStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('stepHealthSafety', () => {
            const scriptEl = document.getElementById('health-safety-initial');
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
                serverErrors: {},
                touchedFields: new Set(),
                invalidSummary: [],
                _cleanup: null,
                _validationTimeout: null,
                _formListenerCleanup: null,
                _saveUrl: '',
                data: { ...initial },

                setSaving(v) { this.isSaving = v; },

                getHealthSafetyScore() {
                    const facilityType = String(this.data.health_facility_type || '').trim();
                    const hasDispensary = this.data.dispensary_room_available === 'Yes';
                    const hasFirstAidSupplies = Array.isArray(this.data.first_aid_supplies_checklist) && this.data.first_aid_supplies_checklist.length > 0;
                    const hasMedicalStaff = this.data.medical_staff_available === 'Yes';
                    const hasMonitoringTools = Array.isArray(this.data.medical_monitoring_tools) && this.data.medical_monitoring_tools.length > 0;
                    const hasFirstAidKit = this.data.first_aid_kit === 'Yes';

                    if (hasDispensary && hasFirstAidSupplies) return 3;
                    if (hasMedicalStaff && hasMonitoringTools) return 2;
                    if (hasFirstAidKit) return 1;
                    return 0;
                },

                isHealthSafetyRangeActive(range) {
                    const score = this.getHealthSafetyScore();
                    if (range === 'full_dispensary') return score === 3;
                    if (range === 'medical_staff') return score === 2;
                    if (range === 'first_aid_only') return score === 1;
                    if (range === 'none') return score === 0;
                    return false;
                },

                getHealthSafetyScoreBadgeClass() {
                    const score = this.getHealthSafetyScore();
                    if (score >= 3) return 'border-success/30 bg-success/10 text-success';
                    if (score >= 2) return 'border-warning/30 bg-warning/10 text-warning';
                    if (score >= 1) return 'border-warning/30 bg-warning/10 text-warning';
                    return 'border-danger/30 bg-danger/10 text-danger';
                },

                getFileState(fieldName) {
                    const form = document.getElementById('health-safety-form');
                    if (!form) return { hasSelected: false, hasCurrent: false };
                    const el = form.querySelector(`input[type="file"][name="${fieldName}"]`);
                    const hasSelected = !!(el && el.files && el.files.length > 0);
                    const hasCurrent = !!(this.data && this.data[fieldName]);
                    return { hasSelected, hasCurrent };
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

                validateAll(strict = false) {
                    const nextInvalid = {};
                    const d = this.data || {};

                    if (!d.health_facility_type) nextInvalid.health_facility_type = 'Health Facility Type is required.';
                    if (!d.dispensary_room_available) nextInvalid.dispensary_room_available = 'Dispensary Room Available is required.';
                    if (!d.first_aid_kit) nextInvalid.first_aid_kit = 'First Aid Kit is required.';
                    if (!d.medical_staff_available) nextInvalid.medical_staff_available = 'Medical Staff Available is required.';
                    if (!d.fire_safety_training) nextInvalid.fire_safety_training = 'Fire Safety Training is required.';

                    const fireCount = parseInt(d.fire_extinguishers_count || '', 10);
                    if (!d.fire_extinguishers_count) nextInvalid.fire_extinguishers_count = 'Fire Extinguishers Count is required.';
                    else if (!Number.isFinite(fireCount) || fireCount < 2) nextInvalid.fire_extinguishers_count = 'Fire Extinguishers Count must be at least 2.';

                    if (!Array.isArray(d.first_aid_supplies_checklist) || d.first_aid_supplies_checklist.length < 1) {
                        nextInvalid.first_aid_supplies_checklist = 'First Aid Supplies Checklist is required.';
                    }
                    if (!Array.isArray(d.fire_extinguisher_type) || d.fire_extinguisher_type.length < 1) {
                        nextInvalid.fire_extinguisher_type = 'Fire Extinguisher Type is required.';
                    }

                    if (d.dispensary_room_available === 'Yes') {
                        const st = this.getFileState('dispensary_photo');
                        if (!st.hasSelected && !st.hasCurrent) nextInvalid.dispensary_photo = 'Dispensary Photo is required.';
                    }
                    if (d.first_aid_kit === 'Yes') {
                        const st = this.getFileState('first_aid_kit_photo');
                        if (!st.hasSelected && !st.hasCurrent) nextInvalid.first_aid_kit_photo = 'First Aid Kit Photo is required.';
                    }
                    if (d.medical_staff_available === 'Yes') {
                        if (!d.medical_staff_name) nextInvalid.medical_staff_name = 'Medical Staff Name is required.';
                        if (!d.medical_staff_qualification) nextInvalid.medical_staff_qualification = 'Medical Staff Qualification is required.';
                        const st = this.getFileState('medical_staff_certificate');
                        if (!st.hasSelected && !st.hasCurrent) nextInvalid.medical_staff_certificate = 'Medical Staff Certificate is required.';
                    }
                    if (d.fire_safety_training === 'Conducted') {
                        const st = this.getFileState('fire_safety_training_certificate');
                        if (!st.hasSelected && !st.hasCurrent) nextInvalid.fire_safety_training_certificate = 'Fire Safety Training Certificate is required.';
                    }

                    ['fire_extinguisher_photos', 'emergency_exit_plan', 'safety_signage_photos', 'electrical_safety_certificate'].forEach((f) => {
                        const st = this.getFileState(f);
                        if (!st.hasSelected && !st.hasCurrent) nextInvalid[f] = `${f.replaceAll('_', ' ')} is required.`;
                    });

                    if (!d.emergency_contact_numbers || String(d.emergency_contact_numbers).trim() === '') {
                        nextInvalid.emergency_contact_numbers = 'Emergency Contact Numbers is required.';
                    } else if (String(d.emergency_contact_numbers).length > 500) {
                        nextInvalid.emergency_contact_numbers = 'Emergency Contact Numbers must be at most 500 characters.';
                    }

                    const combinedInvalid = { ...nextInvalid, ...(this.serverErrors || {}) };

                    if (strict) {
                        this.errors = combinedInvalid;
                    } else {
                        const visible = {};
                        Object.entries(combinedInvalid).forEach(([k, v]) => {
                            if (this.touchedFields.has(k)) visible[k] = v;
                        });
                        this.errors = visible;
                    }

                    this.invalidSummary = this.summarizeInvalid(combinedInvalid);
                    this.isFormValid = Object.keys(combinedInvalid).length === 0;
                    return this.isFormValid;
                },

                async save() {
                    if (this.isSaving) return;
                    const form = document.getElementById('health-safety-form');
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
                                for (const [k, v] of Object.entries(data.errors)) {
                                    const msg = Array.isArray(v) ? v[0] : String(v);
                                    if (k === 'file_upload') mapped.__form = msg;
                                    else mapped[k] = msg;
                                }
                                this.serverErrors = mapped;
                                this.errors = { ...this.errors, ...mapped };
                                Object.keys(mapped).forEach((k) => this.touchedFields.add(k));
                                this.isFormValid = false;
                                this.validateAll(false);
                            }
                            return;
                        }

                        if (data?.saved) {
                            Object.entries(data.saved).forEach(([field, path]) => {
                                this.data[field] = path;
                                if (path) {
                                    window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path } }));
                                }
                            });
                        }

                        if (data?.nextStep) {
                            window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'health_safety' } }));
                            window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: data.nextStep } }));
                        }
                    } finally {
                        this.setSaving(false);
                    }
                },

                init() {
                    this.isSaving = false;
                    this.isFormValid = false;
                    this.serverErrors = {};
                    const saveUrl = this.$el?.dataset?.saveUrl;
                    if (saveUrl) this._saveUrl = saveUrl;

                    this.$nextTick(() => this.validateAll(false));

                    window.__saveHealthSafetyAjax = () => this.save();

                    const stepChangedHandler = (e) => {
                        this.isSaving = false;
                        if (e.detail?.step === 'health_safety') {
                            this.$nextTick(() => this.validateAll(false));
                        }
                    };
                    window.addEventListener('step-changed', stepChangedHandler);
                    this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);

                    this.$nextTick(() => {
                        const form = document.getElementById('health-safety-form');
                        if (!form) return;

                        const markTouched = (target) => {
                            if (!target || !target.name) return;
                            if (target.name === 'first_aid_supplies_checklist[]') {
                                this.touchedFields.add('first_aid_supplies_checklist');
                                delete this.serverErrors.first_aid_supplies_checklist;
                                return;
                            }
                            if (target.name === 'fire_extinguisher_type[]') {
                                this.touchedFields.add('fire_extinguisher_type');
                                delete this.serverErrors.fire_extinguisher_type;
                                return;
                            }
                            if (target.name === 'medical_monitoring_tools[]') {
                                this.touchedFields.add('medical_monitoring_tools');
                                return;
                            }
                            this.touchedFields.add(target.name);
                            delete this.serverErrors[target.name];
                            delete this.serverErrors.__form;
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
