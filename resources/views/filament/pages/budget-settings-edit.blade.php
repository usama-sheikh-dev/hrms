{{-- Budget settings edit — same shell as create --}}
@php
    $listUrl = $listUrl ?? '#';
    $sectionLabel = $sectionLabel ?? __('Budget Settings');
    $boxTitle = $boxTitle ?? __('Edit Budget');
    $formId = 'hrms-budget-settings-edit-form';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [
            'amount' => 'Amount',
            'dateFrom' => 'Start date',
            'dateTo' => 'End date',
        ];
    $formWireKey = 'edit-'.($this->budgetId ?? '0');
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-budget-settings-form'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $sectionLabel }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Edit</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <a href="{{ $listUrl }}"
                       class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                        <i class="ri-arrow-left-line me-1"></i>Back
                    </a>
                </div>
            </div>

            @php
                $hrmsFormErrors = method_exists($this, 'getErrorBag') ? $this->getErrorBag()->all() : [];
            @endphp
            @if (! empty($hrmsFormErrors))
                <div class="mb-4 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-danger" role="alert">
                    <p class="font-semibold mb-0">Please fix the following errors:</p>
                    <ul class="mt-2 list-inside list-disc text-sm mb-0">
                        @foreach ($hrmsFormErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <form
                        id="{{ $formId }}"
                        wire:key="hrms-budget-settings-edit-{{ $formWireKey }}"
                        wire:submit.prevent="saveBudget"
                        novalidate
                        x-data="hrmsBudgetSettingsCreateForm(@js($formId), @js($requiredFields))"
                        x-init="init()"
                    >
                        @include('filament.pages.partials.budget-settings-form-fields', [
                            'boxTitle' => $boxTitle,
                            'submitLabel' => $submitLabel ?? __('Save changes'),
                            'listUrl' => $listUrl,
                        ])
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
</div>

<script>
    window.hrmsBudgetSettingsCreateForm = window.hrmsBudgetSettingsCreateForm || function hrmsBudgetSettingsCreateForm(formId, requiredFields) {
        formId = formId || 'hrms-budget-settings-edit-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsBudgetSettingsCreateForm');
            return { isFormValid: true, missingFieldLabels: [], getMissingFieldLabels() { return []; }, init() {} };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            wireDataKey: 'form',
            datasetGuard: 'hrmsBudgetSettingsCreateFormBound',
            commitHookKey: '__hrmsBudgetSettingsCreateFormCommitHook',
            formIdsForCommit: ['hrms-budget-settings-create-form', 'hrms-budget-settings-edit-form'],
        });
    };
</script>
