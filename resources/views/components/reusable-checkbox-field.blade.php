@props([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'checkboxId' => null, // Custom checkbox ID
    'infoText' => null, // Optional help text for info icon tooltip
])

@php
    $checkboxId = $checkboxId ?? 'checkbox-' . md5($wireModel);
@endphp

<div class="{{ $colSpan }}" style="margin-top: 0.5rem;">
    <div class="form-check">
        <input 
            type="checkbox" 
            wire:model.live="{{ $wireModel }}"
            class="form-check-input @error($errorKey ?? $wireModel) border-danger @enderror"
            id="{{ $checkboxId }}"
        >
        <label class="form-check-label" for="{{ $checkboxId }}">
            {!! $label !!}
            @if($infoText)
                <x-field-info-icon :text="$infoText" />
            @endif
            @if($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    </div>
    @error($errorKey ?? $wireModel)
        <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
    @enderror
</div>


