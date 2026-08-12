@php
    $qualificationValue = $this->educationForm['qualificationId'] ?? null;
    $qualificationOptions = $this->qualificationOptions ?: $this->qualificationOptionsForSelect();
    $epoch = (int) ($this->educationFormEpoch ?? 0);
    $isEditing = filled($this->editingEducationId ?? null);
    $inline = $inline ?? false;
@endphp

@unless($inline)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                <i class="ri-arrow-left-line"></i>
            </button>
            <div class="min-w-0">
                <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Education') }}</h3>
                <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

@if($inline)
    <h4 class="text-sm font-semibold text-slate-800 mb-3">
        {{ $isEditing ? __('Edit education') : __('Record education') }}
    </h4>
@endif

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4" wire:key="education-form-{{ $epoch }}">
    <div class="{{ $twoCol }}" wire:key="education-qualification-{{ $epoch }}" wire:ignore>
        <x-hrms.form-select-field
            wireModel="educationForm.qualificationId"
            :label="__('Highest Qualification')"
            errorKey="educationForm.qualificationId"
            colSpan=""
            :options="$qualificationOptions"
            :reactive="true"
            :initialValue="$qualificationValue"
        />
    </div>
    <x-reusable-text-field
        wireModel="educationForm.degreeName"
        :label="__('Name of Degree')"
        errorKey="educationForm.degreeName"
        :placeholder="__('e.g. BS Computer Science')"
        :colSpan="$twoCol"
        modelModifier="blur"
    />
    <x-reusable-text-field
        wireModel="educationForm.specialization"
        :label="__('Specialization')"
        errorKey="educationForm.specialization"
        :placeholder="__('Field of specialization')"
        :colSpan="$twoCol"
        modelModifier="blur"
    />
    <x-reusable-text-field
        wireModel="educationForm.technicalQualification"
        :label="__('Technical Qualification / Courses (If any)')"
        errorKey="educationForm.technicalQualification"
        colSpan="col-span-12"
        modelModifier="blur"
    />
</div>

<div class="flex justify-end gap-2">
    @unless($inline)
        <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
    @endunless
    <x-reusable-livewire-save-button
        wireTarget="saveEducationAction"
        :text="$isEditing ? __('Update education') : __('Save education')"
        :loadingText="__('Saving…')"
        icon="ri-save-line"
    />
</div>

@php
    $educationEmployee = null;
    if (method_exists($this, 'getRecord')) {
        $educationEmployee = $this->getRecord();
    }
    if (! $educationEmployee && filled($this->actionEmployeeId ?? null)) {
        $educationEmployee = \App\Models\HrmsEmployee::query()
            ->with(['educations.qualification', 'hrQualification'])
            ->find((int) $this->actionEmployeeId);
    }
    if ($educationEmployee && ! $educationEmployee->relationLoaded('educations')) {
        $educationEmployee->load(['educations.qualification', 'hrQualification']);
    }
@endphp

@if($educationEmployee)
    <div class="mt-6 pt-4 border-t border-slate-200" wire:key="education-history-{{ $epoch }}-{{ $educationEmployee->educations->count() }}">
        <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Saved education') }}</h4>
        <x-hrms.employee-education-records :employee="$educationEmployee" />
    </div>
@endif
