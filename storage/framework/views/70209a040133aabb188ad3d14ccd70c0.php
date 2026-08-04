<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'accept' => 'image/*,.pdf', // Default file types
    'maxSize' => '5MB', // Max file size
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'helpText' => null, // Custom help text
    'name' => null, // Optional name attribute (auto-generated if not provided)
    'hideLabel' => false,
    'compact' => false,
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'accept' => 'image/*,.pdf', // Default file types
    'maxSize' => '5MB', // Max file size
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'helpText' => null, // Custom help text
    'name' => null, // Optional name attribute (auto-generated if not provided)
    'hideLabel' => false,
    'compact' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $name = $name ?? str_replace(['data.', '.'], ['', '_'], $wireModel);
    $fieldId = 'file_' . md5($wireModel . $name);

    $currentValue = data_get($this, $wireModel);
    $fileName = null;
    $displayFileName = null;
    $isTempFile = false;
    $tempPreviewUrl = null;
    $tempMimeType = null;
    $storedPath = null;

    if ($currentValue instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
        $fileName = $currentValue->getClientOriginalName();
        $displayFileName = $fileName;
        $isTempFile = true;
        $tempMimeType = $currentValue->getMimeType();
        try {
            $tempPreviewUrl = $currentValue->temporaryUrl();
        } catch (\Throwable $e) {
            $tempPreviewUrl = null;
        }
    } elseif (is_string($currentValue) && ! empty($currentValue)) {
        $storedPath = $currentValue;
        $fileName = basename($currentValue);
        if (preg_match('/^\d{14}_(.+)$/', $fileName, $matches)) {
            $displayFileName = $matches[1];
        } else {
            $displayFileName = $fileName;
        }
    }
?>

<div class="<?php echo \Illuminate\Support\Arr::toCssClasses([$colSpan, 'hrms-file-upload-field' => true, 'hrms-file-upload-field--compact' => $compact]); ?>" wire:key="container_<?php echo e($fieldId); ?>">
    <!--[if BLOCK]><![endif]--><?php if(! $hideLabel && ($label !== '' || $required)): ?>
        <label for="<?php echo e($fieldId); ?>" class="ti-form-label">
            <?php echo e($label); ?>

            <!--[if BLOCK]><![endif]--><?php if($required): ?>
                <span class="text-danger">*</span>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </label>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

    <div
        class="relative"
        x-data="{
            uploading: false,
            progress: 0,
            selectedName: null,
            tempPreviewUrl: <?php echo \Illuminate\Support\Js::from($tempPreviewUrl)->toHtml() ?>,
            tempMimeType: <?php echo \Illuminate\Support\Js::from($tempMimeType)->toHtml() ?>,
            storedPath: <?php echo \Illuminate\Support\Js::from($storedPath)->toHtml() ?>,
            serverFileName: <?php echo \Illuminate\Support\Js::from($displayFileName)->toHtml() ?>,
            isTempFile: <?php echo \Illuminate\Support\Js::from($isTempFile)->toHtml() ?>,
            fieldLabel: <?php echo \Illuminate\Support\Js::from($label ?: 'Preview')->toHtml() ?>,
            wireModel: <?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>,
            uploadWatchdog: null,
            clearUploadWatchdog() {
                if (this.uploadWatchdog) {
                    clearTimeout(this.uploadWatchdog);
                    this.uploadWatchdog = null;
                }
            },
            startUploadWatchdog() {
                this.clearUploadWatchdog();
                this.uploadWatchdog = setTimeout(() => {
                    if (this.uploading) {
                        this.uploading = false;
                        this.progress = 0;
                    }
                }, 120000);
            },
            onFileChange(e) {
                const file = e.target.files && e.target.files[0] ? e.target.files[0] : null;
                this.selectedName = file ? file.name : null;
            },
            openFilePreview(file, name) {
                if (!file || typeof window.openMediaPreview !== 'function') return;
                const displayName = name || file.name || 'Preview';
                const mime = file.type || '';
                const isPdf = mime === 'application/pdf' || /\.pdf$/i.test(displayName);
                if (isPdf) {
                    window.openMediaPreview(displayName, URL.createObjectURL(file), {
                        isDirectUrl: true,
                        mimeType: 'application/pdf',
                    });
                    return;
                }
                const reader = new FileReader();
                reader.onload = (ev) => {
                    window.openMediaPreview(displayName, ev.target.result, { isDirectUrl: true, mimeType: mime });
                };
                reader.readAsDataURL(file);
            },
            previewSelected() {
                const input = this.$refs.fileInput;
                const file = input && input.files && input.files[0];
                this.openFilePreview(file, file ? file.name : null);
            },
            previewServer() {
                if (typeof window.openMediaPreview !== 'function') return;
                const name = this.serverFileName || 'Preview';
                const input = this.$refs.fileInput;
                const file = input && input.files && input.files[0];
                if (file) {
                    this.openFilePreview(file, name);
                    return;
                }
                if (this.tempPreviewUrl) {
                    window.openMediaPreview(name, this.tempPreviewUrl, {
                        isDirectUrl: true,
                        mimeType: this.tempMimeType || '',
                    });
                    return;
                }
                if (this.storedPath) {
                    window.openMediaPreview(name, this.storedPath);
                }
            },
            clearPendingSelection() {
                if (this.$refs.fileInput) {
                    this.$refs.fileInput.value = '';
                }
                this.selectedName = null;
                this.uploading = false;
                this.progress = 0;
                this.clearUploadWatchdog();
                if (this.wireModel && typeof $wire !== 'undefined') {
                    $wire.set(this.wireModel, null);
                }
            },
            initViewOnly() {
                this.isViewOnly = this.$el.closest('.view-only-mode') !== null;
                if (this.isViewOnly && this.$refs.fileInput) {
                    this.$refs.fileInput.disabled = true;
                    this.$refs.fileInput.style.display = 'none';
                    this.$refs.fileInput.style.pointerEvents = 'none';
                }
            },
        }"
        x-init="initViewOnly()"
        x-on:livewire-upload-start="uploading = true; progress = 0; startUploadWatchdog()"
        x-on:livewire-upload-finish="uploading = false; progress = 100; selectedName = null; clearUploadWatchdog()"
        x-on:livewire-upload-cancel="uploading = false; progress = 0; clearUploadWatchdog()"
        x-on:livewire-upload-error="uploading = false; progress = 0; clearUploadWatchdog()"
        x-on:livewire-upload-progress="progress = $event.detail.progress"
    >
        <input
            type="file"
            id="<?php echo e($fieldId); ?>"
            x-ref="fileInput"
            wire:model="<?php echo e($wireModel); ?>"
            accept="<?php echo e($accept); ?>"
            x-on:change="onFileChange($event)"
            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                'form-control block w-full border border-gray-200 !p-0 file:rounded-none file:border-0 file:mr-0 focus:shadow-sm dark:focus:shadow-white/10 rounded-sm text-sm focus:z-10 focus:outline-0 focus:border-gray-200 dark:focus:border-white/10 dark:border-white/10 dark:text-white/50',
                'file:h-full file:px-4 file:py-0' => $compact,
                'file:h-full file:px-4 file:py-3' => ! $compact,
                'is-invalid border-danger ring-2 ring-red-500' => $errors->has($errorKey ?? $wireModel),
            ]); ?>"
            <?php if($required && ! $fileName): ?> required <?php endif; ?>
        >

        <div x-show="uploading" x-cloak class="mt-2">
            <div class="progress progress-xs">
                <div class="progress-bar bg-primary" role="progressbar" :style="'width: ' + progress + '%'" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <span class="text-xs text-muted"><?php echo e(__('Uploading...')); ?> <span x-text="progress"></span>%</span>
        </div>

        
        <!--[if BLOCK]><![endif]--><?php if($displayFileName): ?>
            <div class="mt-1 flex items-center gap-2 text-xs flex-wrap">
                <div class="flex items-center gap-1 text-muted">
                    <i class="ri-attachment-2 text-primary"></i>
                    <span class="font-medium"><?php echo e($isTempFile ? __('Selected:') : __('Current:')); ?></span>
                </div>
                <span
                    class="text-defaulttextcolor dark:text-white font-medium truncate"
                    style="max-width: 180px;"
                    title="<?php echo e($displayFileName); ?>"
                ><?php echo e($displayFileName); ?></span>
                <button
                    type="button"
                    class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                    title="<?php echo e(__('View file')); ?>"
                    @click="previewServer()"
                >
                    <i class="ri-eye-line text-sm"></i>
                    <span><?php echo e(__('View')); ?></span>
                </button>
                <!--[if BLOCK]><![endif]--><?php if($isTempFile): ?>
                    <button
                        type="button"
                        wire:click="$set('<?php echo e($wireModel); ?>', null)"
                        class="text-gray-400 hover:text-danger ml-auto"
                        title="<?php echo e(__('Remove file')); ?>"
                        @click="clearPendingSelection()"
                    >
                        <i class="ri-close-circle-fill text-lg"></i>
                    </button>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

        
        <template x-if="selectedName && !serverFileName">
            <div class="mt-1 flex items-center gap-2 text-xs flex-wrap">
                <div class="flex items-center gap-1 text-muted">
                    <i class="ri-attachment-2 text-primary"></i>
                    <span class="font-medium"><?php echo e(__('Selected:')); ?></span>
                </div>
                <span
                    class="text-defaulttextcolor dark:text-white font-medium truncate"
                    style="max-width: 180px;"
                    :title="selectedName"
                    x-text="selectedName"
                ></span>
                <button
                    type="button"
                    class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                    title="<?php echo e(__('View selected file')); ?>"
                    @click="previewSelected()"
                >
                    <i class="ri-eye-line text-sm"></i>
                    <span><?php echo e(__('View')); ?></span>
                </button>
                <button
                    type="button"
                    class="text-gray-400 hover:text-danger ml-auto"
                    title="<?php echo e(__('Remove selected file')); ?>"
                    @click="clearPendingSelection()"
                >
                    <i class="ri-close-circle-fill text-lg"></i>
                </button>
            </div>
        </template>
    </div>

    <!--[if BLOCK]><![endif]--><?php $__errorArgs = [$errorKey ?? $wireModel];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
    <!--[if BLOCK]><![endif]--><?php if($helpText): ?>
        <div class="form-text"><?php echo e($helpText); ?></div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-file-upload.blade.php ENDPATH**/ ?>