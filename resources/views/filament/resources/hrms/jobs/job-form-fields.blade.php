{{-- Job posting form — labels + placeholders (Create Rubric pattern). --}}
@php
    use App\Support\HrmsJobPosting;

    $publishChannels = HrmsJobPosting::publishChannelOptions();
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isEdit = isset($this->record) && $this->record->getKey();
    $cancelUrl = $isEdit
        ? \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('view', ['record' => $this->record])
        : \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('index');
@endphp

<div class="hrms-job-form-fields space-y-4">
    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
            <div class="box-title font-semibold text-slate-800 mb-0">Position details</div>
        </div>
        <div class="box-body px-4 py-4 md:px-5 md:py-5">
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                <x-reusable-text-field
                    wireModel="data.title"
                    label="Job title"
                    :required="true"
                    errorKey="data.title"
                    placeholder="e.g. Senior Training Officer"
                    :maxlength="150"
                    colSpan="col-span-12"
                />

                <x-reusable-text-field
                    wireModel="data.jobCode"
                    label="Reference code"
                    errorKey="data.jobCode"
                    placeholder="Auto-generated if empty"
                    :maxlength="40"
                    :colSpan="$twoCol"
                />

                <x-reusable-text-field
                    wireModel="data.bps"
                    label="BPS scale"
                    :required="true"
                    errorKey="data.bps"
                    placeholder="e.g. 17"
                    :maxlength="20"
                    :colSpan="$twoCol"
                />

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">
                        Vacancies <span class="text-danger">*</span>
                    </label>
                    <input
                        type="number"
                        min="1"
                        max="9999"
                        wire:model.live="data.positionsCount"
                        class="form-control w-full @error('data.positionsCount') border-danger @enderror"
                        placeholder="1"
                    />
                    @error('data.positionsCount')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div class="{{ $twoCol }}">
                    <label class="ti-form-label mb-2 block">
                        Closing date <span class="text-danger">*</span>
                    </label>
                    <input
                        type="date"
                        wire:model.live="data.closesAt"
                        class="form-control w-full @error('data.closesAt') border-danger @enderror"
                    />
                    @error('data.closesAt')
                        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <x-reusable-text-field
                    wireModel="data.location"
                    label="Location"
                    errorKey="data.location"
                    placeholder="Islamabad (HQ)"
                    :maxlength="150"
                    :colSpan="$twoCol"
                />

                <x-hrms.form-select-field
                    wireModel="data.employmentType"
                    label="Appointment mode"
                    :colSpan="$twoCol"
                >
                    @foreach(HrmsJobPosting::EMPLOYMENT_TYPES as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                </x-hrms.form-select-field>

                <x-hrms.form-select-field
                    wireModel="data.experienceLevel"
                    label="Experience level"
                    :colSpan="$twoCol"
                >
                    @foreach(HrmsJobPosting::EXPERIENCE_LEVELS as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                </x-hrms.form-select-field>

                <x-reusable-text-field
                    wireModel="data.minimumExperienceYears"
                    label="Minimum experience (years)"
                    type="number"
                    :min="0"
                    :max="50"
                    errorKey="data.minimumExperienceYears"
                    placeholder="Optional"
                    :colSpan="$twoCol"
                />
            </div>
        </div>
    </div>

    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
            <div class="box-title font-semibold text-slate-800 mb-0">Job description</div>
        </div>
        <div class="box-body px-4 py-4 md:px-5 md:py-5">
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                @foreach([
                    ['summary', 'Overview / summary', 3],
                    ['responsibilities', 'Key responsibilities', 4],
                    ['requirements', 'Requirements', 4],
                    ['qualifications', 'Qualifications', 3],
                    ['preferredSkills', 'Preferred skills', 3],
                    ['benefits', 'Benefits', 3],
                ] as [$field, $label, $rows])
                    <x-hrms.form-textarea-field
                        :wireModel="'data.'.$field"
                        :label="$label"
                        :rows="$rows"
                        :errorKey="'data.'.$field"
                        colSpan="col-span-12"
                    />
                @endforeach
            </div>
        </div>
    </div>

    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
            <div class="box-title font-semibold text-slate-800 mb-0">Publishing</div>
        </div>
        <div class="box-body px-4 py-4 md:px-5 md:py-5">
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                <x-reusable-text-field
                    wireModel="data.applicationEmail"
                    label="Application email"
                    type="email"
                    errorKey="data.applicationEmail"
                    placeholder="careers@navttc.gov.pk"
                    colSpan="col-span-12 md:col-span-6"
                />

                <x-hrms.publish-channel-picker :channels="$publishChannels" />
            </div>

            @include('filament.resources.hrms.jobs.partials.job-form-actions', ['cancelUrl' => $cancelUrl])
        </div>
    </div>
</div>
