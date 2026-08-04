<div class="hrms-profile-photo-field w-full">
    <?php if (isset($component)) { $__componentOriginal945695ab6bec6180f59380d85311c961 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal945695ab6bec6180f59380d85311c961 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-file-upload','data' => ['wireModel' => 'data.profilePhoto','label' => __('Profile Photo'),'accept' => 'image/jpeg,image/jpg,image/png,.jpg,.jpeg,.png','maxSize' => '2MB','colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-file-upload'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.profilePhoto','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Profile Photo')),'accept' => 'image/jpeg,image/jpg,image/png,.jpg,.jpeg,.png','maxSize' => '2MB','colSpan' => '']); ?>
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
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/partials/profile-photo-upload.blade.php ENDPATH**/ ?>