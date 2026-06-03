@props([
    'title',
])

<div {{ $attributes->class([
    'box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5',
    'flex items-center justify-between flex-wrap gap-3 overflow-visible',
]) }}>
    <h5 class="box-title mb-0 shrink-0 text-slate-800 font-semibold text-base">{{ $title }}</h5>
    <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
        {{ $slot }}
    </div>
</div>
