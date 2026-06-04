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
])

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
        wire:model.live="{{ $wireModel }}"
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
