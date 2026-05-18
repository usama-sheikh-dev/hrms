<div class="flex flex-wrap items-center justify-end gap-3 w-full mt-2 pt-4 border-t border-defaultborder dark:border-defaultborder/10">
    <x-reusable-form-cancel-link :href="\App\Filament\Pages\HrmsRecruitmentPipeline::getUrl()" />
    <x-reusable-livewire-save-button
        wireTarget="saveInterview"
        text="Save interview"
        loadingText="Saving..."
        class="ti-btn hrms-form-primary-action !border-0 btn-wave inline-flex items-center justify-center gap-1.5 shrink-0"
    />
</div>
