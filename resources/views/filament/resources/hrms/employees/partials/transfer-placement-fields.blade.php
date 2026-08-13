@props([
    'side',
    'title',
])

@php
    use App\Support\HrmsEmployeeTransferPlacement;
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $scope = ($this->transferForm[$side.'OfficeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
    $designationField = HrmsEmployeeTransferPlacement::designationField($side);
    $designationOptions = $designationOptions ?? [];
    $fullCol = 'col-span-12 min-w-0';
    $halfCol = 'col-span-12 sm:col-span-6 min-w-0';
    $epoch = (int) ($this->transferFormEpoch ?? 0);

    $regionalField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
    $subOfficeField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_OFFICE);
    $wingField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_WING);
    $sectionField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SECTION);
    $subSection1Field = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_SECTION_1);
    $subSection2Field = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_SECTION_2);

    $officeScopeValue = $this->transferForm[$side.'OfficeScope'] ?? null;
    $regionalValue = $this->transferForm[$regionalField] ?? null;
    $subOfficeValue = $this->transferForm[$subOfficeField] ?? null;
    $wingValue = $this->transferForm[$wingField] ?? null;
    $sectionValue = $this->transferForm[$sectionField] ?? null;
    $subSection1Value = $this->transferForm[$subSection1Field] ?? null;
    $subSection2Value = $this->transferForm[$subSection2Field] ?? null;
    $designationValue = $this->transferForm[$designationField] ?? null;

    // Remount children when parents change (fresh options). Epoch remounts the whole
    // block after save/init so wire:ignore does not keep a stale empty Alpine state.
    $wingParentKey = $scope.'-'.($regionalValue ?? '').'-'.($subOfficeValue ?? '');

    $scopeTarget = 'transferForm.'.$side.'OfficeScope';
    $regionalTarget = 'transferForm.'.$regionalField;
    $subOfficeTarget = 'transferForm.'.$subOfficeField;
    $wingTarget = 'transferForm.'.$wingField;
    $sectionTarget = 'transferForm.'.$sectionField;
    $subSection1Target = 'transferForm.'.$subSection1Field;

    $wingLoadingTargets = implode(', ', array_filter([
        $scopeTarget,
        $regionalTarget,
        $subOfficeTarget,
    ]));
    $sectionLoadingTargets = $wingTarget;
    $deputyLoadingTargets = $sectionTarget;
    $assistantLoadingTargets = $subSection1Target;
@endphp

<div class="min-w-0 rounded-lg border border-slate-200 bg-slate-50/70 p-3" wire:key="transfer-{{ $side }}-block-{{ $epoch }}">
    <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ $title }}</h4>
    <div class="grid grid-cols-12 gap-3">
        {{-- Outside wire:ignore so destination placement errors remorph with Livewire. --}}
        @if($side === 'to')
            <div class="{{ $fullCol }}">
                @error('transferForm.toOrgWingId')
                    <span class="text-danger text-xs block font-medium">{{ $message }}</span>
                @enderror
            </div>
        @endif
        {{-- wire:ignore: Alpine selection survives sibling Livewire remorphs. --}}
        <div class="{{ $fullCol }}" wire:key="transfer-{{ $side }}-scope-{{ $epoch }}" wire:ignore>
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $side }}OfficeScope"
                :label="__('Office type')"
                colSpan=""
                :options="$officeScopeOptions"
                :reactive="true"
                :initialValue="$officeScopeValue"
            />
        </div>

        @if($scope === HrmsOfficeScope::REGIONAL_OFFICE)
            <div
                class="{{ $fullCol }} relative"
                wire:key="transfer-{{ $side }}-regional-{{ $epoch }}-{{ $officeScopeValue ?? 'x' }}"
                wire:loading.class="hrms-cascade-loading-active pointer-events-none"
                wire:target="{{ $scopeTarget }}"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="transferForm.{{ $regionalField }}"
                        :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                        colSpan=""
                        :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                        :reactive="true"
                        :initialValue="$regionalValue"
                    />
                </div>
                <x-hrms.field-loading-overlay :wireTarget="$scopeTarget" />
            </div>
        @endif

        @if($scope === HrmsOfficeScope::SUB_OFFICE)
            <div
                class="{{ $halfCol }} relative"
                wire:key="transfer-{{ $side }}-regional-{{ $epoch }}-{{ $officeScopeValue ?? 'x' }}"
                wire:loading.class="hrms-cascade-loading-active pointer-events-none"
                wire:target="{{ $scopeTarget }}"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="transferForm.{{ $regionalField }}"
                        :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                        colSpan=""
                        :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                        :reactive="true"
                        :initialValue="$regionalValue"
                    />
                </div>
                <x-hrms.field-loading-overlay :wireTarget="$scopeTarget" />
            </div>
            <div
                class="{{ $halfCol }} relative"
                wire:key="transfer-{{ $side }}-sub-office-{{ $epoch }}-{{ $regionalValue ?? 'none' }}"
                wire:loading.class="hrms-cascade-loading-active pointer-events-none"
                wire:target="{{ $scopeTarget }}, {{ $regionalTarget }}"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="transferForm.{{ $subOfficeField }}"
                        :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]"
                        colSpan=""
                        :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_OFFICE)"
                        :reactive="true"
                        :initialValue="$subOfficeValue"
                    />
                </div>
                <x-hrms.field-loading-overlay wireTarget="{{ $scopeTarget }}, {{ $regionalTarget }}" />
            </div>
        @endif

        <div
            class="{{ $halfCol }} relative"
            wire:key="transfer-{{ $side }}-wing-{{ $epoch }}-{{ $wingParentKey }}"
            wire:loading.class="hrms-cascade-loading-active pointer-events-none"
            wire:target="{{ $wingLoadingTargets }}"
        >
            <div wire:ignore>
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $wingField }}"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                    colSpan=""
                    :placeholder="__('Select wing')"
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_WING)"
                    :reactive="true"
                    :initialValue="$wingValue"
                />
            </div>
            <x-hrms.field-loading-overlay :wireTarget="$wingLoadingTargets" />
        </div>

        <div
            class="{{ $halfCol }} relative"
            wire:key="transfer-{{ $side }}-section-{{ $epoch }}-{{ $wingValue ?? 'none' }}"
            wire:loading.class="hrms-cascade-loading-active pointer-events-none"
            wire:target="{{ $sectionLoadingTargets }}"
        >
            <div wire:ignore>
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $sectionField }}"
                    :label="__('Director (section)')"
                    colSpan=""
                    :placeholder="__('Select director')"
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SECTION)"
                    :reactive="true"
                    :initialValue="$sectionValue"
                />
            </div>
            <x-hrms.field-loading-overlay :wireTarget="$sectionLoadingTargets" />
        </div>

        <div
            class="{{ $halfCol }} relative"
            wire:key="transfer-{{ $side }}-deputy-{{ $epoch }}-{{ $sectionValue ?? 'none' }}"
            wire:loading.class="hrms-cascade-loading-active pointer-events-none"
            wire:target="{{ $deputyLoadingTargets }}"
        >
            <div wire:ignore>
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $subSection1Field }}"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]"
                    colSpan=""
                    :placeholder="__('Select deputy director')"
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                    :reactive="true"
                    :initialValue="$subSection1Value"
                />
            </div>
            <x-hrms.field-loading-overlay :wireTarget="$deputyLoadingTargets" />
        </div>

        <div
            class="{{ $halfCol }} relative"
            wire:key="transfer-{{ $side }}-assistant-{{ $epoch }}-{{ $subSection1Value ?? 'none' }}"
            wire:loading.class="hrms-cascade-loading-active pointer-events-none"
            wire:target="{{ $assistantLoadingTargets }}"
        >
            <div wire:ignore>
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $subSection2Field }}"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2]"
                    colSpan=""
                    :placeholder="__('Select assistant director')"
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                    :reactive="true"
                    :initialValue="$subSection2Value"
                />
            </div>
            <x-hrms.field-loading-overlay :wireTarget="$assistantLoadingTargets" />
        </div>

        <div class="{{ $fullCol }}" wire:key="transfer-{{ $side }}-designation-{{ $epoch }}" wire:ignore>
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $designationField }}"
                :label="__('Designation')"
                colSpan=""
                :placeholder="__('Select designation')"
                :options="$designationOptions"
                :reactive="true"
                :initialValue="$designationValue"
            />
        </div>
    </div>
</div>
