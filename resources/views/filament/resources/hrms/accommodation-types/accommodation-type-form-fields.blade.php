{{-- Accommodation type form — employee create field pattern --}}
@php
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isCreate = ! (isset($this->record) && $this->record && $this->record->exists);
    $listUrl = $listUrl ?? \App\Filament\Resources\HrmsAccommodationTypes\HrmsAccommodationTypeResource::getUrl('index');
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Accommodation type') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-reusable-text-field
                wireModel="data.name"
                label="Name"
                :required="true"
                errorKey="data.name"
                placeholder="Enter name"
                :maxlength="100"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.code"
                label="Code"
                :required="true"
                errorKey="data.code"
                placeholder="{{ $isCreate ? __('Auto-generated on save') : '' }}"
                :maxlength="50"
                :readonly="true"
                :colSpan="$twoCol"
                infoText="{{ $isCreate ? __('Assigned automatically as ACC-#### on save. Existing house-requisition codes are left unchanged.') : null }}"
            />

            @if (! $isCreate)
                <x-hrms.form-select-field
                    wireModel="data.status"
                    label="Status"
                    :required="true"
                    errorKey="data.status"
                    placeholder="Select status"
                    :colSpan="$twoCol"
                    :options="[
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]"
                />
            @endif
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
