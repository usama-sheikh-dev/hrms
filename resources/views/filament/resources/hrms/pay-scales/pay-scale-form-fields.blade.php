{{-- Pay scale form — designation Pay Scale Grade abbreviation pattern --}}
@php
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';
    $isCreate = ! (isset($this->record) && $this->record && $this->record->exists);
    $returnTypeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : (filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null);
    $listUrl = $returnTypeId
        ? \App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource::listUrlForEmployeeType($returnTypeId)
        : ($listUrl ?? \App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource::getUrl('index'));
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
    $namePlaceholder = $namePlaceholder
        ?? \App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource::namePlaceholderForType($returnTypeId);
    $nameFormatHint = $nameFormatHint
        ?? \App\Filament\Resources\HrmsPayScales\HrmsPayScaleResource::nameFormatHintForType($returnTypeId);
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Pay Scale') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-reusable-text-field
                wireModel="data.name"
                label="Pay Scale Grade"
                :required="true"
                :htmlRequired="false"
                errorKey="data.name"
                :placeholder="$namePlaceholder"
                :maxlength="50"
                :colSpan="$twoCol"
            />

            <x-hrms.form-select-field
                wireModel="data.status"
                label="Status"
                :required="true"
                errorKey="data.status"
                placeholder="Select Status"
                :colSpan="$twoCol"
                :options="[
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ]"
                :initialValue="$this->data['status'] ?? null"
            />

            <div class="{{ $fullCol }}">
                <p class="text-[0.8125rem] text-textmuted m-0">
                    {{ $nameFormatHint }}
                </p>
            </div>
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
