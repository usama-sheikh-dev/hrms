<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsProjects\HrmsProjectResource::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="create"
        text="Create"
        loadingText="Creating..."
    />
</x-reusable-form-actions>
