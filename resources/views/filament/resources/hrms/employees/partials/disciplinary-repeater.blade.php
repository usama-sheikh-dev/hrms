@php
    use App\Support\HrmsDisciplinaryPenalties;

    $hasRows = count($this->disciplinaryRows) > 0;
    $typeOptions = HrmsDisciplinaryPenalties::typeOptions();
@endphp

<div class="hrms-disciplinary-field w-full">
    @if($hasRows)
        <div class="space-y-4">
            @foreach($this->disciplinaryRows as $key => $row)
                @php
                    $penaltyOptions = HrmsDisciplinaryPenalties::penaltyOptions($row['penaltyType'] ?? null);
                @endphp
                <div wire:key="disciplinary-row-{{ $key }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        <x-hrms.form-select-field
                            wireModel="disciplinaryRows.{{ $key }}.penaltyType"
                            :label="__('Type of Penalty')"
                            :required="true"
                            :errorKey="'disciplinaryRows.'.$key.'.penaltyType'"
                            colSpan="col-span-12"
                            :options="$typeOptions"
                        />
                        <div wire:key="disciplinary-row-{{ $key }}-penalty-{{ md5((string) ($row['penaltyType'] ?? '')) }}" class="col-span-12">
                            <x-hrms.form-select-field
                                wireModel="disciplinaryRows.{{ $key }}.penalty"
                                :label="__('Penalty')"
                                :required="true"
                                :errorKey="'disciplinaryRows.'.$key.'.penalty'"
                                colSpan="col-span-12"
                                :options="$penaltyOptions"
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Date of Penalty') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model.live="disciplinaryRows.{{ $key }}.dateOfPenalty"
                                class="form-control w-full text-sm hrms-flatpickr-date-input"
                                placeholder="dd-mm-yyyy"
                                autocomplete="off"
                                readonly
                            />
                            @error('disciplinaryRows.'.$key.'.dateOfPenalty')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="md:col-span-2 xl:col-span-3">
                            <label class="ti-form-label text-xs mb-1">{{ __('Authority') }}</label>
                            <input
                                type="text"
                                wire:model.blur="disciplinaryRows.{{ $key }}.authority"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('Authority that imposed the penalty') }}"
                            />
                        </div>
                    </div>
                    <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            wire:click="removeDisciplinaryRow('{{ $key }}')"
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
            <p class="text-sm text-textmuted mb-0">{{ __('No disciplinary proceedings added.') }}</p>
        </div>
    @endif

    <button
        type="button"
        x-data="{ adding: false }"
        x-on:click="
            if (adding) { return; }
            adding = true;
            $wire.addDisciplinaryRow()
                .then(() => { adding = false; })
                .catch(() => { adding = false; })
        "
        x-bind:disabled="adding"
        x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <span x-show="! adding" class="inline-flex items-center">
            <i class="ri-add-line me-1"></i>{{ __('Add disciplinary proceeding') }}
        </span>
        <span x-show="adding" x-cloak class="inline-flex items-center">
            <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
        </span>
    </button>
</div>
