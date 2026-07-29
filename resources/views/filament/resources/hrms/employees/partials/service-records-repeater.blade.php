@php
    $hasRows = count($this->serviceRecordRows) > 0;
@endphp

<div class="hrms-service-records-field w-full">
    @if($hasRows)
        <div class="space-y-4">
            @foreach($this->serviceRecordRows as $key => $row)
                <div wire:key="service-record-{{ $key }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        <div class="md:col-span-2">
                            <label class="ti-form-label text-xs mb-1">{{ __('Designation') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model.blur="serviceRecordRows.{{ $key }}.sanctionedDesignation"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('e.g. Deputy Director') }}"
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
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('From') }}</label>
                            <input
                                type="text"
                                wire:model.live="serviceRecordRows.{{ $key }}.dateFrom"
                                class="form-control w-full text-sm hrms-flatpickr-date-input"
                                placeholder="dd-mm-yyyy"
                                autocomplete="off"
                                readonly
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('To') }}</label>
                            <input
                                type="text"
                                wire:model.live="serviceRecordRows.{{ $key }}.dateTo"
                                class="form-control w-full text-sm hrms-flatpickr-date-input @error('serviceRecordRows.'.$key.'.dateTo') border-danger @enderror"
                                placeholder="dd-mm-yyyy"
                                autocomplete="off"
                                readonly
                            />
                            @error('serviceRecordRows.'.$key.'.dateTo')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                            @error('serviceRecordRows.'.$key.'.dateFrom')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="flex items-end">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-700 mb-2 cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model.live="serviceRecordRows.{{ $key }}.isCurrent"
                                    class="form-check-input"
                                />
                                <span>{{ __('Current posting') }}</span>
                            </label>
                        </div>
                    </div>
                    <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            wire:click="removeServiceRecord('{{ $key }}')"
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
            <p class="text-sm text-textmuted mb-0">{{ __('No service records added yet.') }}</p>
        </div>
    @endif

    <button
        type="button"
        wire:click="addServiceRecord"
        wire:loading.attr="disabled"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add More') }}
    </button>
</div>
