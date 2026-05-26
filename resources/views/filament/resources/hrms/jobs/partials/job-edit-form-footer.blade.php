<div class="flex flex-wrap items-center justify-end gap-3 w-full">
    <x-reusable-form-cancel-link :href="\App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('view', ['record' => $this->record])" />
    <button
        type="button"
        wire:click="saveDraft"
        wire:loading.attr="disabled"
        wire:target="saveDraft,publishJob"
        class="ti-btn ti-btn-secondary btn-wave inline-flex items-center justify-center gap-1.5 shrink-0"
    >
        <span wire:loading.remove wire:target="saveDraft">Save draft</span>
        <span wire:loading wire:target="saveDraft">Saving…</span>
    </button>
    <button
        type="button"
        wire:click="publishJob"
        wire:loading.attr="disabled"
        wire:target="saveDraft,publishJob"
        class="ti-btn hrms-form-primary-action !border-0 btn-wave inline-flex items-center justify-center gap-1.5 shrink-0"
    >
        <span wire:loading.remove wire:target="publishJob"><i class="ri-send-plane-line"></i> Publish</span>
        <span wire:loading wire:target="publishJob">Publishing…</span>
    </button>
</div>
