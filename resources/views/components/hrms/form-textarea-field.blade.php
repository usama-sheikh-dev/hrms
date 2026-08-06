@props([
    'wireModel' => '',
    'label' => '',
    'required' => false,
    'errorKey' => null,
    'placeholder' => '',
    'rows' => 4,
    'colSpan' => 'col-span-12',
    'infoText' => null,
    'hideLabel' => false,
    /** defer | blur | live — defer avoids Space/Backspace remorph wipe while typing */
    'modelModifier' => 'defer',
])

@php
    $modifier = in_array($modelModifier, ['defer', 'blur', 'live'], true) ? $modelModifier : 'defer';
    $wireModelDirective = match ($modifier) {
        'live' => 'wire:model.live',
        'blur' => 'wire:model.blur',
        default => 'wire:model.defer',
    };
@endphp

<div class="{{ $colSpan }}">
    @if(! $hideLabel && filled($label))
        <label class="ti-form-label mb-2 block">
            {{ $label }}
            @if($infoText)
                <x-field-info-icon :text="$infoText" />
            @endif
            @if($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif
    <textarea
        {{ $wireModelDirective }}="{{ $wireModel }}"
        rows="{{ $rows }}"
        @if($hideLabel && ($placeholder || $label)) aria-label="{{ $placeholder ?: $label }}" @endif
        @if($placeholder) placeholder="{{ $placeholder }}" @endif
        {{ $attributes->class([
            'form-control w-full',
            'border-danger' => $errors->has($errorKey ?? $wireModel),
        ]) }}
    ></textarea>
    @error($errorKey ?? $wireModel)
        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
    @enderror
    {{ $slot }}
</div>
