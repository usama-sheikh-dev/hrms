@php
    $mode = $this->extensionForm['mode'] ?? 'unsupported';
    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isInline = (bool) ($inline ?? false);
    $suppressInlineSave = (bool) ($suppressInlineSave ?? false);
    $info = is_array($this->extensionForm['info'] ?? null) ? $this->extensionForm['info'] : [];
    $infoValue = static function (string $key) use ($info): string {
        $value = trim((string) ($info[$key] ?? ''));

        return $value !== '' ? $value : '—';
    };
@endphp

@unless($isInline)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Extension') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

@if($mode === 'unsupported')
    <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-800 mb-4">
        {{ __('Extension is not applicable for :type.', ['type' => ($this->extensionForm['employeeTypeName'] ?? null) ?: __('this employment type')]) }}
    </div>
    <div class="flex justify-end">
        @unless($isInline)
            <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
        @endunless
    </div>
@else
    <div
        class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4"
        wire:key="extension-action-form-{{ (string) ($this->extensionForm['employeeTypeName'] ?? '') }}-{{ (string) ($this->extensionForm['startDate'] ?? '') }}"
    >
        <div class="col-span-12 rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-700 dark:bg-slate-900/40">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Initial Appointment') }}</p>
            <div class="grid grid-cols-12 gap-x-6 gap-y-2 text-sm">
                <div class="{{ $twoCol }}">
                    <span class="block text-xs text-slate-500">{{ __('Start Date') }}</span>
                    <span class="font-medium text-slate-800 dark:text-slate-100">{{ $infoValue('startDate') }}</span>
                </div>
                <div class="{{ $twoCol }}">
                    <span class="block text-xs text-slate-500">{{ __('End Date') }}</span>
                    <span class="font-medium text-slate-800 dark:text-slate-100">{{ $infoValue('endDate') }}</span>
                </div>
                <div class="{{ $twoCol }}">
                    <span class="block text-xs text-slate-500">{{ __('Duration') }}</span>
                    <span class="font-medium text-slate-800 dark:text-slate-100">{{ $infoValue('duration') }}</span>
                </div>
            </div>
        </div>

        <x-reusable-date-picker
            wireModel="extensionForm.startDate"
            :label="__('Start Date')"
            :required="true"
            errorKey="extensionForm.startDate"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            :colSpan="$twoCol"
        />
        <x-reusable-date-picker
            wireModel="extensionForm.endDate"
            :label="__('End Date')"
            :required="true"
            errorKey="extensionForm.endDate"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            minDateWireModel="extensionForm.startDate"
            :reactive="true"
            :colSpan="$twoCol"
        />
        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-2 block">{{ __('Duration') }}</label>
            <input
                type="text"
                wire:key="extension-duration-{{ (string) ($this->extensionForm['duration'] ?? '') }}"
                value="{{ $this->extensionForm['duration'] ?? '' }}"
                class="form-control w-full bg-light cursor-default"
                readonly
                tabindex="-1"
                placeholder="{{ __('Auto from Start Date and End Date') }}"
            />
        </div>
    </div>

    @unless($suppressInlineSave)
        <div class="flex justify-end gap-2">
            @unless($isInline)
                <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
            @endunless
            <button
                type="button"
                class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center hrms-lw-save-btn"
                wire:click="saveExtensionAction"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-70 cursor-wait is-saving"
                wire:target="saveExtensionAction"
            >
                <span class="hrms-lw-save-btn__idle">{{ __('Save record') }}</span>
                <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
                    {{ __('Saving...') }}
                </span>
            </button>
        </div>
    @endunless
@endif
