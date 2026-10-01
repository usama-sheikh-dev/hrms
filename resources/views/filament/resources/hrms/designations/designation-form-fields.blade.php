{{-- Designation form — employee create field pattern --}}
@php
    use App\Models\HrmsPayScale;

    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';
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
    $allowsTimeScale = filter_var($this->data['allowsTimeScale'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $showTimeScale = $showTimeScale
        ?? (method_exists($this, 'supportsTimeScale') ? $this->supportsTimeScale() : true);
    $payScaleOptions = HrmsPayScale::selectOptionsForEmployeeType($returnTypeId);
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Designation') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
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

            <x-hrms.form-select-field
                wireModel="data.payScaleId"
                label="Pay Scale Grade"
                :required="true"
                errorKey="data.payScaleId"
                placeholder="Select Pay Scale Grade"
                :colSpan="$twoCol"
                :options="$payScaleOptions"
                :initialValue="$this->data['payScaleId'] ?? null"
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
            />

            @if ($showTimeScale)
                <div
                    class="{{ $fullCol }}"
                    wire:key="hrms-designation-time-scale-{{ $allowsTimeScale ? 'on' : 'off' }}"
                    x-data="{ enabled: @js($allowsTimeScale) }"
                >
                    <div class="{{ $twoCol }} max-w-full">
                        <label class="ti-form-label mb-2 block">{{ __('Time Scale') }}</label>
                        <div class="flex items-center min-h-[2.5rem]">
                            <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-800 cursor-pointer select-none mb-0">
                                <input
                                    type="checkbox"
                                    wire:model.live="data.allowsTimeScale"
                                    x-on:change="enabled = $event.target.checked"
                                    class="form-check-input h-4 w-4 shrink-0 rounded border-slate-400 text-primary focus:ring-primary/30"
                                />
                                <span x-text="enabled ? @js(__('Enabled')) : @js(__('Enable time scale'))"></span>
                            </label>
                        </div>
                        @error('data.allowsTimeScale')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>

                    <div
                        class="mt-3 w-full rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-3 md:px-4"
                        x-show="enabled"
                        x-cloak
                    >
                        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                            <x-reusable-text-field
                                wireModel="data.timeScaleBps"
                                label="Time Scale BPS"
                                type="number"
                                :required="true"
                                :htmlRequired="false"
                                errorKey="data.timeScaleBps"
                                placeholder="e.g. 17"
                                :min="1"
                                :max="22"
                                :colSpan="$twoCol"
                            />

                            <x-reusable-date-picker
                                wireModel="data.timeScaleDate"
                                label="Date of Time Scale"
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
