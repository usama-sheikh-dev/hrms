@php
    use App\Models\HrmsEmployeeTraining;

    $hasRows = count($this->trainingRows) > 0;
    $locationOptions = HrmsEmployeeTraining::locationTypeOptions();
@endphp

<div class="hrms-trainings-field w-full">
    @if($hasRows)
        <div class="space-y-4">
            @foreach($this->trainingRows as $key => $row)
                <div wire:key="training-row-{{ $key }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        <div class="md:col-span-2">
                            <label class="ti-form-label text-xs mb-1">{{ __('Title') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model.blur="trainingRows.{{ $key }}.title"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('Training title') }}"
                            />
                            @error('trainingRows.'.$key.'.title')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Local / Foreign') }}</label>
                            <select wire:model.live="trainingRows.{{ $key }}.locationType" class="form-control w-full text-sm">
                                @foreach($locationOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('trainingRows.'.$key.'.locationType')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Organized by') }}</label>
                            <input
                                type="text"
                                wire:model.blur="trainingRows.{{ $key }}.organizedBy"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('Organizing body') }}"
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Country / City Name') }}</label>
                            <input
                                type="text"
                                wire:model.blur="trainingRows.{{ $key }}.countryCity"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('Country or city') }}"
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('From') }}</label>
                            <input
                                type="date"
                                wire:model.blur="trainingRows.{{ $key }}.dateFrom"
                                class="form-control w-full text-sm"
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('To') }}</label>
                            <input
                                type="date"
                                wire:model.blur="trainingRows.{{ $key }}.dateTo"
                                class="form-control w-full text-sm"
                            />
                            @error('trainingRows.'.$key.'.dateTo')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            wire:click="removeTrainingRow('{{ $key }}')"
                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                        >
                            <i class="ri-delete-bin-line me-1"></i>{{ __('Remove') }}
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">{{ __('No trainings added yet.') }}</p>
        </div>
    @endif

    <button
        type="button"
        wire:click="addTrainingRow"
        wire:loading.attr="disabled"
        wire:target="addTrainingRow"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <i class="ri-add-line me-1"></i>{{ __('Add training') }}
    </button>
</div>
