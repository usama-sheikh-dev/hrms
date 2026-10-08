@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
    use App\Support\HrmsSelectOptions;

    $pf = $this->postingForm ?? [];
    $designationId = (string) ($pf['designationId'] ?? '');
    $officeScope = filled($pf['officeScope'] ?? null) ? (string) $pf['officeScope'] : '';
    // Do not default to Head Office — empty keeps the Place of Posting placeholder.
    $postingScope = filled($postingScope ?? null)
        ? (string) $postingScope
        : $officeScope;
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
    $labelOrgType = __('Org Type');
    $labelReportingSeat = __('Reporting seat');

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
    $placeholderOrgType = HrmsSelectOptions::placeholderFor($labelOrgType);
    $placeholderReportingSeat = HrmsSelectOptions::placeholderFor($labelReportingSeat);

    $isAdminPool = HrmsOfficeScope::isAdminPool($postingScope);
    $usesReportingPlacement = method_exists($this, 'postingUsesReportingPlacement')
        && $this->postingUsesReportingPlacement();
    $reportingOfficeReady = $usesReportingPlacement
        && method_exists($this, 'postingReportingOfficeReady')
        && $this->postingReportingOfficeReady();
    $reportingOrgTypeId = (string) ($pf['reportingOrgTypeId'] ?? '');
    $reportingSeatId = (string) ($pf['reportingSeatId'] ?? '');
    // Org pattern: Regional → RO only; Sub Office → single SO picker (not RO + SO).
    $showRegional = ! $isAdminPool && $postingScope === HrmsOfficeScope::REGIONAL_OFFICE;
    $showSubOffice = ! $isAdminPool && $postingScope === HrmsOfficeScope::SUB_OFFICE;
    // Always keep HQ level slots in the DOM (hidden when N/A) so skipRender + JS can
    // show/hide them without remorphing the whole Edit Employee page.
    $showWing = ! $isAdminPool && ! $usesReportingPlacement && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_WING);
    $showSection = ! $isAdminPool && ! $usesReportingPlacement && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION);
    $showSs1 = ! $isAdminPool && ! $usesReportingPlacement && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1);
    $showSs2 = ! $isAdminPool && ! $usesReportingPlacement && $this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2);
    $showReportingOrgType = ! $isAdminPool && $reportingOfficeReady;
    $showReportingSeat = $showReportingOrgType && $reportingOrgTypeId !== '';
    $postingReportingOrgTypeOptions = $showReportingOrgType ? $this->postingReportingOrgTypeOptions() : [];
    $postingReportingOrgTypeEmpty = $showReportingOrgType && $postingReportingOrgTypeOptions === [];
    $postingReportingSeatOptions = $showReportingSeat ? $this->postingReportingSeatOptions() : [];
    $postingReportingSeatEmpty = $showReportingSeat && $postingReportingSeatOptions === [];
@endphp
<div class="mb-4" data-hrms-posting-cascade-root>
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
            data-hrms-posting-level="designation"
        >
            <div
                @if($postingUsesProject)
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.projectId"
                @endif
            >
                {{-- wire:ignore: options refresh via hrmsApplyPostingCascade (same as Wing/Org Type). --}}
                <div wire:ignore>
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
            </div>
            {{-- Immediate under-field Loading… (mousedown + delay.none) — same as other posting/org cascade fields. --}}
            <x-hrms.field-loading-overlay wireTarget="postingForm.designationId" />
        </div>

        {{-- Keep in DOM (hidden when N/A) so designation cascade + checkbox toggle avoid full-page remorph. --}}
        <div
            class="col-span-12 rounded-lg border border-slate-200 p-3"
            data-hrms-posting-time-scale
            @if(! $postingAllowsTimeScale) style="display: none;" @endif
            x-data="{
                enabled: @entangle('postingForm.timeScaleEnabled').live,
                clearFields() {
                    // DOM only — avoid input events (wire:model.live would remorph the page).
                    this.$el.querySelectorAll('input.hrms-flatpickr-date-input, input[type=number], [data-hrms-time-scale-input]').forEach((el) => {
                        if (el.tagName === 'INPUT') {
                            el.value = '';
                        }
                    });
                },
            }"
            x-init="$watch('enabled', (value) => {
                if (! value) {
                    clearFields();
                    return;
                }
                $nextTick(() => { window.Livewire && Livewire.dispatch('hrms-flatpickr-refresh'); });
            })"
        >
            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 mb-2 cursor-pointer">
                <input
                    type="checkbox"
                    class="form-check-input"
                    x-model="enabled"
                />
                <span>{{ __('Time Scale') }}</span>
            </label>
            <div x-show="enabled" x-cloak>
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
                        data-hrms-time-scale-input
                    />
                    <x-reusable-date-picker
                        wireModel="postingForm.timeScaleDate"
                        :label="__('Start Date of Time Scale')"
                        errorKey="postingForm.timeScaleDate"
                        placeholder="dd-mm-yyyy"
                        maxDate=""
                        minDate=""
                        :colSpan="$twoCol"
                    />
                    <x-reusable-date-picker
                        wireModel="postingForm.timeScaleEndDate"
                        :label="__('End Date of Time Scale')"
                        errorKey="postingForm.timeScaleEndDate"
                        placeholder="dd-mm-yyyy"
                        maxDate=""
                        minDate=""
                        minDateWireModel="postingForm.timeScaleDate"
                        :colSpan="$twoCol"
                    />
                </div>
                <p class="text-[11px] text-slate-500 mt-2 mb-0">
                    {{ __('Incumbent pay scale is elevated, but pay scale of the post remains unchanged.') }}
                </p>
            </div>
        </div>

        <div
            wire:key="posting-place-of-posting-{{ $designationId }}"
            class="{{ $twoCol }}"
        >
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

        <div data-hrms-posting-org-fields class="contents">
            <div
                data-hrms-posting-level="regional"
                wire:key="posting-ro-slot"
                class="{{ $twoCol }}"
                @unless($showRegional) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.officeScope"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgRegionalOfficeId"
                            :label="$labelRegionalOffice"
                            errorKey="postingForm.orgRegionalOfficeId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderRegionalOffice"
                            :options="$showRegional ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_REGIONAL_OFFICE) : []"
                            :reactive="true"
                            :initialValue="$roId !== '' ? $roId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgRegionalOfficeId" />
            </div>

            <div
                data-hrms-posting-level="sub_office"
                wire:key="posting-so-slot"
                class="{{ $twoCol }}"
                @unless($showSubOffice) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.officeScope"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgSubOfficeId"
                            :label="$labelSubOffice"
                            errorKey="postingForm.orgSubOfficeId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderSubOffice"
                            :options="$showSubOffice ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_OFFICE) : []"
                            :reactive="true"
                            :initialValue="$soId !== '' ? $soId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSubOfficeId" />
            </div>

            <div
                data-hrms-posting-level="wing"
                wire:key="posting-wing-slot"
                class="{{ $twoCol }}"
                @unless($showWing) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.officeScope,postingForm.orgRegionalOfficeId,postingForm.orgSubOfficeId,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgWingId"
                            :label="$labelWing"
                            :required="$showWing"
                            errorKey="postingForm.orgWingId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderWing"
                            :options="$showWing ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_WING) : []"
                            :reactive="true"
                            :initialValue="$wingId !== '' ? $wingId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgWingId" />
            </div>

            <div
                data-hrms-posting-level="section"
                wire:key="posting-section-slot"
                class="{{ $twoCol }}"
                @unless($showSection) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.orgWingId,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgSectionId"
                            :label="$labelDirector"
                            :required="$showSection"
                            errorKey="postingForm.orgSectionId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderDirector"
                            :options="$showSection ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_SECTION) : []"
                            :reactive="true"
                            :initialValue="$sectionId !== '' ? $sectionId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSectionId" />
            </div>

            <div
                data-hrms-posting-level="sub_section_1"
                wire:key="posting-ss1-slot"
                class="{{ $twoCol }}"
                @unless($showSs1) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.orgSectionId,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgSubSection1Id"
                            :label="$labelDeputyDirector"
                            :required="$showSs1"
                            errorKey="postingForm.orgSubSection1Id"
                            colSpan="col-span-12"
                            :placeholder="$placeholderDeputyDirector"
                            :options="$showSs1 ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1) : []"
                            :reactive="true"
                            :initialValue="$ss1Id !== '' ? $ss1Id : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSubSection1Id" />
            </div>

            <div
                data-hrms-posting-level="sub_section_2"
                wire:key="posting-ss2-slot"
                class="{{ $twoCol }}"
                @unless($showSs2) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.orgSubSection1Id,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.orgSubSection2Id"
                            :label="$labelAssistantDirector"
                            :required="$showSs2"
                            errorKey="postingForm.orgSubSection2Id"
                            colSpan="col-span-12"
                            :placeholder="$placeholderAssistantDirector"
                            :options="$showSs2 ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2) : []"
                            :reactive="true"
                            :initialValue="filled($pf['orgSubSection2Id'] ?? null) ? (string) $pf['orgSubSection2Id'] : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.orgSubSection2Id" />
            </div>

            <div
                data-hrms-posting-level="reporting_org_type"
                wire:key="posting-reporting-org-type-slot-{{ $postingReportingOrgTypeEmpty ? 'empty' : 'ok' }}"
                class="{{ $twoCol }}"
                @unless($showReportingOrgType) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.officeScope,postingForm.orgRegionalOfficeId,postingForm.orgSubOfficeId,postingForm.designationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.reportingOrgTypeId"
                            :label="$labelOrgType"
                            :required="$showReportingOrgType"
                            errorKey="postingForm.reportingOrgTypeId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderOrgType"
                            :options="$postingReportingOrgTypeOptions"
                            :reactive="true"
                            :initialValue="$reportingOrgTypeId !== '' ? $reportingOrgTypeId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.reportingOrgTypeId" />
                {{-- Always in DOM: skipRender cascade toggles these via hrmsApplyPostingCascade. --}}
                <p
                    class="text-[11px] text-slate-500 mt-1 mb-0 flex items-center gap-1"
                    data-hrms-posting-reporting-empty
                    @unless($postingReportingOrgTypeEmpty) style="display: none;" @endunless
                >
                    <i class="ri-error-warning-line text-base shrink-0 text-slate-500" aria-hidden="true"></i>
                    {{ __('No occupied seats available in this office. Post an HQ holder (Head / DG / Director / DD / AD) first, then attach this employee under that seat.') }}
                </p>
                <p
                    class="text-[11px] text-slate-500 mt-1 mb-0"
                    data-hrms-posting-reporting-hint
                    @unless($showReportingOrgType && ! $postingReportingOrgTypeEmpty) style="display: none;" @endunless
                >
                    {{ __('Only org types with an occupied seat in this office are listed. The employee reports under that seat (does not occupy it).') }}
                </p>
            </div>

            <div
                data-hrms-posting-level="reporting_seat"
                wire:key="posting-reporting-seat-slot-{{ $postingReportingSeatEmpty ? 'empty' : 'ok' }}"
                class="{{ $twoCol }}"
                @unless($showReportingSeat) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.reportingOrgTypeId,postingForm.officeScope,postingForm.orgRegionalOfficeId,postingForm.orgSubOfficeId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.reportingSeatId"
                            :label="$labelReportingSeat"
                            :required="$showReportingSeat"
                            errorKey="postingForm.reportingSeatId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderReportingSeat"
                            :options="$postingReportingSeatOptions"
                            :reactive="true"
                            :initialValue="$reportingSeatId !== '' ? $reportingSeatId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.reportingSeatId" />
                <p
                    class="text-[11px] text-slate-500 mt-1 mb-0 flex items-center gap-1"
                    data-hrms-posting-reporting-seat-empty
                    @unless($postingReportingSeatEmpty) style="display: none;" @endunless
                >
                    <i class="ri-error-warning-line text-base shrink-0 text-slate-500" aria-hidden="true"></i>
                    {{ __('No occupied seats for this Org Type in the selected office.') }}
                </p>
            </div>
        </div>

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

        <div
            data-hrms-posting-admin-pool
            class="col-span-12"
            @unless($isAdminPool) style="display: none;" @endunless
        >
            <x-hrms.form-textarea-field
                wireModel="postingForm.remarks"
                :label="__('Description')"
                :required="true"
                errorKey="postingForm.remarks"
                :placeholder="__('Enter Admin Pool details')"
                :rows="4"
                :colSpan="'col-span-12'"
            />
        </div>
    </div>
</div>
