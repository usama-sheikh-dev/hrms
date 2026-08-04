<?php
    $existingDocuments = collect($this->existingDocuments ?? []);
    $hasPending = count($this->pendingDocumentTypes ?? []) > 0;
    $hasExisting = $existingDocuments->isNotEmpty();
    $showTable = $hasPending || $hasExisting;
?>

<!--[if BLOCK]><![endif]--><?php if (! ($inline ?? false)): ?>
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="flex items-center gap-2 min-w-0">
        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="<?php echo e(__('Back')); ?>">
            <i class="ri-arrow-left-line"></i>
        </button>
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0"><?php echo e(__('Documents')); ?></h3>
            <p class="text-sm text-slate-600 mb-0 truncate"><?php echo e($this->actionEmployeeLabel); ?></p>
        </div>
    </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="<?php echo e(__('Close')); ?>" aria-label="<?php echo e(__('Close')); ?>">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<div class="hrms-pending-documents-field w-full mb-4">
    <div class="mb-3">
        <p class="ti-form-label mb-0.5"><?php echo e(__('Documents')); ?></p>
        <p class="text-[11px] text-slate-500 mb-0"><?php echo e(__('Document Type and Document File are required for each new row. PDF or image, max 5MB.')); ?></p>
    </div>

    <!--[if BLOCK]><![endif]--><?php if($showTable): ?>
        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="ti-custom-table mb-0 w-full min-w-[520px]">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700 w-[42%]">
                                <?php echo e(__('Document Type')); ?> <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700">
                                <?php echo e(__('Document File')); ?> <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-end text-sm font-semibold text-slate-700 w-14">
                                <span class="sr-only"><?php echo e(__('Remove')); ?></span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $existingDocuments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $document): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $docId = (int) ($document['id'] ?? 0);
                                $docType = (string) ($document['documentType'] ?? '');
                                $docName = (string) ($document['fileName'] ?? '');
                                $docPath = (string) ($document['filePath'] ?? '');
                                $downloadUrl = filled($docPath) ? route('file.download', ['path' => $docPath]) : null;
                            ?>
                            <tr wire:key="existing-doc-<?php echo e($docId); ?>" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-middle">
                                    <input
                                        type="text"
                                        class="form-control w-full bg-slate-50"
                                        value="<?php echo e($docType); ?>"
                                        readonly
                                    />
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex flex-col gap-1.5 min-w-0">
                                        <span class="text-sm text-slate-800 truncate" title="<?php echo e($docName); ?>"><?php echo e($docName); ?></span>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <!--[if BLOCK]><![endif]--><?php if(filled($docPath)): ?>
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                                                    title="<?php echo e(__('View file')); ?>"
                                                    onclick="window.openMediaPreview && window.openMediaPreview(<?php echo \Illuminate\Support\Js::from($docName)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($docPath)->toHtml() ?>)"
                                                >
                                                    <i class="ri-eye-line text-sm"></i>
                                                    <span><?php echo e(__('View')); ?></span>
                                                </button>
                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                            <!--[if BLOCK]><![endif]--><?php if($downloadUrl): ?>
                                                <a
                                                    href="<?php echo e($downloadUrl); ?>"
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200"
                                                    title="<?php echo e(__('Download file')); ?>"
                                                >
                                                    <i class="ri-download-2-line text-sm"></i>
                                                    <span><?php echo e(__('Download')); ?></span>
                                                </a>
                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle text-end">
                                    <button
                                        type="button"
                                        wire:click="deleteEmployeeDocument(<?php echo e($docId); ?>)"
                                        wire:loading.attr="disabled"
                                        wire:target="deleteEmployeeDocument"
                                        class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                        title="<?php echo e(__('Remove document')); ?>"
                                    >
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->

                        <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $this->pendingDocumentTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr wire:key="pending-doc-<?php echo e($key); ?>" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-middle">
                                    <input type="text" wire:model.blur="pendingDocumentTypes.<?php echo e($key); ?>" class="form-control w-full" placeholder="<?php echo e(__('e.g. CNIC, degree, appointment letter')); ?>" maxlength="100" />
                                    <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['pendingDocumentTypes.'.$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-danger text-xs mt-1 block"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <?php if (isset($component)) { $__componentOriginal945695ab6bec6180f59380d85311c961 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal945695ab6bec6180f59380d85311c961 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-file-upload','data' => ['wireModel' => 'pendingDocumentFiles.'.e($key).'','hideLabel' => true,'compact' => true,'accept' => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png','maxSize' => '5MB','colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-file-upload'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'pendingDocumentFiles.'.e($key).'','hideLabel' => true,'compact' => true,'accept' => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png','maxSize' => '5MB','colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal945695ab6bec6180f59380d85311c961)): ?>
<?php $attributes = $__attributesOriginal945695ab6bec6180f59380d85311c961; ?>
<?php unset($__attributesOriginal945695ab6bec6180f59380d85311c961); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal945695ab6bec6180f59380d85311c961)): ?>
<?php $component = $__componentOriginal945695ab6bec6180f59380d85311c961; ?>
<?php unset($__componentOriginal945695ab6bec6180f59380d85311c961); ?>
<?php endif; ?>
                                    <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['pendingDocumentFiles.'.$key];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-danger text-xs mt-1 block"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                                </td>
                                <td class="px-4 py-3 align-middle text-end">
                                    <button type="button" wire:click="removePendingDocument('<?php echo e($key); ?>')" class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0"><?php echo e(__('No documents yet. Click “Add document” to upload.')); ?></p>
        </div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

    <button type="button" wire:click="addPendingDocument" class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3">
        <i class="ri-add-line me-1"></i><?php echo e(__('Add document')); ?>

    </button>
</div>

<div class="flex justify-end gap-2">
    <!--[if BLOCK]><![endif]--><?php if (! ($inline ?? false)): ?>
        <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal"><?php echo e(__('Close')); ?></button>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="saveDocumentsAction" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="saveDocumentsAction"><?php echo e(__('Save')); ?></span>
        <span wire:loading wire:target="saveDocumentsAction"><?php echo e(__('Saving…')); ?></span>
    </button>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/partials/documents-action-modal.blade.php ENDPATH**/ ?>