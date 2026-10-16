@props([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'wireProperty' => '', // Alternative: Livewire property name for deferred mode (e.g., 'logo_image_file')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'accept' => 'image/*,.pdf', // Default file types
    'maxSize' => '5MB', // Max file size
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'helpText' => null, // Custom help text
    'name' => null, // Optional name attribute (auto-generated if not provided)
    'deferred' => false, // Use deferred mode (no Livewire on file selection)
    'renderWrapper' => null, // bool|null (null => default: !deferred)
    'validationType' => null, // Validation type for error key (e.g., 'logo_image', 'pdf_document')
    'existingFile' => null, // Existing file path to show
    'customFieldId' => null, // Custom field ID
])

@php
    if ($deferred && $wireProperty) {
        $name = $name ?? str_replace(['.', '_'], ['', '_'], $wireProperty);
        $fieldId = $customFieldId ?? 'deferred_file_' . md5($wireProperty . $name . ($label ?? ''));
        $validationFieldName = $validationType ?? str_replace('_file', '', $wireProperty);
        $existingFileNameJs = $existingFile ? basename($existingFile) : '';
        $existingFileUrl = null;
        if ($existingFile && \Illuminate\Support\Facades\Storage::disk('public')->exists($existingFile)) {
            $existingFileUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($existingFile);
        }
        $maxSizeBytes = 5 * 1024 * 1024; // Default 5MB
        if (preg_match('/(\d+)\s*MB/i', $maxSize, $matches)) {
            $maxSizeBytes = (int)$matches[1] * 1024 * 1024;
        } elseif (preg_match('/(\d+)\s*KB/i', $maxSize, $matches)) {
            $maxSizeBytes = (int)$matches[1] * 1024;
        }
        $defaultRenderWrapper = false; // Don't render wrapper when deferred (used inside deferred-file-picker)
    } else {
        $name = $name ?? str_replace(['data.', '.'], ['', '_'], $wireModel);
        $fieldId = $customFieldId ?? 'file_' . md5($wireModel . $name);
        $defaultRenderWrapper = true; // Render wrapper for normal mode
    }

    $acceptedTypesDisplay = $accept === '*' ? 'All file types' : str_replace(',', ', ', $accept);
    $maxSizeDisplay = trim((string) $maxSize);
    if (preg_match('/^(\d+)\s*MB$/i', $maxSizeDisplay, $matches)) {
        $maxSizeDisplay = $matches[1] . ' MB';
    } elseif (preg_match('/^(\d+)\s*KB$/i', $maxSizeDisplay, $matches)) {
        $maxSizeDisplay = $matches[1] . ' KB';
    }

    $renderWrapper = is_bool($renderWrapper) ? $renderWrapper : $defaultRenderWrapper;
@endphp
@php
    $existingFilePath = is_string($existingFile) && $existingFile !== '' ? ltrim($existingFile, '/') : null;
    $existingFileUrl = null;
    if ($existingFilePath && \Illuminate\Support\Facades\Storage::disk('public')->exists($existingFilePath)) {
        $existingFileUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($existingFilePath);
    }
@endphp

@if($renderWrapper)
<div class="{{ $colSpan }}">
    @if(filled($label))
        <div class="flex items-center justify-between gap-2 pb-2">
            <label for="{{ $fieldId }}" class="ti-form-label mb-0">
                {{ $label }}
                @if($required)
                    <span class="text-danger">*</span>
                @endif
            </label>

            @if($existingFilePath)
                <button
                    type="button"
                    class="text-primary text-xs underline"
                    @click.prevent="if (typeof window.openMediaPreview === 'function') { window.openMediaPreview('View Uploaded File', @js($existingFilePath)); }"
                >
                    View Uploaded File
                </button>
            @endif
        </div>
    @endif
@endif
    @if($deferred)
        <div wire:ignore.self wire:key="file-picker-{{ $fieldId }}" data-livewire-ignore="true">
            <div
                class="flex items-center gap-2 flex-wrap"
                x-data="{
                    currentUrl: @js($existingFileUrl),
                    detectMimeType(fileName) {
                        const name = (fileName || '').toLowerCase();
                        if (/\.(jpg|jpeg|png|gif|bmp|webp)$/.test(name)) return 'image/*';
                        if (/\.pdf$/.test(name)) return 'application/pdf';
                        if (/\.doc$/.test(name)) return 'application/msword';
                        if (/\.docx$/.test(name)) return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                        if (/\.(mp4|webm|ogg|avi|mov|m4v)$/.test(name)) return 'video/*';
                        return 'application/octet-stream';
                    },
                    openPreviewInModal(title, urlOrData, mimeType) {
                        if (typeof window.openMediaPreview === 'function') {
                            window.openMediaPreview(title || 'Preview', urlOrData, {
                                isDirectUrl: true,
                                mimeType: mimeType || 'application/octet-stream',
                            });
                            return;
                        }
                        window.open(urlOrData, '_blank', 'noopener');
                    },
                    previewSelectedFile() {
                        const input = document.getElementById('{{ $fieldId }}');
                        const file = input && input.files && input.files.length ? input.files[0] : null;
                        if (file) {
                            const blobUrl = URL.createObjectURL(file);
                            this.openPreviewInModal(file.name || '{{ $label }}', blobUrl, file.type || this.detectMimeType(file.name));
                            setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
                            return;
                        }
                        if (this.currentUrl) {
                            this.openPreviewInModal('{{ $label }}', this.currentUrl, this.detectMimeType('{{ $existingFileNameJs }}'));
                        }
                    },
                    clearDeferredSelection() {
                        const input = document.getElementById('{{ $fieldId }}');
                        const fileNameDisplay = document.getElementById('{{ $fieldId }}_filename');
                        const fileNameText = document.getElementById('{{ $fieldId }}_filename_text');
                        const noFileDisplay = document.getElementById('{{ $fieldId }}_no_file');
                        if (input) {
                            input.value = '';
                        }
                        const textEl = fileNameText || fileNameDisplay;
                        if (fileNameDisplay && textEl) {
                            textEl.textContent = '';
                            fileNameDisplay.style.display = 'none';
                        }
                        if (noFileDisplay) {
                            noFileDisplay.style.display = 'inline-flex';
                        }
                    }
                }"
            >
                <label for="{{ $fieldId }}" class="cursor-pointer flex-shrink-0">
                    <span class="ti-btn ti-btn-primary ti-btn-sm whitespace-nowrap">Choose file</span>
                    <input
                        type="file"
                        name="{{ $name }}"
                        id="{{ $fieldId }}"
                        accept="{{ $accept }}"
                        class="hidden"
                        data-deferred-file-input="true"
                        data-wire-property="{{ $wireProperty }}"
                        data-validation-type="{{ $validationFieldName }}"
                        data-livewire-ignore="true"
                        x-on:click.stop
                        x-on:change.stop.prevent="handleDeferredFileChange($event, '{{ $fieldId }}', {{ $maxSizeBytes }}, '{{ $maxSize }}', '{{ $existingFileNameJs }}', '{{ $validationFieldName }}', {{ $required ? 'true' : 'false' }})"
                    >
                </label>

                <div
                    id="{{ $fieldId }}_filename"
                    class="mt-1 flex items-center gap-2 text-xs flex-wrap"
                    style="display: {{ $existingFile ? 'inline-flex' : 'none' }};"
                >
                    <span class="font-medium text-muted">Selected:</span>
                    <span
                        id="{{ $fieldId }}_filename_text"
                        class="text-defaulttextcolor dark:text-white font-medium truncate"
                        style="max-width: 220px;"
                        title="@if($existingFile){{ basename($existingFile) }}@endif"
                    >
                        @if($existingFile)
                            {{ basename($existingFile) }}
                        @endif
                    </span>

                    <button
                        type="button"
                        class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                        title="View selected file"
                        @click="previewSelectedFile()"
                    >
                        <i class="ri-eye-line text-sm"></i>
                        <span>View</span>
                    </button>

                    <button
                        type="button"
                        class="text-gray-400 hover:text-danger ml-auto shrink-0"
                        title="Remove selected file"
                        @click="clearDeferredSelection()"
                    >
                        <i class="ri-close-circle-fill text-lg"></i>
                    </button>
                </div>

                <div
                    id="{{ $fieldId }}_no_file"
                    class="mt-1 flex items-center gap-2 text-xs flex-wrap text-gray-500 dark:text-gray-400"
                    style="display: {{ $existingFile ? 'none' : 'inline-flex' }};"
                >
                    <span>No file chosen</span>
                    @if($existingFileUrl)
                        <a
                            href="{{ $existingFileUrl }}"
                            target="_blank"
                            class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                        >
                            <i class="ri-eye-line text-sm"></i>
                            <span>View</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div
            x-data="{
                selectedName: null,
                detectMimeType(fileName) {
                    const name = (fileName || '').toLowerCase();
                    if (/\.(jpg|jpeg|png|gif|bmp|webp)$/.test(name)) return 'image/*';
                    if (/\.pdf$/.test(name)) return 'application/pdf';
                    if (/\.doc$/.test(name)) return 'application/msword';
                    if (/\.docx$/.test(name)) return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                    if (/\.(mp4|webm|ogg|avi|mov|m4v)$/.test(name)) return 'video/*';
                    return 'application/octet-stream';
                },
                openPreviewInModal(title, urlOrData, mimeType) {
                    if (typeof window.openMediaPreview === 'function') {
                        window.openMediaPreview(title || 'Preview', urlOrData, {
                            isDirectUrl: true,
                            mimeType: mimeType || 'application/octet-stream',
                        });
                        return;
                    }
                    window.open(urlOrData, '_blank', 'noopener');
                },
                clearSelection() {
                    const input = document.getElementById('{{ $fieldId }}');
                    if (input) {
                        input.value = '';
                        input.dispatchEvent(new Event('change'));
                    }
                    this.selectedName = null;
                    if (typeof $wire !== 'undefined') {
                        $wire.set('{{ $wireModel }}', null);
                    }
                },
                previewSelected() {
                    const input = document.getElementById('{{ $fieldId }}');
                    const file = input && input.files && input.files.length ? input.files[0] : null;
                    if (!file) return;
                    const blobUrl = URL.createObjectURL(file);
                    this.openPreviewInModal(file.name || '{{ $label }}', blobUrl, file.type || this.detectMimeType(file.name));
                    setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
                }
            }"
        >
            <input 
                type="file" 
                id="{{ $fieldId }}"
                wire:model.defer="{{ $wireModel }}"
                accept="{{ $accept }}"
                class="block w-full !p-0 border border-gray-200 dark:border-white/10 rounded-sm text-sm
                   text-textmuted dark:text-textmuted/50
                   shadow-none transition-[border-color,box-shadow] duration-150
                   file:border-0 file:bg-light file:me-4 file:py-3 file:px-4
                   dark:file:bg-black/20 dark:file:text-white/50
                   focus:z-10 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 focus:ring-offset-0 dark:focus:border-primary
                   @error($errorKey ?? $wireModel) !border-danger @enderror"
                @if($required) required @endif
                x-data="{ isViewOnly: false }"
                x-init="
                    isViewOnly = $el.closest('.view-only-mode') !== null;
                    if (isViewOnly) { $el.disabled = true; $el.style.display = 'none'; $el.style.pointerEvents = 'none'; }
                "
                @change="selectedName = ($event.target.files && $event.target.files[0]) ? $event.target.files[0].name : null"
            >

            <template x-if="selectedName">
                <div class="mt-1 flex items-center gap-2 text-xs flex-wrap">
                    <span class="font-medium text-muted">Selected:</span>
                    <span class="text-defaulttextcolor dark:text-white font-medium truncate" style="max-width: 220px;" :title="selectedName" x-text="selectedName"></span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                        title="View selected file"
                        @click="previewSelected()"
                    >
                        <i class="ri-eye-line text-sm"></i>
                        <span>View</span>
                    </button>
                    <button
                        type="button"
                        class="text-gray-400 hover:text-danger ml-auto shrink-0"
                        title="Remove selected file"
                        @click="clearSelection()"
                    >
                        <i class="ri-close-circle-fill text-lg"></i>
                    </button>
                </div>
            </template>
        </div>
    @endif
    @if($renderWrapper)
        @error($errorKey ?? $wireModel)
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
        @if($helpText)
            <div class="form-text hrms-file-picker-hint">{{ $helpText }}</div>
        @endif
    @else
        {{-- Help text for deferred mode (rendered inside deferred-file-picker) --}}
        @if($helpText)
            <small class="text-textmuted text-xs mt-1 block hrms-file-picker-hint">{{ $helpText }}</small>
        @else
            <small class="text-muted hrms-file-picker-hint">Accepted: {{ $acceptedTypesDisplay }} | Maximum file size: {{ $maxSizeDisplay }}</small>
        @endif
    @endif
@if($renderWrapper)
</div>
@endif

