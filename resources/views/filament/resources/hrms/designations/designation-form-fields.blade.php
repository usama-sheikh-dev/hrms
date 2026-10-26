{{-- Designation form — employee create field pattern --}}
@php
    use App\Models\HrmsPayScale;
    use App\Support\HrmsEmployeeTypeCatalog;
    use App\Support\HrmsNavttcRoleLevels;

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
    $isRegularType = $returnTypeId !== null && HrmsEmployeeTypeCatalog::isRegularTypeId($returnTypeId);
    $showsOrgType = method_exists($this, 'showsOrgType') && $this->showsOrgType();
    $requiresOrgType = method_exists($this, 'requiresOrgType') && $this->requiresOrgType();
    $orgTypeOptions = $showsOrgType && method_exists($this, 'orgTypeSelectOptions')
        ? $this->orgTypeSelectOptions()
        : [];

    // Pay-scale ids whose selection reveals Org Type (Regular + BPS ≥ 17).
    $orgTypeCascadePayScaleIds = [];
    if ($isRegularType) {
        foreach ($payScaleOptions as $payScaleId => $payScaleName) {
            $bps = HrmsNavttcRoleLevels::parseBpsFromLevel((string) $payScaleName);
            if ($bps !== null && $bps >= 17) {
                $orgTypeCascadePayScaleIds[] = (string) $payScaleId;
            }
        }
    }

    $selectedPayScaleKey = filled($this->data['payScaleId'] ?? null)
        ? (string) $this->data['payScaleId']
        : 'none';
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
                $isProjectScopedType = HrmsEmployeeTypeCatalog::usesProjectDesignations(is_string($typeCode) ? $typeCode : null);
                $projectOptions = $isProjectScopedType
                    ? \App\Models\HrmsProject::query()->active()->orderBy('name')->pluck('name', 'id')->all()
                    : [];
            @endphp

            @if ($isProjectScopedType)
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

            <div
                class="{{ $twoCol }}"
                wire:key="hrms-desig-payscale-{{ $selectedPayScaleKey }}-org-{{ $showsOrgType ? '1' : '0' }}"
                @if ($isRegularType)
                    x-data="{
                        cascadePayScaleIds: @js($orgTypeCascadePayScaleIds),
                        showCascadeLoader: false,
                        markCascadeFromEvent(event) {
                            const li = event.target && event.target.closest
                                ? event.target.closest('li[data-value]')
                                : null;
                            if (! li) {
                                return;
                            }
                            const value = li.getAttribute('data-value');
                            this.showCascadeLoader = this.cascadePayScaleIds.includes(String(value ?? ''));
                        },
                    }"
                    x-on:mousedown.capture="markCascadeFromEvent($event)"
                @endif
            >
                <x-hrms.form-select-field
                    wireModel="data.payScaleId"
                    label="Pay Scale Grade"
                    :required="true"
                    errorKey="data.payScaleId"
                    placeholder="Select Pay Scale Grade"
                    :colSpan="''"
                    :options="$payScaleOptions"
                    :initialValue="$this->data['payScaleId'] ?? null"
                    :reactive="true"
                />
                @if ($isRegularType)
                    {{-- Loader only when BPS ≥ 17 will reveal Org Type --}}
                    <div
                        x-show="showCascadeLoader"
                        x-cloak
                        class="items-center gap-2 mt-2 text-sm text-primary flex"
                        role="status"
                        aria-live="polite"
                    >
                        <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                        <span>{{ __('Loading…') }}</span>
                    </div>
                @endif
            </div>

            @if ($showsOrgType)
                <div
                    class="{{ $twoCol }}"
                    wire:key="hrms-desig-org-type-{{ $selectedPayScaleKey }}-req-{{ $requiresOrgType ? '1' : '0' }}"
                >
                    <div
                        wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="data.payScaleId"
                    >
                        <x-hrms.form-select-field
                            wireModel="data.orgTypeId"
                            label="Org Type"
                            :required="$requiresOrgType"
                            errorKey="data.orgTypeId"
                            placeholder="Select Org Type"
                            :colSpan="''"
                            :options="$orgTypeOptions"
                            :initialValue="$this->data['orgTypeId'] ?? null"
                        />
                    </div>
                </div>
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
