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
@endphp

<div class="md:col-span-2 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
    <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ $title }}</h4>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
            <label class="ti-form-label text-xs mb-1">{{ __('Office type') }}</label>
            <select wire:model.live="transferForm.{{ $side }}OfficeScope" class="form-control w-full text-sm">
                @foreach($officeScopeOptions as $opt)
                    <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                @endforeach
            </select>
        </div>

        @if($scope === HrmsOfficeScope::REGIONAL_OFFICE)
            <div>
                <label class="ti-form-label text-xs mb-1">{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] }}</label>
                <select wire:model.live="transferForm.{{ HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE) }}" class="form-control w-full text-sm">
                    <option value="">{{ __('Select') }}</option>
                    @foreach($this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE) as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if($scope === HrmsOfficeScope::SUB_OFFICE)
            <div>
                <label class="ti-form-label text-xs mb-1">{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] }}</label>
                <select wire:model.live="transferForm.{{ HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE) }}" class="form-control w-full text-sm">
                    <option value="">{{ __('Select') }}</option>
                    @foreach($this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE) as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="ti-form-label text-xs mb-1">{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE] }}</label>
                <select wire:model.live="transferForm.{{ HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_OFFICE) }}" class="form-control w-full text-sm">
                    <option value="">{{ __('Select') }}</option>
                    @foreach($this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_OFFICE) as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label class="ti-form-label text-xs mb-1">{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING] }}</label>
            <select wire:model.live="transferForm.{{ HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_WING) }}" class="form-control w-full text-sm">
                <option value="">{{ __('Select') }}</option>
                @foreach($this->transferOrgOptions($side, HrmsOrganogram::LEVEL_WING) as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="ti-form-label text-xs mb-1">{{ __('Director (section)') }}</label>
            <select wire:model.live="transferForm.{{ HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SECTION) }}" class="form-control w-full text-sm">
                <option value="">{{ __('Select') }}</option>
                @foreach($this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SECTION) as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="ti-form-label text-xs mb-1">{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1] }}</label>
            <select wire:model.live="transferForm.{{ HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_SECTION_1) }}" class="form-control w-full text-sm">
                <option value="">{{ __('Select') }}</option>
                @foreach($this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_1) as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="ti-form-label text-xs mb-1">{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2] }}</label>
            <select wire:model.live="transferForm.{{ HrmsEmployeeTransferPlacement::fieldForLevel($side, HrmsOrganogram::LEVEL_SUB_SECTION_2) }}" class="form-control w-full text-sm">
                <option value="">{{ __('Select') }}</option>
                @foreach($this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_2) as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="ti-form-label text-xs mb-1">{{ __('Designation') }}</label>
            <select wire:model.live="transferForm.{{ $designationField }}" class="form-control w-full text-sm">
                <option value="">{{ __('Select designation') }}</option>
                @foreach($designationOptions as $opt)
                    <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
