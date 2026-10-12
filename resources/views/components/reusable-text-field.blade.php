@props([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'placeholder' => '',
    'type' => 'text', // Input type
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12', // Default to col-span-6
    'step' => null, // Step for number inputs
    'min' => null, // Min value for number inputs
    'max' => null, // Max value for number inputs
    'maxlength' => null, // Max length for text inputs
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'infoText' => null, // Optional help text for info icon tooltip
    'readonly' => false, // Non-editable; prefer over disabled so Livewire wire:model still syncs
    /** defer | blur | live — blur avoids mid-typing remorph wipe on busy Livewire pages */
    'modelModifier' => 'defer',
    /** When false, omit HTML required (avoids browser blocking form submit on custom fields) */
    'htmlRequired' => true,
])

@php
    $name = $name ?? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel);
    $hasExplicitNameAttr = $attributes->has('name') || $attributes->has(':name') || $attributes->has('x-bind:name');
    $modifier = in_array($modelModifier, ['defer', 'blur', 'live'], true) ? $modelModifier : 'defer';
    $wireModelDirective = $modifier === 'live'
        ? 'wire:model.live'
        : ($modifier === 'blur' ? 'wire:model.blur' : 'wire:model.defer');
    $resolvedErrorKey = $errorKey ?? $wireModel;
@endphp

<div
    class="{{ $colSpan }} min-w-0"
    @if(filled($resolvedErrorKey))
        x-bind:class="typeof ctlErrClass === 'function' ? ctlErrClass(@js($resolvedErrorKey)) : ''"
    @endif
>
    <label class="ti-form-label">
        {{ $label }}
        @if($infoText)
            <x-field-info-icon :text="$infoText" />
        @endif
        @if($required)
            <span class="text-danger">*</span>
        @endif
    </label>
    <input
        type="{{ $type }}"
        @if(!empty($wireModel)) {{ $wireModelDirective }}="{{ $wireModel }}" @endif
        @if(!$hasExplicitNameAttr && !empty($name)) name="{{ $name }}" @endif
        style="padding: 0.6rem 0.75rem !important;"
        @if($readonly) readonly @endif
        @if($type === 'time' && ! $readonly)
            {{-- Open native time picker on field click (same as clock icon) --}}
            onclick="try { if (typeof this.showPicker === 'function') { this.showPicker(); } } catch (e) {}"
        @endif
        {{ $attributes->merge([
            'class' => 'form-control '
                . ($readonly ? 'bg-light cursor-default ' : ($type === 'time' ? 'cursor-pointer ' : ''))
                . (($errors->has($resolvedErrorKey)) ? 'border-danger ring-2 ring-red-500 ' : ''),
        ]) }}
        @if($placeholder) placeholder="{{ $placeholder }}" @endif
        @if($step !== null) step="{{ $step }}" @endif
        @if($min !== null) min="{{ $min }}" @endif
        @if($max !== null) max="{{ $max }}" @endif
        @if($maxlength !== null) maxlength="{{ $maxlength }}" @endif
        @if($required && !$readonly && $htmlRequired) required @endif
    >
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
