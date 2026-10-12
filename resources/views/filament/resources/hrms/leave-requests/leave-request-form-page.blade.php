{{-- Shared leave request create/edit shell — matches org-unit / employee create UX --}}
@php
    $pageMode = $pageMode ?? 'edit';
    $isCreate = $pageMode === 'create';
    $listUrl = $listUrl ?? '#';
    $boxTitle = $boxTitle ?? ($isCreate ? __('Create leave') : __('Edit leave request'));
    $sectionLabel = $sectionLabel ?? __('Leave Management');
    $crumbCurrent = $isCreate ? 'Create' : 'Edit';
    $formId = $isCreate ? 'hrms-leave-request-create-form' : 'hrms-leave-request-edit-form';
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate
        ? (\App\Support\HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user()) ? 'Save' : 'Submit')
        : 'Update';
    $submitLoadingText = $isCreate
        ? (\App\Support\HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user()) ? 'Saving...' : 'Submitting...')
        : 'Updating...';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [
            'leaveTypeId' => 'Leave type',
            'startDate' => 'From Date',
            'endDate' => 'To Date',
            'reason' => 'Reason / details',
        ];
    $formWireKey = $pageMode;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $sectionLabel }}</a></li>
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
                        wire:key="hrms-leave-request-{{ $pageMode }}-{{ $formWireKey }}"
                        wire:submit="{{ $wireSubmit }}"
                        novalidate
                        x-data="hrmsLeaveRequestForm(@js($formId), @js($requiredFields))"
                        x-init="init()"
                    >
                        <div class="box">
                            <div class="box-header">
                                <div class="box-title">{{ $boxTitle }}</div>
                            </div>
                            <div class="box-body">
                                @include('filament.resources.hrms.leave-requests.leave-request-form-fields')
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
                                    wire:target="{{ $wireSubmit }}"
                                    x-bind:disabled="!isFormValid"
                                    x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
                                >
                                    <span wire:loading.remove wire:target="{{ $wireSubmit }}" class="inline-flex items-center">
                                        <i class="ri-save-line me-1"></i>{{ $submitText }}
                                    </span>
                                    <span wire:loading wire:target="{{ $wireSubmit }}" class="inline-flex items-center">
                                        <i class="ri-loader-4-line animate-spin me-1"></i>{{ $submitLoadingText }}
                                    </span>
                                </button>
                            </x-form-action-row>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <x-hrms.flatpickr-date-init />

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

<script>
    window.hrmsLeaveRequestForm = window.hrmsLeaveRequestForm || function hrmsLeaveRequestForm(formId, requiredFields) {
        formId = formId || 'hrms-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsLeaveRequestForm');
            return { isFormValid: true, missingFieldLabels: [], getMissingFieldLabels() { return []; }, init() {} };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            datasetGuard: 'hrmsLeaveRequestFormBound',
            commitHookKey: '__hrmsLeaveRequestFormCommitHook',
            formIdsForCommit: ["hrms-leave-request-create-form","hrms-leave-request-edit-form"],
        });
    };
</script>
