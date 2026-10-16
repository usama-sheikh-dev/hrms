@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $officeScopeOptions = HrmsOfficeScope::postingDropdownOptions();
    // Do not default to Head Office — empty keeps the "Select Place of Posting" placeholder.
    $createScope = filled($this->data['officeScope'] ?? null)
        ? (string) $this->data['officeScope']
        : '';
    $designationId = (string) ($this->data['designationId'] ?? '');
    $roId = (string) ($this->data['orgRegionalOfficeId'] ?? '');
    $soId = (string) ($this->data['orgSubOfficeId'] ?? '');
    $wingId = (string) ($this->data['orgWingId'] ?? '');
    $sectionId = (string) ($this->data['directorId'] ?? '');
    $ss1Id = (string) ($this->data['deputyDirectorId'] ?? '');
    $ss2Id = (string) ($this->data['assistantDirectorId'] ?? '');
    $isAdminPool = HrmsOfficeScope::isAdminPool($createScope !== '' ? $createScope : null);
    $placeOfPostingSelected = $createScope !== '';
@endphp

{{-- Legacy partial: Place of Posting / HQ cascade moved to Posting / Transfer (posting-action-form). --}}
<div
    wire:key="create-place-of-posting-{{ $designationId }}-{{ $createScope !== '' ? $createScope : 'empty' }}"
    class="{{ $twoCol }}"
>
    <x-hrms.form-select-field
        wireModel="data.officeScope"
        :label="__('Place of Posting')"
        :required="true"
        errorKey="data.officeScope"
        colSpan="col-span-12"
        :placeholder="__('Select Place of Posting')"
        :options="$officeScopeOptions"
        :reactive="true"
        :initialValue="$placeOfPostingSelected ? $createScope : null"
    />
    <x-hrms.field-loading-overlay wireTarget="data.officeScope" />
</div>

@if($placeOfPostingSelected && ! $isAdminPool)
    {{-- Org pattern: Regional → one RO dropdown; Sub Office → one flat SO dropdown (RO — SO labels). --}}
    @if($createScope === HrmsOfficeScope::REGIONAL_OFFICE)
        <div
            wire:key="create-ro-{{ $createScope }}"
            class="{{ $twoCol }}"
        >
            <div
                wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope"
            >
                <x-hrms.form-select-field
                    wireModel="data.orgRegionalOfficeId"
                    :label="__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE])"
                    :required="true"
                    errorKey="data.orgRegionalOfficeId"
                    colSpan="col-span-12"
                    :options="$this->createOrgOptions(HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                    :reactive="true"
                    :initialValue="$roId !== '' ? $roId : null"
                />
            </div>
            <x-hrms.field-loading-overlay wireTarget="data.orgRegionalOfficeId" />
        </div>
    @endif

    @if($createScope === HrmsOfficeScope::SUB_OFFICE)
        <div
            wire:key="create-so-{{ $createScope }}"
            class="{{ $twoCol }}"
        >
            <div
                wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope"
            >
                <x-hrms.form-select-field
                    wireModel="data.orgSubOfficeId"
                    :label="__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE])"
                    :required="true"
                    errorKey="data.orgSubOfficeId"
                    colSpan="col-span-12"
                    :options="$this->createOrgOptions(HrmsOrganogram::LEVEL_SUB_OFFICE)"
                    :reactive="true"
                    :initialValue="$soId !== '' ? $soId : null"
                />
            </div>
            <x-hrms.field-loading-overlay wireTarget="data.orgSubOfficeId" />
        </div>
    @endif

    @if($this->createOrgLevelVisible(HrmsOrganogram::LEVEL_WING))
        <div
            wire:key="create-wing-{{ $createScope }}-{{ $roId }}-{{ $soId }}-{{ $designationId }}-{{ $this->createOrgOptionsKey(HrmsOrganogram::LEVEL_WING) }}"
            class="{{ $twoCol }}"
        >
            <div
                wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.officeScope,data.orgRegionalOfficeId,data.orgSubOfficeId,data.designationId"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="data.orgWingId"
                        :label="__('Wing')"
                        :required="$this->createOrgLevelRequired(HrmsOrganogram::LEVEL_WING)"
                        errorKey="data.orgWingId"
                        colSpan="col-span-12"
                        :placeholder="__('Select wing')"
                        :options="$this->createOrgOptions(HrmsOrganogram::LEVEL_WING)"
                        :reactive="true"
                        :initialValue="$wingId !== '' ? $wingId : null"
                    />
                </div>
            </div>
            <x-hrms.field-loading-overlay wireTarget="data.orgWingId" />
        </div>
    @endif

    @if($this->createOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION))
        <div
            wire:key="create-section-{{ $wingId }}-{{ $designationId }}-{{ $this->createOrgOptionsKey(HrmsOrganogram::LEVEL_SECTION) }}"
            class="{{ $twoCol }}"
        >
            <div
                wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.orgWingId,data.designationId"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="data.directorId"
                        :label="__('Director')"
                        :required="$this->createOrgLevelRequired(HrmsOrganogram::LEVEL_SECTION)"
                        errorKey="data.directorId"
                        colSpan="col-span-12"
                        :placeholder="__('Select director')"
                        :options="$this->createOrgOptions(HrmsOrganogram::LEVEL_SECTION)"
                        :reactive="true"
                        :initialValue="$sectionId !== '' ? $sectionId : null"
                    />
                </div>
            </div>
            <x-hrms.field-loading-overlay wireTarget="data.directorId" />
        </div>
    @endif

    @if($this->createOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1))
        <div
            wire:key="create-ss1-{{ $sectionId }}-{{ $designationId }}-{{ $this->createOrgOptionsKey(HrmsOrganogram::LEVEL_SUB_SECTION_1) }}"
            class="{{ $twoCol }}"
        >
            <div
                wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.directorId,data.designationId"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="data.deputyDirectorId"
                        :label="__('Deputy Director')"
                        :required="$this->createOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                        errorKey="data.deputyDirectorId"
                        colSpan="col-span-12"
                        :placeholder="__('Select deputy director')"
                        :options="$this->createOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                        :reactive="true"
                        :initialValue="$ss1Id !== '' ? $ss1Id : null"
                    />
                </div>
            </div>
            <x-hrms.field-loading-overlay wireTarget="data.deputyDirectorId" />
        </div>
    @endif

    @if($this->createOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2))
        <div
            wire:key="create-ss2-{{ $ss1Id }}-{{ $designationId }}-{{ $this->createOrgOptionsKey(HrmsOrganogram::LEVEL_SUB_SECTION_2) }}"
            class="{{ $twoCol }}"
        >
            <div
                wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="data.deputyDirectorId,data.designationId"
            >
                <div wire:ignore>
                    {{-- Leaf org level: no dependent options — no under-field loader. --}}
                    <x-hrms.form-select-field
                        wireModel="data.assistantDirectorId"
                        :label="__('Assistant Director seat')"
                        :required="$this->createOrgLevelRequired(HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                        errorKey="data.assistantDirectorId"
                        colSpan="col-span-12"
                        :placeholder="__('Select vacant AD seat')"
                        :options="$this->createOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                        :reactive="true"
                        :initialValue="$ss2Id !== '' ? $ss2Id : null"
                    />
                </div>
            </div>
        </div>
    @endif
@endif
