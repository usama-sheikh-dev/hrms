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
        :label="__('Location Type')"
        labelClass="ti-form-label text-xs mb-1"
        errorKey="trainingForm.locationType"
        :colSpan="$twoCol"
        :placeholder="__('Select options')"
        :options="$trainingLocationOptions"
    />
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
