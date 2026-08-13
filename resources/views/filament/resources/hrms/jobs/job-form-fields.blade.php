{{-- Job posting form — employee / org-unit create field pattern (col-6 on desktop) --}}
@php
    use App\Support\HrmsJobPosting;

    $publishChannels = HrmsJobPosting::publishChannelOptions();
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isEdit = isset($this->record) && $this->record->getKey();
    $listUrl = $listUrl
        ?? \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('index');
    $cancelUrl = $isEdit
        ? \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('view', ['record' => $this->record])
        : $listUrl;
@endphp

{{-- Position details --}}
<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Position details') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-reusable-text-field
                wireModel="data.title"
                label="Job title"
                :required="true"
                errorKey="data.title"
                placeholder="e.g. Senior Training Officer"
                :maxlength="150"
                :colSpan="$twoCol"
            />

            <x-reusable-text-field
                wireModel="data.jobCode"
                label="Reference code"
                errorKey="data.jobCode"
                placeholder=""
                :maxlength="40"
                :readonly="true"
                :colSpan="$twoCol"
                infoText="{{ $isEdit ? null : __('Assigned automatically. This field cannot be edited.') }}"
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

            <x-reusable-text-field
                wireModel="data.positionsCount"
                label="Vacancies"
                type="number"
                :required="true"
                :min="1"
                :max="9999"
                errorKey="data.positionsCount"
                placeholder="1"
                :colSpan="$twoCol"
            />

            <x-reusable-date-picker
                wireModel="data.closesAt"
                label="Closing date"
                :required="true"
                errorKey="data.closesAt"
                placeholder="dd-mm-yyyy"
                :maxDate="null"
                :minDate="$isEdit ? null : 'today'"
                :wireLive="true"
                :colSpan="$twoCol"
            />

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
                :options="collect(HrmsJobPosting::EMPLOYMENT_TYPES)->mapWithKeys(fn ($opt) => [$opt => $opt])->all()"
            />

            <x-hrms.form-select-field
                wireModel="data.experienceLevel"
                label="Experience level"
                :colSpan="$twoCol"
                :options="collect(HrmsJobPosting::EXPERIENCE_LEVELS)->mapWithKeys(fn ($opt) => [$opt => $opt])->all()"
            />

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

{{-- Job description --}}
<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Job description') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            @foreach([
                ['summary', 'Overview / summary'],
                ['responsibilities', 'Key responsibilities'],
                ['requirements', 'Requirements'],
                ['qualifications', 'Qualifications'],
                ['preferredSkills', 'Preferred skills'],
                ['benefits', 'Benefits'],
            ] as [$field, $label])
                <x-hrms.form-textarea-field
                    :wireModel="'data.'.$field"
                    :label="$label"
                    :rows="3"
                    :errorKey="'data.'.$field"
                    :colSpan="$twoCol"
                />
            @endforeach
        </div>
    </div>
</div>

{{-- Publishing --}}
<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Publishing') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-reusable-text-field
                wireModel="data.applicationEmail"
                label="Application email"
                type="email"
                errorKey="data.applicationEmail"
                placeholder="careers@navttc.gov.pk"
                :colSpan="$twoCol"
            />

            <x-hrms.publish-channel-picker :channels="$publishChannels" :colSpan="$twoCol" />
        </div>
    </div>

    <x-form-action-row
        wrapper-class="box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
        show-when="getMissingFieldLabels().length > 0"
        labels-expr="getMissingFieldLabels().join(', ')"
    >
        <a href="{{ $cancelUrl }}"
           class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
            <i class="ri-close-line me-1"></i>Cancel
        </a>
        <button
            type="button"
            wire:click="saveDraft"
            wire:loading.attr="disabled"
            wire:target="saveDraft,publishJob"
            class="ti-btn ti-btn-outline-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
            x-bind:disabled="!isFormValid"
            x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
        >
            <span wire:loading.remove wire:target="saveDraft" class="inline-flex items-center">
                <i class="ri-draft-line me-1"></i>Save draft
            </span>
            <span wire:loading wire:target="saveDraft" class="inline-flex items-center">
                <i class="ri-loader-4-line animate-spin me-1"></i>Saving…
            </span>
        </button>
        <button
            type="button"
            wire:click="publishJob"
            wire:loading.attr="disabled"
            wire:target="saveDraft,publishJob"
            class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
            x-bind:disabled="!isFormValid"
            x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
        >
            <span wire:loading.remove wire:target="publishJob" class="inline-flex items-center">
                <i class="ri-send-plane-line me-1"></i>Publish
            </span>
            <span wire:loading wire:target="publishJob" class="inline-flex items-center">
                <i class="ri-loader-4-line animate-spin me-1"></i>Publishing…
            </span>
        </button>
    </x-form-action-row>
</div>
