@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
    use App\Support\HrmsSelectOptions;

    $pf = $this->postingForm ?? [];
    $designationId = (string) ($pf['designationId'] ?? '');
    // Place of Posting remount key follows OPS Designation when Own Pay Scale is on.
    $placementDesignationId = method_exists($this, 'postingPlacementDesignationId')
        ? (string) ($this->postingPlacementDesignationId() ?? '')
        : $designationId;
    $officeScope = filled($pf['officeScope'] ?? null) ? (string) $pf['officeScope'] : '';
    // Do not default to Head Office — empty keeps the Place of Posting placeholder.
    $postingScope = filled($postingScope ?? null)
        ? (string) $postingScope
        : $officeScope;
    $roId = (string) ($pf['orgRegionalOfficeId'] ?? '');
    $soId = (string) ($pf['orgSubOfficeId'] ?? '');
    $wingId = (string) ($pf['orgWingId'] ?? '');
    $sectionId = (string) ($pf['directorId'] ?? '');
    $ss1Id = (string) ($pf['deputyDirectorId'] ?? '');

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

        {{-- Designation is owned by Employment Detail — display only; id kept for org cascade / save. --}}
        <div class="{{ $twoCol }}" data-hrms-posting-level="designation">
            <x-reusable-text-field
                wireModel="postingForm.designationName"
                :label="$labelDesignation"
                :required="true"
                errorKey="postingForm.designationId"
                :readonly="true"
                :placeholder="filled($pf['designationName'] ?? null) ? '' : __('Set in Employment Detail')"
                :colSpan="'col-span-12'"
            />
            <input type="hidden" wire:model="postingForm.designationId" />
        </div>

        {{-- Own Pay Scale (OPS): next pay-scale step + designation; keep in DOM for cascade show/hide. --}}
        @php
            $opsPayScaleLabel = $postingOpsPayScaleLabel ?? ($pf['opsPayScaleName'] ?? '');
            $opsDesignationOptions = $postingOpsDesignationOptions ?? [];
            $opsDesignationId = (string) ($pf['opsDesignationId'] ?? '');
        @endphp
        <div
            class="col-span-12 rounded-lg border border-slate-200 p-3"
            data-hrms-posting-ops
            @if(! ($postingAllowsOps ?? false)) style="display: none;" @endif
            x-data="{
                enabled: @entangle('postingForm.opsEnabled').live,
                loading: false,
            }"
            x-init="$watch('enabled', (value) => { loading = !! value; })"
        >
            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 mb-2 cursor-pointer">
                <input
                    type="checkbox"
                    class="form-check-input"
                    x-model="enabled"
                    @change="if ($event.target.checked) { loading = true; } else { loading = false; }"
                />
                <span>{{ __('Own Pay Scale') }}</span>
            </label>
            <div x-show="enabled" x-cloak class="relative min-h-[5.5rem]">
                {{-- Compact centered loader for this section only. --}}
                <div
                    data-hrms-posting-ops-loader
                    x-show="loading"
                    x-cloak
                    class="absolute inset-0 z-10 flex items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md rounded-md"
                    aria-live="polite"
                    :aria-busy="loading ? 'true' : 'false'"
                >
                    <div class="flex flex-col items-center gap-1.5 rounded-md bg-white dark:bg-bodybg px-3 py-2 shadow border border-defaultborder dark:border-defaultborder/20 text-primary">
                        <span
                            class="inline-block size-6 shrink-0 rounded-full border-2 border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
                            role="status"
                            aria-label="{{ __('Loading OPS designations') }}"
                        ></span>
                        <span class="text-xs font-semibold">{{ __('Loading…') }}</span>
                    </div>
                </div>
                <div
                    class="grid grid-cols-12 sm:gap-x-6 gap-y-3"
                    data-hrms-posting-ops-fields
                    :class="loading ? 'pointer-events-none' : ''"
                >
                    <x-reusable-text-field
                        wireModel="postingForm.opsPayScaleName"
                        :label="__('OPS Pay Scale')"
                        errorKey="postingForm.opsPayScaleName"
                        :readonly="true"
                        :placeholder="filled($opsPayScaleLabel) ? '' : __('No higher pay scale available')"
                        :colSpan="$twoCol"
                    />
                    <div
                        class="{{ $twoCol }}"
                        wire:key="posting-ops-designation-{{ md5(($pf['designationId'] ?? '').'|'.($pf['employeeTypeId'] ?? '').'|'.($opsPayScaleLabel ?: 'none')) }}"
                    >
                        {{-- Leaf field: syncs value only (no dependent options) — no under-field loader. --}}
                        <div wire:ignore>
                            <x-hrms.form-select-field
                                wireModel="postingForm.opsDesignationId"
                                :label="__('OPS Designation')"
                                :required="false"
                                errorKey="postingForm.opsDesignationId"
                                colSpan="col-span-12"
                                :placeholder="__('Select designation')"
                                :options="$opsDesignationOptions"
                                :reactive="true"
                                :initialValue="$opsDesignationId !== '' ? $opsDesignationId : null"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            wire:key="posting-place-of-posting-{{ $placementDesignationId }}"
            class="{{ $twoCol }}"
        >
            <x-hrms.form-select-field
                wireModel="postingForm.officeScope"
                :label="$labelPlaceOfPosting"
                :required="true"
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
                            :required="$showRegional"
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
                            :required="$showSubOffice"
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
                    wire:target="postingForm.officeScope,postingForm.orgRegionalOfficeId,postingForm.orgSubOfficeId,postingForm.designationId,postingForm.opsEnabled,postingForm.opsDesignationId"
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
                    wire:target="postingForm.orgWingId,postingForm.designationId,postingForm.opsEnabled,postingForm.opsDesignationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.directorId"
                            :label="$labelDirector"
                            :required="$showSection"
                            errorKey="postingForm.directorId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderDirector"
                            :options="$showSection ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_SECTION) : []"
                            :reactive="true"
                            :initialValue="$sectionId !== '' ? $sectionId : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.directorId" />
            </div>

            <div
                data-hrms-posting-level="sub_section_1"
                wire:key="posting-ss1-slot"
                class="{{ $twoCol }}"
                @unless($showSs1) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.directorId,postingForm.designationId,postingForm.opsEnabled,postingForm.opsDesignationId"
                >
                    <div wire:ignore>
                        <x-hrms.form-select-field
                            wireModel="postingForm.deputyDirectorId"
                            :label="$labelDeputyDirector"
                            :required="$showSs1"
                            errorKey="postingForm.deputyDirectorId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderDeputyDirector"
                            :options="$showSs1 ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1) : []"
                            :reactive="true"
                            :initialValue="$ss1Id !== '' ? $ss1Id : null"
                        />
                    </div>
                </div>
                <x-hrms.field-loading-overlay wireTarget="postingForm.deputyDirectorId" />
            </div>

            <div
                data-hrms-posting-level="sub_section_2"
                wire:key="posting-ss2-slot"
                class="{{ $twoCol }}"
                @unless($showSs2) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.deputyDirectorId,postingForm.designationId,postingForm.opsEnabled,postingForm.opsDesignationId"
                >
                    <div wire:ignore>
                        {{-- Leaf org level: no dependent options to load — no bottom loader. --}}
                        <x-hrms.form-select-field
                            wireModel="postingForm.assistantDirectorId"
                            :label="$labelAssistantDirector"
                            :required="$showSs2"
                            errorKey="postingForm.assistantDirectorId"
                            colSpan="col-span-12"
                            :placeholder="$placeholderAssistantDirector"
                            :options="$showSs2 ? $this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2) : []"
                            :reactive="true"
                            :initialValue="filled($pf['assistantDirectorId'] ?? null) ? (string) $pf['assistantDirectorId'] : null"
                        />
                    </div>
                </div>
            </div>

            <div
                data-hrms-posting-level="reporting_org_type"
                wire:key="posting-reporting-org-type-slot-{{ $postingReportingOrgTypeEmpty ? 'empty' : 'ok' }}"
                class="{{ $twoCol }}"
                @unless($showReportingOrgType) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.officeScope,postingForm.orgRegionalOfficeId,postingForm.orgSubOfficeId,postingForm.designationId,postingForm.opsEnabled,postingForm.opsDesignationId"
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
            </div>

            <div
                data-hrms-posting-level="reporting_seat"
                wire:key="posting-reporting-seat-slot-{{ $postingReportingSeatEmpty ? 'empty' : 'ok' }}"
                class="{{ $twoCol }}"
                @unless($showReportingSeat) style="display: none;" @endunless
            >
                <div
                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                    wire:target="postingForm.reportingOrgTypeId,postingForm.officeScope,postingForm.orgRegionalOfficeId,postingForm.orgSubOfficeId,postingForm.opsEnabled,postingForm.opsDesignationId"
                >
                    <div wire:ignore>
                        {{-- Leaf: applies seat locally (skipRender) — no bottom loader. --}}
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
                maxDate=""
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
