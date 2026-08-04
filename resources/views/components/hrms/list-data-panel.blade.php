@props([
    'title',
])

<div {{ $attributes->class(['col-span-12']) }}>
    <div class="box overflow-visible">
        <x-hrms.list-box-header :title="$title" layout="toolbar" class="overflow-visible">
            @if(isset($filters) && trim((string) $filters) !== '')
                <x-hrms.list-filter-toolbar>
                    <x-slot:fields>{{ $filters }}</x-slot:fields>
                </x-hrms.list-filter-toolbar>
            @endif
        </x-hrms.list-box-header>
        <div class="box-body">
            @isset($beforeTable)
                {{ $beforeTable }}
            @endisset
            <div class="table-bordered overflow-auto relative min-h-[120px]">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
