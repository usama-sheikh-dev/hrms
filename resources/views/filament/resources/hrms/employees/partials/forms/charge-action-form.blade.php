@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
    use App\Support\HrmsSelectOptions;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $info = is_array($this->chargeForm['info'] ?? null) ? $this->chargeForm['info'] : [];
    $infoValue = static function (string $key) use ($info): string {
        $value = trim((string) ($info[$key] ?? ''));

        return $value !== '' ? $value : '—';
    };
    $epoch = (int) ($this->chargeFormEpoch ?? 0);
    $blocked = (bool) ($this->chargeFormBlocked ?? false);
    $officeScopeOptions = HrmsOfficeScope::postingDropdownOptions();
    $chargeScope = filled($this->chargeForm['officeScope'] ?? null)
        ? (string) $this->chargeForm['officeScope']
        : '';
    $isAdminPool = HrmsOfficeScope::isAdminPool($chargeScope !== '' ? $chargeScope : null);
    $placeOfPostingSelected = $chargeScope !== '';
    $designationId = (string) ($this->chargeForm['designationId'] ?? '');
    $roId = (string) ($this->chargeForm['orgRegionalOfficeId'] ?? '');
    $soId = (string) ($this->chargeForm['orgSubOfficeId'] ?? '');
    $wingId = (string) ($this->chargeForm['orgWingId'] ?? '');
    $sectionId = (string) ($this->chargeForm['directorId'] ?? '');
    $ss1Id = (string) ($this->chargeForm['deputyDirectorId'] ?? '');
    $ss2Id = (string) ($this->chargeForm['assistantDirectorId'] ?? '');
    $reportingOrgTypeId = (string) ($this->chargeForm['reportingOrgTypeId'] ?? '');
    $reportingSeatId = (string) ($this->chargeForm['reportingSeatId'] ?? '');
    $usesReportingPlacement = method_exists($this, 'chargeUsesReportingPlacement')
        && $this->chargeUsesReportingPlacement();
    $reportingOfficeReady = $usesReportingPlacement
        && method_exists($this, 'chargeReportingOfficeReady')
        && $this->chargeReportingOfficeReady();
    // Same pattern as Posting/Transfer: RO/SO from scope; HQ cascade vs reporting seat path.
    $showRegional = $placeOfPostingSelected && ! $isAdminPool && $chargeScope === HrmsOfficeScope::REGIONAL_OFFICE;
    $showSubOffice = $placeOfPostingSelected && ! $isAdminPool && $chargeScope === HrmsOfficeScope::SUB_OFFICE;
    $showWing = $placeOfPostingSelected && ! $isAdminPool && ! $usesReportingPlacement
        && $this->chargeOrgLevelVisible(HrmsOrganogram::LEVEL_WING);
    $showSection = $placeOfPostingSelected && ! $isAdminPool && ! $usesReportingPlacement
        && $this->chargeOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION);
    $showSs1 = $placeOfPostingSelected && ! $isAdminPool && ! $usesReportingPlacement
        && $this->chargeOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1);
    $showSs2 = $placeOfPostingSelected && ! $isAdminPool && ! $usesReportingPlacement
        && $this->chargeOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2);
    $showReportingOrgType = $placeOfPostingSelected && ! $isAdminPool && $reportingOfficeReady;
    $showReportingSeat = $showReportingOrgType && $reportingOrgTypeId !== '';
    $chargeReportingOrgTypeOptions = $showReportingOrgType ? $this->chargeReportingOrgTypeOptions() : [];
    $chargeReportingSeatOptions = $showReportingSeat ? $this->chargeReportingSeatOptions() : [];
    $labelRegionalOffice = __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]);
    $labelSubOffice = __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]);
    $labelOrgType = __('Org Type');
    $labelReportingSeat = __('Reporting seat');
    $designationOptions = collect($this->chargeDesignationOptions())
        ->mapWithKeys(fn ($row) => [(string) ($row['id'] ?? '') => (string) ($row['name'] ?? '')])
        ->filter(fn ($name, $id) => $id !== '' && $name !== '')
        ->all();
    $createOnly = (bool) ($this->employeeModuleCreateOnly ?? false);
    $viewEmployee = (method_exists($this, 'getRecord') ? $this->getRecord() : null);
    $viewEmployee = $viewEmployee instanceof \App\Models\HrmsEmployee ? $viewEmployee : null;
    $existingDbCount = 0;
    if ($viewEmployee) {
        $existingDbCount = $viewEmployee->relationLoaded('charges')
            ? $viewEmployee->charges->count()
            : (int) $viewEmployee->charges()->count();
    }
    $showExistingView = $createOnly && $existingDbCount > 0 && $viewEmployee;
    $showFlatChargeHistory = ! $createOnly && ! empty($this->existingCharges);
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Charges') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

@if($showExistingView)
    <x-hrms.module-create-only-existing-records
        :show="true"
        :employee="$viewEmployee"
        type="charges"
        :wire-key="'charges-existing-view-'.$epoch.'-'.$existingDbCount"
    />
    @unless($blocked)
        <h4 class="text-sm font-semibold text-slate-800 mb-2">{{ __('Add charge') }}</h4>
    @endunless
@endif

<div
    class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4"
    wire:key="charge-action-form-{{ $epoch }}"
>
    <div class="col-span-12 rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-700 dark:bg-slate-900/40">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Employee information') }}</p>
        <div class="grid grid-cols-12 gap-x-6 gap-y-3">
            <x-hrms.detail-field :label="__('Current Office')" :value="$infoValue('currentOffice')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Post')" :value="$infoValue('post')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Post Start Date')" :value="$infoValue('postStartDate')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Post End Date')" :value="$infoValue('postEndDate')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Designation')" :value="$infoValue('designation')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Payscale')" :value="$infoValue('payScale')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Ongoing charge')" :value="$infoValue('ongoingCharge')" :empty="'—'" colSpan="full" />
        </div>
    </div>

    @if($blocked)
        <div class="col-span-12 rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-900">
            {{ $this->chargeFormBlockedMessage ?: __('A new charge cannot be added right now.') }}
        </div>
    @else
        <div class="{{ $twoCol }}" wire:key="charge-type-{{ $epoch }}">
            <x-hrms.form-select-field
                wireModel="chargeForm.chargeTypeId"
                :label="__('Type of Charge')"
                :required="true"
                errorKey="chargeForm.chargeTypeId"
                colSpan="col-span-12"
                :placeholder="__('Select type of charge')"
                :options="$this->chargeTypeSelectOptions()"
                :reactive="true"
                :initialValue="$this->chargeForm['chargeTypeId'] ?? null"
            />
            <x-hrms.field-loading-overlay wireTarget="chargeForm.chargeTypeId" />
        </div>

        @if(filled($this->chargeForm['chargeTypeId'] ?? null))
        <div class="{{ $twoCol }}" wire:key="charge-designation-{{ $epoch }}-{{ (string) ($this->chargeForm['chargeTypeId'] ?? '') }}">
            <x-hrms.form-select-field
                wireModel="chargeForm.designationId"
                :label="__('Designation')"
                :required="true"
                errorKey="chargeForm.designationId"
                colSpan="col-span-12"
                :placeholder="__('Select designation')"
                :options="$designationOptions"
                :reactive="true"
                :initialValue="$designationId !== '' ? $designationId : null"
            />
            {{-- Only when Designation itself is chosen (not when Type of Charge reloads options). --}}
            <x-hrms.field-loading-overlay wireTarget="chargeForm.designationId" />
        </div>

        <div
            wire:key="charge-place-{{ $epoch }}-{{ $designationId }}-{{ $chargeScope !== '' ? $chargeScope : 'empty' }}"
            class="{{ $twoCol }}"
        >
            <x-hrms.form-select-field
                wireModel="chargeForm.officeScope"
                :label="__('Place of Posting')"
                :required="true"
                errorKey="chargeForm.officeScope"
                colSpan="col-span-12"
                :placeholder="filled($designationId) ? HrmsSelectOptions::placeholderFor(__('Place of Posting')) : __('Select designation first')"
                :options="$officeScopeOptions"
                :reactive="true"
                :initialValue="$placeOfPostingSelected ? $chargeScope : null"
                :disabled="! filled($designationId)"
            />
            {{-- Only when Place of Posting itself is chosen (cascades RO / SO / Wing…). --}}
            <x-hrms.field-loading-overlay wireTarget="chargeForm.officeScope" />
        </div>

        @if($showRegional)
            <div wire:key="charge-ro-{{ $epoch }}-{{ $chargeScope }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="chargeForm.orgRegionalOfficeId"
                    :label="$labelRegionalOffice"
                    :required="true"
                    errorKey="chargeForm.orgRegionalOfficeId"
                    colSpan="col-span-12"
                    :placeholder="HrmsSelectOptions::placeholderFor($labelRegionalOffice)"
                    :options="$this->chargeOrgOptions(HrmsOrganogram::LEVEL_REGIONAL_OFFICE)"
                    :reactive="true"
                    :initialValue="$roId !== '' ? $roId : null"
                />
                <x-hrms.field-loading-overlay wireTarget="chargeForm.orgRegionalOfficeId" />
            </div>
        @endif

        @if($showSubOffice)
            <div wire:key="charge-so-{{ $epoch }}-{{ $chargeScope }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="chargeForm.orgSubOfficeId"
                    :label="$labelSubOffice"
                    :required="true"
                    errorKey="chargeForm.orgSubOfficeId"
                    colSpan="col-span-12"
                    :placeholder="HrmsSelectOptions::placeholderFor($labelSubOffice)"
                    :options="$this->chargeOrgOptions(HrmsOrganogram::LEVEL_SUB_OFFICE)"
                    :reactive="true"
                    :initialValue="$soId !== '' ? $soId : null"
                />
                <x-hrms.field-loading-overlay wireTarget="chargeForm.orgSubOfficeId" />
            </div>
        @endif

        @if($showWing)
            <div wire:key="charge-wing-{{ $epoch }}-{{ $this->chargeOrgOptionsKey(HrmsOrganogram::LEVEL_WING) }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="chargeForm.orgWingId"
                    :label="__('Wing')"
                    :required="true"
                    errorKey="chargeForm.orgWingId"
                    colSpan="col-span-12"
                    :placeholder="__('Select wing')"
                    :options="$this->chargeOrgOptions(HrmsOrganogram::LEVEL_WING)"
                    :reactive="true"
                    :initialValue="$wingId !== '' ? $wingId : null"
                />
                <x-hrms.field-loading-overlay wireTarget="chargeForm.orgWingId" />
            </div>
        @endif

        @if($showSection)
            <div wire:key="charge-dir-{{ $epoch }}-{{ $this->chargeOrgOptionsKey(HrmsOrganogram::LEVEL_SECTION) }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="chargeForm.directorId"
                    :label="__('Director')"
                    :required="true"
                    errorKey="chargeForm.directorId"
                    colSpan="col-span-12"
                    :placeholder="__('Select director')"
                    :options="$this->chargeOrgOptions(HrmsOrganogram::LEVEL_SECTION)"
                    :reactive="true"
                    :initialValue="$sectionId !== '' ? $sectionId : null"
                />
                <x-hrms.field-loading-overlay wireTarget="chargeForm.directorId" />
            </div>
        @endif

        @if($showSs1)
            <div wire:key="charge-dd-{{ $epoch }}-{{ $this->chargeOrgOptionsKey(HrmsOrganogram::LEVEL_SUB_SECTION_1) }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="chargeForm.deputyDirectorId"
                    :label="__('Deputy Director')"
                    :required="true"
                    errorKey="chargeForm.deputyDirectorId"
                    colSpan="col-span-12"
                    :placeholder="__('Select deputy director')"
                    :options="$this->chargeOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                    :reactive="true"
                    :initialValue="$ss1Id !== '' ? $ss1Id : null"
                />
                <x-hrms.field-loading-overlay wireTarget="chargeForm.deputyDirectorId" />
            </div>
        @endif

        @if($showSs2)
            <div wire:key="charge-ad-{{ $epoch }}-{{ $this->chargeOrgOptionsKey(HrmsOrganogram::LEVEL_SUB_SECTION_2) }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="chargeForm.assistantDirectorId"
                    :label="__('Assistant Director')"
                    :required="true"
                    errorKey="chargeForm.assistantDirectorId"
                    colSpan="col-span-12"
                    :placeholder="__('Select vacant AD seat')"
                    :options="$this->chargeOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                    :reactive="true"
                    :initialValue="$ss2Id !== '' ? $ss2Id : null"
                />
            </div>
        @endif

        @if($showReportingOrgType)
            <div wire:key="charge-reporting-org-type-{{ $epoch }}-{{ $chargeScope }}-{{ $roId }}-{{ $soId }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="chargeForm.reportingOrgTypeId"
                    :label="$labelOrgType"
                    :required="true"
                    errorKey="chargeForm.reportingOrgTypeId"
                    colSpan="col-span-12"
                    :placeholder="HrmsSelectOptions::placeholderFor($labelOrgType)"
                    :options="$chargeReportingOrgTypeOptions"
                    :reactive="true"
                    :initialValue="$reportingOrgTypeId !== '' ? $reportingOrgTypeId : null"
                />
                <x-hrms.field-loading-overlay wireTarget="chargeForm.reportingOrgTypeId" />
            </div>
        @endif

        @if($showReportingSeat)
            <div wire:key="charge-reporting-seat-{{ $epoch }}-{{ $reportingOrgTypeId }}" class="{{ $twoCol }}">
                <x-hrms.form-select-field
                    wireModel="chargeForm.reportingSeatId"
                    :label="$labelReportingSeat"
                    :required="true"
                    errorKey="chargeForm.reportingSeatId"
                    colSpan="col-span-12"
                    :placeholder="HrmsSelectOptions::placeholderFor($labelReportingSeat)"
                    :options="$chargeReportingSeatOptions"
                    :reactive="true"
                    :initialValue="$reportingSeatId !== '' ? $reportingSeatId : null"
                />
            </div>
        @endif
        @endif

        <div class="{{ $twoCol }}">
            <x-reusable-date-picker
                wireModel="chargeForm.startDate"
                :label="__('Start Date')"
                :required="true"
                errorKey="chargeForm.startDate"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate=""
                :reactive="true"
                colSpan="col-span-12"
            />
        </div>

        @php
            $chargeHasDuration = (int) ($this->chargeForm['autoFillDays'] ?? 0) > 0
                || filled($this->chargeForm['durationDays'] ?? null)
                || filled($this->chargeForm['durationLabel'] ?? null);
        @endphp
        <div class="{{ $twoCol }}" wire:key="charge-end-{{ $epoch }}-{{ (string) ($this->chargeForm['startDate'] ?? '') }}">
            <x-reusable-date-picker
                wireModel="chargeForm.endDate"
                :label="__('End Date')"
                :required="true"
                errorKey="chargeForm.endDate"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate=""
                :reactive="true"
                colSpan="col-span-12"
            />
            {{-- End Date auto-fills from Start Date when Duration is known — loader only here. --}}
            @if($chargeHasDuration)
                <x-hrms.field-loading-overlay
                    wireTarget="chargeForm.startDate"
                    :eagerSelect="false"
                />
            @endif
        </div>

        <div class="{{ $twoCol }}">
            <x-reusable-text-field
                wireModel="chargeForm.durationLabel"
                :label="__('Duration')"
                errorKey="chargeForm.durationDays"
                :placeholder="__('No Date selection')"
                :readonly="true"
                colSpan="col-span-12"
            />
            {{-- Duration recalculates when End Date changes (Start Date already set). --}}
            @if(filled($this->chargeForm['startDate'] ?? null))
                <x-hrms.field-loading-overlay
                    wireTarget="chargeForm.endDate"
                    :eagerSelect="false"
                />
            @endif
        </div>
    @endif
</div>

@if($showFlatChargeHistory)
    <div class="mb-4">
        <h4 class="text-sm font-semibold text-slate-800 mb-2">{{ __('Charge history') }}</h4>
        <div class="space-y-3">
            @foreach($this->existingCharges as $row)
                <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm" wire:key="charge-history-{{ $row['id'] ?? $loop->index }}">
                    <div class="grid grid-cols-12 gap-x-4 gap-y-2 text-sm">
                        <div class="{{ $twoCol }}">
                            <span class="block text-xs text-slate-500">{{ __('Type of Charge') }}</span>
                            <span class="font-medium">{{ $row['chargeType'] ?? '—' }}</span>
                        </div>
                        <div class="{{ $twoCol }}">
                            <span class="block text-xs text-slate-500">{{ __('Designation') }}</span>
                            <span class="font-medium">{{ $row['designation'] ?? '—' }}</span>
                        </div>
                        <div class="{{ $twoCol }}">
                            <span class="block text-xs text-slate-500">{{ __('Place of Posting') }}</span>
                            <span class="font-medium">{{ $row['officeScope'] ?? '—' }}</span>
                        </div>
                        <div class="{{ $twoCol }}">
                            <span class="block text-xs text-slate-500">{{ __('Start Date') }}</span>
                            <span class="font-medium">{{ $row['startDate'] ?? '—' }}</span>
                        </div>
                        <div class="{{ $twoCol }}">
                            <span class="block text-xs text-slate-500">{{ __('End Date') }}</span>
                            <span class="font-medium">{{ $row['endDate'] ?? '—' }}</span>
                        </div>
                        <div class="{{ $twoCol }}">
                            <span class="block text-xs text-slate-500">{{ __('Duration') }}</span>
                            <span class="font-medium">{{ $row['duration'] ?? '—' }}</span>
                        </div>
                        <div class="{{ $twoCol }}">
                            <span class="block text-xs text-slate-500">{{ __('Status') }}</span>
                            <span class="font-medium">{{ $row['status'] ?? '—' }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

@unless($suppressInlineSave ?? false)
    @unless($blocked)
        <div class="flex justify-end gap-2">
            @unless($inline ?? false)
                <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
            @endunless
            <x-reusable-livewire-save-button
                wireTarget="saveChargeAction"
                :text="__('Save record')"
                :loadingText="__('Saving...')"
                icon="ri-save-line"
            />
        </div>
    @endunless
@endunless
