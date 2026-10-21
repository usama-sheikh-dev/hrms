@php
    use App\Models\HrmsOrgUnit;
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
    use App\Support\HrmsOrganogramTierBridge;

    $level = $this->orgLevel
        ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null)
        ?? request()->query('level', HrmsOrganogram::LEVEL_WING);

    $parentLevel = HrmsOrganogram::parentLevelFor($level);
    $parentLabel = $parentLevel
        ? (HrmsOrganogram::LEVEL_SINGULAR_LABELS[$parentLevel] ?? 'Parent')
        : null;

    $record = method_exists($this, 'getRecord') ? $this->getRecord() : null;
    $usesOfficeScope = HrmsOrganogram::usesOfficeScope($level);
    // Do not default to Head Office while empty — Create Wings/Directors/DD/AD should show "Select Office type".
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
    // Wings + Directors + Deputy Directors + Assistant Directors share Head / Regional / Sub Office UX.
    $usesWingStyleOfficeType = $isWingLevel || $isSectionLevel || $isDeputyDirectorLevel || $isAssistantDirectorLevel;

    $cascadeWingId = $this->data['cascadeWingId'] ?? null;
    $cascadeSectionId = $this->data['cascadeSectionId'] ?? null;
    $branchParentId = filled($this->data['branchParentId'] ?? null) ? (int) $this->data['branchParentId'] : null;

    $directorOptions = collect();
    $deputyDirectorOptions = collect();

    $parentOptions = collect();
    if ($level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
        $parentOptions = $regionalOfficeOptions;
    } elseif ($isWingLevel) {
        $parentOptions = match ($officeScope) {
            HrmsOfficeScope::REGIONAL_OFFICE => $regionalOfficeOptions,
            HrmsOfficeScope::SUB_OFFICE => $subOfficeOptions,
            default => collect(),
        };
    } elseif ($usesOfficeScope && ! $usesWingStyleOfficeType) {
        $parentOptions = HrmsOrgUnit::query()
            ->active()
            ->where('level', HrmsOrganogram::parentLevelFor($level))
            ->when(filled($officeScope), fn ($q) => HrmsOfficeScope::constrainQueryToType($q, $officeScope))
            ->orderBy('name')
            ->pluck('name', 'id');
    } elseif ($parentLevel && ! $usesWingStyleOfficeType) {
        $parentOptions = HrmsOrgUnit::query()
            ->active()
            ->where('level', $parentLevel)
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    $statusOptions = [
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];

    $officeScopeOptions = $usesWingStyleOfficeType
        ? HrmsOfficeScope::wingCreateDropdownOptions()
        : HrmsOfficeScope::organogramDropdownOptions();

    // Wing-style forms use Head / Regional Office / Sub Office (separate).
    $wingUiScope = '';
    if ($usesWingStyleOfficeType && filled($officeScope)) {
        // Create form posts the UI value directly; edit may still hold a stored scope.
        $wingUiScope = in_array($officeScope, [
            HrmsOfficeScope::HEAD_OFFICE,
            HrmsOfficeScope::REGIONAL_OFFICE,
            HrmsOfficeScope::SUB_OFFICE,
            HrmsOfficeScope::REGIONAL_AND_SUB,
            HrmsOfficeScope::ADMIN_POOL,
        ], true)
            ? (string) $officeScope
            : HrmsOfficeScope::wingUiScopeFromStored($officeScope);

        if ($wingUiScope === HrmsOfficeScope::ADMIN_POOL) {
            $wingUiScope = HrmsOfficeScope::HEAD_OFFICE;
        }
        if ($wingUiScope === HrmsOfficeScope::REGIONAL_AND_SUB) {
            $wingUiScope = HrmsOfficeScope::REGIONAL_OFFICE;
        }
    }

    $wingNeedsParentPicker = $usesWingStyleOfficeType && HrmsOfficeScope::isRegionalAndSubUi($wingUiScope);
    $wingShowsHead = $usesWingStyleOfficeType && filled($wingUiScope) && HrmsOfficeScope::isHeadOfficeLike($wingUiScope);
    $wingParentLabel = HrmsOfficeScope::wingBranchParentLabelForUiScope($wingUiScope);
    $wingBranchOptions = $wingNeedsParentPicker
        ? HrmsOfficeScope::wingBranchOptionsForUiScope($wingUiScope)
        : [];
    $isWingStyleCreate = $usesWingStyleOfficeType && ! $record;

    // Directors / DD / AD: Wing options depend on office type (+ RO/SO branch when Regional or Sub).
    // Labels: Designation (Department) via tier map — not bare org_units.name.
    $sectionWingOptions = collect();
    if (($isSectionLevel || $isDeputyDirectorLevel || $isAssistantDirectorLevel) && filled($wingUiScope)) {
        $sectionWingQuery = HrmsOrgUnit::query()
            ->active()
            ->where('level', HrmsOrganogram::LEVEL_WING)
            ->orderBy('sortOrder')
            ->orderBy('id');

        if (HrmsOfficeScope::isRegionalAndSubUi($wingUiScope)) {
            if ($branchParentId) {
                $sectionWingOptions = HrmsOrganogramTierBridge::orgUnitSelectOptionsWithDesignationDepartment(
                    $sectionWingQuery->where('parentId', $branchParentId),
                    HrmsOrganogram::LEVEL_WING,
                );
            }
        } else {
            // Head Office (and legacy Admin Pool UI) share HQ wings.
            HrmsOfficeScope::constrainQueryToType($sectionWingQuery, HrmsOfficeScope::HEAD_OFFICE);
            $sectionWingOptions = HrmsOrganogramTierBridge::orgUnitSelectOptionsWithDesignationDepartment(
                $sectionWingQuery,
                HrmsOrganogram::LEVEL_WING,
            );
        }
    }

    // Deputy / Assistant Directors: Director options under the selected Wing.
    if (($isDeputyDirectorLevel || $isAssistantDirectorLevel) && filled($cascadeWingId)) {
        $directorOptions = HrmsOrganogramTierBridge::orgUnitSelectOptionsWithDesignationDepartment(
            HrmsOrgUnit::query()
                ->active()
                ->where('level', HrmsOrganogram::LEVEL_SECTION)
                ->where('parentId', $cascadeWingId)
                ->orderBy('sortOrder')
                ->orderBy('id'),
            HrmsOrganogram::LEVEL_SECTION,
        );
    }

    // Assistant Directors: Deputy Director options under the selected Director.
    if ($isAssistantDirectorLevel && filled($cascadeSectionId)) {
        $deputyDirectorOptions = HrmsOrganogramTierBridge::orgUnitSelectOptionsWithDesignationDepartment(
            HrmsOrgUnit::query()
                ->active()
                ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_1)
                ->where('parentId', $cascadeSectionId)
                ->orderBy('sortOrder')
                ->orderBy('id'),
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
        );
    }
@endphp

<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    @if($level === HrmsOrganogram::LEVEL_HEAD)
        @php
            $headDesignationOptions = method_exists($this, 'headDesignationSelectOptions')
                ? $this->headDesignationSelectOptions()
                : [];
        @endphp
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-head-designation">
            <x-hrms.form-select-field
                wireModel="data.designationId"
                :label="__('Designation')"
                :required="true"
                errorKey="data.designationId"
                :options="$headDesignationOptions"
                :reactive="true"
                placeholder="{{ __('Select designation') }}"
                :initialValue="$this->data['designationId'] ?? null"
                colSpan=""
            />
            @if ($headDesignationOptions === [])
                <p class="mt-1 text-xs text-danger flex items-center gap-1 mb-0" role="alert">
                    <i class="ri-error-warning-line text-base shrink-0" aria-hidden="true"></i>
                    {{ __('No seats available. Increase Sanctioned Strength for a Head designation first.') }}
                </p>
            @endif
        </div>

        @php
            $headDepartmentOptions = method_exists($this, 'headDepartmentSelectOptions')
                ? $this->headDepartmentSelectOptions()
                : [];
        @endphp
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-head-department">
            <x-hrms.form-select-field
                wireModel="data.departmentId"
                :label="__('Department')"
                :required="true"
                errorKey="data.departmentId"
                :options="$headDepartmentOptions"
                :reactive="true"
                placeholder="{{ __('Select department') }}"
                :initialValue="$this->data['departmentId'] ?? null"
                colSpan=""
            />
        </div>
    @endif

    @if($level === HrmsOrganogram::LEVEL_WING)
        @php
            $wingDesignationOptions = method_exists($this, 'wingDesignationSelectOptions')
                ? $this->wingDesignationSelectOptions()
                : [];
            $wingDepartmentOptions = method_exists($this, 'wingDepartmentSelectOptions')
                ? $this->wingDepartmentSelectOptions()
                : [];
        @endphp
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-wing-designation">
            <x-hrms.form-select-field
                wireModel="data.designationId"
                :label="__('Designation')"
                :required="true"
                errorKey="data.designationId"
                :options="$wingDesignationOptions"
                :reactive="true"
                placeholder="{{ __('Select designation') }}"
                :initialValue="$this->data['designationId'] ?? null"
                colSpan=""
            />
            @if ($wingDesignationOptions === [])
                <p class="mt-1 text-xs text-danger flex items-center gap-1 mb-0" role="alert">
                    <i class="ri-error-warning-line text-base shrink-0" aria-hidden="true"></i>
                    {{ __('No seats available. Increase Sanctioned Strength for a Director General (Wing) designation first.') }}
                </p>
            @endif
        </div>
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-wing-department">
            <x-hrms.form-select-field
                wireModel="data.departmentId"
                :label="__('Department')"
                :required="true"
                errorKey="data.departmentId"
                :options="$wingDepartmentOptions"
                :reactive="true"
                placeholder="{{ __('Select department') }}"
                :initialValue="$this->data['departmentId'] ?? null"
                colSpan=""
            />
        </div>
    @endif

    @if($level === HrmsOrganogram::LEVEL_SECTION)
        @php
            $directorDesignationOptions = method_exists($this, 'directorDesignationSelectOptions')
                ? $this->directorDesignationSelectOptions()
                : [];
            $directorDepartmentOptions = method_exists($this, 'directorDepartmentSelectOptions')
                ? $this->directorDepartmentSelectOptions()
                : [];
        @endphp
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-director-designation">
            <x-hrms.form-select-field
                wireModel="data.designationId"
                :label="__('Designation')"
                :required="true"
                errorKey="data.designationId"
                :options="$directorDesignationOptions"
                :reactive="true"
                placeholder="{{ __('Select designation') }}"
                :initialValue="$this->data['designationId'] ?? null"
                colSpan=""
            />
            @if ($directorDesignationOptions === [])
                <p class="mt-1 text-xs text-danger flex items-center gap-1 mb-0" role="alert">
                    <i class="ri-error-warning-line text-base shrink-0" aria-hidden="true"></i>
                    {{ __('No seats available. Increase Sanctioned Strength for a Director designation first.') }}
                </p>
            @endif
        </div>
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-director-department">
            <x-hrms.form-select-field
                wireModel="data.departmentId"
                :label="__('Department')"
                :required="true"
                errorKey="data.departmentId"
                :options="$directorDepartmentOptions"
                :reactive="true"
                placeholder="{{ __('Select department') }}"
                :initialValue="$this->data['departmentId'] ?? null"
                colSpan=""
            />
        </div>
    @endif

    @if($level === HrmsOrganogram::LEVEL_SUB_SECTION_1)
        @php
            $ddDesignationOptions = method_exists($this, 'deputyDirectorDesignationSelectOptions')
                ? $this->deputyDirectorDesignationSelectOptions()
                : [];
            $ddDepartmentOptions = method_exists($this, 'deputyDirectorDepartmentSelectOptions')
                ? $this->deputyDirectorDepartmentSelectOptions()
                : [];
        @endphp
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-dd-designation">
            <x-hrms.form-select-field
                wireModel="data.designationId"
                :label="__('Designation')"
                :required="true"
                errorKey="data.designationId"
                :options="$ddDesignationOptions"
                :reactive="true"
                placeholder="{{ __('Select designation') }}"
                :initialValue="$this->data['designationId'] ?? null"
                colSpan=""
            />
            @if ($ddDesignationOptions === [])
                <p class="mt-1 text-xs text-danger flex items-center gap-1 mb-0" role="alert">
                    <i class="ri-error-warning-line text-base shrink-0" aria-hidden="true"></i>
                    {{ __('No seats available. Increase Sanctioned Strength for a Deputy Director designation first.') }}
                </p>
            @endif
        </div>
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-dd-department">
            <x-hrms.form-select-field
                wireModel="data.departmentId"
                :label="__('Department')"
                :required="true"
                errorKey="data.departmentId"
                :options="$ddDepartmentOptions"
                :reactive="true"
                placeholder="{{ __('Select department') }}"
                :initialValue="$this->data['departmentId'] ?? null"
                colSpan=""
            />
        </div>
    @endif

    @if($level === HrmsOrganogram::LEVEL_SUB_SECTION_2)
        @php
            $adDesignationOptions = method_exists($this, 'assistantDirectorDesignationSelectOptions')
                ? $this->assistantDirectorDesignationSelectOptions()
                : [];
            $adDepartmentOptions = method_exists($this, 'assistantDirectorDepartmentSelectOptions')
                ? $this->assistantDirectorDepartmentSelectOptions()
                : [];
        @endphp
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-ad-designation">
            <x-hrms.form-select-field
                wireModel="data.designationId"
                :label="__('Designation')"
                :required="true"
                errorKey="data.designationId"
                :options="$adDesignationOptions"
                :reactive="true"
                placeholder="{{ __('Select designation') }}"
                :initialValue="$this->data['designationId'] ?? null"
                colSpan=""
            />
            @if ($adDesignationOptions === [])
                <p class="mt-1 text-xs text-danger flex items-center gap-1 mb-0" role="alert">
                    <i class="ri-error-warning-line text-base shrink-0" aria-hidden="true"></i>
                    {{ __('No seats available. Increase Sanctioned Strength for an Assistant Director designation first.') }}
                </p>
            @endif
        </div>
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-ad-department">
            <x-hrms.form-select-field
                wireModel="data.departmentId"
                :label="__('Department')"
                :required="true"
                errorKey="data.departmentId"
                :options="$adDepartmentOptions"
                :reactive="true"
                placeholder="{{ __('Select department') }}"
                :initialValue="$this->data['departmentId'] ?? null"
                colSpan=""
            />
        </div>
    @endif

    @if($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
            <label class="ti-form-label mb-1">{{ __('Head') }}</label>
            <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
        </div>
    @endif

    @if($usesOfficeScope)
        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12" wire:key="org-unit-office-scope-{{ $usesWingStyleOfficeType ? 'wing-style' : $level }}">
            <x-hrms.form-select-field
                wireModel="data.officeScope"
                :label="__('Office type')"
                :required="true"
                errorKey="data.officeScope"
                :options="$officeScopeOptions"
                :reactive="true"
                placeholder="{{ __('Select Office type') }}"
                :initialValue="$isWingStyleCreate ? null : $officeScope"
                colSpan=""
            />
            @if($isWingStyleCreate && ! filled($wingUiScope))
                <p class="mt-2 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                    <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                    {{ __('Please select an office type first.') }}
                </p>
            @endif
            @if($usesWingStyleOfficeType)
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

    @if($usesWingStyleOfficeType && ($wingShowsHead || $wingNeedsParentPicker))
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
                        wireModel="{{ ($isSectionLevel || $isDeputyDirectorLevel || $isAssistantDirectorLevel) ? 'data.branchParentId' : 'data.parentId' }}"
                        :label="$wingParentLabel"
                        :required="true"
                        :errorKey="($isSectionLevel || $isDeputyDirectorLevel || $isAssistantDirectorLevel) ? 'data.branchParentId' : 'data.parentId'"
                        :options="$wingBranchOptions"
                        :reactive="true"
                        placeholder="{{ __('Select :label', ['label' => $wingParentLabel]) }}"
                        colSpan=""
                    />
                    @if ($isSectionLevel || $isDeputyDirectorLevel || $isAssistantDirectorLevel)
                        <div
                            wire:loading.flex
                            wire:target="data.branchParentId"
                            class="items-center gap-2 mt-2 text-sm text-primary"
                        >
                            <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                            <span>{{ __('Loading…') }}</span>
                        </div>
                    @endif
                    @if ($wingBranchOptions === [])
                        <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                            <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                            @if ($wingUiScope === HrmsOfficeScope::SUB_OFFICE)
                                {{ __('No Sub Offices found. Add them under Settings → Office Structure first.') }}
                            @else
                                {{ __('No Regional Offices found. Add them under Settings → Office Structure first.') }}
                            @endif
                        </p>
                    @endif
                @endif
            </div>
        </div>
    @endif

    @if($isSectionLevel && filled($wingUiScope))
        <div
            class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            wire:key="org-unit-director-wing-{{ $wingUiScope }}-{{ $branchParentId ?? 'x' }}"
        >
            <div
                wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope,data.branchParentId"
            >
                <x-hrms.form-select-field
                    wireModel="data.parentId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                    :required="true"
                    errorKey="data.parentId"
                    :options="$sectionWingOptions"
                    :reactive="true"
                    :disabled="$wingNeedsParentPicker && ! $branchParentId"
                    placeholder="{{ __('Select Wing') }}"
                    colSpan=""
                />
                @if ($wingNeedsParentPicker && ! $branchParentId)
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('Select a Regional / Sub Office first.') }}
                    </p>
                @elseif ($sectionWingOptions->isEmpty())
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('No Wings found for this office type. Create a Wing first.') }}
                    </p>
                @endif
            </div>
        </div>
    @endif

    @if($isDeputyDirectorLevel && filled($wingUiScope))
        <div
            class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            wire:key="org-unit-dd-wing-{{ $wingUiScope }}-{{ $branchParentId ?? 'x' }}"
        >
            <div
                wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope,data.branchParentId"
            >
                <x-hrms.form-select-field
                    wireModel="data.cascadeWingId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                    :required="true"
                    errorKey="data.cascadeWingId"
                    :options="$sectionWingOptions"
                    :reactive="true"
                    :disabled="$wingNeedsParentPicker && ! $branchParentId"
                    placeholder="{{ __('Select Wing') }}"
                    colSpan=""
                />
                @if ($wingNeedsParentPicker && ! $branchParentId)
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('Select a Regional / Sub Office first.') }}
                    </p>
                @elseif ($sectionWingOptions->isEmpty())
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('No Wings found for this office type. Create a Wing first.') }}
                    </p>
                @endif
            </div>
            <div
                wire:loading.flex
                wire:target="data.cascadeWingId"
                class="items-center gap-2 mt-2 text-sm text-primary"
            >
                <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                <span>{{ __('Loading…') }}</span>
            </div>
        </div>

        <div
            class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            wire:key="org-unit-dd-director-{{ $cascadeWingId ?? 'x' }}"
        >
            <div
                wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope,data.branchParentId,data.cascadeWingId"
            >
                <x-hrms.form-select-field
                    wireModel="data.parentId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]"
                    :required="true"
                    errorKey="data.parentId"
                    :options="$directorOptions"
                    :reactive="true"
                    :disabled="! filled($cascadeWingId)"
                    placeholder="{{ __('Select Director') }}"
                    colSpan=""
                />
                @if (! filled($cascadeWingId))
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('Select a Wing first.') }}
                    </p>
                @elseif ($directorOptions->isEmpty())
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('No Directors found for this Wing. Create a Director first.') }}
                    </p>
                @endif
            </div>
        </div>
    @endif

    @if($isAssistantDirectorLevel && filled($wingUiScope))
        <div
            class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            wire:key="org-unit-ad-wing-{{ $wingUiScope }}-{{ $branchParentId ?? 'x' }}"
        >
            <div
                wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope,data.branchParentId"
            >
                <x-hrms.form-select-field
                    wireModel="data.cascadeWingId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                    :required="true"
                    errorKey="data.cascadeWingId"
                    :options="$sectionWingOptions"
                    :reactive="true"
                    :disabled="$wingNeedsParentPicker && ! $branchParentId"
                    placeholder="{{ __('Select Wing') }}"
                    colSpan=""
                />
                @if ($wingNeedsParentPicker && ! $branchParentId)
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('Select a Regional / Sub Office first.') }}
                    </p>
                @elseif ($sectionWingOptions->isEmpty())
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('No Wings found for this office type. Create a Wing first.') }}
                    </p>
                @endif
            </div>
            <div
                wire:loading.flex
                wire:target="data.cascadeWingId"
                class="items-center gap-2 mt-2 text-sm text-primary"
            >
                <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                <span>{{ __('Loading…') }}</span>
            </div>
        </div>

        <div
            class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            wire:key="org-unit-ad-director-{{ $cascadeWingId ?? 'x' }}"
        >
            <div
                wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope,data.branchParentId,data.cascadeWingId"
            >
                <x-hrms.form-select-field
                    wireModel="data.cascadeSectionId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]"
                    :required="true"
                    errorKey="data.cascadeSectionId"
                    :options="$directorOptions"
                    :reactive="true"
                    :disabled="! filled($cascadeWingId)"
                    placeholder="{{ __('Select Director') }}"
                    colSpan=""
                />
                @if (! filled($cascadeWingId))
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('Select a Wing first.') }}
                    </p>
                @elseif ($directorOptions->isEmpty())
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('No Directors found for this Wing. Create a Director first.') }}
                    </p>
                @endif
            </div>
            <div
                wire:loading.flex
                wire:target="data.cascadeSectionId"
                class="items-center gap-2 mt-2 text-sm text-primary"
            >
                <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                <span>{{ __('Loading…') }}</span>
            </div>
        </div>

        <div
            class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
            wire:key="org-unit-ad-deputy-{{ $cascadeSectionId ?? 'x' }}"
        >
            <div
                wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope,data.branchParentId,data.cascadeWingId,data.cascadeSectionId"
            >
                <x-hrms.form-select-field
                    wireModel="data.parentId"
                    :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]"
                    :required="true"
                    errorKey="data.parentId"
                    :options="$deputyDirectorOptions"
                    :reactive="true"
                    :disabled="! filled($cascadeSectionId)"
                    placeholder="{{ __('Select Deputy Director') }}"
                    colSpan=""
                />
                @if (! filled($cascadeSectionId))
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('Select a Director first.') }}
                    </p>
                @elseif ($deputyDirectorOptions->isEmpty())
                    <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                        {{ __('No Deputy Directors found for this Director. Create a Deputy Director first.') }}
                    </p>
                @endif
            </div>
        </div>
    @endif

    @if(HrmsOrganogram::requiresParentPicker($level) && ! $usesWingStyleOfficeType)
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

    @unless(in_array($level, [
        HrmsOrganogram::LEVEL_HEAD,
        HrmsOrganogram::LEVEL_WING,
        HrmsOrganogram::LEVEL_SECTION,
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
    ], true))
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
    @endunless

    @php
        $isSubOfficeCreate = $level === HrmsOrganogram::LEVEL_SUB_OFFICE && ! $record;
        $statusInitialValue = ($isWingStyleCreate || $isSubOfficeCreate)
            ? null
            : ($this->data['status'] ?? $record?->status);
    @endphp
    <x-reusable-dropdown
        wireModel="data.status"
        label="{{ __('Status') }}"
        :required="true"
        errorKey="data.status"
        placeholder="{{ __('Select Status') }}"
        searchPlaceholder="{{ __('Search...') }}"
        :options="$statusOptions"
        :initialValue="$statusInitialValue"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
</div>
