@php
    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $info = is_array($this->timeScaleForm['info'] ?? null) ? $this->timeScaleForm['info'] : [];
    $infoValue = static function (string $key) use ($info): string {
        $value = trim((string) ($info[$key] ?? ''));

        return $value !== '' ? $value : '—';
    };
    $epoch = (int) ($this->timeScaleFormEpoch ?? 0);
    $blocked = (bool) ($this->timeScaleFormBlocked ?? false);
    $confirmOpen = (bool) ($this->timeScaleConfirmOpen ?? false);
    $impact = is_array($this->timeScaleImpact ?? null) ? $this->timeScaleImpact : [];
    $newPayScaleGrade = trim((string) ($this->timeScaleForm['newPayScaleGrade'] ?? ''));
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Time Scale') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

<div
    class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4"
    wire:key="time-scale-action-form-{{ $epoch }}"
>
    <div class="col-span-12 rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-700 dark:bg-slate-900/40">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Employee information') }}</p>
        <div class="grid grid-cols-12 gap-x-6 gap-y-3">
            <x-hrms.detail-field :label="__('Employee name')" :value="$infoValue('name')" :empty="'—'" />
            <x-hrms.detail-field :label="__('File Number / Employee ID')" :value="$infoValue('employeeCode')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Employment type')" :value="$infoValue('employmentType')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Current designation')" :value="$infoValue('designation')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Designation pay scale (BPS)')" :value="$infoValue('designationPayScale')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Current Time Scale (BPS)')" :value="$infoValue('timeScalePayScale')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Effective pay scale (BPS)')" :value="$infoValue('effectivePayScale')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Joining date')" :value="$infoValue('joiningDate')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Current posting')" :value="$infoValue('currentOffice')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Posting start date')" :value="$infoValue('postStartDate')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Employee status')" :value="$infoValue('status')" :empty="'—'" />
        </div>
    </div>

    @if($blocked)
        <div class="col-span-12 rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-900">
            {{ $this->timeScaleFormBlockedMessage ?: __('Time Scale cannot be granted for this employee.') }}
        </div>
    @else
        <div class="{{ $twoCol }}">
            <x-reusable-date-picker
                wireModel="timeScaleForm.effectiveDate"
                :label="__('Effective date')"
                :required="true"
                errorKey="timeScaleForm.effectiveDate"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate="today"
                :reactive="true"
                colSpan="col-span-12"
            />
        </div>

        <div class="{{ $twoCol }}">
            <label class="ti-form-label mb-1.5 block text-sm font-medium text-slate-700">
                {{ __('Granted Time Scale (BPS)') }}
                <span class="text-danger">*</span>
            </label>
            <input
                type="text"
                class="ti-form-input w-full bg-slate-50 text-slate-700 cursor-not-allowed"
                value="{{ $newPayScaleGrade !== '' ? $newPayScaleGrade : '—' }}"
                disabled
                readonly
                aria-readonly="true"
            />
            @error('timeScaleForm.newPayScaleGrade')
                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="col-span-12">
            <label class="ti-form-label mb-1.5 block text-sm font-medium text-slate-700" for="timeScaleForm.remarks">
                {{ __('Remarks') }}
            </label>
            <textarea
                id="timeScaleForm.remarks"
                class="ti-form-input w-full min-h-[5rem] @error('timeScaleForm.remarks') border-danger @enderror"
                wire:model.defer="timeScaleForm.remarks"
                maxlength="2000"
                placeholder="{{ __('Optional') }}"
            ></textarea>
            @error('timeScaleForm.remarks')
                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
            @enderror
        </div>
    @endif
</div>

@if($confirmOpen && ! $blocked)
    <div x-data wire:ignore.self>
        <template x-teleport="body">
            <div
                class="fixed inset-0 z-[99999] flex items-center justify-center p-4"
                wire:key="time-scale-confirm-{{ $epoch }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="hrms-time-scale-confirm-title"
            >
                <div
                    class="absolute inset-0 bg-black/60 backdrop-blur-sm"
                    @click="$wire.cancelTimeScaleConfirm()"
                ></div>
                <div class="relative z-[1] w-full max-w-lg rounded-xl border border-slate-200 bg-white shadow-xl">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 id="hrms-time-scale-confirm-title" class="text-lg font-semibold text-slate-900 mb-0 inline-flex items-center gap-2">
                            <i class="ri-funds-line text-primary text-xl" aria-hidden="true"></i>
                            {{ __('Confirm Time Scale') }}
                        </h3>
                    </div>
                    <div class="px-5 py-4 space-y-3 text-sm text-slate-700 max-h-[60vh] overflow-y-auto">
                        <ul class="list-disc ps-5 space-y-1.5 mb-0">
                            <li>
                                {{ __('Grant Time Scale BPS') }}:
                                <strong>{{ $impact['oldPayScale'] ?? '—' }}</strong>
                                →
                                <strong>{{ $impact['newPayScale'] ?? '—' }}</strong>
                            </li>
                            <li>{{ __('Effective date') }}: <strong>{{ $impact['effectiveDate'] ?? '—' }}</strong></li>
                            <li>{{ __('Designation (unchanged)') }}: <strong>{{ $impact['designation'] ?? '—' }}</strong></li>
                            <li>{{ __('Create an official Time Scale history record.') }}</li>
                        </ul>
                        <div class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-sky-900 text-sm">
                            {{ $impact['note'] ?? '' }}
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-3">
                        <button
                            type="button"
                            class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                            @click="$wire.cancelTimeScaleConfirm()"
                            wire:loading.attr="disabled"
                            wire:target="confirmTimeScaleAction,cancelTimeScaleConfirm"
                        >
                            <i class="ri-close-line me-1" aria-hidden="true"></i>{{ __('Cancel') }}
                        </button>
                        <button
                            type="button"
                            class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center"
                            @click="$wire.confirmTimeScaleAction()"
                            wire:loading.attr="disabled"
                            wire:loading.class="opacity-70 cursor-wait"
                            wire:target="confirmTimeScaleAction"
                        >
                            <span wire:loading.remove wire:target="confirmTimeScaleAction" class="inline-flex items-center">
                                <i class="ri-check-line me-1" aria-hidden="true"></i>{{ __('Confirm Time Scale') }}
                            </span>
                            <span wire:loading wire:target="confirmTimeScaleAction" class="inline-flex items-center">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin me-1" aria-hidden="true"></i>
                                {{ __('Saving...') }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endif
