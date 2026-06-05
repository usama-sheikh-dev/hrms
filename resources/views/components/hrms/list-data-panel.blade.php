@props([
    'title',
])

<div {{ $attributes->class(['col-span-12']) }}>
    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
        <x-hrms.list-box-header :title="$title" layout="toolbar" class="overflow-visible">
            @if(isset($filters) && trim((string) $filters) !== '')
                <x-hrms.list-filter-toolbar>
                    <x-slot:fields>{{ $filters }}</x-slot:fields>
                </x-hrms.list-filter-toolbar>
            @endif
        </x-hrms.list-box-header>
        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
            @isset($beforeTable)
                {{ $beforeTable }}
            @endisset
            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
