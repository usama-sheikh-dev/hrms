@php
    $level = method_exists($this, 'getRecord') ? ($this->getRecord()?->level ?? \App\Support\HrmsOrganogram::LEVEL_WING) : \App\Support\HrmsOrganogram::LEVEL_WING;
@endphp
<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::listUrlForLevel($level, \App\Support\HrmsOrganogram::routeParametersFromRequest())" />
    <x-reusable-livewire-save-button
        wireTarget="save"
        text="Save changes"
        loadingText="Saving..."
    />
</x-reusable-form-actions>
