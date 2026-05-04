/**
 * Alpine.data component for PWD Accessibility & General Facility step (Institute Registration).
 * Initial data from #pwd-accessibility-general-facility-initial, save URL from data-save-url.
 */

const REQUIRED_BASE = [
    'ramp_available', 'wheelchair_available', 'pwd_toilet_available', 'total_washrooms',
    'separate_male_female_washrooms', 'washroom_cleanliness', 'industry_linkage_mou',
    'job_placement_services', 'sports_facilities', 'hostel_facility', 'transport_facility',
    'library_available', 'feedback_mechanism', 'digital_literacy_programs', 'computer_lab_for_it',
    'environmental_sustainability', 'parking_area_available', 'staff_room_available', 'clean_drinking_water',
];

const DEFAULT_DATA = {
    ramp_available: null, ramp_photo: null, ramp_specifications: null,
    wheelchair_available: null, number_of_wheelchairs: null, wheelchair_photo: null,
    pwd_toilet_available: null, pwd_toilet_photo: null, elevator_lift_for_pwd: null, pwd_designated_parking: null,
    total_washrooms: null, washrooms_photos: null, separate_male_female_washrooms: null, washroom_cleanliness: null,
    industry_linkage_mou: null, mou_documents: null, job_placement_services: null, placement_cell_details: null,
    placement_records: null, sports_facilities: null, sports_facilities_details: null, sports_area_photos: null,
    hostel_facility: null, hostel_capacity: null, hostel_photos: null, transport_facility: null,
    number_of_vehicles: null, vehicle_registration_documents: null, transport_routes: null,
    library_available: null, library_type: [], number_of_books: null, library_photo: null, library_catalog: null,
    feedback_mechanism: null, feedback_form_sample: null, digital_literacy_programs: null, computer_lab_for_it: null,
    number_of_computers: null, it_lab_photo: null, environmental_sustainability: null,
    sustainability_initiatives: [], sustainability_evidence: null, parking_area_available: null,
    parking_capacity: null, parking_area_photo: null, staff_room_available: null, staff_room_photo: null,
    clean_drinking_water: null, water_source: null, water_facility_photo: null,
};

const LABELS = {
    ramp_available: 'Ramp Available', ramp_photo: 'Ramp Photo', ramp_specifications: 'Ramp Specifications',
    wheelchair_available: 'Wheelchair Available', number_of_wheelchairs: 'Number of Wheelchairs', wheelchair_photo: 'Wheelchair Photo',
    pwd_toilet_available: 'PWD Toilet Available', pwd_toilet_photo: 'PWD Toilet Photo',
    total_washrooms: 'Total Washrooms', washrooms_photos: 'Washrooms Photos',
    separate_male_female_washrooms: 'Separate Male/Female Washrooms', washroom_cleanliness: 'Washroom Cleanliness',
    industry_linkage_mou: 'Industry Linkage MOU', mou_documents: 'MOU Documents',
    job_placement_services: 'Job Placement Services', placement_cell_details: 'Placement Cell Details', placement_records: 'Placement Records',
    sports_facilities: 'Sports Facilities', sports_facilities_details: 'Sports Facilities Details', sports_area_photos: 'Sports Area Photos',
    hostel_facility: 'Hostel Facility', hostel_capacity: 'Hostel Capacity', hostel_photos: 'Hostel Photos',
    transport_facility: 'Transport Facility', number_of_vehicles: 'Number of Vehicles', transport_routes: 'Transport Routes',
    vehicle_registration_documents: 'Vehicle Registration Documents', library_available: 'Library Available',
    library_type: 'Library Type', number_of_books: 'Number of Books', library_photo: 'Library Photo', library_catalog: 'Library Catalog',
    feedback_mechanism: 'Feedback Mechanism', feedback_form_sample: 'Feedback Form Sample',
    digital_literacy_programs: 'Digital Literacy Programs', computer_lab_for_it: 'Computer Lab for IT',
    number_of_computers: 'Number of Computers', it_lab_photo: 'IT Lab Photo',
    environmental_sustainability: 'Environmental Sustainability', sustainability_evidence: 'Sustainability Evidence',
    parking_area_available: 'Parking Area Available', parking_capacity: 'Parking Capacity', parking_area_photo: 'Parking Area Photo',
    staff_room_available: 'Staff Room Available', staff_room_photo: 'Staff Room Photo',
    clean_drinking_water: 'Clean Drinking Water', water_source: 'Water Source', water_facility_photo: 'Water Facility Photo',
};

function normalizeName(name) {
    if (!name) return null;
    return name.endsWith('[]') ? name.slice(0, -2) : name;
}

export function registerPwdAccessibilityGeneralFacilityStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('pwdAccessibilityGeneralFacilityStep', () => {
            const scriptEl = document.getElementById('pwd-accessibility-general-facility-initial');
            let initial = { ...DEFAULT_DATA };
            if (scriptEl?.textContent?.trim()) {
                try {
                    const parsed = JSON.parse(scriptEl.textContent);
                    if (parsed && typeof parsed === 'object') {
                        initial = { ...DEFAULT_DATA, ...parsed };
                    }
                } catch (_) {}
            }

            return {
                data: JSON.parse(JSON.stringify(initial)),
                isSaving: false,
                isFormValid: false,
                errors: {},
                serverErrors: {},
                touchedFields: new Set(),
                invalidSummary: [],
                _validationTimeout: null,
                _formListenerCleanup: null,
                _stepChangedHandler: null,
                _saveUrl: '',

                getPwdScore() {
                    const hasRamp = this.data.ramp_available === 'Yes';
                    const hasWheelchair = this.data.wheelchair_available === 'Yes';
                    const hasPwdToilet = this.data.pwd_toilet_available === 'Yes';
                    if (hasRamp && hasWheelchair && hasPwdToilet) return 2;
                    if (hasRamp && hasWheelchair) return 1;
                    return 0;
                },

                isPwdRangeActive(range) {
                    const score = this.getPwdScore();
                    if (range === 'all') return score === 2;
                    if (range === 'ramp_wheelchair') return score === 1;
                    if (range === 'none') return score === 0;
                    return false;
                },

                getPwdScoreBadgeClass() {
                    const score = this.getPwdScore();
                    if (score >= 2) return 'border-success/30 bg-success/10 text-success';
                    if (score >= 1) return 'border-warning/30 bg-warning/10 text-warning';
                    return 'border-danger/30 bg-danger/10 text-danger';
                },

                getWashroomsScore() {
                    const count = parseInt(this.data.total_washrooms || 0, 10);
                    if (count >= 5) return 5;
                    if (count >= 2) return 3;
                    if (count === 1) return 1;
                    return 0;
                },

                isWashroomsRangeActive(min, max) {
                    const count = parseInt(this.data.total_washrooms || 0, 10);
                    if (max === null || typeof max === 'undefined') return count >= min;
                    return count >= min && count <= max;
                },

                getWashroomsScoreBadgeClass() {
                    const score = this.getWashroomsScore();
                    if (score >= 5) return 'border-success/30 bg-success/10 text-success';
                    if (score >= 3) return 'border-warning/30 bg-warning/10 text-warning';
                    if (score >= 1) return 'border-warning/30 bg-warning/10 text-warning';
                    return 'border-danger/30 bg-danger/10 text-danger';
                },

                getFileState(name) {
                    const form = document.getElementById('pwd-accessibility-general-facility-form');
                    if (!form) return { hasSelected: false, hasCurrent: false };
                    const el = form.querySelector(`input[type="file"][name="${name}"]`);
                    const hasSelected = !!(el && el.files && el.files.length > 0);
                    const hasCurrent = typeof this.data[name] === 'string' && this.data[name].trim() !== '';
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

                queueValidation() {
                    if (this._validationTimeout) clearTimeout(this._validationTimeout);
                    this._validationTimeout = setTimeout(() => this.validateAll(false), 200);
                },

                validateAll(markAllTouched = false) {
                    const nextErrors = {};
                    if (markAllTouched) REQUIRED_BASE.forEach((k) => this.touchedFields.add(k));

                    const val = (k) => (this.data[k] ?? '').toString().trim();
                    const num = (k) => Number(this.data[k] ?? 0);
                    const hasFile = (k) => { const s = this.getFileState(k); return s.hasSelected || s.hasCurrent; };

                    for (const key of REQUIRED_BASE) {
                        if (!val(key)) nextErrors[key] = 'This field is required.';
                    }
                    if (val('total_washrooms') && num('total_washrooms') < 2) nextErrors.total_washrooms = 'Minimum 2 washrooms required.';

                    if (!hasFile('washrooms_photos')) nextErrors.washrooms_photos = 'Washrooms photos are required.';
                    if (val('ramp_available') === 'Yes' && !hasFile('ramp_photo')) nextErrors.ramp_photo = 'Ramp photo is required.';
                    if (val('wheelchair_available') === 'Yes') {
                        if (!val('number_of_wheelchairs') || num('number_of_wheelchairs') < 1) nextErrors.number_of_wheelchairs = 'Minimum 1 wheelchair required.';
                        if (!hasFile('wheelchair_photo')) nextErrors.wheelchair_photo = 'Wheelchair photo is required.';
                    }
                    if (val('pwd_toilet_available') === 'Yes' && !hasFile('pwd_toilet_photo')) nextErrors.pwd_toilet_photo = 'PWD toilet photo is required.';
                    if (val('industry_linkage_mou') === 'Yes' && !hasFile('mou_documents')) nextErrors.mou_documents = 'MOU documents are required.';
                    if (val('job_placement_services') === 'Yes') {
                        if (!val('placement_cell_details')) nextErrors.placement_cell_details = 'Placement cell details are required.';
                        if (!hasFile('placement_records')) nextErrors.placement_records = 'Placement records are required.';
                    }
                    if (val('sports_facilities') === 'Yes') {
                        if (!val('sports_facilities_details')) nextErrors.sports_facilities_details = 'Sports facilities details are required.';
                        if (!hasFile('sports_area_photos')) nextErrors.sports_area_photos = 'Sports area photos are required.';
                    }
                    if (val('hostel_facility') === 'Yes') {
                        if (!val('hostel_capacity') || num('hostel_capacity') < 10) nextErrors.hostel_capacity = 'Minimum hostel capacity is 10.';
                        if (!hasFile('hostel_photos')) nextErrors.hostel_photos = 'Hostel photos are required.';
                    }
                    if (val('transport_facility') === 'Yes') {
                        if (!val('number_of_vehicles') || num('number_of_vehicles') < 1) nextErrors.number_of_vehicles = 'Minimum 1 vehicle required.';
                        if (!val('transport_routes')) nextErrors.transport_routes = 'Transport routes are required.';
                        if (!hasFile('vehicle_registration_documents')) nextErrors.vehicle_registration_documents = 'Vehicle registration documents are required.';
                    }
                    if (val('library_available') === 'Yes') {
                        const lib = Array.isArray(this.data.library_type) ? this.data.library_type : [];
                        if (lib.length < 1) nextErrors.library_type = 'Select at least one library type.';
                        if (!val('number_of_books') || num('number_of_books') < 100) nextErrors.number_of_books = 'Minimum 100 books required.';
                        if (!hasFile('library_photo')) nextErrors.library_photo = 'Library photo is required.';
                        if (!hasFile('library_catalog')) nextErrors.library_catalog = 'Library catalog is required.';
                    }
                    if (val('feedback_mechanism') === 'Yes' && !hasFile('feedback_form_sample')) nextErrors.feedback_form_sample = 'Feedback form sample is required.';
                    if (val('computer_lab_for_it') === 'Yes') {
                        if (!val('number_of_computers') || num('number_of_computers') < 1) nextErrors.number_of_computers = 'Minimum 1 computer required.';
                        if (!hasFile('it_lab_photo')) nextErrors.it_lab_photo = 'IT lab photo is required.';
                    }
                    if (val('environmental_sustainability') === 'Yes' && !hasFile('sustainability_evidence')) nextErrors.sustainability_evidence = 'Sustainability evidence is required.';
                    if (val('parking_area_available') === 'Yes') {
                        if (!val('parking_capacity') || num('parking_capacity') < 1) nextErrors.parking_capacity = 'Minimum 1 vehicle capacity required.';
                        if (!hasFile('parking_area_photo')) nextErrors.parking_area_photo = 'Parking area photo is required.';
                    }
                    if (val('staff_room_available') === 'Yes' && !hasFile('staff_room_photo')) nextErrors.staff_room_photo = 'Staff room photo is required.';
                    if (val('clean_drinking_water') === 'Yes') {
                        if (!val('water_source')) nextErrors.water_source = 'Water source is required.';
                        if (!hasFile('water_facility_photo')) nextErrors.water_facility_photo = 'Water facility photo is required.';
                    }

                    const merged = { ...nextErrors, ...this.serverErrors };
                    const filtered = {};
                    for (const [k, msg] of Object.entries(merged)) {
                        if (markAllTouched || this.touchedFields.has(k)) filtered[k] = msg;
                    }
                    this.errors = filtered;
                    this.invalidSummary = this.summarizeInvalid(merged);
                    this.isFormValid = Object.keys(merged).length === 0;
                    return this.isFormValid;
                },

                async save() {
                    if (this.isSaving) return;
                    const ok = this.validateAll(true);
                    if (!ok) return;

                    const form = document.getElementById('pwd-accessibility-general-facility-form');
                    if (!form) return;
                    const url = this._saveUrl || form.closest('[data-save-url]')?.dataset?.saveUrl;
                    if (!url) return;

                    this.isSaving = true;
                    this.serverErrors = {};
                    this.errors = {};

                    try {
                        const formData = new FormData(form);
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: formData,
                        });
                        const payload = await res.json().catch(() => ({}));

                        if (!res.ok) {
                            if (res.status === 422 && payload?.errors) {
                                const flat = {};
                                Object.entries(payload.errors).forEach(([k, v]) => {
                                    flat[k] = Array.isArray(v) ? (v[0] || 'Invalid value') : (v || 'Invalid value');
                                });
                                this.serverErrors = flat;
                            } else {
                                this.serverErrors = { __form: payload?.message || 'Save failed. Please try again.' };
                            }
                            this.validateAll(true);
                            this.isSaving = false;
                            return;
                        }

                        const saved = payload?.saved || {};
                        Object.entries(saved).forEach(([k, v]) => {
                            if (typeof v === 'string' && v) {
                                this.data[k] = v;
                                window.dispatchEvent(new CustomEvent('institute-registration-file-saved', { detail: { field: k, path: v } }));
                            }
                        });
                        this.isSaving = false;
                        const nextStep = payload?.nextStep || null;
                        if (nextStep) {
                            window.dispatchEvent(new CustomEvent('institute-registration-step-completed', { detail: { step: 'pwd_accessibility_general_facility' } }));
                            window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: nextStep } }));
                        }
                    } catch (e) {
                        this.isSaving = false;
                        this.serverErrors = { __form: 'Network error. Please try again.' };
                        this.validateAll(true);
                    }
                },

                init() {
                    this._saveUrl = this.$el?.dataset?.saveUrl || '';
                    this.validateAll(false);
                    window.__savePwdAccessibilityGeneralFacilityAjax = () => this.save();

                    this._stepChangedHandler = (e) => {
                        if (e?.detail?.step === 'pwd_accessibility_general_facility') {
                            this.isSaving = false;
                            this.validateAll(false);
                        }
                    };
                    window.addEventListener('step-changed', this._stepChangedHandler);

                    const form = document.getElementById('pwd-accessibility-general-facility-form');
                    if (form) {
                        const onAny = (evt) => {
                            const name = normalizeName(evt?.target?.name);
                            if (name) {
                                this.touchedFields.add(name);
                                if (this.serverErrors[name]) delete this.serverErrors[name];
                            }
                            this.queueValidation();
                        };
                        form.addEventListener('input', onAny, true);
                        form.addEventListener('change', onAny, true);
                        form.addEventListener('blur', onAny, true);
                        this._formListenerCleanup = () => {
                            form.removeEventListener('input', onAny, true);
                            form.removeEventListener('change', onAny, true);
                            form.removeEventListener('blur', onAny, true);
                        };
                    }

                    this.$watch(() => JSON.stringify(this.data), () => this.queueValidation());
                },

                destroy() {
                    if (this._validationTimeout) clearTimeout(this._validationTimeout);
                    if (this._formListenerCleanup) this._formListenerCleanup();
                    if (this._stepChangedHandler) window.removeEventListener('step-changed', this._stepChangedHandler);
                    if (window.__savePwdAccessibilityGeneralFacilityAjax) delete window.__savePwdAccessibilityGeneralFacilityAjax;
                },

                $destroy() {
                    this.destroy();
                },
            };
        });
    });
}
