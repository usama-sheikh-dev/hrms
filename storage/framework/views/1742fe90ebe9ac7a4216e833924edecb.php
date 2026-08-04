<!--[if BLOCK]><![endif]--><?php if (! ($inline ?? false)): ?>
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="flex items-center gap-2 min-w-0">
            <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="<?php echo e(__('Back')); ?>">
                <i class="ri-arrow-left-line"></i>
            </button>
            <div class="min-w-0">
                <h3 class="text-lg font-semibold text-slate-900 mb-0"><?php echo e(__('Education')); ?></h3>
                <p class="text-sm text-slate-600 mb-0 truncate"><?php echo e($this->actionEmployeeLabel); ?></p>
            </div>
        </div>
        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="<?php echo e(__('Close')); ?>">
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'educationForm.qualificationId','label' => __('Highest Qualification'),'errorKey' => 'educationForm.qualificationId','colSpan' => $twoCol,'options' => $this->qualificationOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'educationForm.qualificationId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Highest Qualification')),'errorKey' => 'educationForm.qualificationId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->qualificationOptions)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'educationForm.degreeName','label' => __('Name of Degree'),'errorKey' => 'educationForm.degreeName','placeholder' => __('e.g. BS Computer Science'),'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'educationForm.degreeName','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name of Degree')),'errorKey' => 'educationForm.degreeName','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('e.g. BS Computer Science')),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'educationForm.specialization','label' => __('Specialization'),'errorKey' => 'educationForm.specialization','placeholder' => __('Field of specialization'),'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'educationForm.specialization','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Specialization')),'errorKey' => 'educationForm.specialization','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Field of specialization')),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'educationForm.technicalQualification','label' => __('Technical Qualification / Courses (If any)'),'errorKey' => 'educationForm.technicalQualification','colSpan' => 'col-span-12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'educationForm.technicalQualification','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Technical Qualification / Courses (If any)')),'errorKey' => 'educationForm.technicalQualification','colSpan' => 'col-span-12']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
</div>

<div class="flex justify-end gap-2">
    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal"><?php echo e(__('Close')); ?></button>
    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="saveEducationAction" wire:loading.attr="disabled"><?php echo e(__('Save education')); ?></button>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/partials/education-action-modal.blade.php ENDPATH**/ ?>