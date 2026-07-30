<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="create"
        text="Submit"
        loadingText="Saving..."
    />
</x-reusable-form-actions>
