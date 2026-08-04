<?php
    /** @var \App\Models\HrmsEmployee $employee */
?>

<div class="<?php echo \Illuminate\Support\Arr::toCssClasses(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-employee-view-page'], $this->getPageClasses())); ?>">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <?php if (isset($component)) { $__componentOriginala928a4f018200c6523f7f1144f3d3963 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala928a4f018200c6523f7f1144f3d3963 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-page-breadcrumb','data' => ['current' => $breadcrumbLabel,'sectionLabel' => $sectionLabel,'sectionUrl' => $listUrl,'class' => 'mb-4 pt-1']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-page-breadcrumb'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($breadcrumbLabel),'section-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($sectionLabel),'section-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($listUrl),'class' => 'mb-4 pt-1']); ?>
                 <?php $__env->slot('actions', null, []); ?> 
                    <?php if (isset($component)) { $__componentOriginal28d3c254de7fb98989dc2bcb123855ac = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal28d3c254de7fb98989dc2bcb123855ac = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.view-page-actions','data' => ['editUrl' => $editUrl ?? null,'listUrl' => $listUrl]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.view-page-actions'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['edit-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($editUrl ?? null),'list-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($listUrl)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal28d3c254de7fb98989dc2bcb123855ac)): ?>
<?php $attributes = $__attributesOriginal28d3c254de7fb98989dc2bcb123855ac; ?>
<?php unset($__attributesOriginal28d3c254de7fb98989dc2bcb123855ac); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal28d3c254de7fb98989dc2bcb123855ac)): ?>
<?php $component = $__componentOriginal28d3c254de7fb98989dc2bcb123855ac; ?>
<?php unset($__componentOriginal28d3c254de7fb98989dc2bcb123855ac); ?>
<?php endif; ?>
                 <?php $__env->endSlot(); ?>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala928a4f018200c6523f7f1144f3d3963)): ?>
<?php $attributes = $__attributesOriginala928a4f018200c6523f7f1144f3d3963; ?>
<?php unset($__attributesOriginala928a4f018200c6523f7f1144f3d3963); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala928a4f018200c6523f7f1144f3d3963)): ?>
<?php $component = $__componentOriginala928a4f018200c6523f7f1144f3d3963; ?>
<?php unset($__componentOriginala928a4f018200c6523f7f1144f3d3963); ?>
<?php endif; ?>

            <?php if (isset($component)) { $__componentOriginal9cbc685bff08ba1751b1bc76344a202f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9cbc685bff08ba1751b1bc76344a202f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-details-sections','data' => ['layout' => 'cards','employee' => $employee,'headingName' => $headingName,'roleLabel' => $roleLabel,'placementSteps' => $placementSteps]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-details-sections'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['layout' => 'cards','employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'heading-name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($headingName),'role-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($roleLabel),'placement-steps' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($placementSteps)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9cbc685bff08ba1751b1bc76344a202f)): ?>
<?php $attributes = $__attributesOriginal9cbc685bff08ba1751b1bc76344a202f; ?>
<?php unset($__attributesOriginal9cbc685bff08ba1751b1bc76344a202f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9cbc685bff08ba1751b1bc76344a202f)): ?>
<?php $component = $__componentOriginal9cbc685bff08ba1751b1bc76344a202f; ?>
<?php unset($__componentOriginal9cbc685bff08ba1751b1bc76344a202f); ?>
<?php endif; ?>
        </div>
    </div>

    <?php echo $__env->make('filament.resources.hrms.partials.livewire-page-tail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/view-hrms-employee.blade.php ENDPATH**/ ?>