@php
    use App\Models\HrmsEmployee;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';

    // Only resolve options for the module being rendered — this partial re-renders on
    // every Livewire request and eager option queries made Service Records remorphs blank/slow.
    $trainingLocationOptions = [];

    if ($moduleKey === 'education_training') {
        $trainingLocationOptions = \App\Models\HrmsEmployeeTraining::locationTypeOptions();
    }

    $saveActions = [
        'posting' => 'savePostingAction',
        'service_records' => 'saveServiceRecordsAction',
        'extension' => 'saveExtensionAction',
        'death_case' => 'saveDeathCaseAction',
        'charges' => 'saveChargeAction',
        'disciplinary' => 'saveDisciplinaryAction',
        'deputation' => 'saveDeputationAction',
        'education' => 'saveEducationAction',
        'education_training' => 'saveTrainingAction',
        'documents' => 'saveDocumentsAction',
        'house_requisition' => 'saveHouseRequisitionAction',
        'medical_reimbursement' => 'saveMedicalReimbursementAction',
    ];

    $saveLabels = [
        'posting' => __('Save record'),
        'service_records' => __('Save record'),
        'extension' => __('Save record'),
        'death_case' => __('Save record'),
        'charges' => __('Save record'),
        'disciplinary' => __('Save record'),
        'deputation' => __('Save record'),
        'education' => __('Save record'),
        'education_training' => __('Save record'),
        'documents' => __('Save record'),
        'house_requisition' => __('Save record'),
        'medical_reimbursement' => __('Save record'),
    ];

    $saveAction = $saveActions[$moduleKey] ?? null;
    $saveLabel = $saveLabels[$moduleKey] ?? __('Save');
    $wireDataKey = method_exists($this, 'moduleFormWireDataKey')
        ? $this->moduleFormWireDataKey($moduleKey)
        : null;
    $requiredFields = method_exists($this, 'getRequiredModuleFormFieldsForMissing')
        ? $this->getRequiredModuleFormFieldsForMissing($moduleKey)
        : [];
    $usesExtraChecks = method_exists($this, 'moduleFormUsesExtraRequiredChecks')
        && $this->moduleFormUsesExtraRequiredChecks($moduleKey);
    $formId = 'hrms-module-'.$moduleKey.'-form';
    $fieldsKey = md5(json_encode(array_keys($requiredFields)).'|'.(string) ($wireDataKey ?? '').'|'.($usesExtraChecks ? '1' : '0'));
    $moduleEpoch = (int) ($moduleEpoch ?? ($this->moduleReloadEpoch[$moduleKey] ?? 0));
    $suppressInlineSave = true;
@endphp

<div
    id="{{ $formId }}"
    class="hrms-module-touch-form w-full"
    wire:key="{{ $formId }}-{{ $fieldsKey }}-e{{ $moduleEpoch }}"
    x-data="hrmsEmployeeEditModuleForm(@js($formId), @js($requiredFields), @js($wireDataKey), @js($moduleKey), @js($usesExtraChecks))"
    x-init="init()"
>
@switch($moduleKey)
    @case('posting')
        @php
            $postingEmployeeId = (int) ($this->actionEmployeeId ?: $this->record?->getKey());
            $postingEpoch = (int) ($moduleEpoch ?? ($this->moduleReloadEpoch['posting'] ?? 0));
            // More modules page (create-only): plain form — no nested posting accordion.
            $postingSkipNestedAccordion = (bool) ($this->employeeModuleCreateOnly ?? false);
            $postingViewEmployee = (method_exists($this, 'getRecord') ? $this->getRecord() : null);
            $postingViewEmployee = $postingViewEmployee instanceof HrmsEmployee ? $postingViewEmployee : null;
            $postingExistingCount = 0;
            if ($postingViewEmployee) {
                $postingExistingCount = $postingViewEmployee->relationLoaded('postings')
                    ? $postingViewEmployee->postings->count()
                    : (int) $postingViewEmployee->postings()->count();
            }
            $showPostingExistingView = $postingSkipNestedAccordion
                && $postingViewEmployee
                && $postingExistingCount > 0;
        @endphp
        @if($showPostingExistingView)
            <x-hrms.module-create-only-existing-records
                :show="true"
                :employee="$postingViewEmployee"
                type="posting"
                :wire-key="'posting-existing-view-'.$postingEpoch.'-'.$postingExistingCount"
            />
            <h4 class="text-sm font-semibold text-slate-800 mb-2">{{ __('Add posting / transfer') }}</h4>
        @endif
        @if($postingSkipNestedAccordion)
            <div id="hrms-module-posting-form" wire:key="hrms-posting-island-{{ $postingEmployeeId }}-e{{ $postingEpoch }}">
                <livewire:hrms.employee-posting-form
                    wire:model="postingForm"
                    :action-employee-id="$postingEmployeeId"
                    :key="'hrms-posting-form-'.$postingEmployeeId.'-e'.$postingEpoch"
                />
            </div>
        @else
            @include('filament.resources.hrms.employees.partials.posting-edit-accordion', [
                'postingEmployeeId' => $postingEmployeeId,
                'postingEpoch' => $postingEpoch,
            ])
        @endif
        @break

    @case('service_records')
        @include('filament.resources.hrms.employees.partials.service-records-repeater')
        @break

    @case('extension')
        @include('filament.resources.hrms.employees.partials.extension-action-modal', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('death_case')
        @include('filament.resources.hrms.employees.partials.death-case-action-modal', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('charges')
        @include('filament.resources.hrms.employees.partials.forms.charge-action-form', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('disciplinary')
        @include('filament.resources.hrms.employees.partials.disciplinary-repeater', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('deputation')
        @include('filament.resources.hrms.employees.partials.forms.deputation-action-form', ['twoCol' => $twoCol])
        @break

    @case('education')
        @include('filament.resources.hrms.employees.partials.education-action-modal', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('education_training')
        @include('filament.resources.hrms.employees.partials.trainings-repeater', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('documents')
        @include('filament.resources.hrms.employees.partials.documents-action-modal', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('house_requisition')
        @include('filament.resources.hrms.employees.partials.house-requisition-modal', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('medical_reimbursement')
        @include('filament.resources.hrms.employees.partials.medical-reimbursement-modal', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

@endswitch

@if(filled($saveAction) && ! (($moduleKey === 'charges') && ($this->chargeFormBlocked ?? false)))
    <x-form-action-row
        wrapper-class="flex flex-col items-end gap-2 mt-4 pt-3 border-t border-slate-100 w-full min-w-0"
        show-when="getMissingFieldLabels().length > 0"
        labels-expr="getMissingFieldLabels().join(', ')"
    >
        <button
            type="button"
            class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center justify-center hrms-lw-save-btn min-h-[2.25rem]"
            x-on:click="saveModule(@js($saveAction), @js($moduleKey))"
            wire:loading.attr="disabled"
            wire:loading.class="opacity-70 cursor-wait is-saving"
            wire:target="{{ $saveAction }}"
            x-bind:disabled="!isFormValid || (typeof isDocumentsBusy === 'function' && isDocumentsBusy())"
            x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid || (typeof isDocumentsBusy === 'function' && isDocumentsBusy()) }"
        >
            <span class="hrms-lw-save-btn__idle inline-flex items-center">
                <i class="ri-save-line me-1" aria-hidden="true"></i>{{ $saveLabel }}
            </span>
            <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>
                <span>{{ __('Saving...') }}</span>
            </span>
        </button>
    </x-form-action-row>
@endif
</div>
