@props([])

<div class="hrms-list-filter-toolbar">
    <div class="hrms-list-filter-toolbar__fields">
        @isset($fields)
            {{ $fields }}
        @else
            {{ $slot }}
        @endisset
    </div>
    @isset($actions)
        @if(trim((string) $actions) !== '')
            <div class="hrms-list-filter-toolbar__actions">
                {{ $actions }}
            </div>
        @endif
    @endisset
</div>
