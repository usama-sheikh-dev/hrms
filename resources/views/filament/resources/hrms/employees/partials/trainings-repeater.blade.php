@php
    use App\Models\HrmsEmployeeTraining;

    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $hasRows = count($this->trainingRows ?? []) > 0;
    $locationOptions = HrmsEmployeeTraining::locationTypeOptions();
    $inline = (bool) ($inline ?? false);
    $suppressInlineSave = (bool) ($suppressInlineSave ?? false);
@endphp

{{-- Nested ad-accordion panels (registration_sys application-details style): one accordion per training. --}}
<div
    class="hrms-trainings-field w-full"
    x-data="{
        openKey: @js($hasRows ? (string) array_key_first($this->trainingRows) : ''),
        toggle(key) {
            this.openKey = this.openKey === key ? '' : key;
        },
        isOpen(key) {
            return this.openKey === key;
        },
    }"
>
    @if($hasRows)
        <div class="ad-accordion hrms-trainings-accordion space-y-2">
            @foreach($this->trainingRows as $key => $row)
                @php
                    $index = $loop->iteration;
                    $title = trim((string) ($row['title'] ?? ''));
                    $headerTitle = $title !== ''
                        ? __('Training :n — :title', ['n' => $index, 'title' => $title])
                        : __('Training :n', ['n' => $index]);
                @endphp
                <div
                    wire:key="training-row-{{ $key }}"
                    data-training-row-key="{{ $key }}"
                    class="ad-step hover:shadow-md transition-shadow duration-200 rounded-lg border border-slate-200 bg-white overflow-hidden"
                    :class="isOpen(@js($key)) ? 'is-open' : ''"
                    x-data="{ removing: false }"
                >
                    <button
                        type="button"
                        class="ad-step-head w-full flex items-center gap-3 px-4 py-3 text-start hover:bg-slate-50/80 transition-colors"
                        @click="toggle(@js($key))"
                        :aria-expanded="isOpen(@js($key))"
                    >
                        <div class="ad-step-num inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-sm font-semibold">
                            {{ $index }}
                        </div>
                        <div class="ad-step-title-wrap min-w-0 flex-1">
                            <div class="ad-step-title text-sm font-semibold text-slate-900 truncate">{{ $headerTitle }}</div>
                            <div class="ad-step-sub text-xs text-slate-500 mt-0.5">
                                @if(filled($row['locationType'] ?? null))
                                    {{ HrmsEmployeeTraining::locationTypeOptions()[$row['locationType']] ?? $row['locationType'] }}
                                @else
                                    {{ __('Expand to edit') }}
                                @endif
                                @if(filled($row['dateFrom'] ?? null) || filled($row['dateTo'] ?? null))
                                    · {{ $row['dateFrom'] ?: '—' }} → {{ $row['dateTo'] ?: '—' }}
                                @endif
                            </div>
                        </div>
                        <svg
                            class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            :class="isOpen(@js($key)) ? 'rotate-180' : ''"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <div x-show="isOpen(@js($key))" x-cloak class="ad-step-panel border-t border-slate-100">
                        <div class="ad-step-body-inner p-4 space-y-3">
                            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                <div class="{{ $twoCol }} xl:col-span-12 lg:col-span-12 md:col-span-12">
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

                                <div class="{{ $twoCol }}">
                                    <x-hrms.form-select-field
                                        wireModel="trainingRows.{{ $key }}.locationType"
                                        :label="__('Location Type')"
                                        colSpan="col-span-12"
                                        :placeholder="__('Select options')"
                                        :options="$locationOptions"
                                    />
                                    @error('trainingRows.'.$key.'.locationType')
                                        <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="{{ $twoCol }}">
                                    <label class="ti-form-label text-xs mb-1">{{ __('Organized by') }}</label>
                                    <input
                                        type="text"
                                        wire:model.blur="trainingRows.{{ $key }}.organizedBy"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('Organizing body') }}"
                                    />
                                </div>

                                <div class="{{ $twoCol }}">
                                    <label class="ti-form-label text-xs mb-1">{{ __('Country / City Name') }}</label>
                                    <input
                                        type="text"
                                        wire:model.blur="trainingRows.{{ $key }}.countryCity"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('Country or city') }}"
                                    />
                                </div>

                                <div class="{{ $twoCol }}">
                                    <label class="ti-form-label text-xs mb-1">{{ __('From') }}</label>
                                    <input
                                        type="text"
                                        wire:model="trainingRows.{{ $key }}.dateFrom"
                                        class="form-control w-full text-sm hrms-flatpickr-date-input"
                                        placeholder="dd-mm-yyyy"
                                        autocomplete="off"
                                        readonly
                                    />
                                </div>

                                <div class="{{ $twoCol }}">
                                    <label class="ti-form-label text-xs mb-1">{{ __('To') }}</label>
                                    <input
                                        type="text"
                                        wire:model="trainingRows.{{ $key }}.dateTo"
                                        class="form-control w-full text-sm hrms-flatpickr-date-input @error('trainingRows.'.$key.'.dateTo') border-danger @enderror"
                                        placeholder="dd-mm-yyyy"
                                        autocomplete="off"
                                        readonly
                                    />
                                    @error('trainingRows.'.$key.'.dateTo')
                                        <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    class="ti-btn ti-btn-sm ti-btn-soft-danger"
                                    title="{{ __('Remove training') }}"
                                    x-on:click.prevent="
                                        if (removing) { return; }
                                        const rid = 'remove-training-{{ $key }}-' + Date.now();
                                        const handler = (e) => {
                                            if (e?.detail?.id !== rid) { return; }
                                            window.removeEventListener('confirmation-modal:result', handler);
                                            if (! e?.detail?.accepted) { return; }
                                            removing = true;
                                            const row = $event.target.closest('[data-training-row-key]');
                                            $wire.removeTrainingRow(@js($key))
                                                .then(() => {
                                                    row?.remove();
                                                    if (openKey === @js($key)) { openKey = ''; }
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
                                                title: @js(__('Remove training')),
                                                message: @js(__('Are you sure you want to remove this training?')),
                                                acceptText: @js(__('Remove')),
                                                cancelText: @js(__('Cancel')),
                                                variant: 'danger',
                                            },
                                        }));
                                    "
                                    x-bind:disabled="removing"
                                    x-bind:class="{ 'opacity-70 cursor-wait': removing }"
                                >
                                    <span x-show="! removing" class="inline-flex items-center">
                                        <i class="ri-delete-bin-line me-1"></i>{{ __('Remove') }}
                                    </span>
                                    <span x-show="removing" x-cloak class="inline-flex items-center">
                                        <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Removing…') }}
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">{{ __('No trainings yet. Click “Add training” to start.') }}</p>
        </div>
    @endif

    <button
        type="button"
        x-data="{ adding: false }"
        x-on:click="
            if (adding) { return; }
            adding = true;
            $wire.addTrainingRow()
                .then(() => { adding = false; })
                .catch(() => { adding = false; })
        "
        x-bind:disabled="adding"
        x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <span x-show="! adding" class="inline-flex items-center">
            <i class="ri-add-line me-1"></i>{{ __('Add training') }}
        </span>
        <span x-show="adding" x-cloak class="inline-flex items-center">
            <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
        </span>
    </button>

    @unless($suppressInlineSave)
        <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-slate-100">
            @unless($inline)
                <button
                    type="button"
                    class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                    wire:click="closeEmployeeActionModal"
                >
                    <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                </button>
            @endunless
            <x-reusable-livewire-save-button
                wireTarget="saveTrainingAction"
                :text="__('Save record')"
                :loadingText="__('Saving...')"
                icon="ri-save-line"
            />
        </div>
    @endunless
</div>
