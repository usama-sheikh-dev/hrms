@props([
    'wireModel' => '',
    'label' => 'Contact Number',
    'required' => false,
    'errorKey' => null,
    'type' => 'mobile', // mobile | telephone
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'alpineName' => null, // Alpine expression for dynamic name (e.g., `staff_members[${index}][mobile_number]`)
])

@php
    $config = [
        'mobile' => [
            'placeholder' => '0300-1234567',
            'maxlength' => 12,
            'maxDigits' => 11,
            'splitAt' => 4,
            'helperText' => 'Format: xxxx-xxxxxxx (11 digits)',
        ],
        'telephone' => [
            'placeholder' => '042-1234567',
            'maxlength' => 11,
            'maxDigits' => 10,
            'splitAt' => 3,
            'helperText' => 'Format: xxx-xxxxxxx (10 digits)',
        ],
    ];

    $formatConfig = $config[$type] ?? $config['mobile'];
    $name = $name ?? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel);
    $hasExplicitNameAttr = $attributes->has('name') || $attributes->has(':name') || $attributes->has('x-bind:name');
    $inputId = 'contact-'.md5((string) $wireModel.'-'.(string) $label);
@endphp

{{--
  Do NOT combine Alpine formatting with wire:model.* on the same input.
  Programmatic e.target.value updates break Livewire's deferred tracking, so Save
  sees an empty value while the UI still shows digits ("field is required").
--}}
<div
    class="{{ $colSpan }}"
    wire:key="{{ $inputId }}"
    x-data="{
        wireModel: @js($wireModel),
        label: @js($label),
        required: @js($required),
        expectedDigits: {{ (int) $formatConfig['maxDigits'] }},
        splitAt: {{ (int) $formatConfig['splitAt'] }},
        maxDigits: {{ (int) $formatConfig['maxDigits'] }},
        validationError: null,
        displayValue: '',

        formatValue(value) {
            if (! value) return '';
            let digits = String(value).replace(/[^0-9]/g, '');
            if (digits.length > this.splitAt) {
                return digits.slice(0, this.splitAt) + '-' + digits.slice(this.splitAt);
            }
            return digits;
        },

        digitsOnly(value) {
            return String(value || '').replace(/[^0-9]/g, '');
        },

        validate(digits) {
            this.validationError = null;
            if (this.required && ! digits) {
                this.validationError = this.label + ' is required.';
                return false;
            }
            if (digits && digits.length !== this.expectedDigits) {
                this.validationError = this.label + ' must be exactly ' + this.expectedDigits + ' digits.';
                return false;
            }
            return true;
        },

        syncToLivewire(formatted) {
            if (! this.wireModel || ! this.$wire) {
                return;
            }
            try {
                // Always deferred — never live. A live $wire.set on blur races the Save
                // click and leaves the Save button stuck on wire:loading / disabled.
                this.$wire.set(this.wireModel, formatted, false);
            } catch (_) {}
        },

        handleInput(e) {
            let digits = this.digitsOnly(e.target.value);
            if (digits.length > this.maxDigits) {
                digits = digits.slice(0, this.maxDigits);
            }
            const formatted = this.formatValue(digits);
            this.displayValue = formatted;
            e.target.value = formatted;
            this.syncToLivewire(formatted);
            this.validate(digits);
        },

        handleBlur(e) {
            let digits = this.digitsOnly(e.target.value);
            if (digits.length > this.maxDigits) {
                digits = digits.slice(0, this.maxDigits);
            }
            const formatted = this.formatValue(digits);
            this.displayValue = formatted;
            e.target.value = formatted;
            this.syncToLivewire(formatted);
            this.validate(digits);
        },

        initFromWire() {
            if (! this.wireModel || ! this.$wire) {
                return;
            }
            try {
                let value = this.$wire.get(this.wireModel) || '';
                if (value) {
                    this.displayValue = value.includes('-') ? value : this.formatValue(value);
                }
            } catch (_) {}
        },
    }"
    x-init="initFromWire()"
>
    <label class="ti-form-label" for="{{ $inputId }}">
        {{ $label }}
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    <input
        id="{{ $inputId }}"
        type="text"
        @if(!$hasExplicitNameAttr && !empty($name)) name="{{ $name }}" @endif
        @if(!empty($alpineName)) x-bind:name="{{ $alpineName }}" @endif
        class="form-control @error($errorKey ?? $wireModel) border-danger ring-2 ring-red-500 @enderror"
        style="padding: 0.6rem 0.75rem !important;"
        placeholder="{{ $formatConfig['placeholder'] }}"
        maxlength="{{ $formatConfig['maxlength'] }}"
        autocomplete="tel"
        x-model="displayValue"
        x-on:input="handleInput($event)"
        x-on:blur="handleBlur($event)"
        x-bind:class="validationError ? 'border-danger ring-2 ring-red-500' : ''"
        {{ $attributes->merge([]) }}
    >

    <div class="text-danger text-sm mt-1 block font-medium" x-show="validationError" x-text="validationError" x-cloak></div>

    @error($errorKey ?? $wireModel)
        <span class="text-danger text-sm mt-1 block font-medium">
            {{ $message }}
        </span>
    @enderror

    <small class="text-muted">
        {{ $formatConfig['helperText'] }}
    </small>

    {{ $slot }}
</div>
