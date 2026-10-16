@props([
    'wireModel' => '', // Wire model binding (e.g., 'data.date_field')
    'alpineModel' => null, // Alpine model expression for Alpine-only forms (e.g., 'data.account_opening_date')
    'alpineName' => null, // Alpine name expression (e.g., `'account_opening_date'`)
    'name' => null, // HTML name attribute (for form submission)
    'label' => '',
    'labelClass' => 'ti-form-label',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.date_field')
    'placeholder' => 'dd-mm-yyyy',
    'maxDate' => 'today', // 'today', date string, or null to allow all future dates
    'minDate' => null, // 'today', date string, or null
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 col-span-12',
    'id' => null, // Custom ID (auto-generated if not provided)
    'onChange' => null, // Optional callback function name (unused; kept for call-site compat)
    'infoText' => null, // Optional help text for info icon tooltip
    'wireLive' => false, // When true, sync to Livewire immediately (for filter/report pages)
    'reactive' => false, // Alias of wireLive (HRMS call sites); either enables live sync
    'minDateWireModel' => null, // Livewire property to use as dynamic minDate (e.g. dateFrom for dateTo)
])

@php
    $fieldId = $id ?? 'date_' . md5($wireModel . ($name ?? ''));
    $fieldName = $name ?? str_replace('data.', '', $wireModel);
    $wireLive = $wireLive || $reactive;
    $resolvedErrorKey = $errorKey ?? $wireModel;

    $shouldSetMaxDate = ($maxDate !== null && $maxDate !== '' && $maxDate !== 'null');
    $shouldSetMinDate = ($minDate !== null && $minDate !== '' && $minDate !== 'null');

    // Seed value in HTML so Flatpickr init (often before Livewire hydrates) shows the
    // current Livewire date — otherwise required dates look empty while Missing skips them.
    $seededValue = '';
    if (filled($wireModel)) {
        $raw = data_get($this ?? null, $wireModel);
        if (is_string($raw) || is_numeric($raw)) {
            $seededValue = (string) $raw;
        } elseif ($raw instanceof \Carbon\CarbonInterface) {
            $seededValue = $raw->format('d-m-Y');
        }
    }
@endphp

{{--
  Flatpickr is initialized by <x-hrms.flatpickr-date-init /> (not inline Alpine x-data).
  A large x-data HTML attribute previously leaked as visible text when quotes/comparisons broke the tag.
--}}
<div
    class="{{ $colSpan }} min-w-0"
    data-hrms-date-field="1"
    @if(filled($resolvedErrorKey))
        x-bind:class="typeof ctlErrClass === 'function' ? ctlErrClass(@js($resolvedErrorKey)) : ''"
    @endif
>
    <div
        x-data="{ isViewOnly: false }"
        x-init="isViewOnly = $el.closest('.view-only-mode') !== null"
    >
    @if(filled($label) || $required || filled($infoText))
        <label class="{{ $labelClass }}" for="{{ $fieldId }}">
            {{ $label }}
            @if($infoText)
                <x-field-info-icon :text="$infoText" />
            @endif
            @if($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif
    <input
        type="text"
        id="{{ $fieldId }}"
        @if(! empty($wireModel))
            @if($wireLive)
                wire:model.live.debounce.300ms="{{ $wireModel }}"
            @else
                wire:model.defer="{{ $wireModel }}"
            @endif
        @endif
        @if(! empty($alpineModel))
            x-model="{{ $alpineModel }}"
        @endif
        @if(! empty($alpineName))
            x-bind:name="{{ $alpineName }}"
        @elseif($name)
            name="{{ $name }}"
        @elseif(! empty($wireModel))
            name="{{ $fieldName }}"
        @endif
        value="{{ $seededValue }}"
        style="padding: 0.6rem 0.75rem !important;"
        class="form-control hrms-flatpickr-date-input @error($resolvedErrorKey) border-danger ring-2 ring-red-500 @enderror"
        placeholder="{{ $placeholder }}"
        readonly
        autocomplete="off"
        @if($shouldSetMaxDate)
            data-max-date="{{ $maxDate }}"
        @endif
        @if($shouldSetMinDate)
            data-min-date="{{ $minDate }}"
        @endif
        @if(filled($minDateWireModel))
            data-min-date-wire-model="{{ $minDateWireModel }}"
        @endif
        x-bind:disabled="isViewOnly"
        x-bind:class="{ 'opacity-70 cursor-not-allowed': isViewOnly }"
        @if($required) required @endif
    >
    </div>
    @error($resolvedErrorKey)
        <span class="text-danger text-xs mt-1 block font-normal">{{ $message }}</span>
    @enderror
    @if(! $errors->has($resolvedErrorKey) && filled($resolvedErrorKey))
        <template x-if="typeof showErr === 'function' && showErr(@js($resolvedErrorKey))">
            <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js($resolvedErrorKey))"></span>
        </template>
    @endif

    {{ $slot }}
</div>
