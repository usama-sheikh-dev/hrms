@php
    use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
    use App\Models\HrmsDeputation;
    use App\Models\HrmsDesignation;
    use App\Models\HrmsProject;
    use App\Models\HrmsQuota;
    use App\Support\HrmsAdPortalAccess;
    use App\Support\HrmsPayScaleGrades;
    use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';

    $typeId = $this->data['employeeTypeId'] ?? null;
    $firstTimePosting = $this->data['firstTimePostingInNavttc'] ?? null;
    $designationId = $this->data['designationId'] ?? null;

    $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
    $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
    $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
    $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
    $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);
    // Project Name: Contract (PSDP) and Short Term. Contract (SPPS) has no project.
    $showProject = HrmsEmployeeForm::usesProjectDesignations($typeId);
    $showEmploymentFields = $isRegular || $isContract || $isResource || $isShortTerm;

    $canSelectDesignation = match (true) {
        $isResource => filled($typeId),
        $isRegular => filled($typeId),
        $showProject => filled($this->data['projectId'] ?? null),
        $isContract => HrmsEmployeeForm::canSelectContractDesignation(fn (string $key) => $this->data[$key] ?? null),
        default => false,
    };

    $designationLabel = __('Designation');
    $payScaleLabel = __('Pay Scale Grade');

    $designationPlaceholder = filled($designationId)
        ? __('Select Designation')
        : (
            $showProject && ! filled($this->data['projectId'] ?? null)
                ? __('Select project first')
                : (! filled($typeId) ? __('Select type of employment first') : __('Select Designation'))
        );

    $employmentTypeOptions = HrmsAdPortalAccess::employmentTypeSelectOptions();
    $quotaOptions = HrmsQuota::selectOptions();
    $projectOptions = $showProject ? HrmsProject::selectOptionsForEmployeeType($typeId) : [];
    $designationOptions = match (true) {
        $isResource => HrmsDesignation::selectOptionsForEmployeeType($typeId, null, true),
        $showProject => filled($this->data['projectId'] ?? null)
            ? HrmsDesignation::selectOptionsForEmployeeType($typeId, $this->data['projectId'], false)
            : [],
        $isContract, $isShortTerm => HrmsDesignation::selectOptionsForEmployeeType($typeId, null, false),
        default => HrmsDesignation::selectOptionsForEmployeeType($typeId, null, false),
    };
    $deputationDesignationOptions = HrmsDesignation::selectOptionsForEmployeeType($typeId, null, false);
    $yesNoOptions = HrmsDeputation::firstTimeOptions();
    $deputationYearOptions = HrmsDeputation::yearOptions(5);
    $deputationTermOptions = HrmsDeputation::termOptions();
    $payScaleOptions = HrmsPayScaleGrades::selectOptions();
    $contractMonthOptions = HrmsEmployeeForm::monthPeriodOptions(36);

    $isCreate = $this instanceof CreateHrmsEmployee;
@endphp

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full hrms-employment-detail-fields">
    <div
        class="{{ $twoCol }}"
        wire:key="employment-type-{{ $typeId ?: 'none' }}"
        x-data="{
            showCascadeLoader: false,
            markCascadeFromEvent(event) {
                const li = event.target && event.target.closest
                    ? event.target.closest('li[data-value]')
                    : null;
                if (! li) {
                    return;
                }
                this.showCascadeLoader = true;
            },
        }"
        x-on:mousedown.capture="markCascadeFromEvent($event)"
    >
        <x-hrms.form-select-field
            wireModel="data.employeeTypeId"
            label="Type of Employment"
            :required="true"
            errorKey="data.employeeTypeId"
            colSpan="col-span-12"
            placeholder="Select Employment Type"
            :options="$employmentTypeOptions"
            :reactive="true"
            :initialValue="$typeId"
        />
        {{-- Show loader only when an option is chosen (same pattern as designation / SS forms) --}}
        <div
            x-show="showCascadeLoader"
            x-cloak
            class="items-center gap-2 mt-2 text-sm text-primary flex"
            role="status"
            aria-live="polite"
        >
            <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
            <span>{{ __('Loading…') }}</span>
        </div>
    </div>

    @if($showProject)
        <div
            class="{{ $twoCol }}"
            wire:key="project-{{ md5((string) ($typeId ?? '').'|'.(string) ($this->data['projectId'] ?? '').'|'.count($designationOptions)) }}"
            x-data="{
                showCascadeLoader: false,
                markCascadeFromEvent(event) {
                    const li = event.target && event.target.closest
                        ? event.target.closest('li[data-value]')
                        : null;
                    if (! li) {
                        return;
                    }
                    this.showCascadeLoader = true;
                },
            }"
            x-on:mousedown.capture="markCascadeFromEvent($event)"
        >
            <x-hrms.form-select-field
                wireModel="data.projectId"
                label="Project Name"
                :required="true"
                errorKey="data.projectId"
                colSpan="col-span-12"
                placeholder="Select project"
                :options="$projectOptions"
                :reactive="true"
                :initialValue="$this->data['projectId'] ?? null"
            />
            {{-- Loader only when a project is chosen; clears after designation options remorph --}}
            <div
                x-show="showCascadeLoader"
                x-cloak
                class="items-center gap-2 mt-2 text-sm text-primary flex"
                role="status"
                aria-live="polite"
            >
                <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                <span>{{ __('Loading…') }}</span>
            </div>
        </div>
    @endif

    {{-- Deputation: same fields as Actions → More → Deputation --}}
    @if($isDeputation)
        <x-reusable-text-field
            wireModel="data.previousDepartmentName"
            label="Parent Office"
            :required="true"
            errorKey="data.previousDepartmentName"
            placeholder="Enter parent office"
            :maxlength="255"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.previousDesignationWithBps"
            label="Designation in parent office"
            :required="true"
            errorKey="data.previousDesignationWithBps"
            placeholder="Enter designation in parent office"
            :maxlength="255"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.parentOfficePayScale"
            label="Pay scale in parent office"
            errorKey="data.parentOfficePayScale"
            placeholder="e.g. BPS-17"
            :maxlength="100"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.occupationalGroupCtp"
            label="Occupational Group & CTP (If any)"
            errorKey="data.occupationalGroupCtp"
            placeholder="Enter occupational group / CTP"
            :maxlength="255"
            :colSpan="$twoCol"
        />

        <x-reusable-date-picker
            wireModel="data.governmentServiceEntryDate"
            label="Date of Entry into Government Service"
            :required="true"
            errorKey="data.governmentServiceEntryDate"
            maxDate="today"
            :colSpan="$twoCol"
        />

        <x-reusable-date-picker
            wireModel="data.dateOfRetirement"
            label="Date of Superannuation / Retirement"
            :required="true"
            errorKey="data.dateOfRetirement"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            :colSpan="$twoCol"
        />

        <x-hrms.form-select-field
            wireModel="data.initialDeputationPeriodYears"
            label="Initial deputation period (in years)"
            :required="true"
            errorKey="data.initialDeputationPeriodYears"
            :colSpan="$twoCol"
            placeholder="Select Period"
            :options="$deputationYearOptions"
            :reactive="true"
            :initialValue="$this->data['initialDeputationPeriodYears'] ?? null"
        />

        <x-reusable-date-picker
            wireModel="data.joiningDate"
            label="Date of joining in NAVTTC"
            :required="true"
            errorKey="data.joiningDate"
            maxDate="today"
            :reactive="true"
            :colSpan="$twoCol"
        />

        <x-reusable-date-picker
            wireModel="data.deputationCompletionDate"
            label="Date of Completion of deputation period"
            errorKey="data.deputationCompletionDate"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :colSpan="$twoCol"
        />

        <div wire:key="deputation-designation-{{ $typeId }}" class="{{ $twoCol }}">
            <x-hrms.form-select-field
                wireModel="data.designationId"
                label="Deputation against the post of"
                :required="true"
                errorKey="data.designationId"
                colSpan="col-span-12"
                placeholder="Select Designation"
                :options="$deputationDesignationOptions"
                :reactive="true"
                :initialValue="$designationId"
            />
        </div>

        <x-hrms.form-select-field
            wireModel="data.payScaleGrade"
            label="Pay Scale in NAVTTC"
            :required="true"
            errorKey="data.payScaleGrade"
            :colSpan="$twoCol"
            placeholder="Select pay scale"
            :options="$payScaleOptions"
            :initialValue="$this->data['payScaleGrade'] ?? null"
        />

        {{--
          Same $twoCol (half-width) cells as the rest of the employment grid.
          Alpine UI state is broadcast so Term / File No. stay sibling col-6 cells.
        --}}
        <div
            class="{{ $twoCol }}"
            wire:key="first-time-posting-field"
            x-data="{
                firstTime: @js(filled($firstTimePosting) ? (string) $firstTimePosting : ''),
                showCascadeLoader: false,
                _loaderTimer: null,
                emitUi() {
                    this.$dispatch('hrms-ftp-ui', {
                        value: this.firstTime,
                        loading: this.showCascadeLoader,
                    });
                },
                syncWire(next) {
                    try {
                        if (! this.$wire || typeof this.$wire.set !== 'function') {
                            return;
                        }
                        this.$wire.set('data.firstTimePostingInNavttc', next === '' ? null : next, false);
                        if (next !== 'no') {
                            this.$wire.set('data.deputationTermNumber', null, false);
                            this.$wire.set('data.deputationFileNo', null, false);
                        }
                    } catch (e) {}
                },
                applyChoice(value) {
                    const next = String(value ?? '');
                    if (next === this.firstTime && ! this.showCascadeLoader) {
                        return;
                    }
                    this.firstTime = next;
                    if (this._loaderTimer) {
                        clearTimeout(this._loaderTimer);
                        this._loaderTimer = null;
                    }
                    // Sync Livewire immediately so Save / Missing: validation sees firstTimePostingInNavttc.
                    this.syncWire(next);
                    const pingFormValidation = () => {
                        const form = this.$el.closest('form');
                        form?.dispatchEvent(new Event('change', { bubbles: true }));
                    };
                    if (next === 'no') {
                        this.showCascadeLoader = true;
                        this.emitUi();
                        this._loaderTimer = setTimeout(() => {
                            this.showCascadeLoader = false;
                            this._loaderTimer = null;
                            this.emitUi();
                            pingFormValidation();
                        }, 450);
                    } else {
                        this.showCascadeLoader = false;
                        this.emitUi();
                        pingFormValidation();
                    }
                },
                markCascadeFromEvent(event) {
                    const li = event.target && event.target.closest
                        ? event.target.closest('li[data-value]')
                        : null;
                    if (! li || ! this.$el.contains(li)) {
                        return;
                    }
                    const value = String(li.getAttribute('data-value') ?? '');
                    if (value !== 'yes' && value !== 'no') {
                        return;
                    }
                    this.applyChoice(value);
                },
            }"
            x-init="emitUi()"
            x-on:mousedown.capture="markCascadeFromEvent($event)"
        >
            <x-hrms.form-select-field
                wireModel="data.firstTimePostingInNavttc"
                label="Whether it is first time posting in NAVTTC?"
                :required="true"
                errorKey="data.firstTimePostingInNavttc"
                colSpan="col-span-12"
                placeholder="Select Option"
                :options="$yesNoOptions"
                :reactive="false"
                :initialValue="$firstTimePosting"
            />
            <div
                x-show="showCascadeLoader"
                x-cloak
                class="items-center gap-2 mt-2 text-sm text-primary flex"
                role="status"
                aria-live="polite"
            >
                <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                <span>{{ __('Loading…') }}</span>
            </div>
        </div>

        <div
            class="{{ $twoCol }}"
            wire:key="deputation-term-field"
            x-data="{
                show: @js(($firstTimePosting ?? null) === 'no'),
                loading: false,
            }"
            x-on:hrms-ftp-ui.window="show = ($event.detail.value === 'no'); loading = !!$event.detail.loading"
            x-show="show && ! loading"
            x-cloak
        >
            <x-hrms.form-select-field
                wireModel="data.deputationTermNumber"
                label="If No (Term: 2nd, 3rd..)"
                :required="true"
                errorKey="data.deputationTermNumber"
                colSpan="col-span-12"
                placeholder="Select term"
                :options="$deputationTermOptions"
                :initialValue="$this->data['deputationTermNumber'] ?? null"
            />
        </div>

        <div
            class="{{ $twoCol }}"
            wire:key="deputation-file-no-field"
            x-data="{
                show: @js(($firstTimePosting ?? null) === 'no'),
                loading: false,
            }"
            x-on:hrms-ftp-ui.window="show = ($event.detail.value === 'no'); loading = !!$event.detail.loading"
            x-show="show && ! loading"
            x-cloak
        >
            <x-reusable-text-field
                wireModel="data.deputationFileNo"
                label="File No."
                :required="true"
                errorKey="data.deputationFileNo"
                placeholder="Enter file number"
                :maxlength="100"
                colSpan="col-span-12"
            />
        </div>

        <x-reusable-text-field
            wireModel="data.deputationExtensionYears"
            label="Extension for further period of"
            errorKey="data.deputationExtensionYears"
            type="number"
            :min="1"
            :max="10"
            :step="1"
            placeholder="e.g. 2"
            :colSpan="$twoCol"
            modelModifier="live"
        />

        <x-reusable-date-picker
            wireModel="data.deputationExtendedFrom"
            label="Extended with effect from"
            errorKey="data.deputationExtendedFrom"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            :colSpan="$twoCol"
        />

        <x-reusable-date-picker
            wireModel="data.deputationExpiryDate"
            label="Date of Expiry of deputation period"
            errorKey="data.deputationExpiryDate"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :colSpan="$twoCol"
        />
    @endif

    @if($showEmploymentFields)
        <div
            class="{{ $twoCol }}"
            wire:key="designation-{{ md5(($typeId ?? '').'|'.($this->data['projectId'] ?? '').'|'.($scheme ?? '').'|'.($designationId ?? '').'|'.($this->data['payScaleGrade'] ?? '')) }}"
            x-data="{
                showCascadeLoader: false,
                markCascadeFromEvent(event) {
                    const li = event.target && event.target.closest
                        ? event.target.closest('li[data-value]')
                        : null;
                    if (! li) {
                        return;
                    }
                    this.showCascadeLoader = true;
                },
            }"
            x-on:mousedown.capture="markCascadeFromEvent($event)"
        >
            <x-hrms.form-select-field
                wireModel="data.designationId"
                :label="$designationLabel"
                :required="true"
                errorKey="data.designationId"
                colSpan="col-span-12"
                :placeholder="$designationPlaceholder"
                :disabled="! $canSelectDesignation"
                :options="$designationOptions"
                :reactive="true"
                :initialValue="$designationId"
            />
            {{-- Loader only when a designation is chosen; clears after pay scale sync remorph --}}
            @if(! $isResource)
                <div
                    x-show="showCascadeLoader"
                    x-cloak
                    class="items-center gap-2 mt-2 text-sm text-primary flex"
                    role="status"
                    aria-live="polite"
                >
                    <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                    <span>{{ __('Loading…') }}</span>
                </div>
            @endif
        </div>
    @endif

    @if($showEmploymentFields && ! $isResource)
        <x-reusable-text-field
            wireModel="data.payScaleGrade"
            :label="$payScaleLabel"
            :required="true"
            errorKey="data.payScaleGrade"
            :placeholder="filled($designationId) ? 'From designation' : 'Select designation first'"
            :readonly="true"
            :colSpan="$twoCol"
        />
    @endif

    @if(($isDeputation || $showEmploymentFields) && $this->createOrgPlacementVisible())
        @include('filament.resources.hrms.employees.partials.create-org-placement-fields', [
            'twoCol' => $twoCol,
        ])
    @endif

    @if($isRegular)
        <x-reusable-date-picker
            wireModel="data.governmentServiceEntryDate"
            label="Date of Entry into Government Service"
            :required="true"
            errorKey="data.governmentServiceEntryDate"
            maxDate="today"
            :colSpan="$twoCol"
        />
    @endif

    @if($showEmploymentFields)
        <x-reusable-date-picker
            wireModel="data.joiningDate"
            label="Date of joining in NAVTTC"
            :required="true"
            errorKey="data.joiningDate"
            maxDate="today"
            :reactive="true"
            :colSpan="$twoCol"
        />
    @endif

    @if($isRegular)
        <x-hrms.form-select-field
            wireModel="data.quotaId"
            label="Quota"
            :required="true"
            errorKey="data.quotaId"
            :colSpan="$twoCol"
            placeholder="Select Quota"
            :options="$quotaOptions"
            :initialValue="$this->data['quotaId'] ?? null"
        />

        <x-reusable-date-picker
            wireModel="data.dateOfRetirement"
            label="Date of Superannuation / Retirement"
            :required="true"
            errorKey="data.dateOfRetirement"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.previousDepartmentName"
            label="Previous Department Name (In case of through proper channel appointment)"
            errorKey="data.previousDepartmentName"
            placeholder="Enter previous department name"
            :maxlength="255"
            :colSpan="$twoCol"
        />

        <x-reusable-text-field
            wireModel="data.previousDesignationWithBps"
            label="Designation in previous department with BPS"
            errorKey="data.previousDesignationWithBps"
            placeholder="e.g. Assistant Director (BPS-17)"
            :maxlength="255"
            :colSpan="$twoCol"
        />
    @endif

    @if($isContract)
        <x-hrms.form-select-field
            wireModel="data.initialContractPeriodMonths"
            :label="__('Initial Contract period (in months)')"
            :required="true"
            errorKey="data.initialContractPeriodMonths"
            :colSpan="$twoCol"
            placeholder="Select period (in months)"
            :options="$contractMonthOptions"
            :reactive="true"
            :initialValue="$this->data['initialContractPeriodMonths'] ?? null"
        />

        <x-reusable-text-field
            wireModel="data.contractInitialExpiryDate"
            :label="__('Date of initial Contract Expiry')"
            errorKey="data.contractInitialExpiryDate"
            placeholder="dd-mm-yyyy"
            :readonly="true"
            :colSpan="$twoCol"
        />
    @endif

    @if($isResource || $isShortTerm)
        <x-reusable-text-field
            wireModel="data.resourcePersonTermDays"
            label="Duration (days)"
            :required="true"
            errorKey="data.resourcePersonTermDays"
            type="number"
            :readonly="true"
            :colSpan="$twoCol"
        />

        <div wire:key="rp-expiry-{{ ($this->data['joiningDate'] ?? '') }}-{{ ($this->data['resourcePersonTermDays'] ?? '') }}-{{ ($this->data['resourcePersonExpiryDate'] ?? '') }}" class="{{ $twoCol }}">
            <x-reusable-date-picker
                wireModel="data.resourcePersonExpiryDate"
                label="Date of Expiry"
                errorKey="data.resourcePersonExpiryDate"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate=""
                :reactive="true"
                colSpan="col-span-12"
            />
        </div>
    @endif

    @if(! $isCreate)
        <x-form-action-row
            wrapper-class="col-span-full flex flex-col items-end gap-2 mt-2 pt-3 border-t border-slate-100 relative z-30 hrms-emp-section-save w-full min-w-0"
            show-when="getMissingFieldLabels().length > 0"
            labels-expr="getMissingFieldLabels().join(', ')"
        >
            <button
                type="submit"
                wire:key="save-employment-detail-btn"
                class="ti-btn ti-btn-primary inline-flex items-center justify-center hrms-lw-save-btn min-h-[2.25rem]"
                onclick="this.classList.add('is-saving')"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-70 cursor-wait is-saving"
                wire:target="saveEmploymentDetail"
                x-bind:disabled="!isFormValid"
                x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
            >
                <span class="hrms-lw-save-btn__idle inline-flex items-center">
                    <i class="ri-save-line me-1"></i>{{ __('Save record') }}
                </span>
                <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
                    {{ __('Saving...') }}
                </span>
            </button>
        </x-form-action-row>
    @endif
</div>
