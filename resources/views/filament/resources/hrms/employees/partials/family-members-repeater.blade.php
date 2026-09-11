@php
    use App\Models\HrmsEmployeeFamilyMember;

    $hasRows = count($this->familyMemberRows) > 0;
    $genderOptions = HrmsEmployeeFamilyMember::genderOptions();
    $relationshipOptions = HrmsEmployeeFamilyMember::relationshipOptions();
@endphp

<div class="hrms-family-members-field w-full relative z-10">
    @if($hasRows)
        <div class="space-y-4">
            @foreach($this->familyMemberRows as $key => $row)
                <div wire:key="family-member-{{ $key }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
                        <div class="min-w-0">
                            <label class="ti-form-label text-xs mb-1 block">{{ __('Name') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model.blur="familyMemberRows.{{ $key }}.name"
                                class="form-control w-full text-sm @error('familyMemberRows.'.$key.'.name') border-danger @enderror"
                                placeholder="{{ __('Full name') }}"
                            />
                            @error('familyMemberRows.'.$key.'.name')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <x-reusable-date-picker
                            wire:key="family-member-dob-{{ $key }}"
                            wireModel="familyMemberRows.{{ $key }}.dateOfBirth"
                            :label="__('Date of Birth')"
                            errorKey="familyMemberRows.{{ $key }}.dateOfBirth"
                            colSpan="min-w-0"
                            maxDate="today"
                        />
                        <div class="min-w-0">
                            <label class="ti-form-label text-xs mb-1 block">{{ __('Gender') }}</label>
                            <select
                                wire:model="familyMemberRows.{{ $key }}.gender"
                                class="form-control form-select w-full text-sm @error('familyMemberRows.'.$key.'.gender') border-danger @enderror"
                            >
                                <option value="">{{ __('Select gender') }}</option>
                                @foreach($genderOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('familyMemberRows.'.$key.'.gender')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="min-w-0">
                            <label class="ti-form-label text-xs mb-1 block">{{ __('Relationship') }} <span class="text-danger">*</span></label>
                            <select
                                wire:model="familyMemberRows.{{ $key }}.relationship"
                                class="form-control form-select w-full text-sm @error('familyMemberRows.'.$key.'.relationship') border-danger @enderror"
                            >
                                <option value="">{{ __('Select relationship') }}</option>
                                @foreach($relationshipOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('familyMemberRows.'.$key.'.relationship')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            wire:click="removeFamilyMember('{{ $key }}')"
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
            <p class="text-sm text-textmuted mb-0">{{ __('No family members added yet.') }}</p>
        </div>
    @endif

    <div class="mt-3 relative z-20">
        <button
            type="button"
            x-data="{ adding: false }"
            x-on:click="
                if (adding) { return; }
                adding = true;
                $wire.addFamilyMember()
                    .then(() => { adding = false; })
                    .catch(() => { adding = false; })
            "
            x-bind:disabled="adding"
            x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
            class="ti-btn ti-btn-sm ti-btn-outline-primary"
        >
            <span x-show="! adding" class="inline-flex items-center">
                <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add More') }}
            </span>
            <span x-show="adding" x-cloak class="inline-flex items-center">
                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding...') }}
            </span>
        </button>
    </div>
</div>
