@props([
    'wireModel' => '', // Livewire property to upload into on save (e.g., 'data.profile_picture')
    'enableWireModel' => false, // When true, binds wire:model for Livewire WithFileUploads (immediate upload)
    'label' => '',
    'required' => false,
    'errorKey' => null,
    'accept' => 'image/*,.pdf',
    'maxSizeBytes' => 8388608, // Default 8MB (8388608 bytes) - can be overridden
    'colSpan' => 'xl:col-span-12 col-span-12',
    'helpText' => null,
    'name' => null,
    'alpineName' => null, // Alpine expression for dynamic name (e.g., `classrooms[${index}][front_view_photo]`)
    'alpineCurrentPath' => null, // Alpine expression for current saved path (e.g., 'room.front_view_photo')
    'savedPath' => null, // Existing stored file path to preview alongside a new Livewire upload
    'hideLabel' => false,
    'hideHelpText' => false,
    'compact' => false,
])

@php
    // Prefer explicit name; fall back to wireModel-derived name when Livewire is used.
    $name = $name ?? ($wireModel ? str_replace(['data.', '.'], ['', '_'], $wireModel) : '');

    // DOM id must be unique. In Livewire mode we keep it stable for diffing; in Alpine-only mode we must avoid collisions
    // because multiple steppers/rows can exist in the DOM at once (even if hidden).
    $fieldId = $wireModel
        ? ('filepicker_' . md5($wireModel . $name))
        : ('filepicker_' . (function () {
            try {
                return bin2hex(random_bytes(6));
            } catch (\Throwable $e) {
                return str_replace('.', '', uniqid('', true));
            }
        })());
    
    // Ensure maxSizeBytes is set (default to 8MB if null)
    $maxSizeBytes = $maxSizeBytes ?? 8388608; // 8MB default
    
    // Calculate max size in MB for display
    $maxSizeMB = round($maxSizeBytes / (1024 * 1024), 1);

    $currentValue = $wireModel ? data_get($this, $wireModel) : null;
    $fileName = null;
    $displayFileName = null;
    $isTempFile = false;
    $isSavedFile = false;
    $tempPreviewUrl = null;

    $selectedMimeType = null;
    $savedPathValue = is_string($savedPath ?? null) && trim((string) $savedPath) !== ''
        ? str_replace('\\', '/', (string) $savedPath)
        : null;
    $savedDisplayName = null;
    if ($savedPathValue) {
        $savedFileName = basename($savedPathValue);
        $savedDisplayName = preg_match('/^\d{14}_(.+)$/', $savedFileName, $savedMatches)
            ? $savedMatches[1]
            : $savedFileName;
    }

    if ($currentValue instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
        $isTempFile = true;
        $fileName = $currentValue->getClientOriginalName();
        $displayFileName = $fileName;
        $ext = strtolower(pathinfo((string) $displayFileName, PATHINFO_EXTENSION));
        $selectedMimeType = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'], true)
            ? 'image/*'
            : ($ext === 'pdf' ? 'application/pdf' : 'application/octet-stream');

        try {
            $tempPreviewUrl = $currentValue->temporaryUrl();
        } catch (\Throwable $e) {
            $tempPreviewUrl = null;
        }
    } elseif (is_string($currentValue) && !empty($currentValue)) {
        $isSavedFile = true;
        $fileName = basename($currentValue);
        // Remove timestamp prefix (format: YmdHis_originalname.ext)
        if (preg_match('/^\d{14}_(.+)$/', $fileName, $matches)) {
            $displayFileName = $matches[1];
        } else {
            $displayFileName = $fileName;
        }
    }

    if ($savedPathValue) {
        $isSavedFile = true;
    }
@endphp

<div class="{{ $colSpan }}" @if(!empty($wireModel)) wire:key="container_{{ $fieldId }}" @endif>
    <div
        class="relative"
        x-data="{
            inputId: @js($fieldId),
            fieldName: @js($name),
            fieldLabel: @js($label),
            selectedName: @js($isTempFile ? $displayFileName : null),
            currentName: @js($isSavedFile ? ($savedDisplayName ?: $displayFileName) : null),
            currentPath: @js($isSavedFile ? ($savedPathValue ?: $currentValue) : null),
            currentTempUrl: @js($tempPreviewUrl),
            selectedMimeType: @js($selectedMimeType),
            error: null,
            maxSizeBytes: {{ (int) $maxSizeBytes }},
            maxSizeMB: {{ $maxSizeMB }},
            acceptRule: @js((string) $accept),
            formatBytes(bytes) {
                if (!bytes) return '0 B';
                const mb = bytes / (1024 * 1024);
                if (mb >= 1) {
                    return mb.toFixed(2) + ' MB';
                }
                const kb = bytes / 1024;
                return kb.toFixed(2) + ' KB';
            },
            displayNameFromPath(path) {
                if (!path) return null;
                try {
                    const parts = String(path).split('/');
                    const base = parts[parts.length - 1] || '';
                    // remove timestamp prefix: 14digits_
                    const m = base.match(/^\\d{14}_(.+)$/);
                    return m ? m[1] : base;
                } catch (e) {
                    return null;
                }
            },
            acceptedExtensions() {
                const rule = String(this.acceptRule || '');
                if (! rule || rule === '*') return [];
                return rule.split(',')
                    .map((part) => part.trim().toLowerCase())
                    .filter((part) => part.startsWith('.'))
                    .map((part) => part.replace(/^\./, ''));
            },
            acceptedMimePrefixes() {
                const rule = String(this.acceptRule || '');
                if (! rule || rule === '*') return [];
                return rule.split(',')
                    .map((part) => part.trim().toLowerCase())
                    .filter((part) => part.includes('/') || part.endsWith('/*'));
            },
            isAcceptedType(file) {
                const rule = String(this.acceptRule || '').trim();
                if (! rule || rule === '*') return true;
                const name = String(file?.name || '').toLowerCase();
                const mime = String(file?.type || '').toLowerCase();
                const ext = name.includes('.') ? name.split('.').pop() : '';
                const exts = this.acceptedExtensions();
                if (ext && exts.includes(ext)) return true;
                const mimes = this.acceptedMimePrefixes();
                for (const allowed of mimes) {
                    if (allowed.endsWith('/*')) {
                        const prefix = allowed.slice(0, -1);
                        if (mime.startsWith(prefix)) return true;
                    } else if (mime && mime === allowed) {
                        return true;
                    }
                }
                // Some browsers leave mime empty; extension match already handled above.
                return exts.length === 0 && mimes.length === 0;
            },
            validate(file) {
                if (!file) return true;
                if (! this.isAcceptedType(file)) {
                    const exts = this.acceptedExtensions();
                    const label = exts.length
                        ? exts.map((e) => e.toUpperCase()).join(', ')
                        : String(this.acceptRule || '');
                    this.error = `Invalid file type. Allowed: ${label}.`;
                    return false;
                }
                if (file.size > this.maxSizeBytes) {
                    const fileSize = this.formatBytes(file.size);
                    const maxSize = this.formatBytes(this.maxSizeBytes);
                    this.error = `File size (${fileSize}) exceeds maximum allowed size of ${maxSize}.`;
                    return false;
                }
                this.error = null;
                return true;
            },
            revokeTempUrl() {
                if (this.currentTempUrl && String(this.currentTempUrl).startsWith('blob:')) {
                    try { URL.revokeObjectURL(this.currentTempUrl); } catch (err) {}
                }
            },
            onChange(e) {
                const file = e.target.files && e.target.files[0] ? e.target.files[0] : null;
                if (!file) {
                    this.selectedName = null;
                    this.selectedMimeType = null;
                    this.error = null;
                    return;
                }
                if (!this.validate(file)) {
                    e.target.value = '';
                    this.selectedName = null;
                    this.selectedMimeType = null;
                    @if($enableWireModel && !empty($wireModel))
                    try {
                        if (this.$wire) {
                            this.$wire.set(@js($wireModel), null);
                        }
                    } catch (err) {}
                    @endif
                    return;
                }
                this.selectedName = file.name;
                this.selectedMimeType = file.type || this.detectMimeType(file.name);
                this.revokeTempUrl();
                try {
                    this.currentTempUrl = URL.createObjectURL(file);
                } catch (err) {
                    this.currentTempUrl = null;
                }
                const field = this.fieldName || e.target.name;
                if (field) {
                    window.dispatchEvent(new CustomEvent('institute-registration-file-selected', {
                        detail: { field },
                    }));
                }
            },
            clearSelection() {
                if (this.$refs && this.$refs.fileInput) {
                    this.$refs.fileInput.value = '';
                }
                this.selectedName = null;
                this.selectedMimeType = null;
                this.revokeTempUrl();
                this.currentTempUrl = null;
                this.error = null;
                @if($enableWireModel && !empty($wireModel))
                try {
                    if (this.$wire) {
                        this.$wire.set(@js($wireModel), null);
                    }
                } catch (err) {}
                @endif
            },
            previewSelected() {
                const input = this.$refs && this.$refs.fileInput;
                const file = input && input.files && input.files[0];
                if (!file || typeof window.openMediaPreview !== 'function') return;
                const reader = new FileReader();
                reader.onload = function(e) {
                    window.openMediaPreview(file.name || 'Preview', e.target.result, { isDirectUrl: true, mimeType: file.type });
                };
                reader.onerror = function() { };
                reader.readAsDataURL(file);
            },
            detectMimeType(fileName) {
                const name = (fileName || '').toLowerCase();
                if (/\.(jpg|jpeg|png|gif|bmp|webp)$/.test(name)) return 'image/*';
                if (/\.pdf$/.test(name)) return 'application/pdf';
                return 'application/octet-stream';
            },
            previewFile() {
                const input = this.$refs && this.$refs.fileInput;
                const file = input && input.files && input.files[0];
                if (file) {
                    this.previewSelected();
                    return;
                }
                if (this.currentTempUrl && typeof window.openMediaPreview === 'function') {
                    window.openMediaPreview(this.selectedName || this.fieldLabel || 'Preview', this.currentTempUrl, {
                        isDirectUrl: true,
                        mimeType: this.selectedMimeType || this.detectMimeType(this.selectedName),
                    });
                    return;
                }
                this.previewCurrent();
            },
            previewCurrent() {
                if (!this.currentPath || typeof window.openMediaPreview !== 'function') return;
                window.openMediaPreview(this.fieldLabel || 'Preview', this.currentPath);
            },
            initFromAlpine() {
                @if(!empty($alpineCurrentPath))
                    try {
                        const v = {{ $alpineCurrentPath }};
                        this.currentName = this.displayNameFromPath(v);
                        this.currentPath = (v && typeof v === 'string') ? v : null;
                    } catch (e) {}
                @endif
            },
            syncCurrentFromAlpine() {
                // Same as initFromAlpine, but safe to call repeatedly (e.g. on step changes).
                @if(!empty($alpineCurrentPath))
                    try {
                        const v = {{ $alpineCurrentPath }};
                        this.currentName = this.displayNameFromPath(v);
                        this.currentPath = (v && typeof v === 'string') ? v : null;
                    } catch (e) {}
                @endif
            },
            initViewOnly() {
                this.isViewOnly = this.$el.closest('.view-only-mode') !== null;
                if (this.isViewOnly && this.$refs.fileInput) {
                    this.$refs.fileInput.disabled = true;
                    this.$refs.fileInput.style.display = 'none';
                    this.$refs.fileInput.style.pointerEvents = 'none';
                }
            },
            initFieldName() {
                // In Alpine-only mode `name` may be dynamic via x-bind:name (e.g. `staff_members[${index}][cv]`),
                // so we can't rely on Blade-time `$name`. Use the runtime input name when available.
                if ((!this.fieldName || this.fieldName === '') && this.$refs.fileInput && this.$refs.fileInput.name) {
                    this.fieldName = this.$refs.fileInput.name;
                }
            },
            initDomId() {
                // IMPORTANT: This component is often used inside Alpine `x-for` templates.
                // Alpine clones the template HTML, so any server-rendered id will collide across rows.
                // We must generate a unique DOM id per instance at runtime.
                window.__reusableFilePickerUid = (window.__reusableFilePickerUid || 0) + 1;
                const suffix = window.__reusableFilePickerUid.toString(36) + '-' + Date.now().toString(36);
                this.inputId = @js($fieldId) + '-' + suffix;

                if (this.$refs && this.$refs.fileInput) {
                    this.$refs.fileInput.id = this.inputId;
                }
            },
        }"
        x-init="initViewOnly(); initFromAlpine(); initFieldName(); initDomId();"
        x-on:step-changed.window="syncCurrentFromAlpine()"
        x-on:institute-registration-step-hydrated.window="syncCurrentFromAlpine()"
        x-on:institute-registration-clear-file.window="
            const runtimeName = ($refs && $refs.fileInput) ? $refs.fileInput.name : null;
            if ($event.detail && ($event.detail.field === fieldName || (runtimeName && $event.detail.field === runtimeName))) {
                clearSelection();
            }
        "
        x-on:institute-registration-file-saved.window="
            const runtimeName = ($refs && $refs.fileInput) ? $refs.fileInput.name : null;
            if ($event.detail && ($event.detail.field === fieldName || (runtimeName && $event.detail.field === runtimeName))) {
                currentName = displayNameFromPath($event.detail.path);
                currentPath = $event.detail.path || null;
                clearSelection();
            }
        "
    >
        @if(! $hideLabel && filled($label))
            <label class="ti-form-label" for="{{ $fieldId }}" x-bind:for="inputId">
                {{ $label }}
                @if($required)
                    <span class="text-danger">*</span>
                @endif
            </label>
        @endif

        <input
            type="file"
            id="{{ $fieldId }}"
            x-bind:id="inputId"
            @if(!empty($alpineName)) x-bind:name="{{ $alpineName }}" @else name="{{ $name }}" @endif
            @if($enableWireModel && !empty($wireModel)) wire:model="{{ $wireModel }}" @endif
            data-lw-model="{{ $wireModel }}"
            data-max-size-bytes="{{ $maxSizeBytes }}"
            x-bind:data-current-name="currentName || ''"
            x-ref="fileInput"
            @class([
                'form-control block w-full border border-gray-200 !p-0 file:h-full file:rounded-none file:border-0 file:px-4 file:mr-0 focus:shadow-sm dark:focus:shadow-white/10 rounded-sm text-sm focus:z-10 focus:outline-0 focus:border-gray-200 dark:focus:border-white/10 dark:border-white/10 dark:text-white/50 js-lw-file-picker',
                'file:py-0' => $compact,
                'file:py-3' => ! $compact,
                'is-invalid border-danger ring-2 ring-red-500' => $errors->has($errorKey ?? $wireModel),
            ])
            x-bind:class="{ 'border-danger': !!error || (typeof errors !== 'undefined' && fieldName && !!errors[fieldName]) }"
            accept="{{ $accept }}"
            @if($required && !$displayFileName) required @endif
            x-on:change="onChange($event)"
        >

        <template x-if="error">
            <div class="mt-1 text-danger text-sm font-medium" x-text="error"></div>
        </template>

        {{-- Selected file (client-side) - shows when user picks a new file --}}
        <template x-if="selectedName">
            <div class="mt-1 flex items-center gap-2 text-xs flex-wrap">
                <div class="flex items-center gap-1 text-muted">
                    <i class="ri-attachment-2 text-primary"></i>
                    <span class="font-medium">Selected:</span>
                </div>
                <span class="text-defaulttextcolor dark:text-white font-medium truncate"
                      style="max-width: 180px;"
                      :title="selectedName"
                      x-text="selectedName"></span>
                <button type="button"
                        class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                        title="View selected file"
                        @click="previewFile()">
                    <i class="ri-eye-line text-sm"></i>
                    <span>View</span>
                </button>
                <button type="button"
                        class="text-gray-400 hover:text-danger ml-auto"
                        title="Remove selected file"
                        @click="clearSelection()">
                    <i class="ri-close-circle-fill text-lg"></i>
                </button>
            </div>
        </template>

        {{-- Hint: Will replace existing file --}}
        <template x-if="selectedName && currentName">
            <div class="mt-1 text-xs text-muted italic">
                Will replace: <span class="text-defaulttextcolor dark:text-white" x-text="currentName"></span>
            </div>
        </template>

        {{-- Current file (from DB / saved) - only show when no new file is selected --}}
        <template x-if="currentName && !selectedName">
            <div class="mt-1 flex items-center gap-2 text-xs flex-wrap">
                <div class="flex items-center gap-1 text-muted">
                    <i class="ri-file-text-line text-info"></i>
                    <span class="font-medium">Current:</span>
                </div>
                <span class="text-defaulttextcolor dark:text-white font-medium truncate"
                      style="max-width: 180px;"
                      :title="currentName"
                      x-text="currentName"></span>
                <button type="button"
                        class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                        title="View file"
                        @click="previewFile()">
                    <i class="ri-eye-line text-sm"></i>
                    <span>View</span>
                </button>
            </div>
        </template>
    </div>

    @error($errorKey ?? $wireModel)
        <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
    @enderror

    {{ $slot }}
    {{-- Same markup as registration_sys reusable-file-picker (hrms-file-picker-hint keeps it visible under HRMS .form-text hide). --}}
    @unless($hideHelpText)
        @if($helpText)
            <div class="form-text hrms-file-picker-hint">{{ $helpText }}</div>
        @else
            <small class="text-muted hrms-file-picker-hint">Maximum file size: {{ $maxSizeMB }} MB</small>
        @endif
    @endunless
</div>


