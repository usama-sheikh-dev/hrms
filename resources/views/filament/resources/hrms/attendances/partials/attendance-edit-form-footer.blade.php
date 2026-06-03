<x-reusable-form-actions>
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource::getUrl('index')" />
    <x-reusable-livewire-save-button
        wireTarget="save"
        text="Save"
        loadingText="Saving..."
    />
</x-reusable-form-actions>
