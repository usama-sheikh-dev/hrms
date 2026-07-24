@props([
    'wireModel' => '',
    'label' => '',
    'required' => false,
    'errorKey' => null,
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    'infoText' => null,
    'disabled' => false,
])

<div class="{{ $colSpan }}">
    @if(filled($label))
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
    <select
        wire:model.live="{{ $wireModel }}"
        @disabled((bool) $disabled)
        {{ $attributes->class([
            'ti-form-select w-full',
            'border-danger' => $errors->has($errorKey ?? $wireModel),
        ]) }}
    >
        {{ $slot }}
    </select>
    @error($errorKey ?? $wireModel)
        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
    @enderror
</div>
