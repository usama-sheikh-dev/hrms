{{--
    Table row Actions dropdown — registration_sys pattern + fixed menu (tableRowActionsDropdown.js).
    Pass a unique dropdownId per row (e.g. 'dropdownRow'.$record->id). Slot = <li>...</li> items.
--}}
@props([
    'dropdownId',
    'wireKey' => null,
    'label' => null,
])

@php
    $resolvedWireKey = filled($wireKey) ? $wireKey : 'hrms-row-dd-'.$dropdownId;
    $resolvedLabel = filled($label) ? (string) $label : __('Actions');
@endphp

{{-- wire:ignore: keep Actions DOM stable when More/modals remorph the parent Livewire view --}}
<div
    {{ $attributes->class(['hs-dropdown', 'ti-dropdown', '--prevent-on-load-init']) }}
    wire:key="{{ $resolvedWireKey }}"
    wire:ignore
    data-table-actions-dropdown
    data-hs-dropdown-strategy="fixed"
>
    <button
        type="button"
        class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
        id="{{ $dropdownId }}"
        aria-expanded="false"
    >
        {{ $resolvedLabel }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
    </button>
    <ul class="hs-dropdown-menu ti-dropdown-menu hidden" aria-labelledby="{{ $dropdownId }}">
        {{ $slot }}
    </ul>
</div>
