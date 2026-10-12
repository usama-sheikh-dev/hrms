@php
    $typeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::employeeTypeIdForDesignation(
            method_exists($this, 'getRecord') ? $this->getRecord() : null
        );
@endphp
<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::listUrlForEmployeeType($typeId)" />
    <x-reusable-livewire-save-button
        wireTarget="save"
        text="Save changes"
        loadingText="Saving..."
    />
</x-reusable-form-actions>
