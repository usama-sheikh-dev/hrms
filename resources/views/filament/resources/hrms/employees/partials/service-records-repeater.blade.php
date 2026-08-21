@php
    $hasRows = count($this->serviceRecordRows) > 0;
    $canEditServiceRecords = $canEditServiceRecords ?? true;
@endphp

<div class="hrms-service-records-field w-full" data-service-records-root>
    <div class="space-y-4" data-service-records-list @class(['hidden' => ! $hasRows])>
        @foreach($this->serviceRecordRows as $key => $row)
            <div
                wire:key="service-record-{{ $key }}"
                data-service-record-row
                class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"
                x-data="{ removing: false }"
            >
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    <div class="md:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Designation') }} @if($canEditServiceRecords)<span class="text-danger">*</span>@endif</label>
                        <input
                            type="text"
                            wire:model.blur="serviceRecordRows.{{ $key }}.sanctionedDesignation"
                            class="form-control w-full text-sm"
                            placeholder="{{ __('e.g. Deputy Director') }}"
                            @disabled(! $canEditServiceRecords)
                        />
                        @error('serviceRecordRows.'.$key.'.sanctionedDesignation')
                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Working as') }}</label>
                        <input
                            type="text"
                            wire:model.blur="serviceRecordRows.{{ $key }}.workingAsDesignation"
                            class="form-control w-full text-sm"
                            placeholder="{{ __('Optional') }}"
                            @disabled(! $canEditServiceRecords)
                        />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('From') }}</label>
                        <input
                            type="text"
                            wire:model="serviceRecordRows.{{ $key }}.dateFrom"
                            class="form-control w-full text-sm hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                            @disabled(! $canEditServiceRecords)
                        />
                        @error('serviceRecordRows.'.$key.'.dateFrom')
                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('To') }}</label>
                        <input
                            type="text"
                            wire:model="serviceRecordRows.{{ $key }}.dateTo"
                            class="form-control w-full text-sm hrms-flatpickr-date-input @error('serviceRecordRows.'.$key.'.dateTo') border-danger @enderror"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                            @disabled(! $canEditServiceRecords)
                        />
                        @error('serviceRecordRows.'.$key.'.dateTo')
                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="flex items-end">
                        <label @class([
                            'inline-flex items-center gap-2 text-sm text-slate-700 mb-2',
                            'cursor-pointer' => $canEditServiceRecords,
                            'cursor-default opacity-80' => ! $canEditServiceRecords,
                        ])>
                            <input
                                type="checkbox"
                                wire:model.defer="serviceRecordRows.{{ $key }}.isCurrent"
                                class="form-check-input"
                                @disabled(! $canEditServiceRecords)
                            />
                            <span>{{ __('Current posting') }}</span>
                        </label>
                    </div>
                </div>
                @if($canEditServiceRecords)
                    <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                            x-bind:disabled="removing"
                            x-bind:class="{ 'opacity-70 cursor-wait': removing }"
                            x-on:click="
                                if (removing) { return; }
                                removing = true;
                                $wire.removeServiceRecord(@js($key))
                                    .then(() => {
                                        const row = $el.closest('[data-service-record-row]');
                                        const root = $el.closest('[data-service-records-root]');
                                        row?.remove();
                                        if (root && ! root.querySelector('[data-service-record-row]')) {
                                            root.querySelector('[data-service-records-list]')?.classList.add('hidden');
                                            root.querySelector('[data-service-records-empty]')?.classList.remove('hidden');
                                        }
                                    })
                                    .catch(() => { removing = false; })
                            "
                        >
                            <span x-show="! removing" class="inline-flex items-center">
                                <i class="ri-delete-bin-line me-1"></i>{{ __('Remove') }}
                            </span>
                            <span x-show="removing" x-cloak class="inline-flex items-center">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Removing…') }}
                            </span>
                        </button>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <div
        data-service-records-empty
        @class([
            'rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center',
            'hidden' => $hasRows,
        ])
    >
        <p class="text-sm text-textmuted mb-0">
            {{ $canEditServiceRecords ? __('No service records added yet.') : __('No service records available.') }}
        </p>
    </div>

    @if($canEditServiceRecords)
        <button
            type="button"
            x-data="{ adding: false }"
            x-on:click="
                if (adding) { return; }
                adding = true;
                $wire.addServiceRecord()
                    .then(() => {
                        adding = false;
                        $nextTick(() => window.initHrmsFlatpickrDates?.(document));
                    })
                    .catch(() => { adding = false; })
            "
            x-bind:disabled="adding"
            x-bind:class="{ 'opacity-70 cursor-wait': adding }"
            class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
        >
            <span x-show="! adding" class="inline-flex items-center">
                <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add More') }}
            </span>
            <span x-show="adding" x-cloak class="inline-flex items-center">
                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
            </span>
        </button>
    @endif
</div>
