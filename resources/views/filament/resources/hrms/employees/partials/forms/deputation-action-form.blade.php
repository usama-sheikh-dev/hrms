@php
    use App\Models\HrmsEmployee;

    $info = is_array($this->deputationForm['info'] ?? null) ? $this->deputationForm['info'] : [];
    $infoValue = static function (string $key) use ($info): string {
        $value = trim((string) ($info[$key] ?? ''));

        return $value !== '' ? $value : '—';
    };
    $createOnly = (bool) ($this->employeeModuleCreateOnly ?? false);
    $viewEmployee = (method_exists($this, 'getRecord') ? $this->getRecord() : null);
    $viewEmployee = $viewEmployee instanceof HrmsEmployee ? $viewEmployee : null;
    $existingCount = 0;
    if ($viewEmployee) {
        $existingCount = $viewEmployee->relationLoaded('deputationOuts')
            ? $viewEmployee->deputationOuts->count()
            : (int) $viewEmployee->deputationOuts()->count();
    }
    $showExistingView = $createOnly && $existingCount > 0 && $viewEmployee;
    $viewEpoch = (int) ($this->deputationFormEpoch ?? ($this->moduleReloadEpoch['deputation'] ?? 0));
@endphp

@if($showExistingView)
    <x-hrms.module-create-only-existing-records
        :show="true"
        :employee="$viewEmployee"
        type="deputation"
        :wire-key="'deputation-existing-view-'.$viewEpoch.'-'.$existingCount"
    />
    <h4 class="text-sm font-semibold text-slate-800 mb-2">{{ __('Add deputation (out)') }}</h4>
@endif

<div
    class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4"
    wire:key="deputation-action-form-{{ (int) ($this->deputationFormEpoch ?? 0) }}"
>
    {{-- Employee context (read-only) — same detail-field format as Charges / Extension. --}}
    <div class="col-span-12 rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-700 dark:bg-slate-900/40">
        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Employee information') }}</p>
        <div class="grid grid-cols-12 gap-x-6 gap-y-3">
            <x-hrms.detail-field :label="__('Parent Office')" :value="$infoValue('parentOffice')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Designation')" :value="$infoValue('designation')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Payscale')" :value="$infoValue('payScale')" :empty="'—'" />
            <x-hrms.detail-field :label="__('Date of Retirement')" :value="$infoValue('dateOfRetirement')" :empty="'—'" />
            <x-hrms.detail-field :label="__('File Number')" :value="$infoValue('fileNumber')" :empty="'—'" />
        </div>
    </div>

    <x-reusable-text-field
        wireModel="deputationForm.borrowingDepartment"
        :label="__('Borrowing department')"
        :required="true"
        errorKey="deputationForm.borrowingDepartment"
        :placeholder="__('Enter borrowing department')"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="deputationForm.payScale"
        :label="__('Pay scale')"
        :required="true"
        errorKey="deputationForm.payScale"
        :placeholder="__('e.g. BPS-17')"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="deputationForm.designation"
        :label="__('Designation')"
        :required="true"
        errorKey="deputationForm.designation"
        :placeholder="__('e.g. Section Officer')"
        :colSpan="$twoCol"
    />
    <div class="{{ $twoCol }}" data-hrms-dep-period>
        <x-hrms.form-select-field
            wireModel="deputationForm.deputationPeriodYears"
            :label="__('Deputation Out Period')"
            :required="true"
            errorKey="deputationForm.deputationPeriodYears"
            colSpan="col-span-12"
            :placeholder="__('Select period')"
            :options="\App\Models\HrmsDeputationOut::periodYearOptions()"
            :reactive="true"
            :initialValue="$this->deputationForm['deputationPeriodYears'] ?? null"
        />
    </div>
    <div class="{{ $twoCol }}" data-hrms-dep-start>
        <x-reusable-date-picker
            wireModel="deputationForm.startDate"
            :label="__('Start Date')"
            :required="true"
            errorKey="deputationForm.startDate"
            placeholder="dd-mm-yyyy"
            maxDate=""
            minDate=""
            :reactive="true"
            colSpan="col-span-12"
        />
    </div>
    {{--
      End Date is disabled (auto from Period + Start Date).
      Under-field loader only when BOTH Period and Start Date are set,
      and again when either changes while both remain set.
    --}}
    <div
        class="{{ $twoCol }}"
        data-hrms-dep-end
        x-data
        x-init="
            const endCol = $el;
            const form = endCol.parentElement;
            if (! form) {
                return;
            }
            const loader = endCol.querySelector('[data-hrms-end-date-loader]');
            const periodCol = form.querySelector('[data-hrms-dep-period]');
            const startCol = form.querySelector('[data-hrms-dep-start]');
            let pending = false;
            const show = () => {
                pending = true;
                if (loader) {
                    loader.style.setProperty('display', 'flex');
                }
            };
            const hide = () => {
                pending = false;
                if (loader) {
                    loader.style.display = 'none';
                }
            };
            const periodValue = () => {
                try {
                    const v = $wire.get('deputationForm.deputationPeriodYears');
                    return v === null || v === undefined ? '' : String(v).trim();
                } catch (e) {
                    return '';
                }
            };
            const startValue = () => {
                try {
                    const v = $wire.get('deputationForm.startDate');
                    return v === null || v === undefined ? '' : String(v).trim();
                } catch (e) {
                    return '';
                }
            };
            const startInputValue = () => {
                const input = startCol
                    ? startCol.querySelector('input.hrms-flatpickr-date-input, input.form-control, input')
                    : null;
                return String(input?.value ?? '').trim();
            };
            // Period chosen: loader only if Start Date already has a value.
            if (periodCol) {
                periodCol.addEventListener('mousedown', (event) => {
                    const li = event.target && event.target.closest
                        ? event.target.closest('li[data-value]')
                        : null;
                    if (! li || ! periodCol.contains(li)) {
                        return;
                    }
                    const nextPeriod = String(li.getAttribute('data-value') ?? '').trim();
                    if (nextPeriod === '') {
                        return;
                    }
                    if (startValue() === '' && startInputValue() === '') {
                        return;
                    }
                    show();
                }, true);
            }
            // Start Date chosen/changed: loader only if Deputation Period already has a value.
            const maybeArmFromStart = () => {
                if (periodValue() === '') {
                    return;
                }
                if (startInputValue() === '') {
                    return;
                }
                show();
            };
            if (startCol) {
                startCol.addEventListener('change', maybeArmFromStart, true);
                startCol.addEventListener('input', maybeArmFromStart, true);
            }
            if (window.Livewire && typeof Livewire.hook === 'function') {
                Livewire.hook('request', ({ succeed, fail }) => {
                    if (! pending) {
                        return;
                    }
                    succeed(hide);
                    fail(hide);
                });
            }
        "
    >
        <label class="ti-form-label mb-2 block">
            {{ __('End Date') }} <span class="text-danger">*</span>
        </label>
        <input
            type="text"
            wire:key="deputation-end-date-{{ (string) ($this->deputationForm['endDate'] ?? '') }}"
            value="{{ $this->deputationForm['endDate'] ?? '' }}"
            class="form-control w-full bg-light cursor-default @error('deputationForm.endDate') border-danger @enderror"
            readonly
            tabindex="-1"
            placeholder="dd-mm-yyyy"
        />
        <div
            data-hrms-end-date-loader
            class="items-center gap-2 mt-2 text-sm text-primary"
            style="display: none;"
            role="status"
            aria-live="polite"
        >
            <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
            <span>{{ __('Loading…') }}</span>
        </div>
        @error('deputationForm.endDate')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
</div>
