@props([
    'wireModel' => '',
    'label' => 'CNIC Number',
    'required' => false,
    'errorKey' => null,
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    // Store format for Livewire: 'digits' (default) stores 13 digits, 'formatted' stores xxxxx-xxxxxxx-x
    'storeFormat' => 'digits',
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'alpineName' => null, // Alpine expression for dynamic name (e.g., `staff_members[${index}][staff_cnic]`)
    'blurDispatchEvent' => null, // Optional: dispatch this event on blur with { digits } (e.g. 'teacher-cnic-blur')
])

@php
    $name = $name ?? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel);
    $hasExplicitNameAttr = $attributes->has('name') || $attributes->has(':name') || $attributes->has('x-bind:name');
@endphp

<div class="{{ $colSpan }}">
    <label class="ti-form-label">
        {{ $label }}
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    <div
        x-data="{
            formatCNIC(value) {
                if (!value) return '';
                let digits = String(value).replace(/[^0-9]/g, '');
                if (digits.length > 13) {
                    digits = digits.substring(0, 13);
                }
                let formatted = '';
                if (digits.length <= 5) {
                    formatted = digits;
                } else if (digits.length <= 12) {
                    formatted = digits.substring(0, 5) + '-' + digits.substring(5);
                } else {
                    formatted = digits.substring(0, 5) + '-' + digits.substring(5, 12) + '-' + digits.substring(12, 13);
                }
                return formatted;
            },
            getDigits(value) {
                if (!value) return '';
                let digits = String(value).replace(/[^0-9]/g, '');
                if (digits.length > 13) digits = digits.substring(0, 13);
                return digits;
            },
            handleInput(e) {
                let digits = e.target.value.replace(/[^0-9]/g, '');
                if (digits.length > 13) {
                    digits = digits.substring(0, 13);
                }
                const formatted = this.formatCNIC(digits);
                e.target.value = formatted;
                if (this.$wire && @js((bool) $wireModel)) {
                    this.$wire.set(@js($wireModel), formatted, false);
                }
            },
            handleFocus(e) {
                if (e.target.value && !e.target.value.includes('-')) {
                    e.target.value = this.formatCNIC(e.target.value);
                }
            },
            handleBlur(e) {
                let digits = e.target.value.replace(/[^0-9]/g, '');
                if (digits.length <= 13) {
                    const formatted = this.formatCNIC(digits);
                    e.target.value = formatted;
                    if (this.$wire && @js((bool) $wireModel)) {
                        this.$wire.set(@js($wireModel), formatted, false);
                    }
                }
                @if(!empty($blurDispatchEvent))
                if (digits.length === 13) {
                    this.$dispatch(@js($blurDispatchEvent), { digits: digits });
                }
                @endif
            },
            initCnicInput(el) {
                if (@js((bool) $wireModel) && this.$wire) {
                    this.$nextTick(() => {
                        let value = this.$wire.get(@js($wireModel)) || '';
                        if (value) {
                            if (String(value).includes('-')) {
                                el.value = value;
                            } else {
                                const digits = this.getDigits(value);
                                el.value = this.formatCNIC(digits);
                                this.$wire.set(@js($wireModel), el.value, false);
                            }
                        }
                    });
                }
            }
        }"
    >
        <input
            type="text"
            @if(!empty($wireModel)) wire:model.defer="{{ $wireModel }}" @endif
            @if(!$hasExplicitNameAttr && !empty($name)) name="{{ $name }}" @endif
            @if(!empty($alpineName)) x-bind:name="{{ $alpineName }}" @endif
            @if(!empty($name)) data-field-name="{{ $name }}" @endif
            class="form-control @error($errorKey ?? $wireModel) border-danger ring-2 ring-red-500 @enderror"
            style="padding: 0.6rem 0.75rem !important;"
            placeholder="xxxxx-xxxxxxx-x"
            maxlength="15"
            {{ $attributes->merge([]) }}
            x-init="initCnicInput($el)"
            x-on:input="handleInput($event)"
            x-on:focus="handleFocus($event)"
            x-on:blur="handleBlur($event)"
            @if($required) required @endif
        >
    </div>

    @error($errorKey ?? $wireModel)
        <span class="text-danger text-sm mt-1 block font-medium">
            {{ $message }}
        </span>
    @enderror

    {{ $slot }}

    <small class="text-muted">
        Format: xxxxx-xxxxxxx-x (13 digits)
    </small>
</div>
