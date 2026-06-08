@php
    use App\Models\HrmsOrgUnit;
    use App\Support\HrmsOrganogram;

    $level = $this->orgLevel
        ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null)
        ?? request()->query('level', HrmsOrganogram::LEVEL_WING);

    $parentLevel = HrmsOrganogram::parentLevelFor($level);
    $parentLabel = $parentLevel
        ? (HrmsOrganogram::LEVEL_SINGULAR_LABELS[$parentLevel] ?? 'Parent')
        : null;

    $parentOptions = $parentLevel
        ? HrmsOrgUnit::query()->active()->where('level', $parentLevel)->orderBy('name')->pluck('name', 'id')
        : collect();

    $headName = HrmsOrganogram::headUnitName();
    $codeLocked = (bool) ($codeLocked ?? false);
    $record = method_exists($this, 'getRecord') ? $this->getRecord() : null;
    if ($record && HrmsOrganogram::isCanonicalWing($record)) {
        $codeLocked = true;
    }

    $statusOptions = [
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];
@endphp

<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    @if($level === HrmsOrganogram::LEVEL_WING)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label class="ti-form-label mb-1">Head</label>
            <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
        </div>
    @endif

    @if($parentLevel && $level !== HrmsOrganogram::LEVEL_WING)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label for="org-unit-parent" class="ti-form-label mb-1">{{ $parentLabel }} <span class="text-danger">*</span></label>
            <select
                id="org-unit-parent"
                wire:model="data.parentId"
                class="ti-form-select w-full"
                required
            >
                <option value="">— Select {{ $parentLabel }} —</option>
                @foreach($parentOptions as $parentId => $parentName)
                    <option value="{{ $parentId }}">{{ $parentName }}</option>
                @endforeach
            </select>
            @error('data.parentId')
                <p class="text-danger text-sm mt-1 mb-0">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <x-reusable-text-field
        wireModel="data.name"
        label="{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? 'Unit' }} name"
        :required="true"
        errorKey="data.name"
        placeholder="Name"
        :maxlength="150"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-text-field
        wireModel="data.code"
        label="Code"
        :required="true"
        errorKey="data.code"
        placeholder="Code"
        :maxlength="40"
        :readonly="$codeLocked"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-dropdown
        wireModel="data.status"
        label="Status"
        :required="true"
        errorKey="data.status"
        placeholder="Select status"
        :options="$statusOptions"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
</div>
