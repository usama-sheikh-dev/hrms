<?php
    use App\Models\HrmsInactiveReason;
    use App\Support\HrmsEmployeeInactiveReasonOptions;

    $reasonOptions = HrmsInactiveReason::selectOptions();
    $reasonId = (string) ($this->inactiveForm['reasonId'] ?? '');
    $showOther = HrmsEmployeeInactiveReasonOptions::requiresOtherDetail($reasonId);
?>

<!--[if BLOCK]><![endif]--><?php if($this->showInactiveModal): ?>
    <div
        class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4"
        wire:keydown.escape.window="$wire.closeInactiveModal()"
    >
        <div
            class="hrms-employee-action-modal hrms-ref-form-user-mgmt-layout w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl"
            @click.stop
        >
            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="min-w-0">
                    <h3 class="text-lg font-semibold text-slate-900 mb-1"><?php echo e(__('Mark employee inactive')); ?></h3>
                    <p class="text-sm text-slate-600 mb-0">
                        <?php echo e(__('Select the inactive reason')); ?>

                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                    wire:click="closeInactiveModal"
                    title="<?php echo e(__('Close')); ?>"
                    aria-label="<?php echo e(__('Close')); ?>"
                >
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>

            <div class="grid grid-cols-12 gap-y-3 mb-5">
                <div class="col-span-12">
                    <label class="ti-form-label mb-2 block">
                        <?php echo e(__('Inactive Reason')); ?> <span class="text-danger">*</span>
                    </label>
                    <select
                        wire:model.live="inactiveForm.reasonId"
                        class="form-control form-select w-full <?php $__errorArgs = ['inactiveForm.reasonId'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                    >
                        <option value=""><?php echo e(__('Select inactive reason')); ?></option>
                        <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $reasonOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($value); ?>"><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                    </select>
                    <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['inactiveForm.reasonId'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                </div>

                <!--[if BLOCK]><![endif]--><?php if($showOther): ?>
                    <div class="col-span-12" wire:key="inactive-reason-other">
                        <label class="ti-form-label mb-2 block">
                            <?php echo e(__('Please specify')); ?> <span class="text-danger">*</span>
                        </label>
                        <textarea
                            wire:model="inactiveForm.reasonOther"
                            rows="3"
                            class="form-control w-full <?php $__errorArgs = ['inactiveForm.reasonOther'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            placeholder="<?php echo e(__('Enter reason for marking inactive…')); ?>"
                        ></textarea>
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['inactiveForm.reasonOther'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                <div class="col-span-12">
                    <label class="ti-form-label mb-2 block">
                        <?php echo e(__('Inactive Date')); ?> <span class="text-danger">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model="inactiveForm.inactiveDate"
                        class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['inactiveForm.inactiveDate'];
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
                    />
                    <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['inactiveForm.inactiveDate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeInactiveModal">
                    <?php echo e(__('Cancel')); ?>

                </button>
                <button
                    type="button"
                    class="ti-btn ti-btn-danger !border-0 btn-wave"
                    wire:click="confirmMarkInactive"
                    wire:loading.attr="disabled"
                >
                    <?php echo e(__('Mark Inactive')); ?>

                </button>
            </div>
        </div>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/partials/inactive-employee-modal.blade.php ENDPATH**/ ?>