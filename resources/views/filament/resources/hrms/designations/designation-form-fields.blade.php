{{-- Designation form — employee create field pattern --}}
@php
    use App\Models\HrmsEmployeeType;
    use App\Support\HrmsPayScaleGrades;

    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';
    $isCreate = ! (isset($this->record) && $this->record && $this->record->exists);
    $listUrl = $listUrl ?? \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('index');
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
    $allowsTimeScale = (bool) ($this->data['allowsTimeScale'] ?? false);
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Designation details') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-hrms.form-select-field
                wireModel="data.employeeTypeId"
                label="Employment Type"
                :required="true"
                errorKey="data.employeeTypeId"
                placeholder="Select employment type"
                :colSpan="$twoCol"
                :options="HrmsEmployeeType::employmentDetailSelectOptions()"
            />

            <x-reusable-text-field
                wireModel="data.name"
                label="Designation name"
                :required="true"
                errorKey="data.name"
                placeholder="e.g. Assistant Director"
                :maxlength="255"
                :colSpan="$twoCol"
            />

            <x-hrms.form-select-field
                wireModel="data.payScaleGrade"
                label="Pay Scale Grade"
                errorKey="data.payScaleGrade"
                placeholder="Select pay scale grade"
                :colSpan="$twoCol"
                :options="HrmsPayScaleGrades::selectOptions()"
            />

            <div class="{{ $twoCol }}">
                @include('filament.resources.hrms.designations.partials.time-scale-checkbox')
            </div>

            @if ($allowsTimeScale)
                <div class="{{ $fullCol }}">
                    <div class="w-full rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-3 md:px-4">
                        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                            <x-reusable-text-field
                                wireModel="data.timeScaleBps"
                                label="Time Scale BPS"
                                type="number"
                                :required="true"
                                errorKey="data.timeScaleBps"
                                placeholder="e.g. 17"
                                :min="1"
                                :max="22"
                                :colSpan="$twoCol"
                            />

                            <x-reusable-date-picker
                                wireModel="data.timeScaleDate"
                                label="Set Date of Time Scale"
                                :required="true"
                                errorKey="data.timeScaleDate"
                                placeholder="dd-mm-yyyy"
                                :maxDate="null"
                                :wireLive="true"
                                :colSpan="$twoCol"
                            />
                        </div>
                    </div>
                </div>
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
