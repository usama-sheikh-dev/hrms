@php
    $typeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : (filled($this->data['employeeTypeId'] ?? null)
            ? (int) $this->data['employeeTypeId']
            : null);
@endphp
<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource::listUrlForEmployeeType($typeId)" />
    <x-reusable-livewire-save-button
        wireTarget="create"
        text="Create"
        loadingText="Creating..."
    />
</x-reusable-form-actions>
