@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $postingScope = $postingScope ?? ($this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE);
    $pf = $this->postingForm ?? [];
    $designationId = (string) ($pf['designationId'] ?? '');
    $officeScope = (string) ($pf['officeScope'] ?? '');
    $roId = (string) ($pf['orgRegionalOfficeId'] ?? '');
    $soId = (string) ($pf['orgSubOfficeId'] ?? '');
    $wingId = (string) ($pf['orgWingId'] ?? '');
    $sectionId = (string) ($pf['orgSectionId'] ?? '');
    $ss1Id = (string) ($pf['orgSubSection1Id'] ?? '');
@endphp
<div class="mb-4">
    <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Posting') }}</h4>
    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
        <x-reusable-text-field
            wireModel="postingForm.employeeTypeName"
            :label="__('Type of Employment')"
            errorKey="postingForm.employeeTypeName"
            :readonly="true"
            :colSpan="$twoCol"
        />

        @if($postingUsesProject)
            <x-hrms.form-select-field
                wireModel="postingForm.projectId"
                :label="__('Project Name')"
                errorKey="postingForm.projectId"
                :colSpan="$twoCol"
                :placeholder="__('Select project')"
                :options="$postingProjectOptions"
                :reactive="true"
                :initialValue="$pf['projectId'] ?? null"
            />
        @endif

        <div wire:key="posting-role-{{ md5(($pf['employeeTypeId'] ?? '').'|'.($pf['projectId'] ?? '')) }}" class="{{ $twoCol }}">
            <x-hrms.form-select-field
                wireModel="postingForm.designationId"
                :label="__('NAVTTC Role / Designation in NAVTTC')"
                :required="true"
                errorKey="postingForm.designationId"
                colSpan="col-span-12"
                :placeholder="filled($this->postingForm['employeeTypeId'] ?? null) ? __('Select role') : __('Employment type missing on employee')"
                :options="$postingDesignations"
                :reactive="true"
                :initialValue="$designationId !== '' ? $designationId : null"
            />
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

        <x-hrms.form-select-field
            wireModel="postingForm.officeScope"
            :label="__('Office Type / Place of Posting')"
            :required="false"
            errorKey="postingForm.officeScope"
            :colSpan="$twoCol"
            :placeholder="__('Select office type')"
            :options="$officeScopeOptions"
            :reactive="true"
            :initialValue="$officeScope !== '' ? $officeScope : null"
        />

        @if($postingScope === HrmsOfficeScope::REGIONAL_OFFICE || $postingScope === HrmsOfficeScope::SUB_OFFICE)
            <div wire:key="posting-ro-{{ $officeScope }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="postingForm.orgRegionalOfficeId"
                    :label="__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE])"
                    errorKey="postingForm.orgRegionalOfficeId"
                    colSpan="col-span-12"
                    :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                    :reactive="true"
                    :initialValue="$roId !== '' ? $roId : null"
                />
            </div>
        @endif

        @if($postingScope === HrmsOfficeScope::SUB_OFFICE)
            <div wire:key="posting-so-{{ $officeScope }}-{{ $roId }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="postingForm.orgSubOfficeId"
                    :label="__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE])"
                    errorKey="postingForm.orgSubOfficeId"
                    colSpan="col-span-12"
                    :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_OFFICE)"
                    :reactive="true"
                    :initialValue="$soId !== '' ? $soId : null"
                />
            </div>
        @endif

        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_WING))
            {{-- wire:key remounts the wrapper when parents or seat capacity change → inner wire:ignore keeps Alpine state.
                 wire:loading.delay.long prevents the initial-hydration Livewire commit (< 300ms) from
                 ever showing the spinner; only real user-triggered requests show the loader. --}}
            <div
                wire:key="posting-wing-{{ $officeScope }}-{{ $roId }}-{{ $soId }}-{{ $designationId }}-{{ $this->postingOrgOptionsKey(HrmsOrganogram::LEVEL_WING) }}"
                class="{{ $twoCol }} relative"
                wire:loading.class.delay.long="hrms-cascade-loading-active pointer-events-none"
                wire:target="postingForm.officeScope, postingForm.orgRegionalOfficeId, postingForm.orgSubOfficeId, postingForm.designationId"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="postingForm.orgWingId"
                        :label="__('Wing')"
                        :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_WING)"
                        errorKey="postingForm.orgWingId"
                        colSpan="col-span-12"
                        :placeholder="__('Select wing')"
                        :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_WING)"
                        :reactive="true"
                        :initialValue="$wingId !== '' ? $wingId : null"
                    />
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.officeScope, postingForm.orgRegionalOfficeId, postingForm.orgSubOfficeId, postingForm.designationId" />
            </div>
        @endif

        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION))
            <div
                wire:key="posting-section-{{ $wingId }}-{{ $designationId }}-{{ $this->postingOrgOptionsKey(HrmsOrganogram::LEVEL_SECTION) }}"
                class="{{ $twoCol }} relative"
                wire:loading.class.delay.long="hrms-cascade-loading-active pointer-events-none"
                wire:target="postingForm.orgWingId, postingForm.designationId"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="postingForm.orgSectionId"
                        :label="__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION])"
                        :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SECTION)"
                        errorKey="postingForm.orgSectionId"
                        colSpan="col-span-12"
                        :placeholder="__('Select director')"
                        :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_SECTION)"
                        :reactive="true"
                        :initialValue="$sectionId !== '' ? $sectionId : null"
                    />
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgWingId, postingForm.designationId" />
            </div>
        @endif

        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1))
            <div
                wire:key="posting-ss1-{{ $sectionId }}-{{ $designationId }}-{{ $this->postingOrgOptionsKey(HrmsOrganogram::LEVEL_SUB_SECTION_1) }}"
                class="{{ $twoCol }} relative"
                wire:loading.class.delay.long="hrms-cascade-loading-active pointer-events-none"
                wire:target="postingForm.orgSectionId, postingForm.designationId"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="postingForm.orgSubSection1Id"
                        :label="__('Deputy Director')"
                        :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                        errorKey="postingForm.orgSubSection1Id"
                        colSpan="col-span-12"
                        :placeholder="__('Select deputy director')"
                        :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                        :reactive="true"
                        :initialValue="$ss1Id !== '' ? $ss1Id : null"
                    />
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSectionId, postingForm.designationId" />
            </div>
        @endif

        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2))
            <div
                wire:key="posting-ss2-{{ $ss1Id }}-{{ $designationId }}-{{ $this->postingOrgOptionsKey(HrmsOrganogram::LEVEL_SUB_SECTION_2) }}"
                class="{{ $twoCol }} relative"
                wire:loading.class.delay.long="hrms-cascade-loading-active pointer-events-none"
                wire:target="postingForm.orgSubSection1Id, postingForm.designationId"
            >
                <div wire:ignore>
                    <x-hrms.form-select-field
                        wireModel="postingForm.orgSubSection2Id"
                        :label="__('Assistant Director')"
                        :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                        errorKey="postingForm.orgSubSection2Id"
                        colSpan="col-span-12"
                        :placeholder="__('Select assistant director')"
                        :options="$this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                        :reactive="true"
                        :initialValue="filled($pf['orgSubSection2Id'] ?? null) ? (string) $pf['orgSubSection2Id'] : null"
                    />
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSubSection1Id, postingForm.designationId" />
            </div>
        @endif

        @if($this->postingUsesPeriodFields())
            <div class="{{ $twoCol }}">
                <label class="ti-form-label mb-2 block">
                    {{ __('Joining Date / Period From') }} <span class="text-danger">*</span>
                </label>
                <input
                    type="text"
                    wire:model.live="postingForm.dateFrom"
                    class="form-control w-full hrms-flatpickr-date-input @error('postingForm.dateFrom') border-danger @enderror"
                    placeholder="dd-mm-yyyy"
                    autocomplete="off"
                    readonly
                    data-max-date="today"
                />
                @error('postingForm.dateFrom')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>

            <div class="{{ $twoCol }}">
                <label class="ti-form-label mb-2 block">{{ __('Period To') }}</label>
                <input
                    type="text"
                    wire:model.live="postingForm.dateTo"
                    class="form-control w-full hrms-flatpickr-date-input @error('postingForm.dateTo') border-danger @enderror"
                    placeholder="dd-mm-yyyy"
                    autocomplete="off"
                    readonly
                />
                @error('postingForm.dateTo')
                    <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>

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
