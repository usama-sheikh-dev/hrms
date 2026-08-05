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
    // Codes are system-assigned from the name (create) or preserved (edit) — never free-typed.
    $codeLocked = true;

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

<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    @if($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label class="ti-form-label mb-1">{{ __('Head') }}</label>
            <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
        </div>
    @endif

    @if($usesOfficeScope)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label for="org-unit-office-scope" class="ti-form-label mb-1">{{ __('Office type') }} <span class="text-danger">*</span></label>
            <select
                id="org-unit-office-scope"
                wire:model.live="data.officeScope"
                class="ti-form-select w-full"
                required
            >
                @foreach($officeScopeOptions as $option)
                    <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                @endforeach
            </select>
            @error('data.officeScope')
                <p class="text-danger text-sm mt-1 mb-0">{{ $message }}</p>
            @enderror
        </div>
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
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label for="org-unit-cascade-wing" class="ti-form-label mb-1">
                {{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING] }}
                <span class="text-danger">*</span>
            </label>
            <select
                id="org-unit-cascade-wing"
                wire:model.live="data.cascadeWingId"
                class="ti-form-select w-full"
                required
            >
                <option value="">— {{ __('Select') }} —</option>
                @foreach($wingOptions as $wingId => $wingName)
                    <option value="{{ $wingId }}">{{ $wingName }}</option>
                @endforeach
            </select>
            @error('data.cascadeWingId')
                <p class="text-danger text-sm mt-1 mb-0">{{ $message }}</p>
            @enderror
        </div>

        @if($isAssistantDirectorLevel)
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <label for="org-unit-cascade-section" class="ti-form-label mb-1">
                    {{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION] }}
                    <span class="text-danger">*</span>
                </label>
                <select
                    id="org-unit-cascade-section"
                    wire:model.live="data.cascadeSectionId"
                    class="ti-form-select w-full"
                    required
                    @disabled(! filled($cascadeWingId))
                >
                    <option value="">— {{ __('Select') }} —</option>
                    @foreach($directorOptions as $directorId => $directorName)
                        <option value="{{ $directorId }}">{{ $directorName }}</option>
                    @endforeach
                </select>
                @error('data.cascadeSectionId')
                    <p class="text-danger text-sm mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>
        @else
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <label for="org-unit-parent" class="ti-form-label mb-1">
                    {{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION] }}
                    <span class="text-danger">*</span>
                </label>
                <select
                    id="org-unit-parent"
                    wire:model="data.parentId"
                    class="ti-form-select w-full"
                    required
                    @disabled(! filled($cascadeWingId))
                >
                    <option value="">— {{ __('Select') }} —</option>
                    @foreach($directorOptions as $directorId => $directorName)
                        <option value="{{ $directorId }}">{{ $directorName }}</option>
                    @endforeach
                </select>
                @error('data.parentId')
                    <p class="text-danger text-sm mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>
        @endif

        @if($isAssistantDirectorLevel)
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <label for="org-unit-parent" class="ti-form-label mb-1">
                    {{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1] }}
                    <span class="text-danger">*</span>
                </label>
                <select
                    id="org-unit-parent"
                    wire:model="data.parentId"
                    class="ti-form-select w-full"
                    required
                    @disabled(! filled($cascadeSectionId))
                >
                    <option value="">— {{ __('Select') }} —</option>
                    @foreach($deputyDirectorOptions as $deputyDirectorId => $deputyDirectorName)
                        <option value="{{ $deputyDirectorId }}">{{ $deputyDirectorName }}</option>
                    @endforeach
                </select>
                @error('data.parentId')
                    <p class="text-danger text-sm mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>
        @endif
    @elseif(HrmsOrganogram::requiresParentPicker($level) && ! $isWingLevel)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label for="org-unit-parent" class="ti-form-label mb-1">
                {{ $parentLabel }}
                <span class="text-danger">*</span>
            </label>
            <select
                id="org-unit-parent"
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

    <x-reusable-text-field
        wireModel="data.name"
        label="{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? 'Unit' }} name"
        :required="true"
        errorKey="data.name"
        placeholder="Name"
        :maxlength="150"
        :modelModifier="$record ? 'defer' : 'live'"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-text-field
        wireModel="data.code"
        label="Code"
        :required="true"
        errorKey="data.code"
        placeholder="{{ $codeLocked ? __('Generated from name') : 'Code' }}"
        :maxlength="40"
        :readonly="$codeLocked"
        :htmlRequired="! $codeLocked"
        infoText="{{ $codeLocked ? __('Assigned automatically from the name. You cannot edit this value.') : null }}"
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
