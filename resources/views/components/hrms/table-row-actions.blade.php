{{--
    HRMS custom lists: same Actions control as departments / designations / employees / attendances.
    Pass a unique dropdownId per row (e.g. 'dropdownDept'.$department->id). Slot = <li>...</li> items.
--}}
@props([
    'dropdownId',
])
<div {{ $attributes->class(['hs-dropdown', 'ti-dropdown']) }}>
    <button
        type="button"
        class="ti-btn ti-btn-sm hrms-ref-btn-primary !border-0 ti-dropdown-toggle hs-dropdown-toggle"
        id="{{ $dropdownId }}"
        aria-expanded="false"
    >
        Actions<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
    </button>
    <ul class="hs-dropdown-menu ti-dropdown-menu hidden" aria-labelledby="{{ $dropdownId }}">
        {{ $slot }}
    </ul>
</div>
