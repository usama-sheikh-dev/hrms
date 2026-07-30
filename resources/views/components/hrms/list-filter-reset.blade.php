@props([
    'show' => false,
])

@if($show)
    <button
        type="button"
        wire:click="resetFilters"
        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave hrms-list-filter-action-btn shrink-0 whitespace-nowrap"
        title="Reset all filters"
    >
        <i class="ri-refresh-line me-1"></i>Reset Filters
    </button>
@endif
