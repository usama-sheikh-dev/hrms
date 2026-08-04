@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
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
