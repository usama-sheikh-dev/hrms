<?php
    /** @var \App\Models\HrmsProject $project */
?>

<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <?php if (isset($component)) { $__componentOriginala928a4f018200c6523f7f1144f3d3963 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala928a4f018200c6523f7f1144f3d3963 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-page-breadcrumb','data' => ['rootLabel' => 'Home','current' => $breadcrumbLabel,'sectionLabel' => $sectionLabel,'sectionUrl' => $listUrl]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-page-breadcrumb'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['root-label' => 'Home','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($breadcrumbLabel),'section-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($sectionLabel),'section-url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($listUrl)]); ?>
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

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title"><?php echo e($detailsTitle ?? __('Project details')); ?></div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Code'),'value' => $project->code]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Code')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($project->code)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Name'),'value' => $project->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($project->name)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Status')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Status'))]); ?>
                                    <!--[if BLOCK]><![endif]--><?php if($project->status === 'active'): ?>
                                        <span class="badge bg-success/10 text-success"><?php echo e(__('Active')); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary/10 text-secondary"><?php echo e(__('Inactive')); ?></span>
                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php echo $__env->make('filament.resources.hrms.partials.livewire-page-tail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/position-projects/view-hrms-position-project.blade.php ENDPATH**/ ?>