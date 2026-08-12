@props([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'wireModifier' => null, // live|defer|lazy|blur|null (null => plain wire:model)
    'wireKey' => null,
    'deferred' => false, // If true, don't use wire:model (defer until submit)
    'id' => null,
    'name' => null,
    'value' => null,
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'errorKeyAlpine' => null, // Alpine errors key (for deferred validation)
    'validationFunction' => null, // e.g. 'validateName'
    'helpText' => null,
    'placeholder' => '',
    'type' => 'text', // Input type
    'multiline' => false,
    'rows' => 4,
    'pattern' => null,
    'inputmode' => null,
    'digitsOnly' => false,
    'digitsMax' => null,
    'readonly' => false,
    'disabled' => false,
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12', // Default to col-span-6
    'step' => null, // Step for number inputs
    'min' => null, // Min value for number inputs
    'max' => null, // Max value for number inputs
    'maxlength' => null, // Max length for text inputs
    'infoText' => null, // Optional help text for info icon tooltip (registration_sys parity)
])

@php
    $computedPlaceholder = $placeholder;
    if (blank($computedPlaceholder)) {
        $base = trim((string) $label);
        $base = preg_replace('/\s*\*+\s*/', '', $base);
        $base = preg_replace('/\s*:\s*$/', '', $base);
        $base = trim((string) $base);
        $computedPlaceholder = $base !== '' ? "Enter {$base}" : 'Enter value';
    }

    $inputId = $id
        ?? $name
        ?? (!blank($wireModel) ? str_replace(['.', '[', ']'], ['_', '_', ''], (string) $wireModel) : null)
        ?? ('tf_' . uniqid());

    $inputName = $name
        ?? (!blank($wireModel) ? (string) $wireModel : $inputId);

    $serverErrorKey = $errorKey ?? $wireModel;
    $hasServerError = filled($serverErrorKey) && $errors->has($serverErrorKey);
    $alpineErrorKey = $errorKeyAlpine ?? $inputName;
    $hasDeferredValidation = (bool) ($validationFunction && $alpineErrorKey);

    $requiredJs = $required ? 'true' : 'false';

    $keypressDigitsOnly = '';
    $inputDigitsOnly = '';
    if ($digitsOnly) {
        // Do not reuse $max here — it shadows the @props 'max' (number inputs) and leaks max="…" onto tel/text.
        $digitLenCap = $digitsMax ?? $maxlength ?? null;
        $maxExpr = $digitLenCap ? (int) $digitLenCap : 'null';
        $lenCheck = $digitLenCap ? " || \$event.target.value.replace(/\\D/g, '').length >= {$maxExpr}" : '';
        // keydown (not keypress): allow Backspace/Delete/arrows/shortcuts; block Space and other non-digits.
        $keypressDigitsOnly = "const allow = ['Backspace','Delete','Tab','Escape','Enter','ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End']; if (allow.includes(\$event.key) || \$event.ctrlKey || \$event.metaKey || \$event.altKey) return; if (!/^\\d$/.test(\$event.key){$lenCheck}) \$event.preventDefault();";
        $inputDigitsOnly = "\$event.target.value = \$event.target.value.replace(/\\D/g, '')" . ($digitLenCap ? ".substring(0, {$maxExpr})" : '') . ";";
    }

    $onBlurJs = '';
    $onInputJs = '';
    if ($hasDeferredValidation) {
        $onBlurJs = "if (!{$requiredJs}) { if (typeof errors !== 'undefined') errors['{$alpineErrorKey}'] = ''; return; } if (typeof window['{$validationFunction}'] === 'function' && typeof errors !== 'undefined') { errors['{$alpineErrorKey}'] = window['{$validationFunction}'](\$event.target.value); }";
        // Clear error immediately if value exists, then re-validate
        $onInputJs = "{$inputDigitsOnly} if (\$event.target.value && \$event.target.value.trim() !== '') { if (typeof errors !== 'undefined') errors['{$alpineErrorKey}'] = ''; } if (typeof window['{$validationFunction}'] === 'function' && typeof errors !== 'undefined') { const validationResult = window['{$validationFunction}'](\$event.target.value); if (validationResult && validationResult !== '') { errors['{$alpineErrorKey}'] = validationResult; } }";
    } else {
        $onInputJs = "{$inputDigitsOnly}";
    }

    // Empty colSpan (e.g. trainee grid): a bare <div class=""> has no width and collapses (~26px) in CSS grid.
    $wrapperClass = trim((string) ($colSpan ?? '')) !== ''
        ? trim((string) $colSpan)
        : 'block w-full min-w-0';
@endphp

<div class="{{ $wrapperClass }}">
    <label class="ti-form-label">
        {{ $label }}
        @if($infoText)
            <x-field-info-icon :text="$infoText" />
        @endif
        @if($required)
            <span class="text-danger">*</span>
        @endif
    </label>
    @if($deferred)
        @if($multiline)
            <textarea
                id="{{ $inputId }}"
                name="{{ $inputName }}"
                {{ $attributes->merge(['class' => 'form-control']) }}
                placeholder="{{ $computedPlaceholder }}"
                rows="{{ $rows }}"
                @if($required) required @endif
                @if($readonly) readonly @endif
                @if($disabled) disabled @endif
                @if($maxlength !== null) maxlength="{{ $maxlength }}" @endif
                @if($hasDeferredValidation)
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': typeof errors !== 'undefined' && !!errors['{{ $alpineErrorKey }}'] }"
                    x-on:blur="{{ $onBlurJs }}"
                    x-on:input="{{ $onInputJs }}"
                @endif
            >{{ old($serverErrorKey, $value) }}</textarea>
        @else
            <input
                id="{{ $inputId }}"
                name="{{ $inputName }}"
                type="{{ $type }}"
                value="{{ old($serverErrorKey, $value) }}"
                {{ $attributes->merge(['class' => 'form-control']) }}
                placeholder="{{ $computedPlaceholder }}"
                @if($required) required @endif
                @if($readonly) readonly @endif
                @if($disabled) disabled @endif
                @if($pattern !== null) pattern="{{ $pattern }}" @endif
                @if($inputmode !== null) inputmode="{{ $inputmode }}" @endif
                @if($step !== null) step="{{ $step }}" @endif
                @if($min !== null) min="{{ $min }}" @endif
                @if($max !== null) max="{{ $max }}" @endif
                @if($maxlength !== null) maxlength="{{ $maxlength }}" @endif
                @if($keypressDigitsOnly !== '') x-on:keydown="{{ $keypressDigitsOnly }}" @endif
                @if($hasDeferredValidation)
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': typeof errors !== 'undefined' && !!errors['{{ $alpineErrorKey }}'] }"
                    x-on:blur="{{ $onBlurJs }}"
                    x-on:input="{{ $onInputJs }}"
                @elseif($onInputJs !== '')
                    x-on:input="{{ $onInputJs }}"
                @endif
            >
        @endif

        @if(!blank($helpText))
            <small class="text-textmuted text-xs mt-1 block">{{ $helpText }}</small>
        @endif

        @if($hasDeferredValidation)
            <template x-if="{{ $required ? 'true' : 'false' }} && typeof errors !== 'undefined' && !!errors['{{ $alpineErrorKey }}']">
                <span class="text-danger text-xs mt-1 block" x-text="typeof errors !== 'undefined' ? errors['{{ $alpineErrorKey }}'] : ''"></span>
            </template>
        @endif
    @else
        @if($multiline)
            <textarea
                id="{{ $inputId }}"
                name="{{ $inputName }}"
                @if(!blank($wireKey)) wire:key="{{ $wireKey }}" @endif
                @if(!blank($wireModel))
                    @if(blank($wireModifier))
                        wire:model="{{ $wireModel }}"
                    @else
                        wire:model.{{ $wireModifier }}="{{ $wireModel }}"
                    @endif
                @endif
                {{ $attributes->merge(['class' => 'form-control' . ($hasServerError ? ' border-danger ring-2 ring-red-500' : '')]) }}
                placeholder="{{ $computedPlaceholder }}"
                rows="{{ $rows }}"
                style="padding: 0.6rem 0.75rem !important;"
                @if($required) required @endif
                @if($readonly) readonly @endif
                @if($disabled) disabled @endif
                @if($maxlength !== null) maxlength="{{ $maxlength }}" @endif
                @if($hasDeferredValidation)
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': typeof errors !== 'undefined' && !!errors['{{ $alpineErrorKey }}'] }"
                    x-on:blur="{{ $onBlurJs }}"
                    x-on:input="{{ $onInputJs }}"
                @endif
            ></textarea>
        @else
            <input
                id="{{ $inputId }}"
                name="{{ $inputName }}"
                type="{{ $type }}"
                @if(!blank($wireKey)) wire:key="{{ $wireKey }}" @endif
                @if(!blank($wireModel))
                    @if(blank($wireModifier))
                        wire:model="{{ $wireModel }}"
                    @else
                        wire:model.{{ $wireModifier }}="{{ $wireModel }}"
                    @endif
                @endif
                {{ $attributes->merge(['class' => 'form-control' . ($hasServerError ? ' border-danger ring-2 ring-red-500' : '')]) }}
                placeholder="{{ $computedPlaceholder }}"
                @if($required) required @endif
                @if($readonly) readonly @endif
                @if($disabled) disabled @endif
                @if($pattern !== null) pattern="{{ $pattern }}" @endif
                @if($inputmode !== null) inputmode="{{ $inputmode }}" @endif
                @if($step !== null) step="{{ $step }}" @endif
                @if($min !== null) min="{{ $min }}" @endif
                @if($max !== null) max="{{ $max }}" @endif
                @if($maxlength !== null) maxlength="{{ $maxlength }}" @endif
                @if($keypressDigitsOnly !== '') x-on:keydown="{{ $keypressDigitsOnly }}" @endif
                @if($hasDeferredValidation)
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': typeof errors !== 'undefined' && !!errors['{{ $alpineErrorKey }}'] }"
                    x-on:blur="{{ $onBlurJs }}"
                    x-on:input="{{ $onInputJs }}"
                @elseif($onInputJs !== '')
                    x-on:input="{{ $onInputJs }}"
                @endif
            >
        @endif

        @if(!blank($helpText))
            <small class="text-textmuted text-xs mt-1 block">{{ $helpText }}</small>
        @endif

        @error($serverErrorKey)
            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
        @enderror
    @endif
</div>

@if($deferred && $hasDeferredValidation)
    <script>
        window.deferredTextValidationFields = window.deferredTextValidationFields || {};
        window.deferredTextValidationFields[@json($inputId)] = {
            fieldName: @json($alpineErrorKey),
            required: @json((bool) $required),
            validationFunction: @json($validationFunction),
        };
    </script>
@endif


