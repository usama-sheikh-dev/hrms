@php
    use App\Models\HrmsInactiveReason;
    use App\Support\HrmsEmployeeInactiveReasonOptions;

    $reasonOptions = HrmsInactiveReason::selectOptions();
    $reasonId = (string) ($this->inactiveForm['reasonId'] ?? '');
    $showOther = HrmsEmployeeInactiveReasonOptions::requiresOtherDetail($reasonId);
    $otherReasonIds = HrmsInactiveReason::tableReady()
        ? HrmsInactiveReason::query()
            ->active()
            ->where('requiresOtherDetail', true)
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all()
        : [];
    $requiredFields = [
        'reasonId' => __('Inactive Reason'),
        'inactiveDate' => __('Inactive Date'),
        'reasonOther' => __('Please specify'),
    ];
    $formId = 'hrms-inactive-modal-form';
@endphp

@if($this->showInactiveModal)
    {{-- Same shell as Download Profile: box-header / box-body / box-footer; Cancel in footer only (no header X). --}}
    <div
        x-data="{
            visible: true,
            closeNow() {
                this.visible = false;
                window.dispatchEvent(new CustomEvent('hrms-inactive-modal-closing'));
                this.$wire.closeInactiveModal();
            },
        }"
        x-show="visible"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[200] overflow-y-auto overscroll-contain bg-black/60"
        data-employee-action-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="hrms-inactive-modal-title"
        @keydown.escape.window="closeNow()"
    >
        <div class="flex min-h-full items-start justify-center p-3 sm:items-center sm:p-4">
            <form
                id="{{ $formId }}"
                wire:key="hrms-inactive-modal-{{ $this->inactiveModalEmployeeId }}"
                wire:submit.prevent
                novalidate
                {{-- overflow-visible so the reason dropdown is not clipped under the footer
                     (do not use overflow-hidden / overflow-y-auto on this short form). --}}
                class="relative z-10 my-3 sm:my-0 w-full max-w-lg box flex flex-col overflow-visible !bg-white dark:!bg-bodybg shadow-lg border border-defaultborder dark:border-defaultborder/20"
                x-data="hrmsInactiveModalForm(@js($formId), @js($requiredFields), @js($otherReasonIds))"
                x-init="init()"
                @click.stop
            >
                <div class="box-header border-b border-defaultborder dark:border-defaultborder/10 shrink-0 rounded-t-md">
                    <div class="min-w-0">
                        <h5 class="box-title mb-0 inline-flex items-center gap-2" id="hrms-inactive-modal-title">
                            <i class="ri-user-unfollow-line text-danger"></i>
                            {{ __('Mark employee inactive') }}
                        </h5>
                        @if(filled($this->inactiveModalEmployeeLabel))
                            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->inactiveModalEmployeeLabel }}</p>
                        @else
                            <p class="text-sm text-slate-600 mb-0">{{ __('Select the inactive reason') }}</p>
                        @endif
                    </div>
                </div>

                <div class="box-body flex-1 min-h-0 overflow-visible hrms-ref-form-user-mgmt-layout space-y-3">
                    <p class="text-sm text-slate-500 mb-0">
                        {{ __('Select the inactive reason and date. The employee record stays visible in the list.') }}
                    </p>

                    <div class="grid grid-cols-12 gap-y-3">
                        {{-- z-20 so the absolute option panel paints above the footer --}}
                        <div class="col-span-12 relative z-20" wire:key="inactive-reason-select">
                            <x-hrms.form-select-field
                                wireModel="inactiveForm.reasonId"
                                :label="__('Inactive Reason')"
                                :required="true"
                                errorKey="inactiveForm.reasonId"
                                :options="$reasonOptions"
                                placeholder="{{ __('Select inactive reason') }}"
                                :reactive="true"
                                colSpan=""
                            />
                        </div>

                        @if($showOther)
                            <div
                                class="col-span-12"
                                wire:key="inactive-reason-other"
                                x-bind:class="typeof ctlErrClass === 'function' ? ctlErrClass('inactiveForm.reasonOther') : ''"
                            >
                                <label class="ti-form-label mb-2 block">
                                    {{ __('Please specify') }} <span class="text-danger">*</span>
                                </label>
                                <textarea
                                    wire:model.live.debounce.300ms="inactiveForm.reasonOther"
                                    rows="3"
                                    class="form-control w-full @error('inactiveForm.reasonOther') border-danger @enderror"
                                    placeholder="{{ __('Enter reason for marking inactive…') }}"
                                ></textarea>
                                @error('inactiveForm.reasonOther')
                                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                                @enderror
                                @if(! $errors->has('inactiveForm.reasonOther'))
                                    <template x-if="typeof showErr === 'function' && showErr('inactiveForm.reasonOther')">
                                        <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr('inactiveForm.reasonOther')"></span>
                                    </template>
                                @endif
                            </div>
                        @endif

                        <div class="col-span-12" wire:key="inactive-date-field">
                            <x-reusable-date-picker
                                wireModel="inactiveForm.inactiveDate"
                                :label="__('Inactive Date')"
                                :required="true"
                                errorKey="inactiveForm.inactiveDate"
                                placeholder="dd-mm-yyyy"
                                :maxDate="''"
                                :minDate="''"
                                :wireLive="true"
                                colSpan=""
                            />
                        </div>
                    </div>
                </div>

                <x-form-action-row
                    wrapper-class="box-footer relative z-0 rounded-b-md flex flex-col items-stretch gap-2 border-t border-defaultborder dark:border-defaultborder/10 shrink-0 bg-white dark:bg-bodybg w-full min-w-0"
                    show-when="getMissingFieldLabels().length > 0"
                    labels-expr="getMissingFieldLabels().join(', ')"
                >
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                        x-on:click="Alpine.$data($el.closest('[data-employee-action-modal]')).closeNow()"
                    >
                        <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                    </button>
                    <button
                        type="button"
                        class="ti-btn ti-btn-danger !border-0 btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
                        wire:click="confirmMarkInactive"
                        wire:loading.attr="disabled"
                        wire:target="confirmMarkInactive"
                        x-bind:disabled="!isFormValid"
                        x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
                    >
                        <i class="ri-user-unfollow-line me-1" wire:loading.remove wire:target="confirmMarkInactive"></i>
                        <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="confirmMarkInactive"></i>
                        <span wire:loading.remove wire:target="confirmMarkInactive">{{ __('Mark Inactive') }}</span>
                        <span wire:loading wire:target="confirmMarkInactive">{{ __('Saving…') }}</span>
                    </button>
                </x-form-action-row>
            </form>
        </div>
    </div>
@endif

@once
<script>
    window.hrmsInactiveModalForm = window.hrmsInactiveModalForm || function hrmsInactiveModalForm(formId, requiredFields, otherReasonIds) {
        formId = formId || 'hrms-inactive-modal-form';
        requiredFields = requiredFields || {};
        otherReasonIds = (otherReasonIds || []).map(String);

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsInactiveModalForm');
            return {
                isFormValid: true,
                missingFieldLabels: [],
                getMissingFieldLabels() { return []; },
                showErr() { return ''; },
                ctlErrClass() { return ''; },
                init() {},
            };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            wireDataKey: 'inactiveForm',
            wirePrefix: 'inactiveForm.',
            datasetGuard: 'hrmsInactiveModalFormBound',
            commitHookKey: '__hrmsInactiveModalFormCommitHook',
            formIdsForCommit: [formId],
            isFieldRequired: function (key, data) {
                if (key === 'reasonOther') {
                    return otherReasonIds.indexOf(String(data?.reasonId ?? '')) !== -1;
                }
                return true;
            },
        });
    };
</script>
@endonce
