{{-- Budget re-appropriation — separate form + history linked to one allocation --}}
@php
    $listUrl = $listUrl ?? '#';
    $sectionLabel = $sectionLabel ?? __('Budget Settings');
    $boxTitle = $boxTitle ?? __('Re-appropriate Budget');
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';
    $formId = 'hrms-budget-settings-reappropriate-form';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : ['amount' => 'Amount'];
    $formWireKey = 'reapp-'.($this->budgetId ?? '0');
    $budget = $budget ?? null;
    $allocation = $allocation ?? [];
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-budget-settings-form', 'hrms-record-view-page'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="__('Re-appropriate')"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="!mb-3"
            >
                <x-slot name="actions">
                    <a href="{{ $listUrl }}"
                       class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                        <i class="ri-arrow-left-line me-1"></i>Back
                    </a>
                </x-slot>
            </x-reusable-page-breadcrumb>

            @include('filament.pages.partials.budget-record-header', [
                'budget' => $budget,
                'sectionLabel' => $sectionLabel,
                'allocation' => $allocation,
                'recordLabel' => __('Budget allocation'),
            ])

            @php
                $hrmsFormErrors = method_exists($this, 'getErrorBag') ? $this->getErrorBag()->all() : [];
            @endphp
            @if (! empty($hrmsFormErrors))
                <div class="mb-4 mt-4 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-danger" role="alert">
                    <p class="font-semibold mb-0">Please fix the following errors:</p>
                    <ul class="mt-2 list-inside list-disc text-sm mb-0">
                        @foreach ($hrmsFormErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-12 gap-x-6 gap-y-6 mt-4">
                <div class="col-span-12">
                    <form
                        id="{{ $formId }}"
                        wire:key="hrms-budget-settings-reapp-{{ $formWireKey }}"
                        wire:submit.prevent="saveReappropriation"
                        novalidate
                        x-data="hrmsBudgetSettingsReappForm(@js($formId), @js($requiredFields))"
                        x-init="init()"
                    >
                        <div class="box">
                            <div class="box-header">
                                <div class="box-title">{{ $boxTitle }}</div>
                            </div>
                            <div class="box-body">
                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
                                    <x-reusable-text-field
                                        wireModel="form.amount"
                                        label="Amount"
                                        :required="true"
                                        errorKey="form.amount"
                                        type="number"
                                        step="0.01"
                                        :min="0.01"
                                        placeholder="0.00"
                                        :colSpan="$twoCol"
                                    />

                                    <x-reusable-date-picker
                                        wireModel="form.dateFrom"
                                        label="Date"
                                        :required="false"
                                        errorKey="form.dateFrom"
                                        placeholder="dd-mm-yyyy"
                                        maxDate=""
                                        minDate=""
                                        :wireLive="false"
                                        :colSpan="$twoCol"
                                    />

                                    <x-hrms.form-textarea-field
                                        wireModel="form.remarks"
                                        label="Remarks"
                                        :required="false"
                                        errorKey="form.remarks"
                                        :rows="3"
                                        :colSpan="$fullCol"
                                    />
                                </div>
                            </div>

                            <x-form-action-row
                                wrapper-class="box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
                                show-when="getMissingFieldLabels().length > 0"
                                labels-expr="getMissingFieldLabels().join(', ')"
                            >
                                <a href="{{ $listUrl }}"
                                   class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                                    <i class="ri-close-line me-1"></i>Cancel
                                </a>
                                <button
                                    type="submit"
                                    class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
                                    wire:loading.attr="disabled"
                                    wire:target="saveReappropriation"
                                    x-bind:disabled="!isFormValid"
                                    x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
                                >
                                    <span wire:loading.remove wire:target="saveReappropriation" class="inline-flex items-center">
                                        <i class="ri-save-line me-1"></i>{{ __('Save') }}
                                    </span>
                                    <span wire:loading wire:target="saveReappropriation" class="inline-flex items-center">
                                        <i class="ri-loader-4-line animate-spin me-1"></i>Saving...
                                    </span>
                                </button>
                            </x-form-action-row>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    @include('partials.record-detail-styles')
    <x-hrms.flatpickr-date-init />
</div>

<script>
    window.hrmsBudgetSettingsReappForm = window.hrmsBudgetSettingsReappForm || function hrmsBudgetSettingsReappForm(formId, requiredFields) {
        formId = formId || 'hrms-budget-settings-reappropriate-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsBudgetSettingsReappForm');
            return { isFormValid: true, missingFieldLabels: [], getMissingFieldLabels() { return []; }, init() {} };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            wireDataKey: 'form',
            datasetGuard: 'hrmsBudgetSettingsReappFormBound',
            commitHookKey: '__hrmsBudgetSettingsReappFormCommitHook',
            formIdsForCommit: ['hrms-budget-settings-reappropriate-form'],
        });
    };
</script>
