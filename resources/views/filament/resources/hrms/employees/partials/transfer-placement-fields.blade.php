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
    $compactCol = 'col-span-12';

    $regionalField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
    $subOfficeField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_OFFICE);
    $wingField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_WING);
    $sectionField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SECTION);
    $subSection1Field = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_SECTION_1);
    $subSection2Field = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_SECTION_2);
@endphp

<div class="md:col-span-2 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
    <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ $title }}</h4>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <x-hrms.form-select-field
            wireModel="transferForm.{{ $side }}OfficeScope"
            :label="__('Office type')"
            :colSpan="$compactCol"
            :options="$officeScopeOptions"
        />

        @if($scope === HrmsOfficeScope::REGIONAL_OFFICE)
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $regionalField }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                :colSpan="$compactCol"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
            />
        @endif

        @if($scope === HrmsOfficeScope::SUB_OFFICE)
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $regionalField }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                :colSpan="$compactCol"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
            />
            <div wire:key="transfer-{{ $side }}-sub-office-{{ $this->transferForm[$regionalField] ?? '' }}">
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $subOfficeField }}"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]"
                    :colSpan="$compactCol"
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_OFFICE)"
                />
            </div>
        @endif

        <div wire:key="transfer-{{ $side }}-wing-{{ $scope }}-{{ $this->transferForm[$regionalField] ?? '' }}-{{ $this->transferForm[$subOfficeField] ?? '' }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $wingField }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                :colSpan="$compactCol"
                :placeholder="__('Select wing')"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_WING)"
            />
        </div>

        <div wire:key="transfer-{{ $side }}-section-{{ $this->transferForm[$wingField] ?? '' }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $sectionField }}"
                :label="__('Director (section)')"
                :colSpan="$compactCol"
                :placeholder="__('Select director')"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SECTION)"
            />
        </div>

        <div wire:key="transfer-{{ $side }}-deputy-{{ $this->transferForm[$sectionField] ?? '' }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $subSection1Field }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]"
                :colSpan="$compactCol"
                :placeholder="__('Select deputy director')"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_1)"
            />
        </div>

        <div wire:key="transfer-{{ $side }}-assistant-{{ $this->transferForm[$subSection1Field] ?? '' }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $subSection2Field }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2]"
                :colSpan="$compactCol"
                :placeholder="__('Select assistant director')"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_2)"
            />
        </div>

        <x-hrms.form-select-field
            wireModel="transferForm.{{ $designationField }}"
            :label="__('Designation')"
            :colSpan="$compactCol"
            :placeholder="__('Select designation')"
            :options="$designationOptions"
        />
    </div>
</div>
