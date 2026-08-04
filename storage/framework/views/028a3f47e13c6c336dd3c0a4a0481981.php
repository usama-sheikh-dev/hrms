<?php
    use App\Models\HrmsEmployeeFamilyMember;

    $hasRows = count($this->familyMemberRows) > 0;
    $genderOptions = HrmsEmployeeFamilyMember::genderOptions();
    $relationshipOptions = HrmsEmployeeFamilyMember::relationshipOptions();
?>

<div class="hrms-family-members-field w-full">
    <!--[if BLOCK]><![endif]--><?php if($hasRows): ?>
        <div class="space-y-4">
            <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $this->familyMemberRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div wire:key="family-member-<?php echo e($key); ?>" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 items-start">
                        <div class="min-w-0">
                            <label class="ti-form-label text-xs mb-1 block"><?php echo e(__('Name')); ?> <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model.blur="familyMemberRows.<?php echo e($key); ?>.name"
                                class="form-control w-full text-sm <?php $__errorArgs = ['familyMemberRows.'.$key.'.name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                placeholder="<?php echo e(__('Full name')); ?>"
                            />
                            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['familyMemberRows.'.$key.'.name'];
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
                        <div class="min-w-0">
                            <label class="ti-form-label text-xs mb-1 block"><?php echo e(__('Date of Birth')); ?></label>
                            <input
                                type="text"
                                wire:model.live="familyMemberRows.<?php echo e($key); ?>.dateOfBirth"
                                class="form-control w-full text-sm hrms-flatpickr-date-input <?php $__errorArgs = ['familyMemberRows.'.$key.'.dateOfBirth'];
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
                            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['familyMemberRows.'.$key.'.dateOfBirth'];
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
                        <div class="min-w-0">
                            <label class="ti-form-label text-xs mb-1 block"><?php echo e(__('Gender')); ?></label>
                            <select
                                wire:model.live="familyMemberRows.<?php echo e($key); ?>.gender"
                                class="form-control form-select w-full text-sm <?php $__errorArgs = ['familyMemberRows.'.$key.'.gender'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            >
                                <option value=""><?php echo e(__('Select gender')); ?></option>
                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $genderOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($value); ?>"><?php echo e($label); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                            </select>
                            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['familyMemberRows.'.$key.'.gender'];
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
                        <div class="min-w-0">
                            <label class="ti-form-label text-xs mb-1 block"><?php echo e(__('Relationship')); ?> <span class="text-danger">*</span></label>
                            <select
                                wire:model.live="familyMemberRows.<?php echo e($key); ?>.relationship"
                                class="form-control form-select w-full text-sm <?php $__errorArgs = ['familyMemberRows.'.$key.'.relationship'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            >
                                <option value=""><?php echo e(__('Select relationship')); ?></option>
                                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $relationshipOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($value); ?>"><?php echo e($label); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                            </select>
                            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['familyMemberRows.'.$key.'.relationship'];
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
                    </div>
                    <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            wire:click="removeFamilyMember('<?php echo e($key); ?>')"
                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                        >
                            <i class="ri-delete-bin-line me-1"></i><?php echo e(__('Remove')); ?>

                        </button>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
        </div>
    <?php else: ?>
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0"><?php echo e(__('No family members added yet.')); ?></p>
        </div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

    <button
        type="button"
        wire:click="addFamilyMember"
        wire:loading.attr="disabled"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <span class="me-1 font-semibold" aria-hidden="true">+</span><?php echo e(__('Add More')); ?>

    </button>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/partials/family-members-repeater.blade.php ENDPATH**/ ?>