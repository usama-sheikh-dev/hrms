<div>
    <label class="ti-form-label mb-2 block">{{ __('Time Scale') }}</label>
    <div class="flex items-center min-h-[2.5rem]">
        <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-800 cursor-pointer select-none mb-0">
            <input
                type="checkbox"
                wire:model.live="data.allowsTimeScale"
                class="form-check-input h-4 w-4 shrink-0 rounded border-slate-400 text-primary focus:ring-primary/30"
            />
            <span>{{ (bool) ($this->data['allowsTimeScale'] ?? false) ? __('Enabled') : __('Enable time scale') }}</span>
        </label>
    </div>
    @error('data.allowsTimeScale')
        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
    @enderror
</div>
