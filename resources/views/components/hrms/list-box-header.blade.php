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
        'box-header flex items-center justify-between flex-wrap gap-3',
        'hrms-list-box-header hrms-list-box-header--toolbar overflow-visible',
    ]) }}>
        <h5 class="box-title mb-0 shrink-0">{{ $title }}</h5>
        <div class="hrms-list-box-header__toolbar flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
            {{ $slot }}
        </div>
    </div>
@elseif($layout === 'stacked-toolbar')
    <div {{ $attributes->class([
        'box-header flex flex-col items-start gap-3',
        'hrms-list-box-header hrms-list-box-header--stacked-toolbar overflow-visible',
    ]) }}>
        <h5 class="box-title mb-0 w-full shrink-0">{{ $title }}</h5>
        {{-- overflow-visible so reusable-dropdown menus are not clipped --}}
        <div class="hrms-list-box-header__toolbar w-full min-w-0 flex items-center gap-2 flex-wrap justify-end overflow-visible">
            {{ $slot }}
        </div>
    </div>
@elseif($hasFiltersRow)
    <div {{ $attributes->class([
        'box-header flex flex-col items-start gap-3',
        'hrms-list-box-header hrms-list-box-header--stacked overflow-visible',
    ]) }}>
        <h5 class="box-title mb-0 w-full">{{ $title }}</h5>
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
        'box-header flex items-center justify-between flex-wrap gap-3',
        'hrms-list-box-header hrms-list-box-header--inline overflow-visible',
    ]) }}>
        <h5 class="box-title mb-0 shrink-0">{{ $title }}</h5>
        <div class="hrms-list-box-header__tools flex flex-wrap items-center gap-3 justify-end flex-1 min-w-0">
            {{ $slot }}
        </div>
    </div>
@endif
