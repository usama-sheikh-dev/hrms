@props([])

<div {{ $attributes->class(['hrms-list-filter-toolbar flex flex-nowrap items-center justify-end gap-2 min-w-0 max-w-full overflow-visible']) }}>
    <div class="hrms-list-filter-toolbar__fields flex flex-nowrap items-center gap-2 shrink-0 min-w-0 overflow-visible">
        @isset($fields)
            {{ $fields }}
        @else
            {{ $slot }}
        @endisset
    </div>
    @isset($actions)
        @if(trim((string) $actions) !== '')
            <div class="hrms-list-filter-toolbar__actions inline-flex flex-nowrap items-center gap-2 shrink-0 overflow-visible">
                {{ $actions }}
            </div>
        @endif
    @endisset
</div>
