@php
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
        @php
            $postingEmployeeId = (int) ($this->actionEmployeeId ?: $this->record?->getKey());
            $postingEpoch = (int) ($moduleEpoch ?? ($this->moduleReloadEpoch['posting'] ?? 0));
            // More modules page (create-only): plain form — no nested posting accordion.
            $postingSkipNestedAccordion = (bool) ($this->employeeModuleCreateOnly ?? false);
        @endphp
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

    @case('charges')
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-8 text-center">
            <i class="ri-file-list-2-line text-2xl text-slate-400 mb-2" aria-hidden="true"></i>
            <p class="text-sm font-medium text-slate-700 mb-1">{{ __('Charges') }}</p>
            <p class="text-sm text-slate-500 mb-0">{{ __('This section is not configured yet. Charge fields will appear here once the data model is ready.') }}</p>
        </div>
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
                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>
                <span>{{ __('Saving...') }}</span>
            </span>
        </button>
    </x-form-action-row>
@endif
</div>
