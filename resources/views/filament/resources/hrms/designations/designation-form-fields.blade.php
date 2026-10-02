{{-- Designation form — employee create field pattern --}}
@php
    use App\Models\HrmsPayScale;

    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isCreate = ! (isset($this->record) && $this->record && $this->record->exists);
    $returnTypeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : (filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null);
    $listUrl = $returnTypeId
        ? \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::listUrlForEmployeeType($returnTypeId)
        : ($listUrl ?? \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('index'));
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
    $payScaleOptions = HrmsPayScale::selectOptionsForEmployeeType($returnTypeId);
    $requiresOrgType = method_exists($this, 'requiresOrgType') && $this->requiresOrgType();
    $orgTypeOptions = $requiresOrgType && method_exists($this, 'orgTypeSelectOptions')
        ? $this->orgTypeSelectOptions()
        : [];
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Designation') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            @php
                $typeCode = filled($returnTypeId)
                    ? \App\Models\HrmsEmployeeType::query()->whereKey($returnTypeId)->value('code')
                    : null;
                $isContractType = \App\Support\HrmsEmployeeTypeCatalog::isContractCode(is_string($typeCode) ? $typeCode : null);
                $projectOptions = $isContractType
                    ? \App\Models\HrmsProject::query()->active()->orderBy('name')->pluck('name', 'id')->all()
                    : [];
            @endphp

            @if ($isContractType)
                <x-hrms.form-select-field
                    wireModel="data.projectId"
                    label="Project"
                    :required="true"
                    errorKey="data.projectId"
                    placeholder="Select Project"
                    :colSpan="$twoCol"
                    :options="$projectOptions"
                    :initialValue="$this->data['projectId'] ?? null"
                />
            @endif

            <x-reusable-text-field
                wireModel="data.name"
                label="Designation name"
                :required="true"
                :htmlRequired="false"
                errorKey="data.name"
                placeholder="e.g. Assistant Director"
                :maxlength="255"
                :colSpan="$twoCol"
            />

            <x-hrms.form-select-field
                wireModel="data.payScaleId"
                label="Pay Scale Grade"
                :required="true"
                errorKey="data.payScaleId"
                placeholder="Select Pay Scale Grade"
                :colSpan="$twoCol"
                :options="$payScaleOptions"
                :initialValue="$this->data['payScaleId'] ?? null"
                :reactive="true"
            />

            @if ($requiresOrgType)
                <x-hrms.form-select-field
                    wireModel="data.orgTypeId"
                    label="Org Type"
                    :required="true"
                    errorKey="data.orgTypeId"
                    placeholder="Select Org Type"
                    :colSpan="$twoCol"
                    :options="$orgTypeOptions"
                    :initialValue="$this->data['orgTypeId'] ?? null"
                />
            @endif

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
