@php
    $typeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : (int) (method_exists($this, 'getRecord') ? ($this->getRecord()?->employeeTypeId ?? 0) : 0);
@endphp
<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource::listUrlForEmployeeType($typeId > 0 ? $typeId : null)" />
    <x-reusable-livewire-save-button
        wireTarget="save"
        text="Save changes"
        loadingText="Saving..."
    />
</x-reusable-form-actions>
