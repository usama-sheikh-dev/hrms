@php
    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $info = is_array($this->promotionForm['info'] ?? null) ? $this->promotionForm['info'] : [];
    $infoValue = static function (string $key) use ($info): string {
        $value = trim((string) ($info[$key] ?? ''));

        return $value !== '' ? $value : '—';
    };
    $epoch = (int) ($this->promotionFormEpoch ?? 0);
    $blocked = (bool) ($this->promotionFormBlocked ?? false);
    $confirmOpen = (bool) ($this->promotionConfirmOpen ?? false);
    $impact = is_array($this->promotionImpact ?? null) ? $this->promotionImpact : [];
    $designationOptions = $this->promotionDesignationOptions();
    $designationId = (string) ($this->promotionForm['designationId'] ?? '');
    $payScaleGrade = trim((string) ($this->promotionForm['payScaleGrade'] ?? ''));
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Promotion') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

<div
    class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4"
    wire:key="promotion-action-form-{{ $epoch }}"
>
    <div class="col-span-12 rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-700 dark:bg-slate-900/40">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Employee information') }}</p>
        <div class="grid grid-cols-12 gap-x-6 gap-y-3">
            <x-hrms.detail-field :label="__('Employee name')" :value="$infoValue('name')" :empty="'—'" />
            <x-hrms.detail-field :label="__('File Number / Employee ID')" :value="$infoValue('employeeCode')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Employment type')" :value="$infoValue('employmentType')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Current designation')" :value="$infoValue('designation')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Current pay scale (BPS)')" :value="$infoValue('payScale')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Joining date')" :value="$infoValue('joiningDate')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Current posting')" :value="$infoValue('currentOffice')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Posting start date')" :value="$infoValue('postStartDate')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Active charge(s)')" :value="$infoValue('activeCharges')" :empty="'—'" colSpan="full" />
            <x-hrms.detail-field :label="__('Active extension')" :value="$infoValue('activeExtension')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Employee status')" :value="$infoValue('status')" :empty="'—'" />
        </div>
    </div>

    @if($blocked)
        <div class="col-span-12 rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-900">
            {{ $this->promotionFormBlockedMessage ?: __('Promotion cannot be completed for this employee.') }}
        </div>
    @else
        <div class="{{ $twoCol }}">
            <x-reusable-date-picker
                wireModel="promotionForm.promotionDate"
                :label="__('Promotion date')"
                :required="true"
                errorKey="promotionForm.promotionDate"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate="today"
                :reactive="true"
                colSpan="col-span-12"
            />
        </div>

        <div class="{{ $twoCol }}" wire:key="promotion-designation-{{ $epoch }}">
            <x-hrms.form-select-field
                wireModel="promotionForm.designationId"
                :label="__('New designation')"
                :required="true"
                errorKey="promotionForm.designationId"
                colSpan="col-span-12"
                :placeholder="__('Select new designation')"
                :options="$designationOptions"
                :reactive="true"
                :initialValue="$designationId !== '' ? $designationId : null"
            />
            <x-hrms.field-loading-overlay wireTarget="promotionForm.designationId" />
        </div>

        <div class="{{ $twoCol }}" wire:key="promotion-bps-{{ $epoch }}-{{ $designationId }}">
            <label class="ti-form-label mb-1.5 block text-sm font-medium text-slate-700">
                {{ __('Pay scale (BPS)') }}
                <span class="text-danger">*</span>
            </label>
            <input
                type="text"
                class="ti-form-input w-full bg-slate-50 text-slate-700 cursor-not-allowed"
                value="{{ $payScaleGrade !== '' ? $payScaleGrade : __('Select a designation first') }}"
                disabled
                readonly
                aria-readonly="true"
            />
        </div>
    @endif
</div>

@if($confirmOpen && ! $blocked)
    {{-- Teleport to body so overlay matches delete confirmation (full-screen dim + blur). --}}
    <div x-data wire:ignore.self>
        <template x-teleport="body">
            <div
                class="fixed inset-0 z-[99999] flex items-center justify-center p-4"
                wire:key="promotion-confirm-{{ $epoch }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="hrms-promotion-confirm-title"
            >
                <div
                    class="absolute inset-0 bg-black/60 backdrop-blur-sm"
                    @click="$wire.cancelPromotionConfirm()"
                ></div>
                <div class="relative z-[1] w-full max-w-lg rounded-xl border border-slate-200 bg-white shadow-xl">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 id="hrms-promotion-confirm-title" class="text-lg font-semibold text-slate-900 mb-0 inline-flex items-center gap-2">
                            <i class="ri-arrow-up-circle-line text-primary text-xl" aria-hidden="true"></i>
                            {{ __('Confirm promotion') }}
                        </h3>
                    </div>
                    <div class="px-5 py-4 space-y-3 text-sm text-slate-700 max-h-[60vh] overflow-y-auto">
                        <ul class="list-disc ps-5 space-y-1.5 mb-0">
                            <li>
                                {{ __('Change designation') }}:
                                <strong>{{ $impact['oldDesignation'] ?? '—' }}</strong>
                                →
                                <strong>{{ $impact['newDesignation'] ?? '—' }}</strong>
                                ({{ $impact['oldPayScale'] ?? '—' }} → {{ $impact['newPayScale'] ?? '—' }})
                            </li>
                            <li>{{ __('Promotion date') }}: <strong>{{ $impact['promotionDate'] ?? '—' }}</strong></li>
                            @if(! empty($impact['posting']['present']))
                                <li>
                                    {{ __('End current posting') }}:
                                    {{ $impact['posting']['label'] ?? '' }}
                                    ({{ $impact['posting']['start'] ?? '—' }} → {{ $impact['posting']['end'] ?? '—' }})
                                </li>
                            @else
                                <li>{{ __('No current posting to end.') }}</li>
                            @endif
                            @if(! empty($impact['charges']))
                                @foreach($impact['charges'] as $chargeRow)
                                    <li>
                                        {{ __('End charge') }}:
                                        {{ $chargeRow['label'] ?? '' }}
                                        ({{ __('end') }} {{ $chargeRow['end'] ?? '—' }})
                                    </li>
                                @endforeach
                            @else
                                <li>{{ __('No active charges to end.') }}</li>
                            @endif
                            @if(! empty($impact['extension']['present']))
                                <li>
                                    {{ __('End active extension') }}:
                                    {{ $impact['extension']['from'] ?? '—' }} → {{ $impact['extension']['end'] ?? '—' }}
                                </li>
                            @else
                                <li>{{ __('No active extension to end.') }}</li>
                            @endif
                            <li>{{ __('Create an official promotion history record.') }}</li>
                        </ul>
                        <div class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-sky-900 text-sm">
                            {{ $impact['note'] ?? '' }}
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-5 py-3">
                        <button
                            type="button"
                            class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                            @click="$wire.cancelPromotionConfirm()"
                            wire:loading.attr="disabled"
                            wire:target="confirmPromotionAction,cancelPromotionConfirm"
                        >
                            <i class="ri-close-line me-1" aria-hidden="true"></i>{{ __('Cancel') }}
                        </button>
                        <button
                            type="button"
                            class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center"
                            @click="$wire.confirmPromotionAction()"
                            wire:loading.attr="disabled"
                            wire:loading.class="opacity-70 cursor-wait"
                            wire:target="confirmPromotionAction"
                        >
                            <span wire:loading.remove wire:target="confirmPromotionAction" class="inline-flex items-center">
                                <i class="ri-check-line me-1" aria-hidden="true"></i>{{ __('Confirm promotion') }}
                            </span>
                            <span wire:loading wire:target="confirmPromotionAction" class="inline-flex items-center">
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
