{{--
    Table row Actions dropdown — matches registration_sys-1 list tables (institutes, user-management, etc.).
    Pass a unique dropdownId per row (e.g. 'dropdownRow'.$record->id). Slot = <li>...</li> items.
--}}
@props([
    'dropdownId',
    'wireKey' => null,
])

@php
    $resolvedWireKey = filled($wireKey) ? $wireKey : 'hrms-row-dd-'.$dropdownId;
@endphp

<div
    {{ $attributes->class(['hs-dropdown', 'ti-dropdown', 'relative']) }}
    wire:key="{{ $resolvedWireKey }}"
    data-hs-dropdown-strategy="absolute"
    data-hs-dropdown-placement="bottom-end"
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
