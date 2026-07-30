<x-reusable-form-actions>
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
        class="ti-btn ti-btn-primary !border-0 btn-wave waves-effect waves-light inline-flex items-center justify-center shrink-0"
    >
        <span wire:loading.remove wire:target="publishJob"><i class="ri-send-plane-line"></i> Publish</span>
        <span wire:loading wire:target="publishJob">Publishing…</span>
    </button>
</x-reusable-form-actions>
