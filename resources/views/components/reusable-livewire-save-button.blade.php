@props([
    'wireTarget', // required: Livewire method name e.g. 'save' or 'create'
    'text' => 'Submit',
    'loadingText' => 'Submitting...',
    'icon' => 'ri-save-line',
    'type' => 'submit',
    'class' => 'ti-btn ti-btn-primary !border-0 btn-wave waves-effect waves-light inline-flex items-center justify-center shrink-0',
])

<button
    type="{{ $type }}"
    class="{{ $class }}"
    wire:target="{{ $wireTarget }}"
    wire:loading.attr="disabled"
>
    <span wire:loading.remove wire:target="{{ $wireTarget }}" class="inline-flex items-center">
        <i class="{{ $icon }} me-1"></i>{{ $text }}
    </span>

    <span wire:loading wire:target="{{ $wireTarget }}" class="inline-flex items-center">
        <span class="loading me-2">
            <i class="ri-loader-2-fill text-[1rem] animate-spin"></i>
        </span>
        <span>{{ $loadingText }}</span>
    </span>
</button>

