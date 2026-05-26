<div class="flex flex-wrap items-center justify-end gap-3 w-full">
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::listUrlForLevel(\App\Support\HrmsOrganogram::LEVEL_WING)" />
    <x-reusable-livewire-save-button
        wireTarget="create"
        text="Create wing"
        loadingText="Creating..."
        class="ti-btn hrms-form-primary-action !border-0 btn-wave inline-flex items-center justify-center gap-1.5 shrink-0"
    />
</div>
