@props([
    'wireModel' => 'calendarMonth',
    'label' => 'Month',
    'maxMonth' => null,
])

@php
    $inputId = 'hrms-month-'.str_replace(['.', '[', ']'], '-', $wireModel);
    $maxMonthYm = filled($maxMonth) ? (string) $maxMonth : now()->format('Y-m');
    $initialValue = '';
    if (isset($this) && is_object($this) && isset($this->{$wireModel})) {
        $initialValue = (string) $this->{$wireModel};
    }
@endphp

{{-- Ensure factory exists even if page forgot <x-hrms.list-filter-month-init /> --}}
<x-hrms.list-filter-month-init />

<div
    wire:key="hrms-month-filter-{{ $wireModel }}-{{ $initialValue !== '' ? $initialValue : 'empty' }}"
    class="hrms-list-filter-month shrink-0 w-[11rem] min-w-[10.5rem] max-w-[12rem] relative"
    wire:ignore.self
    x-data="typeof hrmsMonthPicker === 'function' ? hrmsMonthPicker({
        wireModel: @js($wireModel),
        maxMonth: @js($maxMonthYm),
        initialValue: @js($initialValue),
    }) : { open: false, displayLabel: @js(__('Select month')), toggle() {}, }"
    @keydown.escape.window="open = false"
>
    <label class="sr-only" for="{{ $inputId }}">{{ $label }}</label>

    <button
        type="button"
        id="{{ $inputId }}"
        class="form-control hrms-list-filter-control hrms-month-picker-trigger w-full text-start flex items-center justify-between gap-2"
        title="{{ $label }}"
        @click="toggle()"
        :aria-expanded="open.toString()"
        aria-haspopup="dialog"
    >
        <span class="truncate" x-text="displayLabel">{{ __('Select month') }}</span>
        <i class="ti ti-calendar text-slate-400 text-base shrink-0" aria-hidden="true"></i>
    </button>

    <div
        x-show="open"
        x-transition.opacity.duration.150ms
        @click.outside="open = false"
        class="hrms-month-picker-panel absolute left-0 top-[calc(100%+0.35rem)] z-[99998] w-[16.5rem] rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden"
        role="dialog"
        aria-label="{{ __('Select month') }}"
        style="display: none;"
    >
        <div class="flex items-center justify-between gap-2 px-3 py-2.5 border-b border-slate-100 bg-slate-50/80">
            <button
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 transition-colors"
                @click="shiftYear(-1)"
                :disabled="! canGoPrevYear"
                :class="{ 'opacity-40 cursor-not-allowed': ! canGoPrevYear }"
                title="{{ __('Previous year') }}"
            >
                <i class="ti ti-chevron-left text-lg" aria-hidden="true"></i>
            </button>
            <div class="text-sm font-semibold text-slate-800 tabular-nums" x-text="viewYear"></div>
            <button
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-600 hover:bg-white hover:text-slate-900 transition-colors"
                @click="shiftYear(1)"
                :disabled="! canGoNextYear"
                :class="{ 'opacity-40 cursor-not-allowed': ! canGoNextYear }"
                title="{{ __('Next year') }}"
            >
                <i class="ti ti-chevron-right text-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="grid grid-cols-3 gap-1.5 p-3">
            <template x-for="month in months" :key="month.num">
                <button
                    type="button"
                    class="h-9 rounded-lg text-sm font-medium transition-colors"
                    :class="monthButtonClass(month)"
                    :disabled="month.disabled"
                    @click="selectMonth(month.num)"
                    x-text="month.label"
                ></button>
            </template>
        </div>

        <div class="flex items-center justify-between gap-2 px-3 py-2 border-t border-slate-100 bg-slate-50/50">
            <button
                type="button"
                class="text-xs font-medium text-slate-500 hover:text-slate-800 transition-colors"
                @click="clear()"
            >{{ __('Clear') }}</button>
            <button
                type="button"
                class="text-xs font-semibold text-primary hover:text-primary/80 transition-colors"
                @click="selectThisMonth()"
            >{{ __('This month') }}</button>
        </div>
    </div>
</div>
