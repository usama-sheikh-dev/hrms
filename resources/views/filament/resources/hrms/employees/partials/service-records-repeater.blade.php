@php
    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $hasRows = count($this->serviceRecordRows ?? []) > 0;
    $canEditServiceRecords = $canEditServiceRecords ?? true;
@endphp

{{-- Nested ad-accordion panels (same pattern as Training): one accordion per service record. --}}
<div
    class="hrms-service-records-field w-full"
    data-service-records-root
    x-data="{
        openKey: '',
        toggle(key) {
            this.openKey = this.openKey === key ? '' : key;
        },
        isOpen(key) {
            return this.openKey === key;
        },
    }"
>
    @if($hasRows)
        <div class="ad-accordion hrms-service-records-accordion space-y-2" data-service-records-list>
            @foreach($this->serviceRecordRows as $key => $row)
                @php
                    $index = $loop->iteration;
                    $designation = trim((string) ($row['sanctionedDesignation'] ?? ''));
                    $workingAs = trim((string) ($row['workingAsDesignation'] ?? ''));
                    $headerTitle = $designation !== ''
                        ? __('Service record :n — :title', ['n' => $index, 'title' => $designation])
                        : __('Service record :n', ['n' => $index]);
                    $isCurrent = (bool) ($row['isCurrent'] ?? false);
                @endphp
                <div
                    wire:key="service-record-{{ $key }}"
                    data-service-record-row
                    data-service-record-row-key="{{ $key }}"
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
                                @if($workingAs !== '')
                                    {{ __('Working as') }}: {{ $workingAs }}
                                @else
                                    {{ $canEditServiceRecords ? __('Expand to edit') : __('Expand to view') }}
                                @endif
                                @if(filled($row['dateFrom'] ?? null) || filled($row['dateTo'] ?? null) || $isCurrent)
                                    · {{ $row['dateFrom'] ?: '—' }} → {{ $isCurrent ? __('Present') : ($row['dateTo'] ?: '—') }}
                                @endif
                                @if($isCurrent)
                                    · {{ __('Current') }}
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
                                    <label class="ti-form-label text-xs mb-1">
                                        {{ __('Designation') }}
                                        @if($canEditServiceRecords)<span class="text-danger">*</span>@endif
                                    </label>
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

                                <div class="{{ $twoCol }}">
                                    <label class="ti-form-label text-xs mb-1">{{ __('Working as') }}</label>
                                    <input
                                        type="text"
                                        wire:model.blur="serviceRecordRows.{{ $key }}.workingAsDesignation"
                                        class="form-control w-full text-sm"
                                        placeholder="{{ __('Optional') }}"
                                        @disabled(! $canEditServiceRecords)
                                    />
                                </div>

                                <div class="{{ $twoCol }}">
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

                                <div class="{{ $twoCol }}">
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

                                <div class="{{ $twoCol }} flex items-end">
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
                                <div class="flex justify-end pt-2 border-t border-slate-100">
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-soft-danger"
                                        title="{{ __('Remove service record') }}"
                                        x-on:click.prevent="
                                            if (removing) { return; }
                                            const rid = 'remove-service-record-{{ $key }}-' + Date.now();
                                            const handler = (e) => {
                                                if (e?.detail?.id !== rid) { return; }
                                                window.removeEventListener('confirmation-modal:result', handler);
                                                if (! e?.detail?.accepted) { return; }
                                                removing = true;
                                                const row = $event.target.closest('[data-service-record-row-key]');
                                                $wire.removeServiceRecord(@js($key))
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
                                                    title: @js(__('Remove service record')),
                                                    message: @js(__('Are you sure you want to remove this service record?')),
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
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div
            data-service-records-empty
            class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center"
        >
            <p class="text-sm text-textmuted mb-0">
                {{ $canEditServiceRecords ? __('No service records added yet. Click “Add More” to start.') : __('No service records available.') }}
            </p>
        </div>
    @endif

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
            x-bind:class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
            class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
        >
            <span x-show="! adding" class="inline-flex items-center">
                <i class="ri-add-line me-1"></i>{{ __('Add More') }}
            </span>
            <span x-show="adding" x-cloak class="inline-flex items-center">
                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>{{ __('Adding…') }}
            </span>
        </button>
    @endif
</div>
