@props([
    'stepKey',
    'index' => null,
    'title',
    'icon' => null,
    /** fields | records | form */
    'mode' => 'fields',
    'provided' => 0,
    'total' => 0,
    'recordCount' => null,
    'subtitle' => null,
    /** Hide mini-bar + progress pill (Edit form panels). */
    'showProgress' => true,
    /**
     * Livewire method to hydrate body on first/open:
     * ensureViewSectionReady | ensureModuleFormReady | focusEmployeeModule
     */
    'lazyMethod' => null,
    'ready' => false,
    /**
     * When true (Edit Employee), every open shows Loading… and awaits lazyMethod
     * so the section reloads fresh data — not only the first open.
     */
    'reloadOnOpen' => false,
    /** When true, opening this panel closes other hrms accordion panels. */
    'closeOthers' => false,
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
    } elseif ($mode === 'form') {
        $pillLabel = null;
        $subLabel = $subtitle ?? __('Expand to edit');
    } else {
        $pillLabel = $provided.'/'.$total.' '.__('provided');
        $subLabel = $total.' '.($total === 1 ? __('field') : __('fields'));
    }
    if (filled($subtitle) && $mode !== 'form') {
        $subLabel = $subtitle;
    }

    $lazyMethod = is_string($lazyMethod) && $lazyMethod !== '' ? $lazyMethod : null;
    $useLazy = $lazyMethod !== null
        && isset($this)
        && is_object($this)
        && method_exists($this, $lazyMethod);
    $isReady = (bool) $ready;
    $reloadOnOpen = (bool) $reloadOnOpen;
    $showProgress = (bool) $showProgress;
    $closeOthers = (bool) $closeOthers;
@endphp

{{-- Alpine owns open/loading; wire:ignore.self keeps that state while Livewire hydrates the body. --}}
{{-- Do not use $wire — under wire:ignore Livewire throws "Could not find Livewire component"; resolve via wire:id. --}}
<div
    class="ad-step hover:shadow-md transition-shadow duration-200"
    :class="{ 'is-open': open }"
    wire:key="ad-step-{{ $stepKey }}"
    wire:ignore.self
    x-data="{
        open: false,
        panelKey: @js($stepKey),
        lazy: @js($useLazy),
        lazyMethod: @js($lazyMethod),
        ready: @js($isReady),
        reloadOnOpen: @js($reloadOnOpen),
        loading: false,
        closeOthers: @js($closeOthers),
        wireId: null,
        init() {
            this.wireId = this.resolveWireId();
        },
        resolveWireId() {
            // Prefer an ancestor wire:id (normal Livewire root).
            let el = this.$el;
            while (el) {
                const id = el.getAttribute ? el.getAttribute('wire:id') : null;
                if (id) {
                    return id;
                }
                el = el.parentElement;
            }
            // Edit page can end up with wire:id on a nested <style> inside .fi-hrms-shell.
            const shell = this.$el.closest('.fi-hrms-shell');
            if (shell) {
                if (shell.getAttribute('wire:id')) {
                    return shell.getAttribute('wire:id');
                }
                const nested = shell.querySelector('[wire\\:id]');
                if (nested) {
                    return nested.getAttribute('wire:id');
                }
            }
            return null;
        },
        wireComponent() {
            if (! window.Livewire || typeof window.Livewire.find !== 'function') {
                return null;
            }
            const id = this.wireId || this.resolveWireId();
            if (id) {
                try {
                    const comp = window.Livewire.find(id);
                    if (comp) {
                        this.wireId = id;
                        return comp;
                    }
                } catch (e) {}
            }
            // Last resort: locate the employee View/Edit page component by name.
            try {
                for (const c of window.Livewire.all()) {
                    const n = String(c.name || '').toLowerCase();
                    if (n.includes('edit-hrms-employee') || n.includes('view-hrms-employee')) {
                        this.wireId = c.id;
                        return c;
                    }
                }
            } catch (e) {}
            return null;
        },
        finishOpen() {
            this.loading = false;
            this.$nextTick(() => {
                window.initHrmsFlatpickrDates?.(this.$el.querySelector('.ad-step-panel') || this.$el);
            });
        },
        hydratePanel() {
            this.loading = true;
            const wire = this.wireComponent();
            const method = this.lazyMethod;
            if (! wire || ! method || typeof wire[method] !== 'function') {
                this.ready = true;
                this.finishOpen();
                return;
            }

            Promise.resolve(wire[method](this.panelKey))
                .then(() => {
                    this.ready = true;
                    this.finishOpen();
                })
                .catch(() => {
                    this.loading = false;
                });
        },
        toggle() {
            try {
                if (this.open) {
                    this.open = false;
                    this.loading = false;
                    return;
                }

                if (this.closeOthers) {
                    window.dispatchEvent(new CustomEvent('hrms-employee-panels-close', {
                        detail: { except: this.panelKey },
                    }));
                }

                this.open = true;

                if (! this.lazy) {
                    this.finishOpen();
                    return;
                }

                // Edit: always Loading… + reload. View: first open only.
                if (this.reloadOnOpen || ! this.ready) {
                    this.hydratePanel();
                    return;
                }

                // Already hydrated (View) — open without loader; optional quiet sync.
                this.finishOpen();
                const warmWire = this.wireComponent();
                const warmMethod = this.lazyMethod;
                if (warmWire && warmMethod && typeof warmWire[warmMethod] === 'function') {
                    Promise.resolve(warmWire[warmMethod](this.panelKey)).catch(() => {});
                }
            } catch (e) {
                this.loading = false;
            }
        },
    }"
    x-on:hrms-employee-panels-close.window="
        if ($event.detail?.except !== panelKey) {
            open = false;
            loading = false;
        }
    "
>
    <button
        type="button"
        class="ad-step-head hover:bg-defaultbackground/60 dark:hover:bg-bodybg transition-colors duration-150"
        x-on:click.stop="toggle()"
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
            @if(filled($subLabel))
                <div class="ad-step-sub">
                    @if($showProgress && $mode !== 'form')
                        <span class="ad-mini-bar">
                            <span class="ad-mini-bar-fill" style="width: {{ $pct }}%"></span>
                        </span>
                    @endif
                    <span>{{ $subLabel }}</span>
                </div>
            @endif
        </div>
        @if($showProgress && filled($pillLabel))
            <span class="ad-progress-pill {{ $pillClass }}">{{ $pillLabel }}</span>
        @endif
        <svg class="ad-chevron" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </button>

    <div x-show="open" x-cloak class="ad-step-panel">
        <div
            x-show="loading"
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
            x-show="! loading"
            x-cloak
            wire:key="ad-step-body-{{ $stepKey }}-{{ $isReady ? 'ready' : 'pending' }}"
        >
            {{ $slot }}
        </div>
    </div>
</div>
