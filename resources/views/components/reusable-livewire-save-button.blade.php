@props([
    'wireTarget', // required: Livewire method name e.g. 'save' or 'create'
    'text' => 'Submit',
    'loadingText' => 'Submitting...',
    'icon' => 'ri-save-line',
    'showLoadingIcon' => false,
    'type' => 'button',
    'class' => 'ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center',
])

{{--
  Instant feedback: add .is-saving on click (before Livewire finishes queueing).
  Do NOT disable via Alpine — that can cancel wire:click on heavy Edit pages.
  wire:loading still disables once the request is in flight.
--}}
<button
    type="{{ $type }}"
    class="{{ $class }} hrms-lw-save-btn"
    onclick="this.classList.add('is-saving')"
    wire:click="{{ $wireTarget }}"
    wire:target="{{ $wireTarget }}"
    wire:loading.attr="disabled"
    wire:loading.class="opacity-70 cursor-wait is-saving"
>
    <span class="hrms-lw-save-btn__idle inline-flex items-center">
        <i class="{{ $icon }} me-1" aria-hidden="true"></i>{{ $text }}
    </span>

    <span class="hrms-lw-save-btn__busy inline-flex items-center" aria-live="polite">
        @if($showLoadingIcon)
            <span class="loading me-2">
                <i class="ri-loader-2-fill text-[1rem] animate-spin" aria-hidden="true"></i>
            </span>
        @endif
        <span>{{ $loadingText }}</span>
    </span>
</button>
