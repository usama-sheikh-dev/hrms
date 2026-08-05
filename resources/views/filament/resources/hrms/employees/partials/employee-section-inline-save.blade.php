@php
    $label = $label ?? __('Save');
    $wireTarget = $wireTarget ?? 'saveChanges';
@endphp

<div class="col-span-full flex justify-end gap-2 mt-2 pt-3 border-t border-slate-100">
    <x-reusable-livewire-save-button
        :wireTarget="$wireTarget"
        :text="$label"
        :loadingText="__('Saving...')"
    />
</div>
