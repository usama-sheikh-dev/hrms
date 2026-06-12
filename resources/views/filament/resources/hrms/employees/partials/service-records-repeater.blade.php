@php
    $hasRows = count($this->serviceRecordRows) > 0;
@endphp

<div class="hrms-service-records-field w-full">
    @if($hasRows)
        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="ti-custom-table mb-0 w-full min-w-[720px]">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-3 py-2.5 text-start text-sm font-semibold text-slate-700">{{ __('Sanctioned designation') }}</th>
                            <th class="px-3 py-2.5 text-start text-sm font-semibold text-slate-700">{{ __('Working as') }}</th>
                            <th class="px-3 py-2.5 text-start text-sm font-semibold text-slate-700">{{ __('From') }}</th>
                            <th class="px-3 py-2.5 text-start text-sm font-semibold text-slate-700">{{ __('To') }}</th>
                            <th class="px-3 py-2.5 text-center text-sm font-semibold text-slate-700 w-20">{{ __('Current') }}</th>
                            <th class="px-3 py-2.5 text-end text-sm font-semibold text-slate-700 w-14"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->serviceRecordRows as $key => $row)
                            <tr wire:key="service-record-{{ $key }}" class="border-t border-slate-100">
                                <td class="px-3 py-2.5 align-middle">
                                    <input
                                        type="text"
                                        wire:model.blur="serviceRecordRows.{{ $key }}.sanctionedDesignation"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('e.g. Deputy Director') }}"
                                    />
                                    @error('serviceRecordRows.'.$key.'.sanctionedDesignation')
                                        <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </td>
                                <td class="px-3 py-2.5 align-middle">
                                    <input
                                        type="text"
                                        wire:model.blur="serviceRecordRows.{{ $key }}.workingAsDesignation"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('Optional') }}"
                                    />
                                </td>
                                <td class="px-3 py-2.5 align-middle">
                                    <input
                                        type="date"
                                        wire:model.blur="serviceRecordRows.{{ $key }}.dateFrom"
                                        class="form-control w-full text-sm"
                                    />
                                </td>
                                <td class="px-3 py-2.5 align-middle">
                                    <input
                                        type="date"
                                        wire:model.blur="serviceRecordRows.{{ $key }}.dateTo"
                                        class="form-control w-full text-sm"
                                    />
                                    @error('serviceRecordRows.'.$key.'.dateTo')
                                        <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </td>
                                <td class="px-3 py-2.5 align-middle text-center">
                                    <input
                                        type="checkbox"
                                        wire:model.live="serviceRecordRows.{{ $key }}.isCurrent"
                                        class="form-check-input"
                                    />
                                </td>
                                <td class="px-3 py-2.5 align-middle text-end">
                                    <button
                                        type="button"
                                        wire:click="removeServiceRecord('{{ $key }}')"
                                        class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                        title="{{ __('Remove') }}"
                                    >
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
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
