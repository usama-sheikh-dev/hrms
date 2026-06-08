@php
    $existingPath = $data['existingFilePath'] ?? null;
    $existingName = $data['existingFileName'] ?? null;
    $isCreate = blank($existingPath);
@endphp

<div class="hrms-employee-document-file-field w-full">
    @if(filled($existingPath) && filled($existingName))
        <div class="mb-2 flex items-center gap-2 text-xs flex-wrap">
            <div class="flex items-center gap-1 text-muted">
                <i class="ri-file-text-line text-info"></i>
                <span class="font-medium">{{ __('Current:') }}</span>
            </div>
            <span
                class="text-defaulttextcolor dark:text-white font-medium truncate"
                style="max-width: 180px;"
                title="{{ $existingName }}"
            >{{ $existingName }}</span>
            <button
                type="button"
                class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                title="{{ __('View file') }}"
                onclick="window.openMediaPreview && window.openMediaPreview(@js($existingName), @js($existingPath))"
            >
                <i class="ri-eye-line text-sm"></i>
                <span>{{ __('View') }}</span>
            </button>
        </div>
    @endif

    <x-reusable-file-upload
        wireModel="data.document_file"
        :label="$isCreate ? __('File') : __('Replace file')"
        :required="$isCreate"
        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
        maxSize="5MB"
        colSpan=""
        :helpText="$isCreate ? __('PDF, JPG, or PNG only — maximum 5 MB.') : __('Optional — upload a new file to replace the current document.')"
    />
</div>
