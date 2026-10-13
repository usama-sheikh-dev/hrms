@php
    $qualificationValue = $this->educationForm['qualificationId'] ?? null;
    // Prefer cached options from initializeEducationForm — avoid DB on every remorph.
    $qualificationOptions = $this->qualificationOptions ?: [];
    $epoch = (int) ($this->educationFormEpoch ?? 0);
    $inline = $inline ?? false;
    $specializationRows = $this->educationSpecializationRows ?? [];
    $technicalRows = $this->educationTechnicalQualificationRows ?? [];
@endphp

@unless($inline)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Education') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4" wire:key="education-form-{{ $epoch }}">
    <div class="{{ $twoCol }}" wire:key="education-qualification-{{ $epoch }}" wire:ignore>
        <x-hrms.form-select-field
            wireModel="educationForm.qualificationId"
            :label="__('Highest Qualification')"
            errorKey="educationForm.qualificationId"
            colSpan=""
            :required="true"
            :options="$qualificationOptions"
            :reactive="true"
            :initialValue="$qualificationValue"
        />
    </div>
    <x-reusable-text-field
        wireModel="educationForm.degreeName"
        :label="__('Name of Degree')"
        errorKey="educationForm.degreeName"
        :required="true"
        :placeholder="__('e.g. BS Computer Science')"
        :colSpan="$twoCol"
        modelModifier="blur"
    />

    <div class="{{ $twoCol }} space-y-2">
        <label class="ti-form-label text-xs mb-0 block">{{ __('Specialization') }}</label>
        <div class="space-y-2">
            @foreach($specializationRows as $rowKey => $row)
                <div
                    class="flex flex-row gap-2 items-center"
                    wire:key="education-specialization-{{ $epoch }}-{{ $rowKey }}"
                >
                    <div class="min-w-0 flex-1">
                        <input
                            type="text"
                            wire:model.blur="educationSpecializationRows.{{ $rowKey }}.name"
                            class="form-control w-full text-sm"
                            placeholder="{{ __('Field of specialization') }}"
                        />
                        @error('educationSpecializationRows.'.$rowKey.'.name')
                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="inline-flex w-9 h-[2.5rem] shrink-0 items-center justify-center">
                        <button
                            type="button"
                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                            title="{{ __('Remove') }}"
                            aria-label="{{ __('Remove specialization') }}"
                            x-data="{ removing: false }"
                            x-on:click.prevent="
                                if (removing) { return; }
                                const rid = 'remove-edu-spec-{{ $rowKey }}-' + Date.now();
                                const handler = (e) => {
                                    if (e?.detail?.id !== rid) { return; }
                                    window.removeEventListener('confirmation-modal:result', handler);
                                    if (! e?.detail?.accepted) { return; }
                                    removing = true;
                                    $wire.removeEducationSpecializationRow(@js($rowKey))
                                        .then(() => {
                                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                            removing = false;
                                        })
                                        .catch(() => {
                                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                            removing = false;
                                        });
                                };
                                window.addEventListener('confirmation-modal:result', handler);
                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
                                    detail: {
                                        id: rid,
                                        title: @js(__('Remove specialization')),
                                        message: @js(__('Are you sure you want to remove this specialization?')),
                                        acceptText: @js(__('Remove')),
                                        cancelText: @js(__('Cancel')),
                                        variant: 'danger',
                                    },
                                }));
                            "
                            x-bind:disabled="removing"
                            x-bind:class="{ 'opacity-70 cursor-wait': removing }"
                        >
                            <span x-show="! removing" class="inline-flex items-center justify-center">
                                <i class="ri-delete-bin-line"></i>
                            </span>
                            <span x-show="removing" x-cloak class="inline-flex items-center justify-center">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin" aria-hidden="true"></i>
                            </span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
        <button
            type="button"
            class="ti-btn ti-btn-sm ti-btn-outline-primary"
            x-data="{ adding: false }"
            x-on:click="
                if (adding) { return; }
                adding = true;
                $wire.addEducationSpecializationRow()
                    .then(() => { adding = false; })
                    .catch(() => { adding = false; })
            "
            x-bind:disabled="adding"
            x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
            x-bind:aria-busy="adding ? 'true' : 'false'"
        >
            <span x-show="! adding" class="inline-flex items-center">
                <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add More') }}
            </span>
            <span x-show="adding" x-cloak class="inline-flex items-center">
                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
            </span>
        </button>
    </div>

    <div class="{{ $twoCol }} space-y-2">
        <label class="ti-form-label text-xs mb-0 block">{{ __('Technical Qualification / Courses (If any)') }}</label>
        <div class="space-y-2">
            @foreach($technicalRows as $rowKey => $row)
                <div
                    class="flex flex-row gap-2 items-center"
                    wire:key="education-technical-{{ $epoch }}-{{ $rowKey }}"
                >
                    <div class="min-w-0 flex-1">
                        <input
                            type="text"
                            wire:model.blur="educationTechnicalQualificationRows.{{ $rowKey }}.name"
                            class="form-control w-full text-sm"
                            placeholder="{{ __('Technical qualification or course') }}"
                        />
                        @error('educationTechnicalQualificationRows.'.$rowKey.'.name')
                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="inline-flex w-9 h-[2.5rem] shrink-0 items-center justify-center">
                        <button
                            type="button"
                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                            title="{{ __('Remove') }}"
                            aria-label="{{ __('Remove technical qualification') }}"
                            x-data="{ removing: false }"
                            x-on:click.prevent="
                                if (removing) { return; }
                                const rid = 'remove-edu-tech-{{ $rowKey }}-' + Date.now();
                                const handler = (e) => {
                                    if (e?.detail?.id !== rid) { return; }
                                    window.removeEventListener('confirmation-modal:result', handler);
                                    if (! e?.detail?.accepted) { return; }
                                    removing = true;
                                    $wire.removeEducationTechnicalQualificationRow(@js($rowKey))
                                        .then(() => {
                                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                            removing = false;
                                        })
                                        .catch(() => {
                                            window.dispatchEvent(new CustomEvent('confirmation-modal:done', { detail: { id: rid } }));
                                            removing = false;
                                        });
                                };
                                window.addEventListener('confirmation-modal:result', handler);
                                window.dispatchEvent(new CustomEvent('confirmation-modal:open', {
                                    detail: {
                                        id: rid,
                                        title: @js(__('Remove technical qualification')),
                                        message: @js(__('Are you sure you want to remove this technical qualification / course?')),
                                        acceptText: @js(__('Remove')),
                                        cancelText: @js(__('Cancel')),
                                        variant: 'danger',
                                    },
                                }));
                            "
                            x-bind:disabled="removing"
                            x-bind:class="{ 'opacity-70 cursor-wait': removing }"
                        >
                            <span x-show="! removing" class="inline-flex items-center justify-center">
                                <i class="ri-delete-bin-line"></i>
                            </span>
                            <span x-show="removing" x-cloak class="inline-flex items-center justify-center">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin" aria-hidden="true"></i>
                            </span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
        <button
            type="button"
            class="ti-btn ti-btn-sm ti-btn-outline-primary"
            x-data="{ adding: false }"
            x-on:click="
                if (adding) { return; }
                adding = true;
                $wire.addEducationTechnicalQualificationRow()
                    .then(() => { adding = false; })
                    .catch(() => { adding = false; })
            "
            x-bind:disabled="adding"
            x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
            x-bind:aria-busy="adding ? 'true' : 'false'"
        >
            <span x-show="! adding" class="inline-flex items-center">
                <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add More') }}
            </span>
            <span x-show="adding" x-cloak class="inline-flex items-center">
                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
            </span>
        </button>
    </div>
</div>

@unless($suppressInlineSave ?? false)
    <div class="flex justify-end gap-2">
        @unless($inline)
            <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
        @endunless
        <x-reusable-livewire-save-button
            wireTarget="saveEducationAction"
            :text="__('Save record')"
            :loadingText="__('Saving...')"
            icon="ri-save-line"
        />
    </div>
@endunless
