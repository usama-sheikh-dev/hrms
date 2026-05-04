/**
 * Alpine.data component for Biometric Attendance System step (Institute Registration).
 * Single form step: initial data from #biometric-attendance-system-initial, save URL from data-save-url.
 */

const DEFAULT_DATA = {
    biometric_system_installed: null,
    biometric_system_type: null,
    number_of_devices: null,
    device_location: [],
    staff_attendance_tracking: null,
    trainee_attendance_tracking: null,
    software_name: null,
    cloud_local: null,
    realtime_reporting: null,
    integration_with_management_system: null,
    biometric_device_photos: null,
    sample_attendance_report: null,
    system_installation_certificate: null,
    purchase_invoice: null,
    maintenance_contract: null,
    user_manual: null,
};

const LABELS = {
    biometric_system_installed: 'Biometric System Installed',
    biometric_system_type: 'Biometric System Type',
    number_of_devices: 'Number of Devices',
    device_location: 'Device Locations',
    staff_attendance_tracking: 'Staff Attendance Tracking',
    trainee_attendance_tracking: 'Trainee Attendance Tracking',
    cloud_local: 'Cloud-based/Local',
    realtime_reporting: 'Real-time Reporting',
    integration_with_management_system: 'Integration with Management System',
    biometric_device_photos: 'Biometric Device Photos',
    sample_attendance_report: 'Sample Attendance Report',
    system_installation_certificate: 'System Installation Certificate',
    purchase_invoice: 'Purchase Invoice',
};

export function registerBiometricAttendanceSystemStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('biometricAttendanceSystemStep', () => {
            const scriptEl = document.getElementById('biometric-attendance-system-initial');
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

                setSaving(v) { this.isSaving = v; },

                getBiometricScore() {
                    if (this.data.biometric_system_installed !== 'Yes') return 0;
                    const staffTracking = this.data.staff_attendance_tracking === 'Yes';
                    const traineeTracking = this.data.trainee_attendance_tracking === 'Yes';
                    if (staffTracking && traineeTracking) return 2;
                    return 0;
                },

                isBiometricRangeActive(range) {
                    const score = this.getBiometricScore();
                    if (range === 'both') return score === 2;
                    if (range === 'none') return score === 0;
                    return false;
                },

                getBiometricScoreBadgeClass() {
                    const score = this.getBiometricScore();
                    if (score >= 2) return 'border-success/30 bg-success/10 text-success';
                    return 'border-danger/30 bg-danger/10 text-danger';
                },

                getFileState(fieldName) {
                    const form = document.getElementById('biometric-attendance-system-form');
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

                validateAllDebounced() {
                    if (this._validationTimeout) clearTimeout(this._validationTimeout);
                    this._validationTimeout = setTimeout(() => this.validateAll(false), 300);
                },

                validateAll(strict = false) {
                    const nextInvalid = {};
                    const d = this.data || {};

                    if (!d.biometric_system_installed) {
                        nextInvalid.biometric_system_installed = 'Biometric System Installed is required.';
                    }

                    if (d.biometric_system_installed === 'Yes') {
                        if (!d.biometric_system_type) nextInvalid.biometric_system_type = 'Biometric System Type is required.';
                        const n = parseInt(d.number_of_devices || '', 10);
                        if (!d.number_of_devices) nextInvalid.number_of_devices = 'Number of Devices is required.';
                        else if (!Number.isFinite(n) || n < 1) nextInvalid.number_of_devices = 'Number of Devices must be at least 1.';

                        if (!d.staff_attendance_tracking) nextInvalid.staff_attendance_tracking = 'Staff Attendance Tracking is required.';
                        if (!d.trainee_attendance_tracking) nextInvalid.trainee_attendance_tracking = 'Trainee Attendance Tracking is required.';
                        if (!d.cloud_local) nextInvalid.cloud_local = 'Cloud-based/Local is required.';
                        if (!d.realtime_reporting) nextInvalid.realtime_reporting = 'Real-time Reporting is required.';
                        if (!d.integration_with_management_system) nextInvalid.integration_with_management_system = 'Integration with Management System is required.';

                        ['biometric_device_photos', 'sample_attendance_report', 'system_installation_certificate', 'purchase_invoice'].forEach((f) => {
                            const st = this.getFileState(f);
                            if (!st.hasSelected && !st.hasCurrent) nextInvalid[f] = `${f.replaceAll('_', ' ')} is required.`;
                        });
                    }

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
                    const form = document.getElementById('biometric-attendance-system-form');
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

                        if (data?.saved) {
                            Object.entries(data.saved).forEach(([field, path]) => {
                                this.data[field] = path;
                                if (path) {
                                    window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field, path } }));
                                }
                            });
                        }

                        if (data?.nextStep) {
                            window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'biometric_attendance_system' } }));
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

                    window.__saveBiometricAttendanceSystemAjax = () => this.save();

                    const stepChangedHandler = (e) => {
                        this.isSaving = false;
                        if (e.detail?.step === 'biometric_attendance_system') {
                            this.$nextTick(() => this.validateAll(false));
                        }
                    };
                    window.addEventListener('step-changed', stepChangedHandler);
                    this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);

                    this.$nextTick(() => {
                        const form = document.getElementById('biometric-attendance-system-form');
                        if (!form) return;

                        const markTouched = (target) => {
                            if (!target || !target.name) return;
                            if (target.name === 'device_location[]') {
                                this.touchedFields.add('device_location');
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
