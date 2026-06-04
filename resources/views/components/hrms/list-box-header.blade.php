@props([
    'title',
])

@php
    $hasFiltersRow = isset($filters);
@endphp

@if($hasFiltersRow)
    <div {{ $attributes->class([
        'box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 overflow-visible',
        'hrms-list-box-header hrms-list-box-header--stacked flex flex-col gap-3',
    ]) }}>
        <div class="flex items-center justify-between flex-wrap gap-3 w-full min-w-0">
            <h5 class="box-title mb-0 shrink-0 text-slate-800 font-semibold text-base">{{ $title }}</h5>
            <div class="flex items-center gap-3 flex-nowrap justify-end ms-auto min-w-0">
                {{ $slot }}
            </div>
        </div>
        <div class="hrms-list-box-header__filters flex items-center gap-3 flex-nowrap justify-end w-full min-w-0 overflow-x-auto">
            {{ $filters }}
        </div>
    </div>
@else
    <div {{ $attributes->class([
        'box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 overflow-visible',
        'hrms-list-box-header flex items-center justify-between gap-3',
    ]) }}>
        <h5 class="box-title mb-0 shrink-0 text-slate-800 font-semibold text-base">{{ $title }}</h5>
        <div class="hrms-list-box-header__tools flex items-center gap-3 flex-nowrap justify-end ms-auto min-w-0 overflow-x-auto">
            {{ $slot }}
        </div>
    </div>
@endif
