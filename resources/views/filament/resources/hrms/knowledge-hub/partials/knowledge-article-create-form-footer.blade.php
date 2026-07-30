<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="create"
        text="{{ __('Create') }}"
        loadingText="{{ __('Creating...') }}"
    />
</x-reusable-form-actions>
