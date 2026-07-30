@props([
    'title',
    /** inline: title + controls on one row. toolbar: title + filters same row. stacked-toolbar: title on top, filters below. */
    'layout' => 'inline',
])

@php
    $hasFiltersRow = isset($filters);
@endphp

@if($layout === 'toolbar')
    <div {{ $attributes->class([
        'box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 overflow-visible',
        'hrms-list-box-header hrms-list-box-header--toolbar flex flex-wrap items-center justify-start gap-x-4 gap-y-2 min-w-0',
    ]) }}>
        <h5 class="box-title hrms-list-box-header__title mb-0 shrink-0 self-start text-start text-slate-800 font-semibold text-[0.9375rem] leading-tight">{{ $title }}</h5>
        <div class="hrms-list-box-header__toolbar flex-1 min-w-0">
            {{ $slot }}
        </div>
    </div>
@elseif($layout === 'stacked-toolbar')
    <div {{ $attributes->class([
        'box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 overflow-visible',
        'hrms-list-box-header hrms-list-box-header--stacked-toolbar flex flex-col items-start gap-2.5 min-w-0',
    ]) }}>
        <h5 class="box-title hrms-list-box-header__title mb-0 w-full shrink-0 self-start text-start text-slate-800 font-semibold text-[0.9375rem] leading-tight">{{ $title }}</h5>
        <div class="hrms-list-box-header__toolbar w-full min-w-0">
            {{ $slot }}
        </div>
    </div>
@elseif($hasFiltersRow)
    <div {{ $attributes->class([
        'box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 overflow-visible',
        'hrms-list-box-header hrms-list-box-header--stacked flex flex-col items-start gap-2.5',
    ]) }}>
        <h5 class="box-title hrms-list-box-header__title mb-0 w-full self-start text-start text-slate-800 font-semibold text-[0.9375rem]">{{ $title }}</h5>
        <div class="hrms-list-box-header__toolbar w-full min-w-0">
            @if(isset($filters) && trim((string) $filters) !== '')
                <x-hrms.list-filter-toolbar>
                    <x-slot:fields>{{ $filters }}</x-slot:fields>
                </x-hrms.list-filter-toolbar>
            @endif
            @if(trim((string) $slot) !== '')
                <div class="mt-2">{{ $slot }}</div>
            @endif
        </div>
    </div>
@else
    <div {{ $attributes->class([
        'box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 overflow-visible',
        'hrms-list-box-header hrms-list-box-header--inline flex flex-wrap items-center justify-start gap-x-4 gap-y-2 min-w-0',
    ]) }}>
        <h5 class="box-title hrms-list-box-header__title mb-0 shrink-0 self-start text-start text-slate-800 font-semibold text-[0.9375rem]">{{ $title }}</h5>
        <div class="hrms-list-box-header__tools flex flex-wrap items-center gap-2 justify-end flex-1 min-w-0 ms-auto">
            {{ $slot }}
        </div>
    </div>
@endif
