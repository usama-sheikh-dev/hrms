@php
    $level = $this->orgLevel ?? \App\Support\HrmsOrganogram::LEVEL_WING;
@endphp
<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::listUrlForLevel($level, \App\Support\HrmsOrganogram::routeParametersFromRequest())" />
    <x-reusable-livewire-save-button
        wireTarget="create"
        text="Create"
        loadingText="Creating..."
    />
</x-reusable-form-actions>
