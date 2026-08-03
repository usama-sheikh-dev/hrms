@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $officeScopeOptions = $this->officeScopeOptionsForActionModals();
    $designations = $this->designationOptionsForActionModals();
    $postingScope = $this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
    $postingDesignations = $this->postingDesignationOptions();
    $postingUsesProject = $this->postingUsesProjectPositions();
    $postingProjectOptions = $postingUsesProject ? $this->postingProjectOptions() : [];
    $postingAllowsTimeScale = $this->postingSelectedDesignationAllowsTimeScale();
    $trainingLocationOptions = \App\Models\HrmsEmployeeTraining::locationTypeOptions();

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
        'posting' => __('Save posting'),
        'service_records' => __('Save service records'),
        'extension' => __('Save extension'),
        'transfer' => __('Save transfer'),
        'death_case' => __('Save death case'),
        'disciplinary' => __('Save'),
        'deputation' => __('Save deputation'),
        'education' => __('Save education'),
        'education_training' => __('Save training'),
        'documents' => __('Save documents'),
        'house_requisition' => __('Save house requisition'),
        'medical_reimbursement' => __('Save medical reimbursement'),
    ];
@endphp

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
        @include('filament.resources.hrms.employees.partials.extension-action-modal', ['twoCol' => $twoCol, 'inline' => true])
        @break

    @case('transfer')
        @include('filament.resources.hrms.employees.partials.forms.transfer-action-form', [
            'officeScopeOptions' => $officeScopeOptions,
            'designations' => $designations,
        ])
        @break

    @case('death_case')
        @include('filament.resources.hrms.employees.partials.death-case-action-modal', ['twoCol' => $twoCol, 'inline' => true])
        @break

    @case('disciplinary')
        @include('filament.resources.hrms.employees.partials.forms.disciplinary-action-form', ['twoCol' => $twoCol])
        @break

    @case('deputation')
        @include('filament.resources.hrms.employees.partials.forms.deputation-action-form', ['twoCol' => $twoCol])
        @break

    @case('education')
        @include('filament.resources.hrms.employees.partials.education-action-modal', ['twoCol' => $twoCol, 'inline' => true])
        @break

    @case('education_training')
        @include('filament.resources.hrms.employees.partials.forms.training-action-form', [
            'twoCol' => $twoCol,
            'trainingLocationOptions' => $trainingLocationOptions,
        ])
        @break

    @case('documents')
        @include('filament.resources.hrms.employees.partials.documents-action-modal', ['twoCol' => $twoCol, 'inline' => true])
        @break

    @case('house_requisition')
        @include('filament.resources.hrms.employees.partials.house-requisition-modal', ['twoCol' => $twoCol, 'inline' => true])
        @break

    @case('medical_reimbursement')
        @include('filament.resources.hrms.employees.partials.medical-reimbursement-modal', ['twoCol' => $twoCol, 'inline' => true])
        @break
@endswitch

@if(! in_array($moduleKey, ['extension', 'death_case', 'education', 'documents', 'house_requisition', 'medical_reimbursement'], true))
    {{-- Partials above already include their own Save when inline-aware; others need a Save row. --}}
    <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-slate-100">
        <button
            type="button"
            class="ti-btn ti-btn-primary !border-0 btn-wave"
            wire:click="{{ $saveActions[$moduleKey] }}"
            wire:loading.attr="disabled"
        >
            {{ $saveLabels[$moduleKey] ?? __('Save') }}
        </button>
    </div>
@endif
