@php
    use App\Support\HrmsOfficeScope;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';

    // Only resolve options for the module being rendered — this partial re-renders on
    // every Livewire request and eager option queries made Service Records remorphs blank/slow.
    $officeScopeOptions = [];
    $designations = [];
    $postingScope = HrmsOfficeScope::HEAD_OFFICE;
    $postingDesignations = [];
    $postingUsesProject = false;
    $postingProjectOptions = [];
    $postingAllowsTimeScale = false;
    $trainingLocationOptions = [];

    if ($moduleKey === 'posting') {
        $officeScopeOptions = $this->officeScopeOptionsForActionModals();
        $postingScope = $this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
        $postingDesignations = $this->postingDesignationOptions();
        $postingUsesProject = $this->postingUsesProjectPositions();
        $postingProjectOptions = $postingUsesProject ? $this->postingProjectOptions() : [];
        $postingAllowsTimeScale = $this->postingSelectedDesignationAllowsTimeScale();
    } elseif ($moduleKey === 'transfer') {
        $officeScopeOptions = $this->officeScopeOptionsForActionModals();
        $designations = $this->designationOptionsForActionModals();
    } elseif ($moduleKey === 'education_training') {
        $trainingLocationOptions = \App\Models\HrmsEmployeeTraining::locationTypeOptions();
    }

    $saveActions = [
        'posting' => 'savePostingAction',
        'service_records' => 'saveServiceRecordsAction',
        'extension' => 'saveExtensionAction',
        'transfer' => 'saveTransferAction',
        'death_case' => 'saveDeathCaseAction',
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
        'transfer' => __('Save record'),
        'death_case' => __('Save record'),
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
    $suppressInlineSave = true;
@endphp

<div
    id="{{ $formId }}"
    class="hrms-module-touch-form w-full"
    wire:key="{{ $formId }}-{{ $fieldsKey }}"
    x-data="hrmsEmployeeEditModuleForm(@js($formId), @js($requiredFields), @js($wireDataKey), @js($moduleKey), @js($usesExtraChecks))"
    x-init="init()"
>
@switch($moduleKey)
    @case('posting')
        @include('filament.resources.hrms.employees.partials.forms.posting-action-form', [
            'twoCol' => $twoCol,
            'postingScope' => $postingScope,
            'postingDesignations' => $postingDesignations,
            'postingUsesProject' => $postingUsesProject,
            'postingProjectOptions' => $postingProjectOptions,
            'postingAllowsTimeScale' => $postingAllowsTimeScale,
            'officeScopeOptions' => $officeScopeOptions,
        ])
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

    @case('transfer')
        @include('filament.resources.hrms.employees.partials.forms.transfer-action-form', [
            'officeScopeOptions' => $officeScopeOptions,
            'designations' => $designations,
            'inline' => true,
        ])
        @break

    @case('death_case')
        @include('filament.resources.hrms.employees.partials.death-case-action-modal', [
            'twoCol' => $twoCol,
            'inline' => true,
            'suppressInlineSave' => $suppressInlineSave,
        ])
        @break

    @case('disciplinary')
        @include('filament.resources.hrms.employees.partials.forms.disciplinary-action-form', ['twoCol' => $twoCol, 'inline' => true])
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
        @include('filament.resources.hrms.employees.partials.forms.training-action-form', [
            'twoCol' => $twoCol,
            'trainingLocationOptions' => $trainingLocationOptions,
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

@if(filled($saveAction))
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
                {{ __('Saving...') }}
            </span>
        </button>
    </x-form-action-row>
@endif
</div>
