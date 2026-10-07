@props([
    'side',
    'title',
])

@php
    use App\Models\HrmsDesignation;
    use App\Models\HrmsEmployee;
    use App\Support\HrmsEmployeeRoleOrgPlacement;
    use App\Support\HrmsEmployeeTransferPlacement;
    use App\Support\HrmsNavttcRoleLevels;
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $scope = ($this->transferForm[$side.'OfficeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
    $designationField = HrmsEmployeeTransferPlacement::designationField($side);
    $designationOptions = $designationOptions ?? [];
    $fullCol = 'col-span-12 min-w-0';
    $halfCol = 'col-span-12 min-w-0'; // one field per row (same width as office type / designation)
    $epoch = (int) ($this->transferFormEpoch ?? 0);
    // Origin placement is always the employee's current posting — keep it locked.
    $fromLocked = $side === 'from';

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

    // Role drives which HQ cascade levels belong on this side (DG → wing only; AD → wing…AD).
    $roleCode = null;
    if (filled($designationValue)) {
        $roleCode = HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            HrmsDesignation::query()->whereKey((int) $designationValue)->value('roleLevelCode')
        );
    }
    if (! filled($roleCode) && filled($this->transferForm['fromDesignationId'] ?? null)) {
        $roleCode = HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            HrmsDesignation::query()->whereKey((int) $this->transferForm['fromDesignationId'])->value('roleLevelCode')
        );
    }
    if (! filled($roleCode) && filled($this->actionEmployeeId ?? null)) {
        $roleCode = HrmsNavttcRoleLevels::normalizeEmployeeFormRole(
            HrmsEmployee::query()->whereKey((int) $this->actionEmployeeId)->value('roleLevelCode')
        );
    }
    $cascadeLevels = HrmsEmployeeRoleOrgPlacement::postingCascadeLevelsForRole($roleCode);

    $showCascadeLevel = static function (string $level, mixed $value) use ($fromLocked, $cascadeLevels): bool {
        if (! in_array($level, $cascadeLevels, true)) {
            return false;
        }

        // From is read-only: only show levels that were actually stored on the employee.
        if ($fromLocked) {
            return filled($value);
        }

        return true;
    };

    $showRegional = $scope === HrmsOfficeScope::REGIONAL_OFFICE || $scope === HrmsOfficeScope::SUB_OFFICE;
    if ($fromLocked && $showRegional) {
        $showRegional = filled($regionalValue);
    }
    $showSubOffice = $scope === HrmsOfficeScope::SUB_OFFICE;
    if ($fromLocked && $showSubOffice) {
        $showSubOffice = filled($subOfficeValue);
    }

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

<div class="min-w-0 rounded-lg border border-slate-200 bg-slate-50/70 p-3" wire:key="transfer-{{ $side }}-block-{{ $epoch }}-{{ $roleCode ?? 'none' }}">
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
        {{-- Office type / Regional / Sub Office must remorph (no wire:ignore) so child
             options refresh after a parent change — same pattern as posting-action-form. --}}
        <div class="{{ $fullCol }}" wire:key="transfer-{{ $side }}-scope-{{ $epoch }}">
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $side }}OfficeScope"
                :label="__('Office type')"
                colSpan=""
                :options="$officeScopeOptions"
                :reactive="! $fromLocked"
                :disabled="$fromLocked"
                :initialValue="$officeScopeValue"
            />
            @unless($fromLocked)
                <x-hrms.field-loading-overlay :wireTarget="$scopeTarget" />
            @endunless
        </div>

        @if($showRegional && $scope === HrmsOfficeScope::REGIONAL_OFFICE)
            <div
                class="{{ $fullCol }}"
                wire:key="transfer-{{ $side }}-regional-{{ $epoch }}-{{ $officeScopeValue ?? 'x' }}"
            >
                <div
                    @unless($fromLocked)
                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="{{ $scopeTarget }}"
                    @endunless
                >
                    <x-hrms.form-select-field
                        wireModel="transferForm.{{ $regionalField }}"
                        :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                        colSpan=""
                        :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                        :reactive="! $fromLocked"
                        :disabled="$fromLocked"
                        :initialValue="$regionalValue"
                    />
                </div>
                @unless($fromLocked)
                    <x-hrms.field-loading-overlay :wireTarget="$regionalTarget" />
                @endunless
            </div>
        @endif

        @if($scope === HrmsOfficeScope::SUB_OFFICE)
            @if($showRegional)
                <div
                    class="{{ $halfCol }}"
                    wire:key="transfer-{{ $side }}-regional-{{ $epoch }}-{{ $officeScopeValue ?? 'x' }}"
                >
                    <div
                        @unless($fromLocked)
                            wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                            wire:target="{{ $scopeTarget }}"
                        @endunless
                    >
                        <x-hrms.form-select-field
                            wireModel="transferForm.{{ $regionalField }}"
                            :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]"
                            colSpan=""
                            :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                            :reactive="! $fromLocked"
                            :disabled="$fromLocked"
                            :initialValue="$regionalValue"
                        />
                    </div>
                    @unless($fromLocked)
                        <x-hrms.field-loading-overlay :wireTarget="$regionalTarget" />
                    @endunless
                </div>
            @endif
            @if($showSubOffice)
                <div
                    class="{{ $halfCol }}"
                    wire:key="transfer-{{ $side }}-sub-office-{{ $epoch }}-{{ $regionalValue ?? 'none' }}"
                >
                    <div
                        @unless($fromLocked)
                            wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                            wire:target="{{ $scopeTarget }}, {{ $regionalTarget }}"
                        @endunless
                    >
                        <x-hrms.form-select-field
                            wireModel="transferForm.{{ $subOfficeField }}"
                            :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]"
                            colSpan=""
                            :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_OFFICE)"
                            :reactive="! $fromLocked"
                            :disabled="$fromLocked"
                            :initialValue="$subOfficeValue"
                        />
                    </div>
                    @unless($fromLocked)
                        <x-hrms.field-loading-overlay :wireTarget="$subOfficeTarget" />
                    @endunless
                </div>
            @endif
        @endif

        @if($showCascadeLevel(HrmsOrganogram::LEVEL_WING, $wingValue))
            {{-- wire:key remounts when parents change; inner wire:ignore keeps Alpine state. --}}
            <div
                class="{{ $halfCol }}"
                wire:key="transfer-{{ $side }}-wing-{{ $epoch }}-{{ $wingParentKey }}"
            >
                <div
                    @unless($fromLocked)
                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="{{ $wingLoadingTargets }}"
                    @endunless
                >
                    <div @unless($fromLocked) wire:ignore @endunless>
                        <x-hrms.form-select-field
                            wireModel="transferForm.{{ $wingField }}"
                            :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING]"
                            colSpan=""
                            :placeholder="__('Select wing')"
                            :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_WING)"
                            :reactive="! $fromLocked"
                            :disabled="$fromLocked"
                            :initialValue="$wingValue"
                        />
                    </div>
                </div>
                @unless($fromLocked)
                    <x-hrms.field-loading-overlay :wireTarget="$wingTarget" />
                @endunless
            </div>
        @endif

        @if($showCascadeLevel(HrmsOrganogram::LEVEL_SECTION, $sectionValue))
            <div
                class="{{ $halfCol }}"
                wire:key="transfer-{{ $side }}-section-{{ $epoch }}-{{ $wingValue ?? 'none' }}"
            >
                <div
                    @unless($fromLocked)
                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="{{ $sectionLoadingTargets }}"
                    @endunless
                >
                    <div @unless($fromLocked) wire:ignore @endunless>
                        <x-hrms.form-select-field
                            wireModel="transferForm.{{ $sectionField }}"
                            :label="__('Director (section)')"
                            colSpan=""
                            :placeholder="__('Select director')"
                            :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SECTION)"
                            :reactive="! $fromLocked"
                            :disabled="$fromLocked"
                            :initialValue="$sectionValue"
                        />
                    </div>
                </div>
                @unless($fromLocked)
                    <x-hrms.field-loading-overlay :wireTarget="$sectionTarget" />
                @endunless
            </div>
        @endif

        @if($showCascadeLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1, $subSection1Value))
            <div
                class="{{ $halfCol }}"
                wire:key="transfer-{{ $side }}-deputy-{{ $epoch }}-{{ $sectionValue ?? 'none' }}"
            >
                <div
                    @unless($fromLocked)
                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="{{ $deputyLoadingTargets }}"
                    @endunless
                >
                    <div @unless($fromLocked) wire:ignore @endunless>
                        <x-hrms.form-select-field
                            wireModel="transferForm.{{ $subSection1Field }}"
                            :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1]"
                            colSpan=""
                            :placeholder="__('Select deputy director')"
                            :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                            :reactive="! $fromLocked"
                            :disabled="$fromLocked"
                            :initialValue="$subSection1Value"
                        />
                    </div>
                </div>
                @unless($fromLocked)
                    <x-hrms.field-loading-overlay :wireTarget="$subSection1Target" />
                @endunless
            </div>
        @endif

        @if($showCascadeLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2, $subSection2Value))
            <div
                class="{{ $halfCol }}"
                wire:key="transfer-{{ $side }}-assistant-{{ $epoch }}-{{ $subSection1Value ?? 'none' }}"
            >
                <div
                    @unless($fromLocked)
                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="{{ $assistantLoadingTargets }}"
                    @endunless
                >
                    <div @unless($fromLocked) wire:ignore @endunless>
                        <x-hrms.form-select-field
                            wireModel="transferForm.{{ $subSection2Field }}"
                            :label="HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2]"
                            colSpan=""
                            :placeholder="__('Select assistant director')"
                            :options="$this->transferOrgOptions($side, HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                            :reactive="! $fromLocked"
                            :disabled="$fromLocked"
                            :initialValue="$subSection2Value"
                        />
                    </div>
                </div>
                @unless($fromLocked)
                    <x-hrms.field-loading-overlay wireTarget="transferForm.{{ $subSection2Field }}" />
                @endunless
            </div>
        @endif

        <div class="{{ $fullCol }}" wire:key="transfer-{{ $side }}-designation-{{ $epoch }}" @unless($fromLocked) wire:ignore @endunless>
            <x-hrms.form-select-field
                wireModel="transferForm.{{ $designationField }}"
                :label="__('Designation')"
                colSpan=""
                :placeholder="__('Select designation')"
                :options="$designationOptions"
                :reactive="! $fromLocked"
                :disabled="$fromLocked"
                :initialValue="$designationValue"
            />
        </div>
    </div>
</div>
