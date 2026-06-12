<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="save"
        text="{{ __('Save changes') }}"
        loadingText="{{ __('Saving...') }}"
    />
</x-reusable-form-actions>
