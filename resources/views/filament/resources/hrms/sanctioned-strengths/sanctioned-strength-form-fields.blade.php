@php
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';
    $isCreate = ! (isset($this->record) && $this->record && $this->record->exists);
    $returnTypeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : (filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null);
    $listUrl = $returnTypeId
        ? \App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource::listUrlForEmployeeType($returnTypeId)
        : ($listUrl ?? \App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource::getUrl('index'));
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
    $requiresProject = (bool) ($requiresProject ?? (method_exists($this, 'requiresProject') ? $this->requiresProject() : false));
    $projectOptions = $projectOptions ?? (method_exists($this, 'projectOptions') ? $this->projectOptions() : []);
    $designationOptions = $designationOptions ?? (method_exists($this, 'designationOptions') ? $this->designationOptions() : []);
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Sanctioned Strength') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            @if ($requiresProject)
                <x-hrms.form-select-field
                    wireModel="data.projectId"
                    label="Project"
                    :required="true"
                    errorKey="data.projectId"
                    placeholder="Select Project"
                    :colSpan="$twoCol"
                    :options="$projectOptions"
                    :initialValue="$this->data['projectId'] ?? null"
                    :reactive="true"
                />
            @endif

            <div
                class="{{ $twoCol }}"
                wire:key="hrms-ss-designation-{{ $this->data['projectId'] ?? 'none' }}"
            >
                <x-hrms.form-select-field
                    wireModel="data.designationId"
                    label="Designation"
                    :required="true"
                    errorKey="data.designationId"
                    placeholder="Select Designation"
                    :colSpan="''"
                    :options="$designationOptions"
                    :initialValue="$this->data['designationId'] ?? null"
                />
            </div>

            <x-reusable-text-field
                wireModel="data.sanctioned"
                label="Sanctioned"
                :required="true"
                :htmlRequired="false"
                errorKey="data.sanctioned"
                placeholder="e.g. 10"
                :maxlength="5"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.contingentSlots"
                label="Contingent slots"
                :required="false"
                :htmlRequired="false"
                errorKey="data.contingentSlots"
                placeholder="0"
                :maxlength="5"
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
                <label class="ti-form-label mb-2 block">{{ __('Remarks') }}</label>
                <textarea
                    wire:model="data.remarks"
                    class="form-control w-full"
                    rows="3"
                    maxlength="2000"
                    placeholder="{{ __('Optional remarks') }}"
                ></textarea>
                @error('data.remarks')
                    <p class="text-danger text-xs mt-1 mb-0">{{ $message }}</p>
                @enderror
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
