@php
    use App\Models\HrmsOrgUnit;
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $level = $this->orgLevel
        ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null)
        ?? request()->query('level', HrmsOrganogram::LEVEL_WING);

    $parentLevel = HrmsOrganogram::parentLevelFor($level);
    $parentLabel = $parentLevel
        ? (HrmsOrganogram::LEVEL_SINGULAR_LABELS[$parentLevel] ?? 'Parent')
        : null;

    $record = method_exists($this, 'getRecord') ? $this->getRecord() : null;
    $usesOfficeScope = HrmsOrganogram::usesOfficeScope($level);
    $officeScope = $this->data['officeScope'] ?? $record?->officeScope ?? HrmsOfficeScope::HEAD_OFFICE;

    $headName = HrmsOrganogram::headUnitName();
    $headOrgId = HrmsOrganogram::headUnit()?->id;

    $regionalOfficeOptions = HrmsOrgUnit::query()
        ->active()
        ->where('level', HrmsOrganogram::LEVEL_REGIONAL_OFFICE)
        ->orderBy('name')
        ->pluck('name', 'id');

    $subOfficeOptions = HrmsOrgUnit::query()
        ->active()
        ->where('level', HrmsOrganogram::LEVEL_SUB_OFFICE)
        ->orderBy('name')
        ->pluck('name', 'id');

    $isWingLevel = $level === HrmsOrganogram::LEVEL_WING;
    $isSectionLevel = $level === HrmsOrganogram::LEVEL_SECTION;
    $isDeputyDirectorLevel = $level === HrmsOrganogram::LEVEL_SUB_SECTION_1;
    $isAssistantDirectorLevel = $level === HrmsOrganogram::LEVEL_SUB_SECTION_2;
    $usesWingDirectorCascade = $isDeputyDirectorLevel || $isAssistantDirectorLevel;

    $cascadeWingId = $this->data['cascadeWingId'] ?? null;
    $cascadeSectionId = $this->data['cascadeSectionId'] ?? null;

    $wingOptions = collect();
    $directorOptions = collect();
    $deputyDirectorOptions = collect();
    if ($usesWingDirectorCascade) {
        $wingOptions = HrmsOrgUnit::query()
            ->active()
            ->where('level', HrmsOrganogram::LEVEL_WING)
            ->when(filled($officeScope), fn ($q) => $q->where('officeScope', $officeScope))
            ->orderBy('name')
            ->pluck('name', 'id');

        if (filled($cascadeWingId)) {
            $directorOptions = HrmsOrgUnit::query()
                ->active()
                ->where('level', HrmsOrganogram::LEVEL_SECTION)
                ->where('parentId', $cascadeWingId)
                ->when(filled($officeScope), fn ($q) => $q->where('officeScope', $officeScope))
                ->orderBy('name')
                ->pluck('name', 'id');
        }

        if ($isAssistantDirectorLevel && filled($cascadeSectionId)) {
            $deputyDirectorOptions = HrmsOrgUnit::query()
                ->active()
                ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_1)
                ->where('parentId', $cascadeSectionId)
                ->when(filled($officeScope), fn ($q) => $q->where('officeScope', $officeScope))
                ->orderBy('name')
                ->pluck('name', 'id');
        }
    }

    $parentOptions = collect();
    if ($level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
        $parentOptions = $regionalOfficeOptions;
    } elseif ($isWingLevel) {
        $parentOptions = match ($officeScope) {
            HrmsOfficeScope::REGIONAL_OFFICE => $regionalOfficeOptions,
            HrmsOfficeScope::SUB_OFFICE => $subOfficeOptions,
            default => collect(),
        };
    } elseif ($usesOfficeScope && ! $usesWingDirectorCascade) {
        $parentOptions = HrmsOrgUnit::query()
            ->active()
            ->where('level', HrmsOrganogram::parentLevelFor($level))
            ->when(filled($officeScope), fn ($q) => $q->where('officeScope', $officeScope))
            ->orderBy('name')
            ->pluck('name', 'id');
    } elseif ($parentLevel) {
        $parentOptions = HrmsOrgUnit::query()
            ->active()
            ->where('level', $parentLevel)
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    $codeLocked = (bool) ($codeLocked ?? false);
    if ($record && HrmsOrganogram::isCanonicalWing($record)) {
        $codeLocked = true;
    }

    $statusOptions = [
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];

    $officeScopeOptions = HrmsOfficeScope::organogramDropdownOptions();
    $wingNeedsParentPicker = $isWingLevel && in_array($officeScope, [
        HrmsOfficeScope::REGIONAL_OFFICE,
        HrmsOfficeScope::SUB_OFFICE,
    ], true);
    $wingParentLabel = match ($officeScope) {
        HrmsOfficeScope::REGIONAL_OFFICE => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
        HrmsOfficeScope::SUB_OFFICE => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE],
        default => __('Parent'),
    };
@endphp

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
    @if($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label class="ti-form-label mb-1">{{ __('Head') }}</label>
            <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
        </div>
    @endif

    @if($usesOfficeScope)
        <x-hrms.form-select-field
            wireModel="data.officeScope"
            :label="__('Office type')"
            :required="true"
            errorKey="data.officeScope"
            colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            :options="$officeScopeOptions"
        />
    @endif

    @if($isWingLevel && \App\Support\HrmsOfficeScope::isHeadOfficeLike($officeScope))
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label class="ti-form-label mb-1">{{ __('Head') }}</label>
            <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
        </div>
    @endif

    @if($wingNeedsParentPicker)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label for="org-unit-wing-parent" class="ti-form-label mb-1">
                {{ $wingParentLabel }}
                <span class="text-danger">*</span>
            </label>
            <select
                id="org-unit-wing-parent"
                wire:model="data.parentId"
                class="ti-form-select w-full"
                required
            >
                <option value="">— {{ __('Select') }} —</option>
                @foreach($parentOptions as $parentId => $parentName)
                    <option value="{{ $parentId }}">{{ $parentName }}</option>
                @endforeach
            </select>
            @error('data.parentId')
                <p class="text-danger text-sm mt-1 mb-0">{{ $message }}</p>
            @enderror
        </div>
    @endif

    @if($usesWingDirectorCascade)
        <div wire:key="org-unit-wing-{{ md5((string) ($officeScope ?? '')) }}" class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <x-hrms.form-select-field
                wireModel="data.cascadeWingId"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                :required="true"
                errorKey="data.cascadeWingId"
                colSpan="col-span-12"
                :placeholder="__('Select :label', ['label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]])"
                :options="$wingOptions"
            />
        </div>

        @if($isAssistantDirectorLevel)
            <div wire:key="org-unit-director-{{ md5((string) ($cascadeWingId ?? '')) }}" class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <x-hrms.form-select-field
                    wireModel="data.cascadeSectionId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]"
                    :required="true"
                    errorKey="data.cascadeSectionId"
                    colSpan="col-span-12"
                    :placeholder="filled($cascadeWingId) ? __('Select :label', ['label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]]) : __('Select wing first')"
                    :disabled="! filled($cascadeWingId)"
                    :options="$directorOptions"
                />
            </div>
        @else
            <div wire:key="org-unit-parent-director-{{ md5((string) ($cascadeWingId ?? '')) }}" class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <x-hrms.form-select-field
                    wireModel="data.parentId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]"
                    :required="true"
                    errorKey="data.parentId"
                    colSpan="col-span-12"
                    :placeholder="filled($cascadeWingId) ? __('Select :label', ['label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]]) : __('Select wing first')"
                    :disabled="! filled($cascadeWingId)"
                    :options="$directorOptions"
                />
            </div>
        @endif

        @if($isAssistantDirectorLevel)
            <div wire:key="org-unit-parent-deputy-{{ md5((string) ($cascadeSectionId ?? '')) }}" class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <x-hrms.form-select-field
                    wireModel="data.parentId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]"
                    :required="true"
                    errorKey="data.parentId"
                    colSpan="col-span-12"
                    :placeholder="filled($cascadeSectionId) ? __('Select :label', ['label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]]) : __('Select director first')"
                    :disabled="! filled($cascadeSectionId)"
                    :options="$deputyDirectorOptions"
                />
            </div>
        @endif
    @elseif(HrmsOrganogram::requiresParentPicker($level) && ! $isWingLevel)
        <x-hrms.form-select-field
            wireModel="data.parentId"
            :label="$parentLabel"
            :required="true"
            errorKey="data.parentId"
            colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            :placeholder="__('Select :label', ['label' => $parentLabel])"
            :options="$parentOptions"
        />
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
