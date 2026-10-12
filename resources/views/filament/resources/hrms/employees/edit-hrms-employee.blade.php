<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-employee-view-page'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page ad-page hrms-employee-record-top px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$pageLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="!mb-3"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions
                        :view-url="$viewUrl ?? null"
                        :list-url="$listUrl"
                    />
                </x-slot>
            </x-reusable-page-breadcrumb>

            @if(filled($this->alertMessage ?? null))
                <x-alert
                    type="{{ $this->alertType ?? '' }}"
                    :message="$this->alertMessage ?? ''"
                    :dismissible="true"
                    :autoDismiss="true"
                />
            @endif

            {{-- Ignore remorphs: header does not change on posting/org cascade updates. --}}
            <div wire:ignore wire:key="hrms-employee-edit-header-static">
                @include('filament.resources.hrms.employees.partials.employee-record-header', [
                    'employee' => $employee,
                    'headingName' => $headingName ?? null,
                    'placementSteps' => $placementSteps ?? null,
                    'placementPath' => $placementPath ?? null,
                    'wingLabel' => $wingLabel ?? null,
                    'upperHierarchyPath' => $upperHierarchyPath ?? null,
                    'recordLabel' => __('Edit employee'),
                ])
            </div>

            @php
                $focusedEmployeeModule = $this->focusedEmployeeModule ?? null;
                $personalReady = (bool) ($this->readyModules['personal-information'] ?? false);
                $employmentReady = (bool) ($this->readyModules['employment-detail'] ?? false);
                $personalEpoch = (int) ($this->moduleReloadEpoch['personal-information'] ?? 0);
                $employmentEpoch = (int) ($this->moduleReloadEpoch['employment-detail'] ?? 0);
            @endphp

            <div class="hrms-employee-view-sections">
            <div class="ad-steps-head">
                <div>
                    <h2>{{ __('Employee Profile') }}</h2>
                    <p>{{ __('Expand any section to edit employee information.') }}</p>
                </div>
            </div>

            <div class="ad-accordion hrms-employee-create-premium" wire:key="hrms-employee-edit-panels">
                <x-hrms.ad-accordion-step
                    step-key="personal-information"
                    icon="ri-user-line"
                    :title="__('Personal information')"
                    mode="form"
                    :show-progress="false"
                    lazy-method="focusEmployeeModule"
                    :ready="$personalReady"
                    :reload-on-open="true"
                    :close-others="true"
                >
                    <div
                        class="hrms-ref-form-user-mgmt-layout hrms-employee-create-form-wrap"
                        wire:key="hrms-module-body-personal-information-{{ $personalReady ? 'ready' : 'pending' }}-e{{ $personalEpoch }}-f{{ $focusedEmployeeModule === 'personal-information' ? '1' : '0' }}"
                    >
                        {{-- Only mount the focused section — keeps Livewire remorphs small and click→request instant. --}}
                        @if($personalReady && $focusedEmployeeModule === 'personal-information')
                            @php
                                $personalRequiredFields = $this->getRequiredPersonalFormFieldsForMissing();
                            @endphp
                            <form
                                id="hrms-personal-information-form"
                                wire:key="hrms-personal-information-form-e{{ $personalEpoch }}"
                                wire:submit="savePersonalInformation"
                                novalidate
                                class="w-full"
                                x-data="hrmsEmployeeEditPersonalForm(@js('hrms-personal-information-form'), @js($personalRequiredFields))"
                                x-init="init()"
                            >
                                @include('filament.resources.hrms.employees.partials.personal-information-fields')
                            </form>
                        @endif
                    </div>
                </x-hrms.ad-accordion-step>

                <x-hrms.ad-accordion-step
                    step-key="employment-detail"
                    icon="ri-briefcase-4-line"
                    :title="__('Employment Detail')"
                    mode="form"
                    :show-progress="false"
                    lazy-method="focusEmployeeModule"
                    :ready="$employmentReady"
                    :reload-on-open="true"
                    :close-others="true"
                >
                    <div
                        class="hrms-ref-form-user-mgmt-layout hrms-employee-create-form-wrap"
                        wire:key="hrms-module-body-employment-detail-{{ $employmentReady ? 'ready' : 'pending' }}-e{{ $employmentEpoch }}-f{{ $focusedEmployeeModule === 'employment-detail' ? '1' : '0' }}"
                    >
                        @if($employmentReady && $focusedEmployeeModule === 'employment-detail')
                            @php
                                $employmentRequiredFields = $this->getRequiredEmploymentFormFieldsForMissing();
                                $employmentTypeKey = (string) ($this->data['employeeTypeId'] ?? 'none');
                            @endphp
                            <form
                                id="hrms-employment-detail-form"
                                wire:key="hrms-employment-detail-form-{{ $employmentTypeKey }}-e{{ $employmentEpoch }}"
                                wire:submit="saveEmploymentDetail"
                                novalidate
                                class="w-full"
                                x-data="hrmsEmployeeEditEmploymentForm(@js('hrms-employment-detail-form'), @js($employmentRequiredFields))"
                                x-init="init()"
                            >
                                @include('filament.resources.hrms.employees.partials.employment-detail-fields')
                            </form>
                        @endif
                    </div>
                </x-hrms.ad-accordion-step>

                @include('filament.resources.hrms.employees.partials.employee-edit-module-sections', [
                    'panelsOnly' => true,
                ])
            </div>
            </div>{{-- /.hrms-employee-view-sections --}}
        </div>
    </div>

    <x-hrms.flatpickr-date-init />
    @include('filament.resources.hrms.employees.partials.family-members-editor-script')

    {{-- Overlay modals only when one is active — skip heavy partial on every accordion hydrate. --}}
    @if(method_exists($this, 'openEmployeeModuleAction') && filled($this->activeEmployeeActionModal ?? null))
        @include('filament.resources.hrms.employees.partials.employee-action-modals')
    @endif

    {{-- After window load + idle: preload Posting form HTML off-click (avoids first-click remorph). --}}
    <div
        class="hidden"
        aria-hidden="true"
        x-data="{
            warm() {
                try {
                    if (typeof $wire !== 'undefined' && typeof $wire.warmEditPage === 'function') {
                        $wire.warmEditPage();
                        return;
                    }
                } catch (e) {}
                try {
                    const root = $el.closest('[wire\\\\:id]') || document.querySelector('.fi-hrms-shell[wire\\\\:id], .fi-hrms-shell [wire\\\\:id]');
                    const id = root && root.getAttribute('wire:id');
                    const comp = id && window.Livewire ? window.Livewire.find(id) : null;
                    if (comp && typeof comp.warmEditPage === 'function') {
                        comp.warmEditPage();
                    }
                } catch (e) {}
            },
            schedule() {
                if (typeof window.requestIdleCallback === 'function') {
                    window.requestIdleCallback(() => this.warm(), { timeout: 1200 });
                } else {
                    setTimeout(() => this.warm(), 400);
                }
            },
            init() {
                if (document.readyState === 'complete') {
                    this.schedule();
                } else {
                    window.addEventListener('load', () => this.schedule(), { once: true });
                }
            }
        }"
        x-init="init()"
    ></div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    @php
        $hasFieldErrors = method_exists($this, 'getErrorBag') && $this->getErrorBag()->isNotEmpty();
    @endphp
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('hrms-scroll-to-top', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
        // Collapse Alpine panels on show / SPA navigate — but not while field errors need to stay visible.
        document.addEventListener('livewire:navigated', () => {
            @unless($hasFieldErrors)
                window.dispatchEvent(new CustomEvent('hrms-employee-panels-close'));
            @endunless
        });
        @unless($hasFieldErrors)
            window.dispatchEvent(new CustomEvent('hrms-employee-panels-close'));
        @endunless
    </script>

    {{-- Styles last: a leading <style> on Edit was taking wire:id and breaking Alpine/$wire on accordion toggles. --}}
    @include('partials.record-detail-styles')
    @include('partials.ad-accordion-styles')
</div>

<script>
    window.hrmsEmployeeEditIsFieldRequired = window.hrmsEmployeeEditIsFieldRequired || function hrmsEmployeeEditIsFieldRequired(key, data) {
        if (key === 'spouseDepartment') {
            return data && data.maritalStatus === 'married' && data.spouseInService === 'yes';
        }
        if (key === 'dualNationalityCountry') {
            return data && data.dualNationality === 'yes';
        }
        if (key === 'deputationTermNumber' || key === 'deputationFileNo') {
            return data && String(data.firstTimePostingInNavttc ?? '') === 'no';
        }
        return true;
    };

    window.hrmsEmployeeEditPersonalForm = window.hrmsEmployeeEditPersonalForm || function hrmsEmployeeEditPersonalForm(formId, requiredFields) {
        formId = formId || 'hrms-personal-information-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsEmployeeEditPersonalForm');
            return {
                isFormValid: true,
                missingFieldLabels: [],
                getMissingFieldLabels() { return []; },
                init() {},
            };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            datasetGuard: 'hrmsEmployeeEditPersonalFormBound',
            commitHookKey: '__hrmsEmployeeEditPersonalFormCommitHook',
            formIdsForCommit: ['hrms-personal-information-form'],
            isFieldRequired: window.hrmsEmployeeEditIsFieldRequired,
        });
    };

    window.hrmsEmployeeEditEmploymentForm = window.hrmsEmployeeEditEmploymentForm || function hrmsEmployeeEditEmploymentForm(formId, requiredFields) {
        formId = formId || 'hrms-employment-detail-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsEmployeeEditEmploymentForm');
            return {
                isFormValid: true,
                missingFieldLabels: [],
                getMissingFieldLabels() { return []; },
                init() {},
            };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            datasetGuard: 'hrmsEmployeeEditEmploymentFormBound',
            commitHookKey: '__hrmsEmployeeEditEmploymentFormCommitHook',
            formIdsForCommit: ['hrms-employment-detail-form'],
            isFieldRequired: window.hrmsEmployeeEditIsFieldRequired,
        });
    };

    window.hrmsEmployeeEditModuleExtraChecks = window.hrmsEmployeeEditModuleExtraChecks || function hrmsEmployeeEditModuleExtraChecks(moduleKey, ctx) {
        const wire = ctx && ctx.wire ? ctx.wire : null;
        const extras = [];
        const empty = (v) => v === null || typeof v === 'undefined' || v === false || v === '' || (typeof v === 'string' && v.trim() === '');

        if (moduleKey === 'education') {
            const form = (wire && wire.educationForm) || {};
            const any = !empty(form.qualificationId) || !empty(form.degreeName)
                || !empty(form.specialization) || !empty(form.technicalQualification);
            if (! any) {
                extras.push({
                    key: 'educationForm.qualificationId',
                    label: 'Education (at least one field)',
                    value: '',
                });
            }
        }

        if (moduleKey === 'transfer') {
            const form = (wire && wire.transferForm) || {};
            const destKeys = [
                'toOrgHeadId', 'toOrgRegionalOfficeId', 'toOrgSubOfficeId',
                'toOrgWingId', 'toOrgSectionId', 'toOrgSubSection1Id', 'toOrgSubSection2Id',
                'toDesignationId',
            ];
            const hasDest = destKeys.some((k) => ! empty(form[k]));
            if (! hasDest) {
                extras.push({
                    key: 'transferForm.toOrgWingId',
                    label: 'Destination placement',
                    value: '',
                });
            }
        }

        if (moduleKey === 'service_records') {
            // Livewire sends PHP associative rows as an object, not a JS array.
            const rowsRaw = (wire && wire.serviceRecordRows) || {};
            const rowEntries = Array.isArray(rowsRaw)
                ? rowsRaw.map((row, index) => [String(index), row])
                : Object.entries(rowsRaw || {});
            let rowNumber = 0;
            rowEntries.forEach(([key, row]) => {
                rowNumber += 1;
                if (! row || typeof row !== 'object') {
                    return;
                }
                const sanctioned = String(row.sanctionedDesignation || '').trim();
                const working = String(row.workingAsDesignation || '').trim();
                const from = String(row.dateFrom || '').trim();
                const to = String(row.dateTo || '').trim();
                if (sanctioned === '' && working === '' && from === '' && to === '') {
                    return;
                }
                if (sanctioned === '') {
                    extras.push({
                        key: 'serviceRecordRows.' + key + '.sanctionedDesignation',
                        label: 'Service record designation (row ' + rowNumber + ')',
                        value: '',
                    });
                }
            });
        }

        if (moduleKey === 'documents') {
            const types = (wire && wire.pendingDocumentTypes) || {};
            const files = (wire && wire.pendingDocumentFiles) || {};
            const keys = Object.keys(types || {});
            let complete = 0;
            keys.forEach((key) => {
                const type = String(types[key] || '').trim();
                const file = files[key] || null;
                if (type === '' && ! file) {
                    return;
                }
                if (type !== '' && file) {
                    complete += 1;
                    return;
                }
                extras.push({
                    key: 'pendingDocumentTypes.' + key,
                    label: type === '' ? 'Document type' : 'Document file',
                    value: '',
                });
            });
            if (complete < 1 && extras.length === 0) {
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

        // Modules without a form array still need Livewire $wire for extras / revalidate.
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
            if (el) {
                el.querySelectorAll('.hrms-lw-save-btn').forEach((btn) => btn.classList.add('is-saving'));
            }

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

            if (this.$wire && typeof this.$wire[actionName] === 'function') {
                await this.$wire[actionName]();
            }
        };

        return touch;
    };
</script>
