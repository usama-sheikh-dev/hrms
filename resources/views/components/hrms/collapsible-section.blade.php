@props([
    'title',
    'open' => false,
    'count' => null,
    'countLabel' => null,
    'manageAction' => null,
    'compact' => true,
    'icon' => null,
    'index' => null,
    /** Stable Livewire key segment — required for edit modules so Alpine open state survives morphs */
    'key' => null,
    /** numbered = View-style accordion (index + subtitle + Click to expand) */
    'variant' => 'default',
    /** When true, first open calls Livewire ensureModuleFormReady(key) in the background */
    'lazyModule' => false,
])

@php
    $stableKey = $key
        ?? ($index !== null ? 'idx-'.$index : \Illuminate\Support\Str::slug((string) $title));
    $recordKey = '';
    try {
        if (isset($this) && is_object($this) && method_exists($this, 'getRecord')) {
            $recordKey = (string) ($this->getRecord()?->getKey() ?? '');
        }
    } catch (\Throwable) {
        $recordKey = '';
    }
    $sectionId = 'hrms-collapse-'.$stableKey.($recordKey !== '' ? '-r'.$recordKey : '');
    $isNumbered = $variant === 'numbered' || $index !== null;
    $subtitle = $countLabel;
    if ($subtitle === null && $count !== null) {
        $subtitle = $count === 1
            ? __('1 record')
            : __(':count records', ['count' => $count]);
    }
    $startsOpen = (bool) $open;
    $componentSupportsLazy = isset($this)
        && is_object($this)
        && method_exists($this, 'ensureModuleFormReady');
    $componentSupportsFocus = isset($this)
        && is_object($this)
        && method_exists($this, 'focusEmployeeModule');
    // Only call Edit-page Livewire helpers when they exist (Profile / View are open-only).
    $useLazyHydrate = (bool) $lazyModule && $componentSupportsLazy;
    $useFocusOnOpen = ! $useLazyHydrate && $componentSupportsFocus;
    $alreadyReady = $useLazyHydrate
        && property_exists($this, 'readyModules')
        && (bool) ($this->readyModules[$stableKey] ?? false);
@endphp

{{--
  Alpine owns open/close (instant). Livewire only hydrates lazy forms in the background.
  wire:ignore.self keeps Alpine open state across remorphs when the form HTML arrives.
--}}
<div
    {{ $attributes->class(['col-span-12', 'hrms-emp-panel-wrap']) }}
    wire:key="{{ $sectionId }}"
    wire:ignore.self
    x-data="{
        open: @js($startsOpen),
        panelKey: @js($stableKey),
        lazy: @js($useLazyHydrate),
        focusOnOpen: @js($useFocusOnOpen),
        hydrateRequested: @js($alreadyReady),
        loading: false,
        toggle() {
            if (this.open) {
                this.open = false;
                this.loading = false;
                return;
            }

            window.dispatchEvent(new CustomEvent('hrms-employee-panels-close', {
                detail: { except: this.panelKey },
            }));

            this.open = true;
            this.loading = true;

            this.$nextTick(() => {
                window.initHrmsFlatpickrDates?.(this.$el.querySelector('.hrms-emp-panel') || document);
            });

            const done = () => {
                this.loading = false;
                this.$nextTick(() => {
                    window.initHrmsFlatpickrDates?.(this.$el.querySelector('.hrms-emp-panel') || document);
                });
            };

            if (this.lazy) {
                this.hydrateRequested = true;
                Promise.resolve(this.$wire.ensureModuleFormReady(this.panelKey))
                    .then(done)
                    .catch(() => {
                        this.hydrateRequested = false;
                        this.loading = false;
                    });
            } else if (this.focusOnOpen) {
                Promise.resolve(this.$wire.focusEmployeeModule(this.panelKey))
                    .then(done)
                    .catch(() => { this.loading = false; });
            } else {
                done();
            }
        },
    }"
    x-on:hrms-employee-panels-close.window="
        if ($event.detail?.except !== panelKey) {
            open = false;
            loading = false;
        }
    "
    x-on:hrms-employee-panel-open.window="
        const targets = Array.isArray($event.detail?.panels)
            ? $event.detail.panels
            : ($event.detail?.panel ? [$event.detail.panel] : []);
        if (! targets.includes(panelKey)) {
            return;
        }
        open = true;
        loading = true;
        $nextTick(() => {
            window.initHrmsFlatpickrDates?.($el.querySelector('.hrms-emp-panel') || document);
        });
        const done = () => {
            loading = false;
            $nextTick(() => {
                window.initHrmsFlatpickrDates?.($el.querySelector('.hrms-emp-panel') || document);
            });
        };
        if (lazy) {
            hydrateRequested = true;
            Promise.resolve($wire.ensureModuleFormReady(panelKey))
                .then(done)
                .catch(() => {
                    hydrateRequested = false;
                    loading = false;
                });
        } else if (focusOnOpen) {
            Promise.resolve($wire.focusEmployeeModule(panelKey))
                .then(done)
                .catch(() => { loading = false; });
        } else {
            done();
        }
    "
>
    <div
        @class([
            'hrms-emp-panel',
            'hrms-emp-panel--numbered' => $isNumbered,
            'hrms-emp-panel--open' => $startsOpen,
        ])
        :class="{ 'hrms-emp-panel--open': open }"
    >
        <div class="hrms-emp-panel__header">
            <button
                type="button"
                class="hrms-emp-panel__toggle"
                @click.stop="toggle()"
                :aria-expanded="open.toString()"
            >
                @if($isNumbered && $index !== null)
                    <span class="hrms-emp-panel__index" aria-hidden="true">{{ $index }}</span>
                    <span class="hrms-emp-panel__text">
                        <span class="hrms-emp-panel__title">{{ $index }}. {{ $title }}</span>
                        @if(filled($subtitle))
                            <span class="hrms-emp-panel__subtitle">{{ $subtitle }}</span>
                        @endif
                    </span>
                    <span class="hrms-emp-panel__expand ms-auto">
                        <span class="hrms-emp-panel__expand-label" x-text="open ? @js(__('Click to collapse')) : @js(__('Click to expand'))"></span>
                        <i
                            class="ri-loader-2-fill animate-spin text-base text-slate-400 me-1"
                            x-show="loading"
                            x-cloak
                            aria-hidden="true"
                        ></i>
                        <i class="ri-arrow-down-s-line hrms-emp-panel__chevron-icon" :class="{ 'rotate-180': open }" aria-hidden="true"></i>
                    </span>
                @else
                    @if(filled($icon))
                        <span class="hrms-emp-panel__icon" aria-hidden="true">
                            <i class="{{ $icon }}"></i>
                        </span>
                    @endif
                    <span class="hrms-emp-panel__title">{{ $title }}</span>
                    @if($count !== null)
                        <span class="hrms-emp-panel__count">{{ $count }}</span>
                    @endif
                    <span class="hrms-emp-panel__chevron ms-auto inline-flex items-center gap-1" aria-hidden="true">
                        <i
                            class="ri-loader-2-fill animate-spin text-base text-slate-400"
                            x-show="loading"
                            x-cloak
                        ></i>
                        <i class="ri-arrow-down-s-line" :class="{ 'rotate-180': open }"></i>
                    </span>
                @endif
            </button>

            @if(filled($manageAction))
                <button
                    type="button"
                    class="ti-btn ti-btn-xs ti-btn-outline-primary !border-primary/30 btn-wave hrms-emp-panel__manage"
                    wire:click="{{ $manageAction }}"
                >
                    <i class="ri-edit-line me-1"></i>{{ __('Manage') }}
                </button>
            @endif
        </div>

        {{-- No inline style="display:none" — that fought Alpine after Livewire remorphs. --}}
        <div
            class="hrms-emp-panel__body"
            x-show="open"
            x-cloak
        >
            <div
                x-show="loading"
                x-cloak
                class="flex items-center gap-2 py-3 text-sm text-slate-500"
            >
                <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                <span>{{ __('Opening…') }}</span>
            </div>
            <div x-show="! loading">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
