<?php
    $hasRows = count($this->serviceRecordRows) > 0;
    $canEditServiceRecords = $canEditServiceRecords ?? true;
?>

<div class="hrms-service-records-field w-full">
    <!--[if BLOCK]><![endif]--><?php if($hasRows): ?>
        <div class="space-y-4">
            <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $this->serviceRecordRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div wire:key="service-record-<?php echo e($key); ?>" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        <div class="md:col-span-2">
                            <label class="ti-form-label text-xs mb-1"><?php echo e(__('Designation')); ?> <!--[if BLOCK]><![endif]--><?php if($canEditServiceRecords): ?><span class="text-danger">*</span><?php endif; ?><!--[if ENDBLOCK]><![endif]--></label>
                            <input
                                type="text"
                                wire:model.blur="serviceRecordRows.<?php echo e($key); ?>.sanctionedDesignation"
                                class="form-control w-full text-sm"
                                placeholder="<?php echo e(__('e.g. Deputy Director')); ?>"
                                <?php if(! $canEditServiceRecords): echo 'disabled'; endif; ?>
                            />
                            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['serviceRecordRows.'.$key.'.sanctionedDesignation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="text-danger text-xs mt-1 block"><?php echo e($message); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1"><?php echo e(__('Working as')); ?></label>
                            <input
                                type="text"
                                wire:model.blur="serviceRecordRows.<?php echo e($key); ?>.workingAsDesignation"
                                class="form-control w-full text-sm"
                                placeholder="<?php echo e(__('Optional')); ?>"
                                <?php if(! $canEditServiceRecords): echo 'disabled'; endif; ?>
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1"><?php echo e(__('From')); ?></label>
                            <input
                                type="text"
                                wire:model.live="serviceRecordRows.<?php echo e($key); ?>.dateFrom"
                                class="form-control w-full text-sm hrms-flatpickr-date-input"
                                placeholder="dd-mm-yyyy"
                                autocomplete="off"
                                readonly
                                <?php if(! $canEditServiceRecords): echo 'disabled'; endif; ?>
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1"><?php echo e(__('To')); ?></label>
                            <input
                                type="text"
                                wire:model.live="serviceRecordRows.<?php echo e($key); ?>.dateTo"
                                class="form-control w-full text-sm hrms-flatpickr-date-input <?php $__errorArgs = ['serviceRecordRows.'.$key.'.dateTo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                placeholder="dd-mm-yyyy"
                                autocomplete="off"
                                readonly
                                <?php if(! $canEditServiceRecords): echo 'disabled'; endif; ?>
                            />
                            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['serviceRecordRows.'.$key.'.dateTo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="text-danger text-xs mt-1 block"><?php echo e($message); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['serviceRecordRows.'.$key.'.dateFrom'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <span class="text-danger text-xs mt-1 block"><?php echo e($message); ?></span>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                        <div class="flex items-end">
                            <label class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'inline-flex items-center gap-2 text-sm text-slate-700 mb-2',
                                'cursor-pointer' => $canEditServiceRecords,
                                'cursor-default opacity-80' => ! $canEditServiceRecords,
                            ]); ?>">
                                <input
                                    type="checkbox"
                                    wire:model.live="serviceRecordRows.<?php echo e($key); ?>.isCurrent"
                                    class="form-check-input"
                                    <?php if(! $canEditServiceRecords): echo 'disabled'; endif; ?>
                                />
                                <span><?php echo e(__('Current posting')); ?></span>
                            </label>
                        </div>
                    </div>
                    <!--[if BLOCK]><![endif]--><?php if($canEditServiceRecords): ?>
                        <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                wire:click="removeServiceRecord('<?php echo e($key); ?>')"
                                class="ti-btn ti-btn-sm ti-btn-soft-danger"
                            >
                                <i class="ri-delete-bin-line me-1"></i><?php echo e(__('Remove')); ?>

                            </button>
                        </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
        </div>
    <?php else: ?>
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">
                <?php echo e($canEditServiceRecords ? __('No service records added yet.') : __('No service records available.')); ?>

            </p>
        </div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

    <!--[if BLOCK]><![endif]--><?php if($canEditServiceRecords): ?>
        <button
            type="button"
            wire:click="addServiceRecord"
            wire:loading.attr="disabled"
            class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
        >
            <span class="me-1 font-semibold" aria-hidden="true">+</span><?php echo e(__('Add More')); ?>

        </button>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/partials/service-records-repeater.blade.php ENDPATH**/ ?>