@props([
    'loading' => 'isSaving', // Alpine.js reactive property name (default: 'isSaving')
    'disabled' => 'false', // Additional disabled condition (Alpine expression, default: false)
    'text' => 'Save & Next',
    'loadingText' => 'Saving...',
    'icon' => 'ri-save-line',
    'type' => 'button',
    'class' => 'ti-btn ti-btn-primary !border-0 btn-wave waves-effect waves-light inline-flex items-center justify-center shrink-0',
    'onClick' => null, // Optional click handler (JavaScript function name or inline code)
])

<button 
    type="{{ $type }}"
    @if($onClick) x-on:click.prevent="{{ $onClick }}" @endif
    class="{{ $class }}"
    x-bind:disabled="{{ $loading }} || {{ $disabled }}"
    x-bind:class="({{ $loading }} || {{ $disabled }}) ? 'opacity-60 cursor-not-allowed pointer-events-none' : ''"
>
    {{-- Show normal button content when not loading --}}
    <span x-show="!{{ $loading }}" class="inline-flex items-center">
        <i class="{{ $icon }} me-1"></i>{{ $text }}
    </span>
    
    {{-- Show loading indicator when saving --}}
    <span x-show="{{ $loading }}" class="inline-flex items-center" x-cloak>
        <span class="loading me-2">
            <i class="ri-loader-2-fill text-[1rem] animate-spin"></i>
        </span>
        <span>{{ $loadingText }}</span>
    </span>
</button>

