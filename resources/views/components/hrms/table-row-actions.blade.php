{{--
    Table row Actions dropdown — matches registration_sys-1 list tables (institutes, user-management, etc.).
    Pass a unique dropdownId per row (e.g. 'dropdownDept'.$department->id). Slot = <li>...</li> items.
--}}
@props([
    'dropdownId',
    'wireKey' => null,
])

<div
    {{ $attributes->class(['hs-dropdown', 'ti-dropdown']) }}
    @if(filled($wireKey)) wire:key="{{ $wireKey }}" @endif
    data-hs-dropdown-strategy="fixed"
>
    <button
        type="button"
        class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
        id="{{ $dropdownId }}"
        aria-expanded="false"
    >
        Actions<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
    </button>
    <ul class="hs-dropdown-menu ti-dropdown-menu hidden" aria-labelledby="{{ $dropdownId }}">
        {{ $slot }}
    </ul>
</div>
