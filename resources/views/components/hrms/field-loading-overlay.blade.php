@props([
    'wireTarget' => '',
])

{{--
    Same cascade loader as Organization (org-unit-form-fields):
    inline "Loading…" under the field — not an absolute overlay on the input.

    - wire:loading.delay.none: show when Livewire request for wireTarget starts
    - mousedown show: paint immediately on option click (before round-trip), without
      Alpine x-bind:style (that cleared display:none on page load)
--}}
<div
    data-hrms-cascade-loader
    wire:loading.delay.none.flex
    @if (filled($wireTarget))
        wire:target="{{ $wireTarget }}"
    @endif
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
        let pending = false;
        const show = () => {
            pending = true;
            el.style.setProperty('display', 'flex');
        };
        const hide = () => {
            pending = false;
            el.style.display = 'none';
        };
        col.addEventListener('mousedown', (event) => {
            const li = event.target && event.target.closest
                ? event.target.closest('li[data-value]')
                : null;
            if (! li || ! col.contains(li)) {
                return;
            }
            show();
        }, true);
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
