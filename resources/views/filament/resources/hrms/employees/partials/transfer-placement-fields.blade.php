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

    $regionalField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE);
    $subOfficeField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_OFFICE);
    $wingField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_WING);
    $sectionField = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SECTION);
    $subSection1Field = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_SECTION_1);
    $subSection2Field = HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_SECTION_2);
@endphp

<div class="min-w-0 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
    <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ $title }}</h4>
    <div class="grid grid-cols-12 gap-3">
        <x-hrms.form-select-field
            wireModel="transferForm.{{ $side }}OfficeScope"
            :label="__('Office type')"
            :colSpan="$fullCol"
            :options="$officeScopeOptions"
        />

        @if($scope === HrmsOfficeScope::REGIONAL_OFFICE)
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $regionalField }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                :colSpan="$fullCol"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
            />
        @endif

        @if($scope === HrmsOfficeScope::SUB_OFFICE)
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $regionalField }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                :colSpan="$halfCol"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
            />
            <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-sub-office-{{ $this->transferForm[$regionalField] ?? '' }}">
                <x-hrms.form-select-field
                    wireModel="transferForm.{{ $subOfficeField }}"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]"
                    colSpan=""
                    :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_OFFICE)"
                />
            </div>
        @endif

        <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-wing-{{ $scope }}-{{ $this->transferForm[$regionalField] ?? '' }}-{{ $this->transferForm[$subOfficeField] ?? '' }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $wingField }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                colSpan=""
                :placeholder="__('Select wing')"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_WING)"
            />
        </div>

        <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-section-{{ $this->transferForm[$wingField] ?? '' }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $sectionField }}"
                :label="__('Director (section)')"
                colSpan=""
                :placeholder="__('Select director')"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SECTION)"
            />
        </div>

        <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-deputy-{{ $this->transferForm[$sectionField] ?? '' }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $subSection1Field }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]"
                colSpan=""
                :placeholder="__('Select deputy director')"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_1)"
            />
        </div>

        <div class="{{ $halfCol }}" wire:key="transfer-{{ $side }}-assistant-{{ $this->transferForm[$subSection1Field] ?? '' }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $subSection2Field }}"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2]"
                colSpan=""
                :placeholder="__('Select assistant director')"
                :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_2)"
            />
        </div>

        <x-hrms.form-select-field
            wireModel="transferForm.{{ $designationField }}"
            :label="__('Designation')"
            :colSpan="$fullCol"
            :placeholder="__('Select designation')"
            :options="$designationOptions"
        />
    </div>
</div>
