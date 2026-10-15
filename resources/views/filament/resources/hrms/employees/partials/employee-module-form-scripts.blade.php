{{-- Shared Alpine helpers for employee module forms (Edit accordion + dedicated module page). --}}
<script>
    /**
     * Whether a posting cascade level slot is currently shown (skipRender toggles display).
     */
    window.hrmsPostingLevelSlotVisible = window.hrmsPostingLevelSlotVisible || function hrmsPostingLevelSlotVisible(formEl, level) {
        if (! formEl || ! level) {
            return false;
        }
        const root = formEl.querySelector('[data-hrms-posting-cascade-root]') || formEl;
        const slot = root.querySelector('[data-hrms-posting-level="' + level + '"]');
        if (! slot) {
            return false;
        }
        if (slot.style.display === 'none') {
            return false;
        }
        const orgWrap = slot.closest('[data-hrms-posting-org-fields]');
        if (orgWrap && orgWrap.style.display === 'none') {
            return false;
        }
        try {
            const style = window.getComputedStyle(slot);
            if (style.display === 'none' || style.visibility === 'hidden') {
                return false;
            }
        } catch (_) {}
        return true;
    };

    window.hrmsEmployeeEditIsFieldRequired = window.hrmsEmployeeEditIsFieldRequired || function hrmsEmployeeEditIsFieldRequired(key, data, formEl) {
        if (key === 'spouseDepartment') {
            return data && data.maritalStatus === 'married' && data.spouseInService === 'yes';
        }
        if (key === 'dualNationalityCountry') {
            return data && data.dualNationality === 'yes';
        }
        if (key === 'deputationTermNumber' || key === 'deputationFileNo') {
            return data && String(data.firstTimePostingInNavttc ?? '') === 'no';
        }
        // Posting: scope / cascade visibility (map always includes keys; skipRender won't remorph).
        if (key === 'orgRegionalOfficeId') {
            return data && String(data.officeScope ?? '') === 'regional_office';
        }
        if (key === 'orgSubOfficeId') {
            return data && String(data.officeScope ?? '') === 'sub_office';
        }
        if (key === 'remarks') {
            return data && String(data.officeScope ?? '') === 'admin_pool';
        }
        const postingLevelByKey = {
            orgWingId: 'wing',
            directorId: 'section',
            deputyDirectorId: 'sub_section_1',
            assistantDirectorId: 'sub_section_2',
            reportingOrgTypeId: 'reporting_org_type',
            reportingSeatId: 'reporting_seat',
        };
        if (Object.prototype.hasOwnProperty.call(postingLevelByKey, key)) {
            // Prefer live DOM visibility after cascade; fall back to false when slot missing.
            return !! window.hrmsPostingLevelSlotVisible(formEl, postingLevelByKey[key]);
        }
        return true;
    };

    window.hrmsEmployeeEditModuleExtraChecks = window.hrmsEmployeeEditModuleExtraChecks || function hrmsEmployeeEditModuleExtraChecks(moduleKey, ctx) {
        const wire = ctx && ctx.wire ? ctx.wire : null;
        const extras = [];
        const empty = (v) => v === null || typeof v === 'undefined' || v === false || v === '' || (typeof v === 'string' && v.trim() === '');

        if (moduleKey === 'service_records') {
            // Scalars only — Livewire proxies/objects must not count as filled dates.
            const scalar = (v) => {
                if (v === null || typeof v === 'undefined' || v === false) {
                    return '';
                }
                if (typeof v === 'object') {
                    return '';
                }
                return String(v).trim();
            };
            // Prefer a plain snapshot so Proxy getters cannot fake filled dates.
            let rowsRaw = {};
            try {
                rowsRaw = (wire && typeof wire.get === 'function')
                    ? (wire.get('serviceRecordRows') || {})
                    : (wire && wire.serviceRecordRows) || {};
                if (rowsRaw && typeof rowsRaw === 'object') {
                    rowsRaw = JSON.parse(JSON.stringify(rowsRaw));
                }
            } catch (_) {
                rowsRaw = (wire && wire.serviceRecordRows) || {};
            }
            const rowEntries = Array.isArray(rowsRaw)
                ? rowsRaw.map((row, index) => [String(index), row])
                : Object.entries(rowsRaw || {});

            if (rowEntries.length === 0) {
                extras.push({
                    key: 'serviceRecordRows',
                    label: 'At least one service record',
                    value: '',
                });
            } else {
                let rowNumber = 0;
                rowEntries.forEach(([key, row]) => {
                    rowNumber += 1;
                    if (! row || typeof row !== 'object') {
                        return;
                    }
                    const sanctioned = scalar(row.sanctionedDesignation);
                    const working = scalar(row.workingAsDesignation);
                    const from = scalar(row.dateFrom);
                    const to = scalar(row.dateTo);
                    const isCurrent = !!row.isCurrent;
                    if (sanctioned === '' && working === '' && from === '' && to === '' && ! isCurrent) {
                        return;
                    }
                    if (sanctioned === '') {
                        extras.push({
                            key: 'serviceRecordRows.' + key + '.sanctionedDesignation',
                            label: 'Designation (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (working === '') {
                        extras.push({
                            key: 'serviceRecordRows.' + key + '.workingAsDesignation',
                            label: 'Working as (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (from === '') {
                        extras.push({
                            key: 'serviceRecordRows.' + key + '.dateFrom',
                            label: 'From (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (to === '') {
                        extras.push({
                            key: 'serviceRecordRows.' + key + '.dateTo',
                            label: 'To (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                });
            }
        }

        if (moduleKey === 'education_training') {
            const scalar = (v) => {
                if (v === null || typeof v === 'undefined' || v === false) {
                    return '';
                }
                if (typeof v === 'object') {
                    return '';
                }
                return String(v).trim();
            };
            let rowsRaw = {};
            try {
                rowsRaw = (wire && typeof wire.get === 'function')
                    ? (wire.get('trainingRows') || {})
                    : (wire && wire.trainingRows) || {};
                if (rowsRaw && typeof rowsRaw === 'object') {
                    rowsRaw = JSON.parse(JSON.stringify(rowsRaw));
                }
            } catch (_) {
                rowsRaw = (wire && wire.trainingRows) || {};
            }
            const rowEntries = Array.isArray(rowsRaw)
                ? rowsRaw.map((row, index) => [String(index), row])
                : Object.entries(rowsRaw || {});

            if (rowEntries.length === 0) {
                extras.push({
                    key: 'trainingRows',
                    label: 'At least one training',
                    value: '',
                });
            } else {
                // Every present row needs a Title — including a freshly added blank row.
                let rowNumber = 0;
                rowEntries.forEach(([key, row]) => {
                    rowNumber += 1;
                    if (! row || typeof row !== 'object') {
                        return;
                    }
                    if (scalar(row.title) === '') {
                        extras.push({
                            key: 'trainingRows.' + key + '.title',
                            label: 'Title (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                });
            }
        }

        if (moduleKey === 'medical_reimbursement') {
            const scalar = (v) => {
                if (v === null || typeof v === 'undefined' || v === false) {
                    return '';
                }
                if (typeof v === 'object') {
                    return '';
                }
                return String(v).trim();
            };
            let rowsRaw = {};
            try {
                rowsRaw = (wire && typeof wire.get === 'function')
                    ? (wire.get('medicalReimbursementRows') || {})
                    : (wire && wire.medicalReimbursementRows) || {};
                if (rowsRaw && typeof rowsRaw === 'object') {
                    rowsRaw = JSON.parse(JSON.stringify(rowsRaw));
                }
            } catch (_) {
                rowsRaw = (wire && wire.medicalReimbursementRows) || {};
            }
            const rowEntries = Array.isArray(rowsRaw)
                ? rowsRaw.map((row, index) => [String(index), row])
                : Object.entries(rowsRaw || {});

            if (rowEntries.length === 0) {
                extras.push({
                    key: 'medicalReimbursementRows',
                    label: 'At least one medical reimbursement',
                    value: '',
                });
            } else {
                let rowNumber = 0;
                rowEntries.forEach(([key, row]) => {
                    rowNumber += 1;
                    if (! row || typeof row !== 'object') {
                        return;
                    }
                    if (scalar(row.reimbursementAmount) === '') {
                        extras.push({
                            key: 'medicalReimbursementRows.' + key + '.reimbursementAmount',
                            label: 'Re-imbursement Amount (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (scalar(row.natureOfTreatment) === '') {
                        extras.push({
                            key: 'medicalReimbursementRows.' + key + '.natureOfTreatment',
                            label: 'Nature of Treatment (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                });
            }
        }

        if (moduleKey === 'deputation') {
            const scalar = (v) => {
                if (v === null || typeof v === 'undefined' || v === false) {
                    return '';
                }
                if (typeof v === 'object') {
                    return '';
                }
                return String(v).trim();
            };
            let rowsRaw = {};
            try {
                rowsRaw = (wire && typeof wire.get === 'function')
                    ? (wire.get('deputationRows') || {})
                    : (wire && wire.deputationRows) || {};
                if (rowsRaw && typeof rowsRaw === 'object') {
                    rowsRaw = JSON.parse(JSON.stringify(rowsRaw));
                }
            } catch (_) {
                rowsRaw = (wire && wire.deputationRows) || {};
            }
            const rowEntries = Array.isArray(rowsRaw)
                ? rowsRaw.map((row, index) => [String(index), row])
                : Object.entries(rowsRaw || {});

            if (rowEntries.length === 0) {
                extras.push({
                    key: 'deputationRows',
                    label: 'At least one Deputation Out',
                    value: '',
                });
            } else {
                let rowNumber = 0;
                rowEntries.forEach(([key, row]) => {
                    rowNumber += 1;
                    if (! row || typeof row !== 'object') {
                        return;
                    }
                    if (scalar(row.borrowingDepartment) === '') {
                        extras.push({
                            key: 'deputationRows.' + key + '.borrowingDepartment',
                            label: 'Borrowing department (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (scalar(row.payScale) === '') {
                        extras.push({
                            key: 'deputationRows.' + key + '.payScale',
                            label: 'Pay scale (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (scalar(row.designation) === '') {
                        extras.push({
                            key: 'deputationRows.' + key + '.designation',
                            label: 'Designation (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (scalar(row.deputationPeriodYears) === '') {
                        extras.push({
                            key: 'deputationRows.' + key + '.deputationPeriodYears',
                            label: 'Deputation Out Period (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (scalar(row.startDate) === '') {
                        extras.push({
                            key: 'deputationRows.' + key + '.startDate',
                            label: 'Start Date (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                });
            }
        }

        if (moduleKey === 'disciplinary') {
            const scalar = (v) => {
                if (v === null || typeof v === 'undefined' || v === false) {
                    return '';
                }
                if (typeof v === 'object') {
                    return '';
                }
                return String(v).trim();
            };
            let rowsRaw = {};
            try {
                rowsRaw = (wire && typeof wire.get === 'function')
                    ? (wire.get('disciplinaryRows') || {})
                    : (wire && wire.disciplinaryRows) || {};
                if (rowsRaw && typeof rowsRaw === 'object') {
                    rowsRaw = JSON.parse(JSON.stringify(rowsRaw));
                }
            } catch (_) {
                rowsRaw = (wire && wire.disciplinaryRows) || {};
            }
            const rowEntries = Array.isArray(rowsRaw)
                ? rowsRaw.map((row, index) => [String(index), row])
                : Object.entries(rowsRaw || {});

            if (rowEntries.length === 0) {
                extras.push({
                    key: 'disciplinaryRows',
                    label: 'At least one proceeding',
                    value: '',
                });
            } else {
                let rowNumber = 0;
                rowEntries.forEach(([key, row]) => {
                    rowNumber += 1;
                    if (! row || typeof row !== 'object') {
                        return;
                    }
                    if (scalar(row.penaltyType) === '') {
                        extras.push({
                            key: 'disciplinaryRows.' + key + '.penaltyType',
                            label: 'Type of Penalty (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (scalar(row.penalty) === '') {
                        extras.push({
                            key: 'disciplinaryRows.' + key + '.penalty',
                            label: 'Penalty (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                    if (scalar(row.dateOfPenalty) === '') {
                        extras.push({
                            key: 'disciplinaryRows.' + key + '.dateOfPenalty',
                            label: 'Date of Penalty (row ' + rowNumber + ')',
                            value: '',
                        });
                    }
                });
            }
        }

        if (moduleKey === 'documents') {
            const types = (wire && wire.pendingDocumentTypes) || {};
            const files = (wire && wire.pendingDocumentFiles) || {};
            const existing = (wire && wire.existingDocuments) || [];
            const formEl = (ctx && ctx.formEl) ? ctx.formEl : null;
            const panel = formEl ? formEl.querySelector('.hrms-documents-panel') : document.querySelector('.hrms-documents-panel');

            // Deferred pick (registration_sys): file lives on the native input until Save uploads it.
            const nativeTypeFor = (key) => {
                if (! panel) return '';
                const input = panel.querySelector('input[data-pending-doc-type="' + key + '"]');
                return input ? String(input.value || '').trim() : '';
            };
            const hasNativeFile = (model) => {
                if (! panel) return false;
                const input = panel.querySelector(
                    'input.js-lw-file-picker[data-lw-model="' + model + '"]'
                );
                return !!(input && input.files && input.files.length > 0);
            };
            const hasWireFile = (file) => {
                if (file === null || typeof file === 'undefined' || file === false || file === '') {
                    return false;
                }
                if (typeof file === 'string') {
                    return file.trim() !== '';
                }
                if (typeof file === 'object') {
                    return true;
                }
                return false;
            };

            const existingList = Array.isArray(existing) ? existing : Object.values(existing || {});
            let rowNumber = 0;
            let existingComplete = 0;
            existingList.forEach((row, index) => {
                rowNumber += 1;
                if (! row || typeof row !== 'object') {
                    return;
                }
                const id = String(row.id || '');
                const typeFromWire = String(row.documentType || '').trim();
                let typeFromDom = '';
                if (panel && id) {
                    const input = panel.querySelector('input[data-existing-doc-type="' + id + '"]');
                    typeFromDom = input ? String(input.value || '').trim() : '';
                }
                const type = typeFromDom || typeFromWire;
                if (type === '') {
                    extras.push({
                        key: 'existingDocuments.' + index + '.documentType',
                        label: 'Document type (row ' + rowNumber + ')',
                        value: '',
                    });
                    return;
                }
                existingComplete += 1;
            });

            const keys = Object.keys(types || {});
            if (panel) {
                panel.querySelectorAll('input[data-pending-doc-type]').forEach((input) => {
                    const key = input.getAttribute('data-pending-doc-type');
                    if (key && keys.indexOf(key) === -1) {
                        keys.push(key);
                    }
                });
            }

            let pendingComplete = 0;
            keys.forEach((key) => {
                rowNumber += 1;
                const type = String(types[key] || '').trim() || nativeTypeFor(key);
                const fileOk = hasWireFile(files[key]) || hasNativeFile('pendingDocumentFiles.' + key);

                // Every pending row is required (including a freshly added blank row).
                if (type !== '' && fileOk) {
                    pendingComplete += 1;
                    return;
                }
                if (type === '') {
                    extras.push({
                        key: 'pendingDocumentTypes.' + key,
                        label: 'Document type (row ' + rowNumber + ')',
                        value: '',
                    });
                }
                if (! fileOk) {
                    extras.push({
                        key: 'pendingDocumentFiles.' + key,
                        label: 'Document file (row ' + rowNumber + ')',
                        value: '',
                    });
                }
            });

            if (existingComplete < 1 && pendingComplete < 1 && extras.length === 0) {
                extras.push({
                    key: 'pendingDocumentTypes',
                    label: 'At least one document',
                    value: '',
                });
            }
        }

        return extras;
    };

    window.hrmsEmployeeEditModuleForm = window.hrmsEmployeeEditModuleForm || function hrmsEmployeeEditModuleForm(formId, requiredFields, wireDataKey, moduleKey, usesExtraChecks) {
        formId = formId || 'hrms-module-form';
        requiredFields = requiredFields || {};
        moduleKey = moduleKey || '';
        usesExtraChecks = !!usesExtraChecks;

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsEmployeeEditModuleForm');
            return {
                isFormValid: true,
                missingFieldLabels: [],
                getMissingFieldLabels() { return []; },
                init() {},
                async saveModule() {},
            };
        }

        const options = {
            formId: formId,
            requiredFields: requiredFields,
            wireDataKey: wireDataKey || 'data',
            datasetGuard: 'hrmsEmployeeEditModuleFormBound_' + moduleKey,
            commitHookKey: '__hrmsEmployeeEditModuleFormCommitHook_' + moduleKey,
            formIdsForCommit: [formId],
            isFieldRequired: window.hrmsEmployeeEditIsFieldRequired,
        };

        if (usesExtraChecks) {
            options.extraRequiredChecks = function (ctx) {
                return window.hrmsEmployeeEditModuleExtraChecks(moduleKey, ctx);
            };
        }

        if (! wireDataKey) {
            options.wireDataKey = 'data';
            options.requiredFields = requiredFields;
        }

        const touch = window.createHrmsTouchForm(options);

        touch.isDocumentsBusy = function isDocumentsBusy() {
            const el = document.getElementById(formId);
            const panel = el ? el.querySelector('.hrms-documents-panel') : null;
            if (! panel || ! window.Alpine || typeof window.Alpine.$data !== 'function') {
                return false;
            }
            try {
                const data = window.Alpine.$data(panel);
                return !!(data && data.isBusy);
            } catch (_) {
                return false;
            }
        };

        touch.saveModule = async function saveModule(actionName, modKey) {
            if (! this.isFormValid) {
                this.submitAttempted = true;
                this.validateAll(true);
                return;
            }

            if (modKey === 'documents' && this.isDocumentsBusy()) {
                return;
            }

            const el = document.getElementById(formId);
            const setSaving = (on) => {
                if (! el) return;
                el.querySelectorAll('.hrms-lw-save-btn').forEach((btn) => {
                    btn.classList.toggle('is-saving', !!on);
                });
            };
            setSaving(true);

            try {
                if (modKey === 'extension') {
                    const extRoot = el ? el.querySelector('.hrms-extension-form') : null;
                    let extData = null;
                    try {
                        if (extRoot && window.Alpine && typeof window.Alpine.$data === 'function') {
                            extData = window.Alpine.$data(extRoot);
                        }
                    } catch (_) {}
                    if (extData && typeof extData.flushAndSave === 'function') {
                        await extData.flushAndSave();
                        return;
                    }
                }

                // Documents: registration_sys deferred pick — upload files only on Save.
                if (modKey === 'documents') {
                    const panel = el ? el.querySelector('.hrms-documents-panel') : null;
                    let docsData = null;
                    try {
                        if (panel && window.Alpine && typeof window.Alpine.$data === 'function') {
                            docsData = window.Alpine.$data(panel);
                        }
                    } catch (_) {}
                    if (docsData && typeof docsData.flushAndSave === 'function') {
                        await docsData.flushAndSave();
                        return;
                    }
                }

                // Death case: same deferred picker — upload only on Save.
                if (modKey === 'death_case') {
                    const deathRoot = el ? el.querySelector('.hrms-death-case-form') : null;
                    let deathData = null;
                    try {
                        if (deathRoot && window.Alpine && typeof window.Alpine.$data === 'function') {
                            deathData = window.Alpine.$data(deathRoot);
                        }
                    } catch (_) {}
                    if (deathData && typeof deathData.flushAndSave === 'function') {
                        await deathData.flushAndSave();
                        return;
                    }
                }

                if (this.$wire && typeof this.$wire[actionName] === 'function') {
                    await this.$wire[actionName]();
                }
            } finally {
                setSaving(false);
            }
        };

        return touch;
    };
</script>
