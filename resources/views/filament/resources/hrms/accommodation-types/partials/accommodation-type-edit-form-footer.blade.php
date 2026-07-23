<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsAccommodationTypes\HrmsAccommodationTypeResource::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="save"
        text="Save changes"
        loadingText="Saving..."
    />
</x-reusable-form-actions>
