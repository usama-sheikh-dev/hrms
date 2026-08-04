<div class="<?php echo \Illuminate\Support\Arr::toCssClasses(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses())); ?>">
    <?php echo $__env->make('filament.pages.hrms-reports.common-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <?php echo $__env->make('filament.pages.hrms-reports.partials.header', [
                'reportTitle' => __('Leave Reports'),
            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="leave-report-box">
                        <?php echo $__env->make('filament.pages.hrms-reports.partials.leave-report-filters', [
                            'leaveTypeOptions' => $leaveTypeOptions,
                            'statusOptions' => $statusOptions,
                            'employeeTypeOptions' => $employeeTypeOptions,
                            'showReset' => $showFiltersReset,
                            'showExport' => true,
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                        <div class="box-body" id="hrms-leave-report-box-body">
                            <?php echo $__env->make('filament.pages.hrms-reports.partials.leave-report-table', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php echo $__env->make('filament.resources.hrms.partials.livewire-page-tail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php if (isset($component)) { $__componentOriginal1b1844a4a09126dff1f6839714e7400f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1b1844a4a09126dff1f6839714e7400f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.flatpickr-date-init','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.flatpickr-date-init'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1b1844a4a09126dff1f6839714e7400f)): ?>
<?php $attributes = $__attributesOriginal1b1844a4a09126dff1f6839714e7400f; ?>
<?php unset($__attributesOriginal1b1844a4a09126dff1f6839714e7400f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1b1844a4a09126dff1f6839714e7400f)): ?>
<?php $component = $__componentOriginal1b1844a4a09126dff1f6839714e7400f; ?>
<?php unset($__componentOriginal1b1844a4a09126dff1f6839714e7400f); ?>
<?php endif; ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/pages/hrms-reports/leave-report.blade.php ENDPATH**/ ?>