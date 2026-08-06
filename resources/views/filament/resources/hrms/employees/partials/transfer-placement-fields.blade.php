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
@endphp

<div class="min-w-0 rounded-lg border border-slate-200 bg-slate-50/70 p-3" wire:key="transfer-{{ $side }}-block-{{ $epoch }}">
    <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ $title }}</h4>
    <div class="grid grid-cols-12 gap-3">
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
            <div class="{{ $fullCol }}" wire:key="transfer-{{ $side }}-regional-{{ $epoch }}-{{ $officeScopeValue ?? 'x' }}" wire:ignore>
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $regionalField }}"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                    colSpan=""
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                    :reactive="true"
                    :initialValue="$regionalValue"
                />
            </div>
        @endif

        @if($scope === HrmsOfficeScope::SUB_OFFICE)
            <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-regional-{{ $epoch }}-{{ $officeScopeValue ?? 'x' }}" wire:ignore>
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $regionalField }}"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                    colSpan=""
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                    :reactive="true"
                    :initialValue="$regionalValue"
                />
            </div>
            <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-sub-office-{{ $epoch }}-{{ $regionalValue ?? 'none' }}" wire:ignore>
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $subOfficeField }}"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]"
                    colSpan=""
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_OFFICE)"
                    :reactive="true"
                    :initialValue="$subOfficeValue"
                />
            </div>
        @endif

        <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-wing-{{ $epoch }}-{{ $wingParentKey }}" wire:ignore>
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

        <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-section-{{ $epoch }}-{{ $wingValue ?? 'none' }}" wire:ignore>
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

        <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-deputy-{{ $epoch }}-{{ $sectionValue ?? 'none' }}" wire:ignore>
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

        <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-assistant-{{ $epoch }}-{{ $subSection1Value ?? 'none' }}" wire:ignore>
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
