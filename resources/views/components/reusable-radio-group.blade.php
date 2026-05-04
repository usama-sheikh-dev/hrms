@props([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'alpineModel' => null, // Alpine model expression (e.g., 'data.field_name' or 'member.field')
    'alpineName' => null, // Alpine name expression (e.g., '`items[${index}][field]`' or `'field'`)
    'name' => null, // HTML name attribute (for form submission)
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'options' => [], // Array of options: [['value' => 1, 'label' => 'Option 1'], ...]
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'reactive' => false, // If true, uses wire:model.live (for conditional fields), otherwise wire:model.defer
])

<div @if($colSpan) class="{{ $colSpan }}" @endif x-data="{ isViewOnly: false }" x-init="isViewOnly = $el.closest('.view-only-mode') !== null">
    <label class="ti-form-label">
        {{ $label }}
        @if($required)
            <span class="text-danger">*</span>
        @endif
    </label>
    <div class="grid grid-cols-12 gap-x-6 gap-y-3">
        @foreach($options as $option)
            @php
                $optionValue = is_array($option) ? ($option['value'] ?? $option['id'] ?? '') : $option;
                $optionLabel = is_array($option) ? ($option['label'] ?? $option['name'] ?? '') : $option;
                $radioId = 'radio_' . md5(($wireModel ?: ($label ?? '')) . $optionValue);

                // Always provide a real HTML name attribute when possible (best practice).
                // This is critical for non-Livewire client-side validation + normal form submissions,
                // and it's safe to include alongside wire:model.
                $resolvedName = $name;
                if (!$resolvedName && $wireModel) {
                    $resolvedName = str_replace(['data.', '.'], ['', '_'], $wireModel);
                }
            @endphp
            <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                <div class="form-check">
                    <input 
                        type="radio" 
                        id="{{ $radioId }}"
                        @if(!empty($wireModel))
                            @if($reactive)
                                wire:model.live="{{ $wireModel }}"
                            @else
                                wire:model.defer="{{ $wireModel }}"
                            @endif
                        @endif
                        @if(empty($wireModel))
                            @if($alpineModel) x-model="{{ $alpineModel }}" @endif
                        @endif
                        @if($alpineName)
                            x-bind:name="{{ $alpineName }}"
                        @elseif($resolvedName)
                            name="{{ $resolvedName }}"
                        @endif
                        value="{{ $optionValue }}"
                        class="form-check-input @error($errorKey ?? $wireModel) border-danger @enderror"
                        x-bind:disabled="isViewOnly"
                        x-bind:class="{ 'opacity-70 cursor-not-allowed': isViewOnly }"
                    >
                    <label 
                        class="form-check-label" 
                        for="{{ $radioId }}"
                        x-bind:class="{ 'opacity-70 cursor-not-allowed': isViewOnly }"
                        x-on:click="if (isViewOnly) { $event.preventDefault(); return false; }"
                    >
                        {{ $optionLabel }}
                    </label>
                </div>
            </div>
        @endforeach
    </div>
    @error($errorKey ?? $wireModel)
        <div class="text-danger text-sm mt-1 block font-medium">{{ $message }}</div>
    @enderror

    {{ $slot }}
</div>

