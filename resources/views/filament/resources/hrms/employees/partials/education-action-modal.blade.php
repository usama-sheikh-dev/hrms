@unless($inline ?? false)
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

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    <x-hrms.form-select-field
        wireModel="educationForm.qualificationId"
        :label="__('Highest Qualification')"
        errorKey="educationForm.qualificationId"
        :colSpan="$twoCol"
    >
        <option value="">{{ __('Select highest qualification') }}</option>
        @foreach($this->qualificationOptions as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </x-hrms.form-select-field>
    <x-reusable-text-field
        wireModel="educationForm.degreeName"
        :label="__('Name of Degree')"
        errorKey="educationForm.degreeName"
        :placeholder="__('e.g. BS Computer Science')"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="educationForm.specialization"
        :label="__('Specialization')"
        errorKey="educationForm.specialization"
        :placeholder="__('Field of specialization')"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="educationForm.technicalQualification"
        :label="__('Technical Qualification / Courses (If any)')"
        errorKey="educationForm.technicalQualification"
        colSpan="col-span-12"
    />
</div>

<div class="flex justify-end gap-2">
    @unless($inline ?? false)
        <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
    @endunless
    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveEducationAction" wire:loading.attr="disabled">{{ __('Save education') }}</button>
</div>
