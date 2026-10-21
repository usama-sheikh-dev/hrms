{{-- Job posting form — single box with section headings --}}
@php
    use App\Models\HrmsJobAppointmentMode;
    use App\Models\HrmsJobExperienceLevel;
    use App\Support\HrmsJobPosting;

    $publishChannels = HrmsJobPosting::publishChannelOptions();
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isEdit = isset($this->record) && $this->record->getKey();
    // Prefer pageMode from the create/edit shell; fall back to record presence.
    $pageMode = $pageMode ?? ($isEdit ? 'edit' : 'create');
    // Create: min=today (no past). Edit: no min. Use '' not null — Blade ignores null props.
    $closingMinDate = $pageMode === 'create' ? 'today' : '';
    $listUrl = $listUrl
        ?? \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('index');
    $cancelUrl = $isEdit
        ? \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('view', ['record' => $this->record])
        : $listUrl;
    $appointmentModeOptions = HrmsJobAppointmentMode::selectOptions(
        $this->data['appointmentModeId'] ?? null
    );
    $experienceLevelOptions = HrmsJobExperienceLevel::selectOptions(
        $this->data['experienceLevelId'] ?? null
    );
@endphp

<div class="box">
    <div class="box-body">
        {{-- Position details --}}
        <section class="space-y-3">
            <h3 class="text-base font-semibold text-defaulttextcolor dark:text-defaulttextcolor/90 mb-0">
                {{ __('Position details') }}
            </h3>
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
                <x-reusable-text-field
                    wireModel="data.title"
                    label="Job title"
                    :required="true"
                    errorKey="data.title"
                    placeholder="Enter job title"
                    :maxlength="150"
                    :colSpan="$twoCol"
                />

                <x-reusable-text-field
                    wireModel="data.bps"
                    label="BPS scale"
                    :required="true"
                    errorKey="data.bps"
                    placeholder="Enter BPS scale"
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
                    placeholder="Enter number of vacancies"
                    :colSpan="$twoCol"
                />

                <x-reusable-date-picker
                    wireModel="data.closesAt"
                    label="Closing date"
                    :required="true"
                    errorKey="data.closesAt"
                    placeholder="Select closing date"
                    {{-- '' overrides default maxDate=today; closing may be any future day. --}}
                    :maxDate="''"
                    {{-- Create: data-min-date=today. Edit: ''. Never pass null (Blade drops it). --}}
                    :minDate="$closingMinDate"
                    :wireLive="true"
                    :colSpan="$twoCol"
                />

                <x-reusable-text-field
                    wireModel="data.location"
                    label="Location"
                    errorKey="data.location"
                    placeholder="Enter duty location"
                    :maxlength="150"
                    :colSpan="$twoCol"
                />

                <x-hrms.form-select-field
                    wireModel="data.appointmentModeId"
                    label="Appointment mode"
                    placeholder="Select appointment mode"
                    :required="true"
                    :colSpan="$twoCol"
                    :options="$appointmentModeOptions"
                />

                <x-hrms.form-select-field
                    wireModel="data.experienceLevelId"
                    label="Experience level"
                    placeholder="Select experience level"
                    :required="true"
                    :colSpan="$twoCol"
                    :options="$experienceLevelOptions"
                />

                <x-reusable-text-field
                    wireModel="data.minimumExperienceYears"
                    label="Minimum experience (years)"
                    type="number"
                    :min="0"
                    :max="50"
                    errorKey="data.minimumExperienceYears"
                    placeholder="Enter minimum years (optional)"
                    :colSpan="$twoCol"
                />
            </div>
        </section>

        {{-- Job description --}}
        <section class="space-y-3 mt-8 pt-8 border-t border-slate-200 dark:border-white/10">
            <h3 class="text-base font-semibold text-defaulttextcolor dark:text-defaulttextcolor/90 mb-0">
                {{ __('Job description') }}
            </h3>
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
                @foreach([
                    ['summary', 'Overview / summary', 'Enter a brief overview of the role'],
                    ['responsibilities', 'Key responsibilities', 'Enter key responsibilities'],
                    ['requirements', 'Requirements', 'Enter role requirements'],
                    ['qualifications', 'Qualifications', 'Enter required qualifications'],
                    ['preferredSkills', 'Preferred skills', 'Enter preferred skills'],
                    ['benefits', 'Benefits', 'Enter benefits and allowances'],
                ] as [$field, $label, $placeholder])
                    <x-hrms.form-textarea-field
                        :wireModel="'data.'.$field"
                        :label="$label"
                        :placeholder="$placeholder"
                        :rows="3"
                        :errorKey="'data.'.$field"
                        :colSpan="$twoCol"
                    />
                @endforeach
            </div>
        </section>

        {{-- Publishing --}}
        <section class="space-y-3 mt-8 pt-8 border-t border-slate-200 dark:border-white/10">
            <h3 class="text-base font-semibold text-defaulttextcolor dark:text-defaulttextcolor/90 mb-0">
                {{ __('Publishing') }}
            </h3>
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
                <x-reusable-text-field
                    wireModel="data.applicationEmail"
                    label="Application email"
                    type="email"
                    errorKey="data.applicationEmail"
                    placeholder="Enter application email"
                    :colSpan="$twoCol"
                />

                <x-hrms.publish-channel-picker :channels="$publishChannels" :colSpan="$twoCol" />
            </div>
        </section>
    </div>

    <x-form-action-row
        wrapper-class="box-footer flex flex-col items-stretch gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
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
