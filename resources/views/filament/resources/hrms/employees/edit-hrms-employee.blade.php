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

            @php
                $focusedEmployeeModule = $this->focusedEmployeeModule ?? null;
                $editHeaderRemainingPeriod = null;
                if ($focusedEmployeeModule === 'house_requisition') {
                    $editHeaderRemainingPeriod = trim((string) ($this->houseRequisitionForm['remainingPeriodOfDeputationService'] ?? ''));
                    if ($editHeaderRemainingPeriod === '') {
                        $editHeaderTerms = \App\Support\HrmsEmployeeTypeTerms::resolveForEmployee($employee);
                        $editHeaderRemainingPeriod = trim((string) ($editHeaderTerms['duration'] ?? ''));
                    }
                    $editHeaderRemainingPeriod = $editHeaderRemainingPeriod !== '' ? $editHeaderRemainingPeriod : null;
                }
            @endphp
            @php
                // Ignore cascade remorphs; remount only when status chips / house remaining period change.
                $editHeaderStatusChips = \App\Support\HrmsEmployeeViewData::headerStatusChips($employee);
                $editHeaderChipsFp = md5(json_encode(array_map(
                    static fn (array $chip): string => ($chip['key'] ?? '').'|'.($chip['label'] ?? ''),
                    $editHeaderStatusChips
                )));
            @endphp
            <div
                wire:ignore
                wire:key="hrms-employee-edit-header-{{ $editHeaderChipsFp }}-r{{ (string) ($editHeaderRemainingPeriod ?? '') }}"
            >
                @include('filament.resources.hrms.employees.partials.employee-record-header', [
                    'employee' => $employee,
                    'headingName' => $headingName ?? null,
                    'placementSteps' => $placementSteps ?? null,
                    'placementPath' => $placementPath ?? null,
                    'wingLabel' => $wingLabel ?? null,
                    'upperHierarchyPath' => $upperHierarchyPath ?? null,
                    'recordLabel' => __('Edit employee'),
                    'remainingPeriodOfDeputationService' => $editHeaderRemainingPeriod,
                    'statusChips' => $editHeaderStatusChips,
                ])
            </div>

            @php
                $personalReady = (bool) ($this->readyModules['personal-information'] ?? false);
                $employmentReady = (bool) ($this->readyModules['employment-detail'] ?? false);
                $personalEpoch = (int) ($this->moduleReloadEpoch['personal-information'] ?? 0);
                $employmentEpoch = (int) ($this->moduleReloadEpoch['employment-detail'] ?? 0);
            @endphp

            <div class="hrms-employee-view-sections">
            <div class="ad-steps-head px-1.5">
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

@include('filament.resources.hrms.employees.partials.employee-module-form-scripts')
<script>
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
</script>
