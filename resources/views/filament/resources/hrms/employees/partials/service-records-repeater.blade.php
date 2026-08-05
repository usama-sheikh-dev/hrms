@php
    $hasRows = count($this->serviceRecordRows) > 0;
    $canEditServiceRecords = $canEditServiceRecords ?? true;
@endphp

<div class="hrms-service-records-field w-full">
    @if($hasRows)
        <div class="space-y-4">
            @foreach($this->serviceRecordRows as $key => $row)
                <div wire:key="service-record-{{ $key }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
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
                                wire:model.live="serviceRecordRows.{{ $key }}.dateFrom"
                                class="form-control w-full text-sm hrms-flatpickr-date-input"
                                placeholder="dd-mm-yyyy"
                                autocomplete="off"
                                readonly
                                @disabled(! $canEditServiceRecords)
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
                                @disabled(! $canEditServiceRecords)
                            />
                            @error('serviceRecordRows.'.$key.'.dateTo')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                            @error('serviceRecordRows.'.$key.'.dateFrom')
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
                                    wire:model.live="serviceRecordRows.{{ $key }}.isCurrent"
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
                                wire:click="removeServiceRecord('{{ $key }}')"
                                class="ti-btn ti-btn-sm ti-btn-soft-danger"
                            >
                                <i class="ri-delete-bin-line me-1"></i>{{ __('Remove') }}
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">
                {{ $canEditServiceRecords ? __('No service records added yet.') : __('No service records available.') }}
            </p>
        </div>
    @endif

    @if($canEditServiceRecords)
        <button
            type="button"
            wire:click="addServiceRecord"
            wire:loading.attr="disabled"
            class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
        >
            <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add More') }}
        </button>
    @endif
</div>
