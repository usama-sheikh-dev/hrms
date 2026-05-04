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
@endphp

<div class="{{ $colSpan }}">
    <label class="ti-form-label">
        {{ $label }}
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    @php
        $name = $name ?? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel);
        $hasExplicitNameAttr = $attributes->has('name') || $attributes->has(':name') || $attributes->has('x-bind:name');
    @endphp

    <input
        type="text"
        @if(!empty($wireModel)) wire:model.defer="{{ $wireModel }}" @endif
        @if(!$hasExplicitNameAttr && !empty($name)) name="{{ $name }}" @endif
        @if(!empty($alpineName)) x-bind:name="{{ $alpineName }}" @endif
        @if(!empty($name)) data-field-name="{{ $name }}" @endif
        data-validation-type="{{ $type }}"
        data-validation-digits="{{ $formatConfig['maxDigits'] }}"
        data-required="{{ $required ? 'true' : 'false' }}"
        class="form-control @error($errorKey ?? $wireModel) border-danger ring-2 ring-red-500 @enderror"
        style="padding: 0.6rem 0.75rem !important;"
        placeholder="{{ $formatConfig['placeholder'] }}"
        maxlength="{{ $formatConfig['maxlength'] }}"
        {{ $attributes->merge([]) }}
        x-data="{
            fieldName: @js($name),
            label: @js($label),
            required: @js($required),
            expectedDigits: {{ $formatConfig['maxDigits'] }},
            validationError: null,
            
            formatValue(value) {
                if (!value) return '';
                let digits = String(value).replace(/[^0-9]/g, '');
                if (digits.length > {{ $formatConfig['splitAt'] }}) {
                    return digits.slice(0, {{ $formatConfig['splitAt'] }}) + '-' +
                           digits.slice({{ $formatConfig['splitAt'] }});
                }
                return digits;
            },

            validate(digits) {
                // Reset error
                this.validationError = null;
                
                // If field is required, must have digits
                if (this.required && !digits) {
                    this.validationError = this.label + ' is required.';
                    return false;
                }
                
                // If digits provided, must be exact length
                if (digits && digits.length !== this.expectedDigits) {
                    this.validationError = this.label + ' must be exactly ' + this.expectedDigits + ' digits.';
                    return false;
                }
                
                return true;
            },

            emitValidation(digits, isValid) {
                // Emit custom event for parent form validation
                const event = new CustomEvent('contact-number-validated', {
                    bubbles: true,
                    detail: {
                        field: this.fieldName,
                        isValid: isValid,
                        message: this.validationError,
                        digits: digits
                    }
                });
                this.$el.dispatchEvent(event);
            },

            handleInput(e) {
                let digits = e.target.value.replace(/[^0-9]/g, '');
                if (digits.length > {{ $formatConfig['maxDigits'] }}) {
                    digits = digits.slice(0, {{ $formatConfig['maxDigits'] }});
                }
                const formatted = this.formatValue(digits);
                e.target.value = formatted;
                
                // Update Livewire only when wireModel exists
                if (this.$wire && @js((bool) $wireModel)) {
                    this.$wire.set(@js($wireModel), formatted, false);
                }
                
                // Validate and emit
                const isValid = this.validate(digits);
                this.emitValidation(digits, isValid);
            },

            handleFocus(e) {
                if (e.target.value && !e.target.value.includes('-')) {
                    e.target.value = this.formatValue(e.target.value);
                }
            },

            handleBlur(e) {
                let digits = e.target.value.replace(/[^0-9]/g, '');
                if (digits.length <= {{ $formatConfig['maxDigits'] }}) {
                    const formatted = this.formatValue(digits);
                    e.target.value = formatted;
                    if (this.$wire && @js((bool) $wireModel)) {
                        this.$wire.set(@js($wireModel), formatted, false);
                    }
                }
                
                // Validate on blur (final check)
                const isValid = this.validate(digits);
                this.emitValidation(digits, isValid);
            }
        }"

        x-init="$nextTick(() => {
            if (@js((bool) $wireModel) && $wire) {
                let value = $wire.get(@js($wireModel)) || '';
                if (value) {
                    if (value.includes('-')) {
                        $el.value = value;
                    } else {
                        $el.value = formatValue(value);
                        $wire.set(@js($wireModel), $el.value, false);
                    }
                }
            }
        })"

        x-on:input="handleInput($event)"
        x-on:focus="handleFocus($event)"
        x-on:blur="handleBlur($event)"
        x-bind:class="(typeof validationError !== 'undefined' && validationError) ? 'border-danger ring-2 ring-red-500' : ''"
        @if($required) required @endif
    >

    {{-- Component-level validation error --}}
    <template x-if="typeof validationError !== 'undefined' && validationError">
        <div class="text-danger text-sm mt-1 block font-medium" x-text="validationError"></div>
    </template>

    {{-- Server-side validation error (from Laravel) --}}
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
