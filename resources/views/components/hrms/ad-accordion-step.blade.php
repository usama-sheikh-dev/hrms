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
    /**
     * Open this panel on first Alpine init (deep-link from dedicated module pages).
     * Prefer server hydration already done; this only expands the UI.
     */
    'initialOpen' => false,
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
    $initialOpen = (bool) $initialOpen;
@endphp

@once
    <script>
        {{-- Always reassign so a hard refresh / remorph picks up this fix (no stale || cache). --}}
        window.hrmsAdAccordionStep = function hrmsAdAccordionStep(config) {
            config = config || {};
            return {
                open: !!config.initialOpen,
                panelKey: config.panelKey || '',
                lazy: !!config.lazy,
                lazyMethod: config.lazyMethod || null,
                ready: !!config.ready,
                reloadOnOpen: !!config.reloadOnOpen,
                loading: false,
                closeOthers: !!config.closeOthers,
                hydrateSeq: 0,
                init() {
                    if (! window.__hrmsAccordionHydrate) {
                        window.__hrmsAccordionHydrate = { generation: 0 };
                    }
                    // Deep-link: expand this panel after first paint (server may already have hydrated).
                    if (this.open) {
                        const self = this;
                        this.$nextTick(function () {
                            self.applyOpen(false);
                        });
                    }
                },
                applyOpen(forceHydrate) {
                    try {
                        this.open = true;
                        if (this.closeOthers) {
                            window.dispatchEvent(new CustomEvent('hrms-employee-panels-close', {
                                detail: { except: this.panelKey },
                            }));
                        }
                        if (! this.lazy) {
                            this.finishOpen();
                        } else if (forceHydrate || this.reloadOnOpen || ! this.ready) {
                            // Deep-link with server-ready content: skip re-hydrate when already ready
                            // unless reloadOnOpen and forceHydrate — for deep-link init, avoid double fetch.
                            if (! forceHydrate && this.ready && ! this.reloadOnOpen) {
                                this.finishOpen();
                            } else if (! forceHydrate && this.ready && this.reloadOnOpen) {
                                // Already hydrated on the server for this request — show body.
                                this.finishOpen();
                            } else {
                                this.hydratePanel();
                            }
                        } else {
                            this.finishOpen();
                        }
                        this.$nextTick(() => {
                            try {
                                this.$el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            } catch (e) {}
                        });
                    } catch (e) {
                        this.loading = false;
                    }
                },
                openFromEvent(key) {
                    if (! key || key !== this.panelKey) {
                        return;
                    }
                    if (this.open) {
                        this.$nextTick(() => {
                            try {
                                this.$el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            } catch (e) {}
                        });
                        return;
                    }
                    this.applyOpen(false);
                },
                resolveWireId() {
                    let el = this.$el;
                    while (el) {
                        const id = el.getAttribute ? el.getAttribute('wire:id') : null;
                        if (id) {
                            return id;
                        }
                        el = el.parentElement;
                    }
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
                    const id = this.resolveWireId();
                    if (id) {
                        try {
                            const comp = window.Livewire.find(id);
                            if (comp) {
                                return comp;
                            }
                        } catch (e) {}
                    }
                    try {
                        for (const c of window.Livewire.all()) {
                            const n = String(c.name || '').toLowerCase();
                            if (n.includes('edit-hrms-employee') || n.includes('view-hrms-employee')) {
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
                isHydrateCurrent(seq) {
                    const bag = window.__hrmsAccordionHydrate;
                    return !!this.open
                        && seq === this.hydrateSeq
                        && !!bag
                        && seq === bag.generation;
                },
                callLazyMethod() {
                    const method = this.lazyMethod;
                    const wire = this.wireComponent();
                    const panelKey = this.panelKey;
                    if (! wire || ! method) {
                        return Promise.reject(new Error('hrms-accordion-wire-missing'));
                    }

                    // Fire the action immediately. Avoid extra Promise.resolve layers.
                    try {
                        if (typeof wire.call === 'function') {
                            return wire.call(method, panelKey);
                        }
                        if (typeof wire[method] === 'function') {
                            return wire[method](panelKey);
                        }
                    } catch (e) {
                        return Promise.reject(e);
                    }
                    return Promise.reject(new Error('hrms-accordion-wire-missing'));
                },
                hydratePanel() {
                    this.loading = true;
                    if (! window.__hrmsAccordionHydrate) {
                        window.__hrmsAccordionHydrate = { generation: 0 };
                    }
                    const bag = window.__hrmsAccordionHydrate;
                    bag.generation += 1;
                    const seq = bag.generation;
                    this.hydrateSeq = seq;
                    const self = this;

                    if (! self.isHydrateCurrent(seq)) {
                        return;
                    }

                    // Kick Livewire in the same click turn (no nextTick / chain).
                    let req;
                    try {
                        req = self.callLazyMethod();
                    } catch (e) {
                        self.loading = false;
                        return;
                    }

                    Promise.resolve(req)
                        .catch(function () {
                            if (! self.isHydrateCurrent(seq)) {
                                return Promise.reject(new Error('stale'));
                            }
                            return self.callLazyMethod();
                        })
                        .then(function () {
                            if (! self.isHydrateCurrent(seq)) {
                                return;
                            }
                            self.ready = true;
                            self.finishOpen();
                        })
                        .catch(function (err) {
                            if (err && err.message === 'stale') {
                                return;
                            }
                            if (self.hydrateSeq === seq) {
                                self.loading = false;
                            }
                        });
                },
                toggle() {
                    try {
                        if (this.open) {
                            this.open = false;
                            this.loading = false;
                            this.hydrateSeq = 0;
                            return;
                        }

                        // User click: always allow hydrate when reloadOnOpen.
                        this.open = true;
                        if (this.closeOthers) {
                            window.dispatchEvent(new CustomEvent('hrms-employee-panels-close', {
                                detail: { except: this.panelKey },
                            }));
                        }
                        if (! this.lazy) {
                            this.finishOpen();
                        } else if (this.reloadOnOpen || ! this.ready) {
                            this.hydratePanel();
                        } else {
                            this.finishOpen();
                        }
                    } catch (e) {
                        this.loading = false;
                    }
                },
            };
        };
    </script>
@endonce

{{-- Alpine owns open/loading; wire:ignore.self keeps that state while Livewire hydrates the body. --}}
{{-- Logic lives in window.hrmsAdAccordionStep — inline x-data cannot parse async/complex hydrate safely. --}}
<div
    class="ad-step hover:shadow-md transition-shadow duration-200"
    :class="{ 'is-open': open }"
    wire:key="ad-step-{{ $stepKey }}"
    wire:ignore.self
    x-data="hrmsAdAccordionStep({
        panelKey: @js($stepKey),
        lazy: @js($useLazy),
        lazyMethod: @js($lazyMethod),
        ready: @js($isReady),
        reloadOnOpen: @js($reloadOnOpen),
        closeOthers: @js($closeOthers),
        initialOpen: @js($initialOpen),
    })"
    x-on:hrms-employee-panels-close.window="
        if ($event.detail?.except !== panelKey) {
            open = false;
            loading = false;
            hydrateSeq = 0;
        }
    "
    x-on:hrms-employee-panels-open.window="openFromEvent($event.detail?.key)"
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
