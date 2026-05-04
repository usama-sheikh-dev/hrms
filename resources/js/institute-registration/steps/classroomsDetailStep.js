/**
 * Alpine.data component for Classrooms Details step (Institute Registration).
 * Registered globally via alpine:init. Loads/saves classrooms via API.
 * Reads tradeOptions from script#classrooms-detail-initial and base URL from data-classrooms-base-url.
 */

function emptyClassroom() {
    return {
        id: null,
        classroom_number: null,
        classroom_floor: null,
        assigned_trade_id: null,
        seating_capacity: null,
        length_ft: null,
        width_ft: null,
        ventilation_type: null,
        lighting_type: null,
        furniture_condition: null,
        board_type: null,
        projector_available: null,
        desks_chairs_count: null,
        front_view_photo: null,
        side_view_photo: null,
        board_view_photo: null,
    };
}

export function registerClassroomsDetailStep() {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('classroomsDetailStep', () => {
            const jsonEl = document.getElementById('classrooms-detail-initial');
            let tradeOptions = [];
            let hasAssignedQualifications = false;
            try {
                if (jsonEl && jsonEl.textContent) {
                    const parsed = JSON.parse(jsonEl.textContent);
                    tradeOptions = Array.isArray(parsed?.tradeOptions) ? parsed.tradeOptions : [];
                    hasAssignedQualifications = !!parsed?.hasAssignedQualifications;
                }
            } catch (_) {}

            return {
                hasAssignedQualifications,
                isSaving: false,
                isFormValid: false,
                errors: {},
                serverErrors: {},
                touchedFields: new Set(),
                invalidSummary: [],
                _validationTimeout: null,
                _formListenerCleanup: null,
                savedClassrooms: [],
                editingClassroom: null,
                _cleanup: null,
                _classroomsBaseUrl: '',

                setError(field, message) {
                    if (message) this.errors[field] = message;
                    else delete this.errors[field];
                },

                getForm() {
                    return document.getElementById('classroom-editor-form');
                },

                getValue(name) {
                    const form = this.getForm();
                    if (!form) return '';
                    const el = form.querySelector(`[name="${name}"]`);
                    return el ? String(el.value ?? '').trim() : '';
                },

                getFileState(name) {
                    const form = this.getForm();
                    if (!form) return { hasSelected: false, hasCurrent: false };
                    const el = form.querySelector(`input[type="file"][name="${name}"]`);
                    const hasSelected = !!(el?.files?.length);
                    const hasCurrent = !!(this.editingClassroom?.[name]);
                    return { hasSelected, hasCurrent };
                },

                shouldValidate(field) {
                    if (this.touchedFields?.has(field)) return true;
                    const v = this.getValue(field);
                    if (v?.trim()) return true;
                    const fileFields = ['front_view_photo', 'side_view_photo', 'board_view_photo'];
                    if (fileFields.includes(field)) {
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

                    const requiredNumber = (field, label, { min = null, max = null } = {}) => {
                        const raw = val(field);
                        const n = Number(raw);
                        if (!raw) {
                            allErrors[field] = `${label} is required.`;
                            if (shouldShow(field)) nextErrors[field] = allErrors[field];
                            return;
                        }
                        if (Number.isNaN(n)) {
                            allErrors[field] = `${label} must be a number.`;
                            if (shouldShow(field)) nextErrors[field] = allErrors[field];
                            return;
                        }
                        if (min !== null && n < min) {
                            allErrors[field] = `${label} must be at least ${min}.`;
                            if (shouldShow(field)) nextErrors[field] = allErrors[field];
                            return;
                        }
                        if (max !== null && n > max) {
                            allErrors[field] = `${label} must be at most ${max}.`;
                            if (shouldShow(field)) nextErrors[field] = allErrors[field];
                        }
                    };

                    requiredText('classroom_number', 'Classroom Number', (v, setErr) => {
                        if (v.length > 20) setErr('Classroom Number must not exceed 20 characters.');
                    });
                    requiredSelect('classroom_floor', 'Classroom Floor');
                    requiredSelect('assigned_trade_id', 'Assigned Trade / Course');
                    requiredNumber('seating_capacity', 'Seating Capacity', { min: 10, max: 40 });
                    requiredNumber('length_ft', 'Length (ft)', { min: 10 });
                    requiredNumber('width_ft', 'Width (ft)', { min: 10 });
                    requiredSelect('ventilation_type', 'Ventilation Type');
                    requiredSelect('lighting_type', 'Lighting Type');
                    requiredSelect('furniture_condition', 'Furniture Condition');
                    requiredSelect('board_type', 'Whiteboard / Blackboard');
                    requiredSelect('projector_available', 'Projector Available');
                    requiredNumber('desks_chairs_count', 'Number of Desks / Chairs', { min: 10 });

                    const requiredFiles = [
                        ['front_view_photo', 'Classroom Front View Photo'],
                        ['side_view_photo', 'Classroom Side View Photo'],
                        ['board_view_photo', 'Classroom Board View Photo'],
                    ];
                    requiredFiles.forEach(([field, label]) => {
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
                        if (strict || this.touchedFields.has(k) || this.serverErrors[k] || this.shouldValidate(k)) visible[k] = msg;
                    });
                    this.errors = visible;

                    const allMerged = { ...allErrors, ...this.serverErrors };
                    const keys = Object.keys(allMerged).filter((k) => k !== '__form');
                    this.isFormValid = keys.length === 0 && !allMerged.__form;
                    this.invalidSummary = (typeof summarizeInvalid === 'function') ? summarizeInvalid(allMerged) : [];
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

                    const inputHandler = (e) => { markTouched(e.target); this.validateAllDebounced(); };
                    const changeHandler = (e) => { markTouched(e.target); this.validateAllDebounced(); };
                    const blurHandler = (e) => { markTouched(e.target); this.validateAll(false); };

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

                getClassroomsScore() {
                    const count = Array.isArray(this.savedClassrooms) ? this.savedClassrooms.length : 0;
                    if (count >= 10) return 8;
                    if (count >= 5) return 6;
                    if (count >= 2) return 3;
                    return 0;
                },

                isClassroomsRangeActive(min, max) {
                    const count = Array.isArray(this.savedClassrooms) ? this.savedClassrooms.length : 0;
                    if (max === null || typeof max === 'undefined') return count >= min;
                    return count >= min && count <= max;
                },

                getClassroomsScoreBadgeClass() {
                    const score = this.getClassroomsScore();
                    if (score >= 8) return 'border-success/30 bg-success/10 text-success';
                    if (score >= 6) return 'border-warning/30 bg-warning/10 text-warning';
                    if (score >= 3) return 'border-warning/30 bg-warning/10 text-warning';
                    return 'border-danger/30 bg-danger/10 text-danger';
                },

                getTradeName(tradeId) {
                    if (!tradeId || !Array.isArray(tradeOptions)) return 'N/A';
                    const trade = tradeOptions.find((t) => t.id == tradeId);
                    return trade ? trade.name : 'N/A';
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

                async loadClassrooms() {
                    if (!this._classroomsBaseUrl) return;
                    try {
                        const response = await fetch(this._classroomsBaseUrl, {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                Accept: 'application/json',
                            },
                        });

                        const data = await this._parseResponseBody(response);

                        if (!response.ok) {
                            if (response.status === 401 || response.status === 419) {
                                alert('Your session has expired. Please refresh the page and try again.');
                            }
                            return;
                        }

                        if (data?.ok && Array.isArray(data.classrooms)) {
                            this.savedClassrooms = data.classrooms;
                        }
                    } catch (error) {
                        console.error('Failed to load classrooms:', error);
                    }
                },

                startNewClassroom() {
                    if (!this.hasAssignedQualifications) {
                        this._notify(
                            'danger',
                            'Qualification required',
                            'Complete and save the Firm Registration step and select at least one qualification (trade) before adding classrooms.',
                        );
                        return;
                    }
                    this.editingClassroom = emptyClassroom();
                    this.errors = {};
                    this.serverErrors = {};
                    this.touchedFields = new Set();
                    this.isFormValid = false;
                    this.invalidSummary = [];
                    this.$nextTick(() => this._setupEditorListeners());
                },

                editClassroom(classroom) {
                    this.editingClassroom = JSON.parse(JSON.stringify(classroom));
                    this.errors = {};
                    this.serverErrors = {};
                    this.touchedFields = new Set();
                    this.isFormValid = false;
                    this.invalidSummary = [];
                    this.$nextTick(() => this._setupEditorListeners());
                },

                cancelEdit() {
                    this.editingClassroom = null;
                    this.errors = {};
                    this.serverErrors = {};
                    this.touchedFields = new Set();
                    this.isFormValid = false;
                    this.invalidSummary = [];
                    this._teardownEditorListeners();
                },

                async saveClassroom() {
                    if (this.isSaving) return;
                    this.serverErrors = {};
                    const isCreate = !this.editingClassroom?.id;
                    if (isCreate && !this.hasAssignedQualifications) {
                        this._notify(
                            'danger',
                            'Qualification required',
                            'Complete and save the Firm Registration step and select at least one qualification (trade) before adding classrooms.',
                        );
                        return;
                    }
                    if (!this.validateAll(true)) return;

                    this.isSaving = true;
                    this.errors = {};

                    try {
                        const form = document.getElementById('classroom-editor-form');
                        if (!form) {
                            this.isSaving = false;
                            return;
                        }

                        const formData = new FormData(form);
                        const isUpdate = this.editingClassroom && this.editingClassroom.id;
                        const url = isUpdate
                            ? `${this._classroomsBaseUrl}/${this.editingClassroom.id}`
                            : this._classroomsBaseUrl;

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

                        if (data.ok && data.classroom) {
                            if (isUpdate) {
                                const index = this.savedClassrooms.findIndex((c) => c.id === data.classroom.id);
                                if (index !== -1) {
                                    this.savedClassrooms[index] = data.classroom;
                                } else {
                                    await this.loadClassrooms();
                                }
                            } else {
                                this.savedClassrooms.push(data.classroom);
                            }
                        } else {
                            await this.loadClassrooms();
                        }

                        this.editingClassroom = null;
                        this.errors = {};
                        this.serverErrors = {};
                        this.touchedFields = new Set();
                        this.isFormValid = false;
                        this.invalidSummary = [];
                        this._teardownEditorListeners();

                        if (window.showCustomToaster) {
                            window.showCustomToaster({
                                type: 'success',
                                title: 'Success',
                                message: isUpdate ? 'Classroom updated successfully.' : 'Classroom saved successfully.',
                            });
                        }
                    } catch (error) {
                        console.error('Save error:', error);
                        this._notify('danger', 'Error', 'An error occurred while saving. Please try again.');
                    } finally {
                        this.isSaving = false;
                    }
                },

                deleteClassroom(id) {
                    return new Promise((resolve) => {
                        const confirmId = 'delete-classroom-' + id + '-' + Date.now();

                        const handleResult = (e) => {
                            if (e.detail.id === confirmId) {
                                window.removeEventListener('confirmation-modal:result', handleResult);
                                if (e.detail.accepted) {
                                    this._performDelete(id).then(() => resolve());
                                } else {
                                    resolve();
                                }
                            }
                        };

                        window.addEventListener('confirmation-modal:result', handleResult);

                        window.dispatchEvent(
                            new CustomEvent('confirmation-modal:open', {
                                detail: {
                                    id: confirmId,
                                    title: 'Delete Classroom',
                                    message: 'Are you sure you want to delete this classroom? This action cannot be undone.',
                                    acceptText: 'Delete',
                                    cancelText: 'Cancel',
                                    variant: 'danger',
                                },
                            })
                        );
                    });
                },

                async _performDelete(id) {
                    try {
                        const url = `${this._classroomsBaseUrl}/${id}`;

                        const csrfToken =
                            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                            document.getElementById('classroom-editor-form')?.querySelector('input[name="_token"]')?.value ||
                            null;

                        if (!csrfToken) {
                            this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                            return;
                        }

                        const response = await fetch(url, {
                            method: 'DELETE',
                            credentials: 'same-origin',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        });

                        const data = await this._parseResponseBody(response);

                        if (!response.ok) {
                            if (response.status === 401 || response.status === 419) {
                                this._notify('danger', 'Session expired', 'Please refresh the page and try again.');
                                return;
                            }

                            const msg =
                                typeof data?.message === 'string' && !data.message.includes('<html')
                                    ? data.message
                                    : 'An error occurred while deleting. Please try again.';

                            this._notify('danger', 'Delete failed', msg);
                            return;
                        }

                        this.savedClassrooms = this.savedClassrooms.filter((c) => c.id !== id);
                        await this.loadClassrooms();

                        this._notify('success', 'Success', 'Classroom deleted successfully.');
                    } catch (error) {
                        console.error('Delete error:', error);
                        this._notify('danger', 'Delete failed', 'An error occurred while deleting. Please try again.');
                    }
                },

                proceedNext() {
                    if (Array.isArray(this.savedClassrooms) && this.savedClassrooms.length > 0) {
                        window.dispatchEvent(
                            new CustomEvent('institute-registration-step-completed', {
                                detail: { step: 'classrooms_details' },
                            })
                        );
                    }

                    window.dispatchEvent(
                        new CustomEvent('step-changed', {
                            detail: { step: 'labs_workshop_details' },
                        })
                    );
                },

                async init() {
                    this.isSaving = false;
                    this.editingClassroom = null;
                    this.errors = {};
                    this.serverErrors = {};
                    this.touchedFields = new Set();
                    this.isFormValid = false;
                    this.invalidSummary = [];

                    const baseUrl = this.$el?.dataset?.classroomsBaseUrl;
                    if (baseUrl) this._classroomsBaseUrl = baseUrl.replace(/\/+$/, '');

                    await this.loadClassrooms();

                    this.$watch('editingClassroom', (val) => {
                        if (val) this.$nextTick(() => this._setupEditorListeners());
                        else this._teardownEditorListeners();
                    });

                    const stepChangedHandler = (e) => {
                        this.isSaving = false;
                        if (e?.detail?.step === 'classrooms_details') {
                            this.$nextTick(() => this.loadClassrooms());
                        }
                    };
                    window.addEventListener('step-changed', stepChangedHandler);
                    this._cleanup = () => window.removeEventListener('step-changed', stepChangedHandler);
                },

                $destroy() {
                    if (this._cleanup) this._cleanup();
                    this._teardownEditorListeners();
                },
            };
        });
    });
}
