<div class="mt-4 pt-4 border-t border-slate-200/90 flex flex-wrap gap-2 justify-end">
    <x-reusable-form-cancel-link :href="$cancelUrl" />
    <button
        type="button"
        wire:click="saveDraft"
        wire:loading.attr="disabled"
        wire:target="saveDraft,publishJob"
        class="ti-btn ti-btn-outline-primary btn-wave inline-flex items-center justify-center gap-1.5 shrink-0"
    >
        <span wire:loading.remove wire:target="saveDraft"><i class="ri-draft-line me-1"></i>Save draft</span>
        <span wire:loading wire:target="saveDraft">Saving…</span>
    </button>
    <button
        type="button"
        wire:click="publishJob"
        wire:loading.attr="disabled"
        wire:target="saveDraft,publishJob"
        class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center justify-center gap-1.5 shrink-0"
    >
        <span wire:loading.remove wire:target="publishJob"><i class="ri-send-plane-line me-1"></i>Publish</span>
        <span wire:loading wire:target="publishJob">Publishing…</span>
    </button>
</div>
