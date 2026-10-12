@php
    $inline = $inline ?? false;
    $epoch = (int) ($this->transferFormEpoch ?? 0);
@endphp

<div wire:key="transfer-action-form-{{ $epoch }}">
    <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Record transfer') }}</h4>
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3 mb-4">
        @include('filament.resources.hrms.employees.partials.transfer-placement-fields', [
            'side' => 'from',
            'title' => __('From placement'),
            'officeScopeOptions' => $officeScopeOptions,
            'designationOptions' => $designations,
        ])
        @include('filament.resources.hrms.employees.partials.transfer-placement-fields', [
            'side' => 'to',
            'title' => __('To placement'),
            'officeScopeOptions' => $officeScopeOptions,
            'designationOptions' => $designations,
        ])
    </div>
    <div class="grid grid-cols-1 gap-3 mb-4">
        <div>
            <label class="ti-form-label text-xs mb-1">{{ __('Order number') }}</label>
            <input
                type="text"
                wire:model.blur="transferForm.orderNumber"
                value="{{ $this->transferForm['orderNumber'] ?? '' }}"
                class="form-control w-full text-sm"
            />
        </div>
        <div>
            <label class="ti-form-label text-xs mb-1">{{ __('Order date') }}</label>
            <input
                type="text"
                wire:model="transferForm.orderDate"
                value="{{ $this->transferForm['orderDate'] ?? '' }}"
                class="form-control w-full text-sm hrms-flatpickr-date-input"
                placeholder="dd-mm-yyyy"
                autocomplete="off"
                readonly
            />
            @error('transferForm.orderDate')
                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
            @enderror
        </div>
        <x-reusable-date-picker
            wireModel="transferForm.effectiveDate"
            label="Effective date"
            :required="true"
            errorKey="transferForm.effectiveDate"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            colSpan="col-span-12"
        />
        <div wire:key="transfer-status-{{ $epoch }}">
            <x-hrms.form-select-field
                wireModel="transferForm.status"
                :label="__('Status')"
                :options="[
                    'pending' => __('Pending'),
                    'approved' => __('Approved'),
                    'completed' => __('Completed'),
                    'cancelled' => __('Cancelled'),
                ]"
                :reactive="true"
                colSpan=""
            />
        </div>
        <div>
            <label class="ti-form-label text-xs mb-1">{{ __('Reason') }}</label>
            <textarea wire:model.blur="transferForm.reason" rows="2" class="form-control w-full text-sm">{{ $this->transferForm['reason'] ?? '' }}</textarea>
        </div>
        <div>
            <label class="ti-form-label text-xs mb-1">{{ __('Remarks') }}</label>
            <textarea wire:model.blur="transferForm.remarks" rows="2" class="form-control w-full text-sm">{{ $this->transferForm['remarks'] ?? '' }}</textarea>
        </div>
    </div>
</div>
