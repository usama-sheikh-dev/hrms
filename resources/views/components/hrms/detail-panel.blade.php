@props([
    'title',
])

<div {{ $attributes->class(['box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden h-full']) }}>
    <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5">
        <h5 class="box-title mb-0">{{ $title }}</h5>
    </div>
    <div class="box-body hrms-ref-panel-body px-4 py-4 md:px-5 bg-white">
        {{ $slot }}
    </div>
</div>
