{{-- Shared designation create/edit shell — matches employee create UX --}}
@php
    $pageMode = $pageMode ?? 'create';
    $isCreate = $pageMode === 'create';
    $hubUrl = $hubUrl ?? \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('index');
    $returnTypeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : (filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null);
    $listUrl = $returnTypeId
        ? \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::listUrlForEmployeeType($returnTypeId)
        : ($listUrl ?? $hubUrl);
    $sectionLabel = $sectionLabel ?? __('Designations');
    $typeLabel = $typeLabel ?? null;
    $crumbCurrent = $isCreate ? 'Create' : 'Edit';
    $formId = $isCreate ? 'hrms-designation-create-form' : 'hrms-designation-edit-form';
    $wireSubmit = $isCreate ? 'create' : 'save';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [
            'name' => 'Designation name',
            'status' => 'Status',
        ];
    $formWireKey = $pageMode;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-designation-form'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $hubUrl }}">{{ $sectionLabel }}</a></li>
                            @if (filled($typeLabel))
                                <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $typeLabel }}</a></li>
                            @endif
                            <li class="breadcrumb-item active" aria-current="page">{{ $crumbCurrent }}</li>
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
                        wire:key="hrms-designation-{{ $pageMode }}-{{ $formWireKey }}"
                        wire:submit="{{ $wireSubmit }}"
                        novalidate
                        x-data="hrmsDesignationForm(@js($formId), @js($requiredFields))"
                        x-init="init()"
                    >
                        @include('filament.resources.hrms.designations.designation-form-fields')
                    </form>
                </div>
            </div>
        </div>
    </div>

    <x-hrms.flatpickr-date-init />

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

<script>
    window.hrmsDesignationForm = window.hrmsDesignationForm || function hrmsDesignationForm(formId, requiredFields) {
        formId = formId || 'hrms-designation-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsDesignationForm');
            return { isFormValid: true, missingFieldLabels: [], getMissingFieldLabels() { return []; }, init() {} };
        }

        const formApi = window.createHrmsTouchForm({
            formId: formId,
            requiredFields: {
                ...requiredFields,
                timeScaleBps: requiredFields.timeScaleBps || 'Time Scale BPS',
                timeScaleDate: requiredFields.timeScaleDate || 'Date of Time Scale',
            },
            datasetGuard: 'hrmsDesignationFormBound',
            commitHookKey: '__hrmsDesignationFormCommitHook',
            formIdsForCommit: ['hrms-designation-create-form', 'hrms-designation-edit-form'],
            isFieldRequired: function (key, data, formEl) {
                if (key !== 'timeScaleBps' && key !== 'timeScaleDate') {
                    return true;
                }

                let allowsTimeScale = !!(data.allowsTimeScale === true
                    || data.allowsTimeScale === 1
                    || data.allowsTimeScale === '1'
                    || data.allowsTimeScale === 'true'
                    || data.allowsTimeScale === 'on');

                if (formEl) {
                    const checkbox = Array.from(formEl.querySelectorAll('input[type="checkbox"]')).find((el) => {
                        const wireModel = el.getAttribute('wire:model.live')
                            || el.getAttribute('wire:model')
                            || '';
                        return wireModel === 'data.allowsTimeScale';
                    });
                    if (checkbox) {
                        allowsTimeScale = checkbox.checked;
                    }
                }

                return allowsTimeScale;
            },
        });

        // Preserve Alpine `this` (do not .bind raw api) so $wire/$nextTick/$watch work.
        const baseInit = formApi.init;
        formApi.init = function () {
            baseInit.call(this);
            if (typeof this.$watch === 'function') {
                this.$watch('$wire.data.allowsTimeScale', () => {
                    this.validateAllDebounced();
                    setTimeout(() => this.validateAll(this.submitAttempted), 50);
                    setTimeout(() => this.validateAll(this.submitAttempted), 300);
                });
            }
        };

        return formApi;
    };
</script>
