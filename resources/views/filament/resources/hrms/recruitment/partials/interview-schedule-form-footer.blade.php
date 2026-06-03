<x-reusable-form-actions class="mt-2 pt-4 border-t border-defaultborder dark:border-defaultborder/10">
    <x-reusable-form-cancel-link :href="\App\Filament\Pages\HrmsRecruitmentPipeline::getUrl()" />
    <x-reusable-livewire-save-button
        wireTarget="saveInterview"
        text="Save interview"
        loadingText="Saving..."
    />
</x-reusable-form-actions>
