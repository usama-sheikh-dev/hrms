<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsEmployeeTypes\HrmsEmployeeTypeResource::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="create"
        text="Create"
        loadingText="Creating..."
    />
</x-reusable-form-actions>
