@props([
    'wireTarget' => '',
    /** When true, show immediately on option click (cascade parents that load dependents). */
    'eagerSelect' => true,
    /**
     * Option values that actually cascade / reveal fields (e.g. ['yes']).
     * Empty = any option may show the loader. Non-empty = only those values;
     * wire:loading is skipped so inert options (e.g. Dual Nationality → No) stay quiet.
     */
    'onlyValues' => [],
])

@php
    $onlyValues = array_values(array_filter(array_map('strval', (array) $onlyValues), static fn (string $v): bool => $v !== ''));
    $filterByValue = $onlyValues !== [];
@endphp

{{--
    Same cascade loader as Organization (org-unit-form-fields):
    inline "Loading…" under the field — not an absolute overlay on the input.

    - wire:loading.delay.none: show when Livewire request for wireTarget starts
      (omitted when onlyValues is set — inert options must not flash Loading…)
    - eagerSelect mousedown / hrms-cascade-select: paint immediately only when this
      field cascades (loads dependent options). Leaf fields omit this component.
--}}
<div
    data-hrms-cascade-loader
    @unless($filterByValue)
        wire:loading.delay.none.flex
        @if (filled($wireTarget))
            wire:target="{{ $wireTarget }}"
        @endif
    @endunless
    {{ $attributes->class(['items-center', 'gap-2', 'mt-2', 'text-sm', 'text-primary']) }}
    style="display: none;"
    role="status"
    aria-live="polite"
    x-data
    x-init="
        const el = $el;
        const col = el.parentElement;
        if (! col) {
            return;
        }
        const eager = @js((bool) $eagerSelect);
        const onlyValues = @js($onlyValues);
        const filterByValue = onlyValues.length > 0;
        const valueAllowed = (value) => {
            if (! filterByValue) {
                return true;
            }
            return onlyValues.includes(String(value ?? ''));
        };
        let pending = false;
        const show = () => {
            pending = true;
            el.style.setProperty('display', 'flex');
        };
        const hide = () => {
            pending = false;
            el.style.display = 'none';
        };
        if (eager) {
            // Show as soon as an option is chosen (cascade parents that reload dependents).
            if (! filterByValue) {
                col.addEventListener('hrms-cascade-select', show);
            }
            col.addEventListener('mousedown', (event) => {
                const li = event.target && event.target.closest
                    ? event.target.closest('li[data-value]')
                    : null;
                if (! li) {
                    return;
                }
                const dd = col.querySelector('[data-dropdown-options]');
                if (! ((dd && dd.contains(li)) || col.contains(li))) {
                    return;
                }
                if (! valueAllowed(li.getAttribute('data-value'))) {
                    return;
                }
                show();
            }, true);
        }
        if (window.Livewire && typeof Livewire.hook === 'function') {
            Livewire.hook('request', ({ succeed, fail }) => {
                if (! pending) {
                    return;
                }
                succeed(hide);
                fail(hide);
            });
        }
    "
>
    <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
    <span>{{ __('Loading…') }}</span>
</div>
