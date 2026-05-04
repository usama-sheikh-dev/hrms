/**
 * Alpine.data component for CCTV System step (Institute Registration).
 * Single form step: initial data from #cctv-system-initial, save URL from data-save-url.
 * Supports serverErrors and errors.__form for upload errors.
 */

const DEFAULT_DATA = {
    cctv_system_installed: null,
    total_number_of_cameras: null,
    dvr_nvr_system: null,
    recording_capacity: null,
    recording_24_7: null,
    coverage_areas: [],
    classrooms_coverage: null,
    labs_coverage: null,
    entry_exit_coverage: null,
    parking_area_coverage: null,
    camera_specifications: null,
    dvr_nvr_photos: null,
    cctv_monitor_room_photo: null,
    cameras_at_entry_points: null,
    cameras_in_classrooms: null,
    cameras_in_labs: null,
    sample_camera_footage: null,
    installation_certificate: null,
    maintenance_contract: null,
};

const LABELS = {
    cctv_system_installed: 'CCTV System Installed',
    total_number_of_cameras: 'Total Number of Cameras',
    dvr_nvr_system: 'DVR/NVR System',
    recording_capacity: 'Recording Capacity',
    recording_24_7: '24/7 Recording',
    coverage_areas: 'Coverage Areas',
    classrooms_coverage: 'Classrooms Coverage',
    labs_coverage: 'Labs Coverage',
    entry_exit_coverage: 'Entry/Exit Coverage',
    parking_area_coverage: 'Parking Area Coverage',
    camera_specifications: 'Camera Specifications',
    dvr_nvr_photos: 'DVR/NVR Photos',
    cctv_monitor_room_photo: 'CCTV Monitor Room Photo',
    cameras_at_entry_points: 'Cameras at Entry Points',
    cameras_in_classrooms: 'Cameras in Classrooms',
    cameras_in_labs: 'Cameras in Labs',
    sample_camera_footage: 'Sample Camera Footage',
    installation_certificate: 'Installation Certificate',
};

export function registerCctvSystemStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('stepCctvSystem', () => {
            const scriptEl = document.getElementById('cctv-system-initial');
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

                getCctvScore() {
                    if (this.data.cctv_system_installed !== 'Yes') return 0;

                    const classroomsCoverage = this.data.classrooms_coverage === 'Yes' || (Array.isArray(this.data.coverage_areas) && this.data.coverage_areas.includes('Classrooms'));
                    const labsCoverage = this.data.labs_coverage === 'Yes' || (Array.isArray(this.data.coverage_areas) && this.data.coverage_areas.includes('Labs'));
                    const entryExitCoverage = this.data.entry_exit_coverage === 'Yes' || (Array.isArray(this.data.coverage_areas) && this.data.coverage_areas.includes('Entry/Exit'));
                    const parkingCoverage = this.data.parking_area_coverage === 'Yes' || (Array.isArray(this.data.coverage_areas) && this.data.coverage_areas.includes('Parking'));
                    const recording24_7 = this.data.recording_24_7 === 'Yes';
                    const recordingCapacity = String(this.data.recording_capacity || '').trim();
                    const digits = recordingCapacity.replace(/[^0-9]/g, '');
                    const capacityDays = digits ? parseInt(digits, 10) : 0;

                    if (classroomsCoverage && labsCoverage && entryExitCoverage && parkingCoverage && recording24_7 && capacityDays >= 90) return 3;
                    if (classroomsCoverage && entryExitCoverage && capacityDays >= 60) return 2;
                    if (classroomsCoverage && capacityDays >= 30) return 1;
                    return 0;
                },

                isCctvRangeActive(range) {
                    const score = this.getCctvScore();
                    if (range === 'full') return score === 3;
                    if (range === 'partial') return score === 2;
                    if (range === 'limited') return score === 1;
                    if (range === 'none') return score === 0;
                    return false;
                },

                getCctvScoreBadgeClass() {
                    const score = this.getCctvScore();
                    if (score >= 3) return 'border-success/30 bg-success/10 text-success';
                    if (score >= 2) return 'border-warning/30 bg-warning/10 text-warning';
                    if (score >= 1) return 'border-warning/30 bg-warning/10 text-warning';
                    return 'border-danger/30 bg-danger/10 text-danger';
                },

                getFileState(fieldName) {
                    const form = document.getElementById('cctv-system-form');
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

                    if (!d.cctv_system_installed) nextInvalid.cctv_system_installed = 'CCTV System Installed is required.';

                    if (d.cctv_system_installed === 'Yes') {
                        const cams = parseInt(d.total_number_of_cameras || '', 10);
                        if (!d.total_number_of_cameras) nextInvalid.total_number_of_cameras = 'Total Number of Cameras is required.';
                        else if (!Number.isFinite(cams) || cams < 4) nextInvalid.total_number_of_cameras = 'Total Number of Cameras must be at least 4.';

                        if (!d.dvr_nvr_system) nextInvalid.dvr_nvr_system = 'DVR/NVR System is required.';
                        if (!d.recording_capacity) nextInvalid.recording_capacity = 'Recording Capacity is required.';
                        if (!d.recording_24_7) nextInvalid.recording_24_7 = '24/7 Recording is required.';

                        if (!Array.isArray(d.coverage_areas) || d.coverage_areas.length < 1) {
                            nextInvalid.coverage_areas = 'Coverage Areas is required.';
                        }

                        if (!d.classrooms_coverage) nextInvalid.classrooms_coverage = 'Classrooms Coverage is required.';
                        if (!d.labs_coverage) nextInvalid.labs_coverage = 'Labs Coverage is required.';
                        if (!d.entry_exit_coverage) nextInvalid.entry_exit_coverage = 'Entry/Exit Coverage is required.';
                        if (!d.parking_area_coverage) nextInvalid.parking_area_coverage = 'Parking Area Coverage is required.';

                        if (d.camera_specifications && String(d.camera_specifications).length > 1000) {
                            nextInvalid.camera_specifications = 'Camera Specifications must be at most 1000 characters.';
                        }

                        const requiredFiles = [
                            'dvr_nvr_photos',
                            'cctv_monitor_room_photo',
                            'cameras_at_entry_points',
                            'cameras_in_classrooms',
                            'cameras_in_labs',
                            'sample_camera_footage',
                            'installation_certificate',
                        ];
                        requiredFiles.forEach((f) => {
                            const st = this.getFileState(f);
                            if (!st.hasSelected && !st.hasCurrent) nextInvalid[f] = `${f.replaceAll('_', ' ')} is required.`;
                        });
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
                    const form = document.getElementById('cctv-system-form');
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
                            window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'cctv_system' } }));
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

                    window.__saveCctvSystemAjax = () => this.save();

                    const stepChangedHandler = (e) => {
                        this.isSaving = false;
                        if (e.detail?.step === 'cctv_system') {
                            this.$nextTick(() => this.validateAll(false));
                        }
                    };
                    window.addEventListener('step-changed', stepChangedHandler);
                    this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);

                    this.$nextTick(() => {
                        const form = document.getElementById('cctv-system-form');
                        if (!form) return;

                        const markTouched = (target) => {
                            if (!target || !target.name) return;
                            if (target.name === 'coverage_areas[]') {
                                this.touchedFields.add('coverage_areas');
                                delete this.serverErrors.coverage_areas;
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
