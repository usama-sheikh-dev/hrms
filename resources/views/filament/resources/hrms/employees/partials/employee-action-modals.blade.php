@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $officeScopeOptions = $this->officeScopeOptionsForActionModals();
    $designations = $this->designationOptionsForActionModals();
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $modal = $this->activeEmployeeActionModal;
    $postingScope = $this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
    $postingDesignations = $modal === 'posting' ? $this->postingDesignationOptions() : [];
    $postingUsesProject = $modal === 'posting' && $this->postingUsesProjectPositions();
    $postingProjectOptions = $modal === 'posting' && $postingUsesProject ? $this->postingProjectOptions() : [];
    $postingAllowsTimeScale = $modal === 'posting' && $this->postingSelectedDesignationAllowsTimeScale();
    $moreActions = [
        [
            'key' => 'posting',
            'title' => __('Posting Details'),
            'description' => __('Assign place of posting, designation, section, and charge details.'),
            'icon' => 'ri-building-line',
            'iconClass' => 'text-emerald-600 bg-emerald-50',
            'available' => true,
        ],
        [
            'key' => 'service_records',
            'title' => __('Service Records'),
            'description' => __('Add past and current posting / service history rows.'),
            'icon' => 'ri-file-list-3-line',
            'iconClass' => 'text-sky-600 bg-sky-50',
            'available' => true,
        ],
        [
            'key' => 'extension',
            'title' => __('Extension'),
            'description' => __('Extend contract, deputation, or fixed-term appointment.'),
            'icon' => 'ri-calendar-schedule-line',
            'iconClass' => 'text-cyan-600 bg-cyan-50',
            'available' => true,
        ],
        [
            'key' => 'transfer',
            'title' => __('Transfer'),
            'description' => __('Record movement between organogram placements or designations.'),
            'icon' => 'ri-arrow-left-right-line',
            'iconClass' => 'text-blue-600 bg-blue-50',
            'available' => true,
        ],
        [
            'key' => 'death_case',
            'title' => __('Death Case'),
            'description' => __('Record death case details for the employee.'),
            'icon' => 'ri-heart-pulse-line',
            'iconClass' => 'text-slate-600 bg-slate-100',
            'available' => true,
        ],
        [
            'key' => 'disciplinary',
            'title' => __('Disciplinary Proceedings'),
            'description' => __('Record major/minor penalties, date, and authority.'),
            'icon' => 'ri-error-warning-line',
            'iconClass' => 'text-amber-600 bg-amber-50',
            'available' => true,
        ],
        [
            'key' => 'deputation',
            'title' => __('Deputation'),
            'description' => __('Record deputation periods and extensions.'),
            'icon' => 'ri-exchange-line',
            'iconClass' => 'text-violet-600 bg-violet-50',
            'available' => true,
        ],
        [
            'key' => 'education',
            'title' => __('Education'),
            'description' => __('Highest qualification, degree, specialization, and courses.'),
            'icon' => 'ri-book-open-line',
            'iconClass' => 'text-indigo-600 bg-indigo-50',
            'available' => true,
        ],
        [
            'key' => 'education_training',
            'title' => __('Training'),
            'description' => __('Add local or foreign training records.'),
            'icon' => 'ri-graduation-cap-line',
            'iconClass' => 'text-teal-600 bg-teal-50',
            'available' => true,
        ],
        [
            'key' => 'documents',
            'title' => __('Documents'),
            'description' => __('Upload and manage employee documents.'),
            'icon' => 'ri-folder-user-line',
            'iconClass' => 'text-orange-600 bg-orange-50',
            'available' => true,
        ],
        [
            'key' => 'house_requisition',
            'title' => __('House Requisition'),
            'description' => __('Record govt-owned or hired accommodation requisition.'),
            'icon' => 'ri-home-4-line',
            'iconClass' => 'text-rose-600 bg-rose-50',
            'available' => \App\Support\HrmsAdPortalAccess::canManageHouseRequisition(),
        ],
        [
            'key' => 'medical_reimbursement',
            'title' => __('Medical Reimbursement'),
            'description' => __('Record medical reimbursement claims.'),
            'icon' => 'ri-hospital-line',
            'iconClass' => 'text-pink-600 bg-pink-50',
            'available' => \App\Support\HrmsAdPortalAccess::canManageMedicalReimbursement(),
        ],
    ];
@endphp

@if(filled($modal))
    <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4" wire:keydown.escape.window="$wire.closeEmployeeActionModal()">
        <div @class([
            'hrms-employee-action-modal hrms-ref-form-user-mgmt-layout w-full max-h-[90vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl',
            'max-w-4xl' => in_array($modal, ['posting', 'picker', 'house_requisition', 'documents', 'education', 'service_records', 'death_case'], true),
            'max-w-2xl' => ! in_array($modal, ['posting', 'picker', 'house_requisition', 'documents', 'education', 'service_records', 'death_case'], true),
        ]) @click.stop>
            @if($modal === 'picker')
                <div class="flex items-start justify-between gap-3 mb-1">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-1">{{ __('More actions') }}</h3>
                        <p class="text-sm text-slate-600 mb-0">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <p class="text-sm text-slate-500 mb-4 mt-3">{{ __('Choose a module to update for this employee.') }}</p>
                @if(filled($this->employeeActionNotice))
                    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        {{ $this->employeeActionNotice }}
                    </div>
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                    @foreach($moreActions as $action)
                        <button
                            type="button"
                            wire:click="selectEmployeeMoreAction('{{ $action['key'] }}')"
                            wire:loading.attr="disabled"
                            @class([
                                'flex items-start gap-3 w-full text-start rounded-xl border p-4 shadow-sm transition-colors',
                                'border-slate-200 bg-white hover:border-primary/40 hover:bg-primary/5' => $action['available'],
                                'border-slate-100 bg-slate-50 opacity-80' => ! $action['available'],
                            ])
                        >
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $action['iconClass'] }}">
                                <i class="{{ $action['icon'] }} text-lg"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-900">
                                    {{ $action['title'] }}
                                    @unless($action['available'])
                                        <span class="ms-1 text-[10px] font-medium uppercase tracking-wide text-slate-400">{{ __('Missing Implementation') }}</span>
                                    @endunless
                                </span>
                                <span class="block text-xs text-slate-500 mt-1">{{ $action['description'] }}</span>
                            </span>
                            <i class="ri-arrow-right-s-line text-slate-400 text-lg shrink-0 mt-1"></i>
                        </button>
                    @endforeach
                </div>
                <div class="flex justify-end">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                </div>
            @elseif($modal === 'posting')
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Posting Details') }}</h3>
                            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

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
                            >
                                <option value="">{{ __('Select project') }}</option>
                                @foreach($postingProjectOptions as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-hrms.form-select-field>
                        @endif

                        <x-hrms.form-select-field
                            wireModel="postingForm.designationId"
                            :label="__('NAVTTC Role / Designation in NAVTTC')"
                            :required="true"
                            errorKey="postingForm.designationId"
                            :colSpan="$twoCol"
                        >
                            <option value="">
                                {{ filled($this->postingForm['employeeTypeId'] ?? null) ? __('Select role') : __('Employment type missing on employee') }}
                            </option>
                            @foreach($postingDesignations as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-hrms.form-select-field>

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
                        >
                            <option value="">{{ __('Select office type') }}</option>
                            @foreach($officeScopeOptions as $option)
                                <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                            @endforeach
                        </x-hrms.form-select-field>

                        @if($postingScope === HrmsOfficeScope::REGIONAL_OFFICE || $postingScope === HrmsOfficeScope::SUB_OFFICE)
                            <x-hrms.form-select-field
                                wireModel="postingForm.orgRegionalOfficeId"
                                :label="__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE])"
                                errorKey="postingForm.orgRegionalOfficeId"
                                :colSpan="$twoCol"
                            >
                                <option value="">{{ __('Select') }}</option>
                                @foreach($this->postingOrgOptions(HrmsOrganogram::LEVEL_REGIONAL_OFFICE) as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-hrms.form-select-field>
                        @endif

                        @if($postingScope === HrmsOfficeScope::SUB_OFFICE)
                            <x-hrms.form-select-field
                                wireModel="postingForm.orgSubOfficeId"
                                :label="__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE])"
                                errorKey="postingForm.orgSubOfficeId"
                                :colSpan="$twoCol"
                            >
                                <option value="">{{ __('Select') }}</option>
                                @foreach($this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_OFFICE) as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-hrms.form-select-field>
                        @endif

                        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_WING))
                            <x-hrms.form-select-field
                                wireModel="postingForm.orgWingId"
                                :label="__('Wing')"
                                :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_WING)"
                                errorKey="postingForm.orgWingId"
                                :colSpan="$twoCol"
                            >
                                <option value="">{{ __('Select wing') }}</option>
                                @foreach($this->postingOrgOptions(HrmsOrganogram::LEVEL_WING) as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-hrms.form-select-field>
                        @endif

                        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION))
                            <x-hrms.form-select-field
                                wireModel="postingForm.orgSectionId"
                                :label="__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION])"
                                :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SECTION)"
                                errorKey="postingForm.orgSectionId"
                                :colSpan="$twoCol"
                            >
                                <option value="">{{ __('Select director') }}</option>
                                @foreach($this->postingOrgOptions(HrmsOrganogram::LEVEL_SECTION) as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-hrms.form-select-field>
                        @endif

                        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1))
                            <x-hrms.form-select-field
                                wireModel="postingForm.orgSubSection1Id"
                                :label="__('Deputy Director')"
                                :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)"
                                errorKey="postingForm.orgSubSection1Id"
                                :colSpan="$twoCol"
                            >
                                <option value="">{{ __('Select deputy director') }}</option>
                                @foreach($this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1) as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-hrms.form-select-field>
                        @endif

                        @if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2))
                            <x-hrms.form-select-field
                                wireModel="postingForm.orgSubSection2Id"
                                :label="__('Assistant Director')"
                                :required="$this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)"
                                errorKey="postingForm.orgSubSection2Id"
                                :colSpan="$twoCol"
                            >
                                <option value="">{{ __('Select assistant director') }}</option>
                                @foreach($this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2) as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-hrms.form-select-field>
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

                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="savePostingAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
                </div>
            @elseif($modal === 'disciplinary')
                @php
                    $penaltyTypeOptions = \App\Support\HrmsDisciplinaryPenalties::typeOptions();
                    $penaltyOptions = \App\Support\HrmsDisciplinaryPenalties::penaltyOptions($this->disciplinaryForm['penaltyType'] ?? null);
                @endphp
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Disciplinary proceedings') }}</h3>
                            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <x-hrms.form-select-field
                        wireModel="disciplinaryForm.penaltyType"
                        :label="__('Type of Penalty')"
                        :required="true"
                        errorKey="disciplinaryForm.penaltyType"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select type') }}</option>
                        @foreach($penaltyTypeOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <x-hrms.form-select-field
                        wireModel="disciplinaryForm.penalty"
                        :label="__('Penalty')"
                        :required="true"
                        errorKey="disciplinaryForm.penalty"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select penalty') }}</option>
                        @foreach($penaltyOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Penalty') }} <span class="text-danger">*</span></label>
                        <input type="date" wire:model.live="disciplinaryForm.dateOfPenalty" class="form-control w-full @error('disciplinaryForm.dateOfPenalty') border-danger @enderror" />
                        @error('disciplinaryForm.dateOfPenalty')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                    <x-reusable-text-field
                        wireModel="disciplinaryForm.authority"
                        :label="__('Authority')"
                        errorKey="disciplinaryForm.authority"
                        :placeholder="__('Authority that imposed the penalty')"
                        :colSpan="$twoCol"
                    />
                    <x-hrms.form-textarea-field
                        wireModel="disciplinaryForm.remarks"
                        :label="__('Remarks')"
                        errorKey="disciplinaryForm.remarks"
                        :placeholder="__('Specification (if any)')"
                        :rows="3"
                        colSpan="col-span-12"
                    />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveDisciplinaryAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
                </div>
            @elseif($modal === 'education')
                @include('filament.resources.hrms.employees.partials.education-action-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'education_training')
                @php
                    $trainingLocationOptions = \App\Models\HrmsEmployeeTraining::locationTypeOptions();
                @endphp
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Trainings') }}</h3>
                            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                @if(count($this->existingTrainings) > 0)
                    <div class="mb-4 rounded-lg border border-slate-200 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="ti-custom-table mb-0 w-full min-w-[640px]">
                                <thead class="bg-slate-50 border-b border-slate-100">
                                    <tr>
                                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Title') }}</th>
                                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Local / Foreign') }}</th>
                                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Organized by') }}</th>
                                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('Country / City') }}</th>
                                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('From') }}</th>
                                        <th class="px-3 py-2 text-start text-xs font-semibold text-slate-700">{{ __('To') }}</th>
                                        <th class="px-3 py-2 text-end text-xs font-semibold text-slate-700 w-12"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($this->existingTrainings as $training)
                                        <tr class="border-t border-slate-100" wire:key="existing-training-{{ $training['id'] }}">
                                            <td class="px-3 py-2 text-sm text-slate-800">{{ $training['title'] }}</td>
                                            <td class="px-3 py-2 text-sm text-slate-600">{{ $training['locationType'] }}</td>
                                            <td class="px-3 py-2 text-sm text-slate-600">{{ $training['organizedBy'] }}</td>
                                            <td class="px-3 py-2 text-sm text-slate-600">{{ $training['countryCity'] }}</td>
                                            <td class="px-3 py-2 text-sm text-slate-600">{{ $training['dateFrom'] }}</td>
                                            <td class="px-3 py-2 text-sm text-slate-600">{{ $training['dateTo'] }}</td>
                                            <td class="px-3 py-2 text-end">
                                                <button
                                                    type="button"
                                                    class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                                    wire:click="deleteTrainingAction({{ $training['id'] }})"
                                                    wire:loading.attr="disabled"
                                                    title="{{ __('Remove') }}"
                                                >
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Add training') }}</h4>
                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <x-reusable-text-field
                        wireModel="trainingForm.title"
                        :label="__('Title')"
                        :required="true"
                        errorKey="trainingForm.title"
                        :placeholder="__('Training title')"
                        :colSpan="$twoCol"
                    />
                    <x-hrms.form-select-field
                        wireModel="trainingForm.locationType"
                        :label="__('Local / Foreign')"
                        errorKey="trainingForm.locationType"
                        :colSpan="$twoCol"
                    >
                        @foreach($trainingLocationOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <x-reusable-text-field
                        wireModel="trainingForm.organizedBy"
                        :label="__('Organized by')"
                        errorKey="trainingForm.organizedBy"
                        :placeholder="__('Organizing body')"
                        :colSpan="$twoCol"
                    />
                    <x-reusable-text-field
                        wireModel="trainingForm.countryCity"
                        :label="__('Country / City Name')"
                        errorKey="trainingForm.countryCity"
                        :placeholder="__('Country or city')"
                        :colSpan="$twoCol"
                    />
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('From') }}</label>
                        <input
                            type="text"
                            wire:model.live="trainingForm.dateFrom"
                            class="form-control w-full hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                        />
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('To') }}</label>
                        <input
                            type="text"
                            wire:model.live="trainingForm.dateTo"
                            class="form-control w-full hrms-flatpickr-date-input @error('trainingForm.dateTo') border-danger @enderror"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                        />
                        @error('trainingForm.dateTo')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveTrainingAction" wire:loading.attr="disabled">{{ __('Save training') }}</button>
                </div>
            @elseif($modal === 'house_requisition')
                @include('filament.resources.hrms.employees.partials.house-requisition-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'medical_reimbursement')
                @include('filament.resources.hrms.employees.partials.medical-reimbursement-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'extension')
                @include('filament.resources.hrms.employees.partials.extension-action-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'documents')
                @include('filament.resources.hrms.employees.partials.documents-action-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'service_records')
                @include('filament.resources.hrms.employees.partials.service-records-action-modal')
            @elseif($modal === 'death_case')
                @include('filament.resources.hrms.employees.partials.death-case-action-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'transfer')
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Transfer action') }}</h3>
                            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                    @include('filament.resources.hrms.employees.partials.transfer-placement-fields', [
                        'side' => 'from',
                        'title' => __('From placement'),
                        'officeScopeOptions' => $officeScopeOptions,
                        'designationOptions' => $designations,
                    ])
                    @include('filament.resources.hrms.employees.partials.transfer-placement-fields', [
                        'side' => 'to',
                        'title' => __('To placement'),
                        'officeScopeOptions' => $officeScopeOptions,
                        'designationOptions' => $designations,
                    ])
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Order number') }}</label>
                        <input type="text" wire:model.blur="transferForm.orderNumber" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Order date') }}</label>
                        <input type="date" wire:model.live="transferForm.orderDate" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Effective date') }} <span class="text-danger">*</span></label>
                        <input type="date" wire:model.live="transferForm.effectiveDate" class="form-control w-full text-sm" />
                        @error('transferForm.effectiveDate')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                        @error('transferForm.toOrgWingId')<span class="text-danger text-xs block">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Status') }}</label>
                        <select wire:model.live="transferForm.status" class="form-control w-full text-sm">
                            <option value="pending">{{ __('Pending') }}</option>
                            <option value="approved">{{ __('Approved') }}</option>
                            <option value="completed">{{ __('Completed') }}</option>
                            <option value="cancelled">{{ __('Cancelled') }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Reason') }}</label>
                        <textarea wire:model.blur="transferForm.reason" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Remarks') }}</label>
                        <textarea wire:model.blur="transferForm.remarks" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveTransferAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
                </div>
            @elseif($modal === 'deputation')
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Deputation action') }}</h3>
                            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <x-reusable-text-field
                        wireModel="deputationForm.parentOffice"
                        :label="__('Parent Office')"
                        :required="true"
                        errorKey="deputationForm.parentOffice"
                        :colSpan="$twoCol"
                    />
                    <x-reusable-text-field
                        wireModel="deputationForm.parentOfficeDesignation"
                        :label="__('Designation in parent office')"
                        :required="true"
                        errorKey="deputationForm.parentOfficeDesignation"
                        :colSpan="$twoCol"
                    />
                    <x-reusable-text-field
                        wireModel="deputationForm.parentOfficePayScale"
                        :label="__('Pay scale in parent office')"
                        errorKey="deputationForm.parentOfficePayScale"
                        :colSpan="$twoCol"
                    />
                    <x-reusable-text-field
                        wireModel="deputationForm.occupationalGroupCtp"
                        :label="__('Occupational Group & CTP (if any)')"
                        errorKey="deputationForm.occupationalGroupCtp"
                        :colSpan="$twoCol"
                    />
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Entry into Government Service') }} <span class="text-danger">*</span></label>
                        <input type="text" wire:model.live="deputationForm.dateOfEntryIntoGovtService" class="form-control w-full hrms-flatpickr-date-input @error('deputationForm.dateOfEntryIntoGovtService') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        @error('deputationForm.dateOfEntryIntoGovtService')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Superannuation / Retirement') }}</label>
                        <input type="text" wire:model.live="deputationForm.dateOfSuperannuation" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                    </div>
                    <x-reusable-text-field
                        wireModel=""
                        :label="__('Initial deputation period (in years)')"
                        :required="true"
                        errorKey="deputationForm.initialDeputationPeriodYears"
                        :colSpan="$twoCol"
                        type="number"
                        :min="1"
                        :max="10"
                        :step="1"
                        placeholder="e.g. 3"
                        wire:model.live="deputationForm.initialDeputationPeriodYears"
                    />
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of joining in NAVTTC') }} <span class="text-danger">*</span></label>
                        <input type="text" wire:model.live="deputationForm.dateOfJoiningInNavttc" class="form-control w-full hrms-flatpickr-date-input @error('deputationForm.dateOfJoiningInNavttc') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        @error('deputationForm.dateOfJoiningInNavttc')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Completion of deputation period') }} <span class="text-danger">*</span></label>
                        <input type="text" wire:model.defer="deputationForm.dateOfCompletionOfDeputation" class="form-control w-full bg-slate-50 @error('deputationForm.dateOfCompletionOfDeputation') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        @error('deputationForm.dateOfCompletionOfDeputation')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                    <x-hrms.form-select-field
                        wireModel="deputationForm.deputationAgainstDesignationId"
                        :label="__('Deputation against the post of')"
                        :required="true"
                        errorKey="deputationForm.deputationAgainstDesignationId"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select designation') }}</option>
                        @foreach($this->deputationDesignationOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <x-hrms.form-select-field
                        wireModel="deputationForm.payScaleInNavttc"
                        :label="__('Pay Scale in NAVTTC')"
                        errorKey="deputationForm.payScaleInNavttc"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select pay scale') }}</option>
                        @foreach(\App\Support\HrmsPayScaleGrades::selectOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    <x-hrms.form-select-field
                        wireModel="deputationForm.firstTimePostingInNavttc"
                        :label="__('Whether it is first time posting in NAVTTC?')"
                        :required="true"
                        errorKey="deputationForm.firstTimePostingInNavttc"
                        :colSpan="$twoCol"
                    >
                        <option value="">{{ __('Select') }}</option>
                        @foreach(\App\Models\HrmsDeputation::firstTimeOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-hrms.form-select-field>
                    @if(($this->deputationForm['firstTimePostingInNavttc'] ?? null) === 'no')
                        <x-hrms.form-select-field
                            wireModel="deputationForm.deputationTermNumber"
                            :label="__('If No (Term: 2nd, 3rd..)')"
                            :required="true"
                            errorKey="deputationForm.deputationTermNumber"
                            :colSpan="$twoCol"
                        >
                            <option value="">{{ __('Select term') }}</option>
                            @foreach(\App\Models\HrmsDeputation::termOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-hrms.form-select-field>
                        <x-reusable-text-field
                            wireModel="deputationForm.deputationFileNo"
                            :label="__('File No.')"
                            :required="true"
                            errorKey="deputationForm.deputationFileNo"
                            :colSpan="$twoCol"
                        />
                    @endif
                    <x-reusable-text-field
                        wireModel=""
                        :label="__('Extension for further period of')"
                        errorKey="deputationForm.extensionFurtherPeriodYears"
                        :colSpan="$twoCol"
                        type="number"
                        :min="1"
                        :max="10"
                        :step="1"
                        placeholder="e.g. 2"
                        wire:model.live="deputationForm.extensionFurtherPeriodYears"
                    />
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Extended with effect from') }}</label>
                        <input type="text" wire:model.live="deputationForm.extendedWithEffectFrom" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Expiry of deputation period') }}</label>
                        <input type="text" wire:model.live="deputationForm.dateOfExpiryOfDeputation" class="form-control w-full hrms-flatpickr-date-input @error('deputationForm.dateOfExpiryOfDeputation') border-danger @enderror" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        @error('deputationForm.dateOfExpiryOfDeputation')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveDeputationAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
                </div>
            @endif
        </div>
    </div>
@endif
