@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
    use App\Support\HrmsSelectOptions;

    $postingScope = $postingScope ?? ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
    $pf = $this->postingForm ?? [];
    $designationId = (string) ($pf['designationId'] ?? '');
    $officeScope = (string) ($pf['officeScope'] ?? '');
    $roId = (string) ($pf['orgRegionalOfficeId'] ?? '');
    $soId = (string) ($pf['orgSubOfficeId'] ?? '');
    $wingId = (string) ($pf['orgWingId'] ?? '');
    $sectionId = (string) ($pf['orgSectionId'] ?? '');
    $ss1Id = (string) ($pf['orgSubSection1Id'] ?? '');

    // Empty dropdowns show "Select {Label}" — never treat the first option as the closed-button label.
    $labelProject = __('Project Name');
    $labelDesignation = __('Designation in NAVTTC');
    $labelPlaceOfPosting = __('Place of Posting');
    $labelRegionalOffice = __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]);
    $labelSubOffice = __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]);
    $labelWing = __('Wing');
    $labelDirector = __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]);
    $labelDeputyDirector = __('Deputy Director');
    $labelAssistantDirector = __('Assistant Director');

    $placeholderProject = HrmsSelectOptions::placeholderFor($labelProject);
    $placeholderDesignation = filled($pf['employeeTypeId'] ?? null)
        ? HrmsSelectOptions::placeholderFor($labelDesignation)
        : __('Employment type missing on employee');
    $placeholderPlaceOfPosting = HrmsSelectOptions::placeholderFor($labelPlaceOfPosting);
    $placeholderRegionalOffice = HrmsSelectOptions::placeholderFor($labelRegionalOffice);
    $placeholderSubOffice = HrmsSelectOptions::placeholderFor($labelSubOffice);
    $placeholderWing = HrmsSelectOptions::placeholderFor($labelWing);
    $placeholderDirector = HrmsSelectOptions::placeholderFor($labelDirector);
    $placeholderDeputyDirector = HrmsSelectOptions::placeholderFor($labelDeputyDirector);
    $placeholderAssistantDirector = HrmsSelectOptions::placeholderFor($labelAssistantDirector);
@endphp
<div class="mb-4">
    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
        <x-reusable-text-field
            wireModel="postingForm.employeeTypeName"
            :label="__('Type of Employment')"
            errorKey="postingForm.employeeTypeName"
            :readonly="true"
            :colSpan="$twoCol"
        />

        {{-- Org pattern: Loading… under the field you change; dependents only dim. --}}
        @if($postingUsesProject)
            <div class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="postingForm.projectId"
                    :label="$labelProject"
                    errorKey="postingForm.projectId"
                    colSpan="col-span-12"
                    :placeholder="$placeholderProject"
                    :options="$postingProjectOptions"
                    :reactive="true"
                    :initialValue="filled($pf['projectId'] ?? null) ? (string) $pf['projectId'] : null"
                />
                <x-hrms.field-loading-overlay wireTarget="postingForm.projectId" />
            </div>
        @endif

        <div
            wire:key="posting-role-{{ md5(($pf['employeeTypeId'] ?? '').'|'.($pf['projectId'] ?? '')) }}"
            class="{{ $twoCol }}"
        >
            <div
                @if($postingUsesProject)
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.projectId"
                @endif
            >
                <x-hrms.form-select-field
                    wireModel="postingForm.designationId"
                    :label="$labelDesignation"
                    :required="true"
                    errorKey="postingForm.designationId"
                    colSpan="col-span-12"
                    :placeholder="$placeholderDesignation"
                    :options="$postingDesignations"
                    :reactive="true"
                    :initialValue="$designationId !== '' ? $designationId : null"
                />
            </div>
            <x-hrms.field-loading-overlay wireTarget="postingForm.designationId" />
        </div>

        @if($postingAllowsTimeScale)
            <div class="col-span-12 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 mb-3 cursor-pointer">
                    <input
                        type="checkbox"
                        wire:model.live="postingForm.timeScaleEnabled"
                        class="form-check-input"
                    />
                    <span>{{ __('Time Scale') }}</span>
                </label>
                @if($this->postingForm['timeScaleEnabled'] ?? false)
                    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                        <x-reusable-text-field
                            wireModel="postingForm.timeScaleBps"
                            :label="__('Time Scale BPS')"
                            errorKey="postingForm.timeScaleBps"
                            type="number"
                            :min="1"
                            :max="22"
                            :placeholder="__('e.g. 17')"
                            :colSpan="$twoCol"
                        />
                        <div class="{{ $twoCol }}">
                            <label class="ti-form-label mb-2 block">{{ __('Date of Time Scale') }}</label>
                            <input
                                type="text"
                                wire:model.live="postingForm.timeScaleDate"
                                class="form-control w-full hrms-flatpickr-date-input @error('postingForm.timeScaleDate') border-danger @enderror"
                                placeholder="dd-mm-yyyy"
                                autocomplete="off"
                            />
                            @error('postingForm.timeScaleDate')
                                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-2 mb-0">
                        {{ __('Incumbent pay scale is elevated, but pay scale of the post remains unchanged.') }}
                    </p>
                @endif
            </div>
        @endif

        <div class="{{ $twoCol }}">
            <x-hrms.form-select-field
                wireModel="postingForm.officeScope"
                :label="$labelPlaceOfPosting"
                :required="false"
                errorKey="postingForm.officeScope"
                colSpan="col-span-12"
                :placeholder="$placeholderPlaceOfPosting"
                :options="$officeScopeOptions"
                :reactive="true"
                :initialValue="$officeScope !== '' ? $officeScope : null"
            />
            <x-hrms.field-loading-overlay wireTarget="postingForm.officeScope" />
        </div>

        @if($postingScope === HrmsOfficeScope::REGIONAL_OFFICE || $postingScope === HrmsOfficeScope::SUB_OFFICE)
            <div
                wire:key="posting-ro-{{ $officeScope }}"
                class="{{ $twoCol }}"
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.officeScope"
                >
                    <x-hrms.form-select-field
                        wireModel="postingForm.orgRegionalOfficeId"
                        :label="$labelRegionalOffice"
                        errorKey="postingForm.orgRegionalOfficeId"
                        colSpan="col-span-12"
                        :placeholder="$placeholderRegionalOffice"
                        :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                        :reactive="true"
                        :initialValue="$roId !== '' ? $roId : null"
                    />
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgRegionalOfficeId" />
            </div>
        @endif

        @if($postingScope === HrmsOfficeScope::SUB_OFFICE)
            <div
                wire:key="posting-so-{{ $officeScope }}-{{ $roId }}"
                class="{{ $twoCol }}"
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.officeScope,postingForm.orgRegionalOfficeId"
                >
                    <x-hrms.form-select-field
                        wireModel="postingForm.orgSubOfficeId"
                        :label="$labelSubOffice"
                        errorKey="postingForm.orgSubOfficeId"
                        colSpan="col-span-12"
                        :placeholder="$placeholderSubOffice"
                        :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_OFFICE)"
                        :reactive="true"
                        :initialValue="$soId !== '' ? $soId : null"
                    />
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSubOfficeId" />
            </div>
        @endif

        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_WING))
            <div
                wire:key="posting-wing-{{ $officeScope }}-{{ $roId }}-{{ $soId }}-{{ $designationId }}-{{ $this->postingOrgOptionsKey(HrmsOrganogram::LEVEL_WING) }}"
                class="{{ $twoCol }}"
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.officeScope,postingForm.orgRegionalOfficeId,postingForm.orgSubOfficeId,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgWingId"
                            :label="$labelWing"
                            :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_WING)"
                            errorKey="postingForm.orgWingId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderWing"
                            :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_WING)"
                            :reactive="true"
                            :initialValue="$wingId !== '' ? $wingId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgWingId" />
            </div>
        @endif

        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION))
            <div
                wire:key="posting-section-{{ $wingId }}-{{ $designationId }}-{{ $this->postingOrgOptionsKey(HrmsOrganogram::LEVEL_SECTION) }}"
                class="{{ $twoCol }}"
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.orgWingId,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgSectionId"
                            :label="$labelDirector"
                            :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SECTION)"
                            errorKey="postingForm.orgSectionId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderDirector"
                            :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_SECTION)"
                            :reactive="true"
                            :initialValue="$sectionId !== '' ? $sectionId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSectionId" />
            </div>
        @endif

        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1))
            <div
                wire:key="posting-ss1-{{ $sectionId }}-{{ $designationId }}-{{ $this->postingOrgOptionsKey(HrmsOrganogram::LEVEL_SUB_SECTION_1) }}"
                class="{{ $twoCol }}"
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.orgSectionId,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgSubSection1Id"
                            :label="$labelDeputyDirector"
                            :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                            errorKey="postingForm.orgSubSection1Id"
                            colSpan="col-span-12"
                            :placeholder="$placeholderDeputyDirector"
                            :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                            :reactive="true"
                            :initialValue="$ss1Id !== '' ? $ss1Id : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSubSection1Id" />
            </div>
        @endif

        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2))
            <div
                wire:key="posting-ss2-{{ $ss1Id }}-{{ $designationId }}-{{ $this->postingOrgOptionsKey(HrmsOrganogram::LEVEL_SUB_SECTION_2) }}"
                class="{{ $twoCol }}"
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.orgSubSection1Id,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgSubSection2Id"
                            :label="$labelAssistantDirector"
                            :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                            errorKey="postingForm.orgSubSection2Id"
                            colSpan="col-span-12"
                            :placeholder="$placeholderAssistantDirector"
                            :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                            :reactive="true"
                            :initialValue="filled($pf['orgSubSection2Id'] ?? null) ? (string) $pf['orgSubSection2Id'] : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSubSection2Id" />
            </div>
        @endif

        @if($this->postingUsesPeriodFields())
            <x-reusable-date-picker
                wireModel="postingForm.dateFrom"
                label="Period From"
                :required="true"
                errorKey="postingForm.dateFrom"
                placeholder="dd-mm-yyyy"
                maxDate="today"
                minDate=""
                :reactive="true"
                :colSpan="$twoCol"
            />

            <x-reusable-date-picker
                wireModel="postingForm.dateTo"
                label="Period To"
                errorKey="postingForm.dateTo"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate=""
                minDateWireModel="postingForm.dateFrom"
                :reactive="true"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="postingForm.duration"
                :label="$this->postingDurationUnitLabel()"
                errorKey="postingForm.duration"
                type="number"
                :readonly="true"
                :placeholder="__('Auto from period')"
                :colSpan="$twoCol"
            />
        @endif

        @if($this->postingIsAdminPool())
            <x-hrms.form-textarea-field
                wireModel="postingForm.remarks"
                :label="__('Description')"
                :required="true"
                errorKey="postingForm.remarks"
                :placeholder="__('Enter Admin Pool details')"
                :rows="4"
                :colSpan="'col-span-12'"
            />
        @endif
    </div>
</div>
