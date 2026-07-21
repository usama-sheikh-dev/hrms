<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="$this::getResource()::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="create"
        text="Create"
        loadingText="Creating..."
    />
</x-reusable-form-actions>
