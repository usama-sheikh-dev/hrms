<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="saveChanges"
        text="Save changes"
        loadingText="Saving..."
    />
</x-reusable-form-actions>
