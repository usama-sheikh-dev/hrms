@props([
    'label' => '',
    'required' => false,
    'placeholder' => '',
    'errorKey' => null,
    'colSpan' => 'col-span-12',
    'labelCols' => 'sm:col-span-4',
    'fieldCols' => 'sm:col-span-8',
    /** When true (default), blur triggers $wire.validateOnly — duplicates client-side forms that validate locally. */
    'blurValidate' => true,
])

@php
    $computedPlaceholder = $placeholder ?: 'xxxxx-xxxxxxx-x';
    
    // Infer wire:model(.live/.defer/...) if errorKey not explicitly provided.
    $attrKeys = array_keys($attributes->getAttributes());
    $wireModelAttrKey = collect($attrKeys)->first(fn (string $k) => str_starts_with($k, 'wire:model'));
    $inferredErrorKey = $wireModelAttrKey ? ($attributes->get($wireModelAttrKey) ?? null) : null;
    $resolvedErrorKey = $errorKey ?? $inferredErrorKey;
    $hasError = filled($resolvedErrorKey) && $errors->has($resolvedErrorKey);
    
    // Convert wire:model.live to wire:model.defer to avoid typing interruption
    // Remove all wire:model variants first, then add wire:model.defer
    $wireModelValue = null;
    foreach (['wire:model.live', 'wire:model.blur', 'wire:model.lazy', 'wire:model'] as $key) {
        if ($attributes->has($key)) {
            $wireModelValue = $attributes->get($key);
            break;
        }
    }
    if ($wireModelValue === null && $attributes->has('wire:model.defer')) {
        $wireModelValue = $attributes->get('wire:model.defer');
    }
    
    // Remove all wire:model variants
    $attributes = $attributes->except(['wire:model', 'wire:model.live', 'wire:model.blur', 'wire:model.lazy', 'wire:model.defer']);
    
    // Add wire:model.defer if we had a wire:model value
    if ($wireModelValue !== null) {
        $attributes = $attributes->merge(['wire:model.defer' => $wireModelValue]);
    }
    
    // Use stable ID and key based on wire model path
    $stableKey = $wireModelValue ? 'cnic-' . str_replace('.', '-', $wireModelValue) : 'cnic-' . uniqid();
    $inputId = $stableKey;
@endphp

<x-form.field
    :label="$label"
    :required="$required"
    :colSpan="$colSpan"
    :labelCols="$labelCols"
    :fieldCols="$fieldCols"
>
    <input
        type="text"
        id="{{ $inputId }}"
        wire:key="{{ $stableKey }}"
        placeholder="{{ $computedPlaceholder }}"
        maxlength="15"
        inputmode="numeric"
        x-data="{ 
            formatCNIC(value) {
                // Remove all non-digits
                const digits = value.replace(/\D/g, '');
                // Limit to 13 digits
                const limited = digits.substring(0, 13);
                // Format: 5-7-1
                if (limited.length <= 5) {
                    return limited;
                } else if (limited.length <= 12) {
                    return limited.substring(0, 5) + '-' + limited.substring(5);
                } else {
                    return limited.substring(0, 5) + '-' + limited.substring(5, 12) + '-' + limited.substring(12);
                }
            },
            stripHyphens(value) {
                return value.replace(/\D/g, '');
            },
            init() {
                // Normalize initial DOM value (may be 13 digits from server before pattern would accept it)
                if (this.$el.value) {
                    this.$el.value = this.formatCNIC(this.$el.value);
                }
                // Format the value when Livewire updates it
                this.$watch('$wire.{{ $wireModelValue }}', (value) => {
                    if (value && typeof value === 'string') {
                        const formatted = this.formatCNIC(value);
                        if (this.$el.value !== formatted) {
                            this.$el.value = formatted;
                        }
                    }
                });
            }
        }"
        x-on:keydown="const allow = ['Backspace','Delete','Tab','Escape','Enter','ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End']; if (allow.includes($event.key) || $event.ctrlKey || $event.metaKey || $event.altKey) return; if (!/^\d$/.test($event.key) || $event.target.value.replace(/\D/g, '').length >= 13) $event.preventDefault();"
        x-on:input="$event.target.value = formatCNIC($event.target.value);"
        @if(filled($resolvedErrorKey) && $blurValidate)
        x-on:blur="$wire.validateOnly?.('{{ $resolvedErrorKey }}')"
        @endif
        {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' border-danger ring-2 ring-red-500' : '')]) }}
    >

    @if (filled($resolvedErrorKey))
        @error($resolvedErrorKey)
            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
        @enderror
    @endif

    <small class="text-muted">
        Format: xxxxx-xxxxxxx-x (13 digits)
    </small>
</x-form.field>

