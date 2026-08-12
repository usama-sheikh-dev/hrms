@php
    use App\Models\HrmsInactiveReason;
    use App\Support\HrmsEmployeeInactiveReasonOptions;

    $reasonOptions = HrmsInactiveReason::selectOptions();
    $reasonId = (string) ($this->inactiveForm['reasonId'] ?? '');
    $showOther = HrmsEmployeeInactiveReasonOptions::requiresOtherDetail($reasonId);
@endphp

@if($this->showInactiveModal)
    <div
        class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4"
        data-employee-action-modal
        wire:keydown.escape.window="$wire.closeInactiveModal()"
    >
        <div
            class="hrms-employee-action-modal hrms-ref-form-user-mgmt-layout w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl"
            @click.stop
        >
            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="min-w-0">
                    <h3 class="text-lg font-semibold text-slate-900 mb-1">{{ __('Mark employee inactive') }}</h3>
                    <p class="text-sm text-slate-600 mb-0">
                        {{ __('Select the inactive reason') }}
                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                    wire:click="closeInactiveModal"
                    title="{{ __('Close') }}"
                    aria-label="{{ __('Close') }}"
                >
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>

            <div class="grid grid-cols-12 gap-y-3 mb-5">
                <div class="col-span-12">
                    <label class="ti-form-label mb-2 block">
                        {{ __('Inactive Reason') }} <span class="text-danger">*</span>
                    </label>
                    <select
                        wire:model.live="inactiveForm.reasonId"
                        class="form-control form-select w-full @error('inactiveForm.reasonId') border-danger @enderror"
                    >
                        <option value="">{{ __('Select inactive reason') }}</option>
                        @foreach($reasonOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('inactiveForm.reasonId')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                @if($showOther)
                    <div class="col-span-12" wire:key="inactive-reason-other">
                        <label class="ti-form-label mb-2 block">
                            {{ __('Please specify') }} <span class="text-danger">*</span>
                        </label>
                        <textarea
                            wire:model="inactiveForm.reasonOther"
                            rows="3"
                            class="form-control w-full @error('inactiveForm.reasonOther') border-danger @enderror"
                            placeholder="{{ __('Enter reason for marking inactive…') }}"
                        ></textarea>
                        @error('inactiveForm.reasonOther')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                @endif

                <div class="col-span-12">
                    <label class="ti-form-label mb-2 block">
                        {{ __('Inactive Date') }} <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model="inactiveForm.inactiveDate"
                        class="form-control w-full hrms-flatpickr-date-input @error('inactiveForm.inactiveDate') border-danger @enderror"
                        placeholder="dd-mm-yyyy"
                        autocomplete="off"
                        readonly
                    />
                    @error('inactiveForm.inactiveDate')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeInactiveModal">
                    {{ __('Cancel') }}
                </button>
                <button
                    type="button"
                    class="ti-btn ti-btn-danger !border-0 btn-wave"
                    wire:click="confirmMarkInactive"
                    wire:loading.attr="disabled"
                >
                    {{ __('Mark Inactive') }}
                </button>
            </div>
        </div>
    </div>
@endif
