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
    // Do not default to Head Office while empty — Create Wings should show "Select Office type".
    $officeScopeRaw = $this->data['officeScope'] ?? $record?->officeScope ?? null;
    $officeScope = filled($officeScopeRaw) ? (string) $officeScopeRaw : null;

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

    $officeScopeOptions = $isWingLevel
        ? HrmsOfficeScope::wingCreateDropdownOptions()
        : HrmsOfficeScope::organogramDropdownOptions();

    // Wing form stores UI value regional_and_sub (or legacy regional/sub until remounted).
    $wingUiScope = '';
    if ($isWingLevel && filled($officeScope)) {
        $wingUiScope = HrmsOfficeScope::wingUiScopeFromStored($officeScope);
        if (HrmsOfficeScope::isRegionalAndSubUi($officeScope)) {
            $wingUiScope = HrmsOfficeScope::REGIONAL_AND_SUB;
        }
    }

    $wingNeedsParentPicker = $isWingLevel && HrmsOfficeScope::isRegionalAndSubUi($wingUiScope);
    $wingShowsHead = $isWingLevel && filled($wingUiScope) && HrmsOfficeScope::isHeadOfficeLike($wingUiScope);
    $wingParentLabel = __('Regional / Sub Office');
    $wingBranchOptions = $wingNeedsParentPicker
        ? HrmsOfficeScope::wingRegionalSubBranchOptions()
        : [];
    $isWingCreate = $isWingLevel && ! $record;
@endphp

<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    @if($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label class="ti-form-label mb-1">{{ __('Head') }}</label>
            <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
        </div>
    @endif

    @if($usesOfficeScope)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-office-scope-{{ $isWingLevel ? 'wing' : $level }}">
            <x-hrms.form-select-field
                wireModel="data.officeScope"
                :label="__('Office type')"
                :required="true"
                errorKey="data.officeScope"
                :options="$officeScopeOptions"
                :reactive="true"
                placeholder="{{ __('Select Office type') }}"
                :initialValue="$isWingCreate ? null : $officeScope"
                colSpan=""
            />
            @if($isWingCreate && ! filled($wingUiScope))
                <p class="mt-2 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                    <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                    {{ __('Please select an office type first.') }}
                </p>
            @endif
            @if($isWingLevel)
                <div
                    wire:loading.flex
                    wire:target="data.officeScope"
                    class="items-center gap-2 mt-2 text-sm text-primary"
                >
                    <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                    <span>{{ __('Loading…') }}</span>
                </div>
            @endif
        </div>
    @endif

    @if($isWingLevel && ($wingShowsHead || $wingNeedsParentPicker))
        {{-- Only show dependent column when Office type drives Head or Regional/Sub picker --}}
        <div
            class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            wire:key="org-unit-wing-scope-dependent-{{ $wingUiScope }}"
        >
            <div
                wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope"
            >
                @if($wingShowsHead)
                    <label class="ti-form-label mb-1">{{ __('Head') }}</label>
                    <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
                @elseif($wingNeedsParentPicker)
                    <x-hrms.form-select-field
                        wireModel="data.parentId"
                        :label="$wingParentLabel"
                        :required="true"
                        errorKey="data.parentId"
                        :options="$wingBranchOptions"
                        :reactive="true"
                        placeholder="{{ __('Select Regional / Sub Office') }}"
                        colSpan=""
                    />
                    @if ($wingBranchOptions === [])
                        <p class="text-xs text-muted mt-1 mb-0">
                            {{ __('No Regional or Sub Offices found. Add them under Settings → Organizational Structure first.') }}
                        </p>
                    @endif
                @endif
            </div>
        </div>
    @endif

    @if($usesWingDirectorCascade)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-cascade-wing-{{ $officeScope }}">
            <x-hrms.form-select-field
                wireModel="data.cascadeWingId"
                :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                :required="true"
                errorKey="data.cascadeWingId"
                :options="$wingOptions"
                :reactive="true"
                colSpan=""
            />
        </div>

        @if($isAssistantDirectorLevel)
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-cascade-section-{{ $cascadeWingId ?? 'x' }}">
                <x-hrms.form-select-field
                    wireModel="data.cascadeSectionId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]"
                    :required="true"
                    errorKey="data.cascadeSectionId"
                    :options="$directorOptions"
                    :reactive="true"
                    :disabled="! filled($cascadeWingId)"
                    colSpan=""
                />
            </div>
        @else
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-parent-director-{{ $cascadeWingId ?? 'x' }}">
                <x-hrms.form-select-field
                    wireModel="data.parentId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]"
                    :required="true"
                    errorKey="data.parentId"
                    :options="$directorOptions"
                    :disabled="! filled($cascadeWingId)"
                    colSpan=""
                />
            </div>
        @endif

        @if($isAssistantDirectorLevel)
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-parent-deputy-{{ $cascadeSectionId ?? 'x' }}">
                <x-hrms.form-select-field
                    wireModel="data.parentId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]"
                    :required="true"
                    errorKey="data.parentId"
                    :options="$deputyDirectorOptions"
                    :disabled="! filled($cascadeSectionId)"
                    colSpan=""
                />
            </div>
        @endif
    @elseif(HrmsOrganogram::requiresParentPicker($level) && ! $isWingLevel)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-parent-{{ $level }}-{{ $officeScope }}">
            <x-hrms.form-select-field
                wireModel="data.parentId"
                :label="$parentLabel"
                :required="true"
                errorKey="data.parentId"
                :options="$parentOptions"
                colSpan=""
            />
        </div>
    @endif

    <x-reusable-text-field
        wireModel="data.name"
        label="{{ HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? 'Unit' }} name"
        :required="true"
        errorKey="data.name"
        placeholder="Name"
        :maxlength="150"
        modelModifier="blur"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-text-field
        wireModel="data.code"
        label="Code"
        :required="true"
        errorKey="data.code"
        placeholder="{{ $codeLocked ? '' : 'Code' }}"
        :maxlength="40"
        :readonly="$codeLocked"
        :htmlRequired="! $codeLocked"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-dropdown
        wireModel="data.status"
        label="{{ __('Status') }}"
        :required="true"
        errorKey="data.status"
        placeholder="{{ __('Select Status') }}"
        searchPlaceholder="{{ __('Search...') }}"
        :options="$statusOptions"
        :initialValue="$isWingCreate ? null : ($this->data['status'] ?? $record?->status)"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
</div>
