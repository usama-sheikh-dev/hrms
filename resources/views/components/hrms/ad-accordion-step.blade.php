@props([
    'stepKey',
    'index' => null,
    'title',
    'icon' => null,
    /** fields | records */
    'mode' => 'fields',
    'provided' => 0,
    'total' => 0,
    'recordCount' => null,
    /** Lazy-load body via Livewire ensureViewSectionReady() */
    'lazy' => false,
    'ready' => false,
])

@php
    $provided = (int) $provided;
    $total = (int) $total;
    $records = $recordCount !== null ? (int) $recordCount : $total;
    $pct = $total > 0 ? (int) round(($provided / $total) * 100) : 0;
    $pillClass = (! $total || $provided === 0) ? 'zero' : ($provided >= $total ? 'full' : 'partial');
    if ($mode === 'records') {
        $pillLabel = $records.' '.($records === 1 ? __('record') : __('records'));
        $subLabel = $pillLabel;
    } else {
        $pillLabel = $provided.'/'.$total.' '.__('provided');
        $subLabel = $total.' '.($total === 1 ? __('field') : __('fields'));
    }
    $useLazy = (bool) $lazy
        && isset($this)
        && is_object($this)
        && method_exists($this, 'ensureViewSectionReady');
    $isReady = (bool) $ready;
@endphp

{{-- Alpine owns open/loading; wire:ignore.self keeps that state while Livewire hydrates the body. --}}
<div
    class="ad-step hover:shadow-md transition-shadow duration-200"
    :class="{ 'is-open': open }"
    wire:key="ad-step-{{ $stepKey }}"
    wire:ignore.self
    x-data="{
        open: false,
        lazy: @js($useLazy),
        ready: @js($isReady),
        loading: false,
        wireComponent() {
            try {
                if (this.$wire) {
                    return this.$wire;
                }
            } catch (e) {}
            let el = this.$el;
            while (el) {
                const id = el.getAttribute ? el.getAttribute('wire:id') : null;
                if (id && window.Livewire && typeof window.Livewire.find === 'function') {
                    return window.Livewire.find(id);
                }
                el = el.parentElement;
            }
            return null;
        },
        toggle() {
            if (this.open) {
                this.open = false;
                this.loading = false;
                return;
            }

            this.open = true;

            if (! this.lazy || this.ready) {
                this.loading = false;
                return;
            }

            const wire = this.wireComponent();
            if (! wire || typeof wire.ensureViewSectionReady !== 'function') {
                this.ready = true;
                this.loading = false;
                return;
            }

            this.loading = true;
            Promise.resolve(wire.ensureViewSectionReady(@js($stepKey)))
                .then(() => {
                    this.ready = true;
                    this.loading = false;
                })
                .catch(() => {
                    this.loading = false;
                });
        },
    }"
>
    <button
        type="button"
        class="ad-step-head hover:bg-defaultbackground/60 dark:hover:bg-bodybg transition-colors duration-150"
        @click.stop="toggle()"
        :aria-expanded="open.toString()"
    >
        <div class="ad-step-num" aria-hidden="true">
            @if(filled($icon))
                <i class="{{ $icon }} text-sm leading-none"></i>
            @else
                {{ $index }}
            @endif
        </div>
        <div class="ad-step-title-wrap">
            <div class="ad-step-title">{{ $title }}</div>
            <div class="ad-step-sub">
                <span class="ad-mini-bar">
                    <span class="ad-mini-bar-fill" style="width: {{ $pct }}%"></span>
                </span>
                <span>{{ $subLabel }}</span>
            </div>
        </div>
        <span class="ad-progress-pill {{ $pillClass }}">{{ $pillLabel }}</span>
        <svg class="ad-chevron" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </button>

    <div x-show="open" x-cloak class="ad-step-panel">
        {{-- In-flow body loader (below header — not an overlay on the header) --}}
        <div
            x-show="loading || (lazy && ! ready)"
            x-cloak
            class="ad-step-body-inner"
            aria-live="polite"
            aria-busy="true"
        >
            <div class="flex flex-col items-center justify-center gap-2 py-10 px-4 text-primary">
                <div class="flex flex-col items-center gap-2 rounded-md bg-white dark:bg-bodybg px-5 py-3 shadow-lg border border-defaultborder dark:border-defaultborder/20">
                    <span
                        class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
                        role="status"
                        aria-label="{{ __('Loading section') }}"
                    ></span>
                    <span class="text-sm font-semibold">{{ __('Loading…') }}</span>
                </div>
            </div>
        </div>

        <div
            class="ad-step-body-inner"
            x-show="! loading && (! lazy || ready)"
            x-cloak
            wire:key="ad-step-body-{{ $stepKey }}-{{ $isReady ? 'ready' : 'pending' }}"
        >
            {{ $slot }}
        </div>
    </div>
</div>
