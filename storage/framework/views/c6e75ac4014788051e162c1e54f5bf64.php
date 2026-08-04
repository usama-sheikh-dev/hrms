
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'leaveTypeOptions' => [],
    'statusOptions' => [],
    'employeeTypeOptions' => [],
    'showReset' => false,
    'showExport' => true,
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
    'leaveTypeOptions' => [],
    'statusOptions' => [],
    'employeeTypeOptions' => [],
    'showReset' => false,
    'showExport' => true,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<div class="box-header">
    <div class="hrms-report-filters hrms-report-filters--centered w-full overflow-visible">
        
        <div class="hrms-report-filters__row hrms-report-filters__row--center">
            <div class="hrms-report-filters__field hrms-report-filters__field--date shrink-0">
                <label class="ti-form-label !mb-1 !text-xs text-textmuted block w-full text-start"><?php echo e(__('Date From')); ?></label>
                <?php if (isset($component)) { $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-date-picker','data' => ['id' => 'hrms-leave-report-date-from','wireModel' => 'dateFrom','label' => '','placeholder' => 'dd-mm-yyyy','maxDate' => 'today','required' => false,'wireLive' => true,'colSpan' => 'w-full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-date-picker'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'hrms-leave-report-date-from','wireModel' => 'dateFrom','label' => '','placeholder' => 'dd-mm-yyyy','maxDate' => 'today','required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'wireLive' => true,'colSpan' => 'w-full']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $attributes = $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $component = $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
            </div>
            <div class="hrms-report-filters__field hrms-report-filters__field--date shrink-0">
                <label class="ti-form-label !mb-1 !text-xs text-textmuted block w-full text-start"><?php echo e(__('Date To')); ?></label>
                <?php if (isset($component)) { $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-date-picker','data' => ['id' => 'hrms-leave-report-date-to','wireModel' => 'dateTo','label' => '','placeholder' => 'dd-mm-yyyy','maxDate' => 'today','minDateWireModel' => 'dateFrom','required' => false,'wireLive' => true,'colSpan' => 'w-full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-date-picker'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'hrms-leave-report-date-to','wireModel' => 'dateTo','label' => '','placeholder' => 'dd-mm-yyyy','maxDate' => 'today','minDateWireModel' => 'dateFrom','required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'wireLive' => true,'colSpan' => 'w-full']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $attributes = $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $component = $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['options' => $leaveTypeOptions,'valueField' => 'id','displayField' => 'name','wireModel' => 'leaveTypeFilter','placeholder' => ''.e(__('All leave types')).'','searchPlaceholder' => ''.e(__('Search leave types...')).'','reactive' => true,'colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($leaveTypeOptions),'valueField' => 'id','displayField' => 'name','wireModel' => 'leaveTypeFilter','placeholder' => ''.e(__('All leave types')).'','searchPlaceholder' => ''.e(__('Search leave types...')).'','reactive' => true,'colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $attributes = $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $component = $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['options' => $statusOptions,'valueField' => 'id','displayField' => 'name','wireModel' => 'statusFilter','placeholder' => ''.e(__('All statuses')).'','searchPlaceholder' => ''.e(__('Search statuses...')).'','reactive' => true,'colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($statusOptions),'valueField' => 'id','displayField' => 'name','wireModel' => 'statusFilter','placeholder' => ''.e(__('All statuses')).'','searchPlaceholder' => ''.e(__('Search statuses...')).'','reactive' => true,'colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $attributes = $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $component = $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
            </div>
            <div class="hrms-report-filters__field shrink-0">
                <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['options' => $employeeTypeOptions,'valueField' => 'id','displayField' => 'name','wireModel' => 'employeeTypeFilter','placeholder' => ''.e(__('All employment types')).'','searchPlaceholder' => ''.e(__('Search employment types...')).'','reactive' => true,'colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employeeTypeOptions),'valueField' => 'id','displayField' => 'name','wireModel' => 'employeeTypeFilter','placeholder' => ''.e(__('All employment types')).'','searchPlaceholder' => ''.e(__('Search employment types...')).'','reactive' => true,'colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $attributes = $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $component = $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
            </div>
            <div class="hrms-report-filters__search shrink-0">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="tableSearch"
                    class="form-control w-full"
                    placeholder="<?php echo e(__('Search name, code, type, reason...')); ?>"
                    style="padding: 0.6rem 0.75rem !important;"
                >
            </div>
            <!--[if BLOCK]><![endif]--><?php if($showReset): ?>
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                    title="<?php echo e(__('Reset all filters')); ?>"
                >
                    <i class="ri-refresh-line me-1"></i><?php echo e(__('Reset Filters')); ?>

                </button>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>

        
        <!--[if BLOCK]><![endif]--><?php if($showExport): ?>
            <div class="hrms-report-filters__row hrms-report-filters__row--center hrms-report-filters__row--second">
                <button
                    wire:click="exportCsv"
                    wire:loading.attr="disabled"
                    type="button"
                    class="ti-btn ti-btn-sm ti-btn-success btn-wave shrink-0"
                >
                    <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="exportCsv"></i>
                    <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="exportCsv"></i>
                    <span wire:loading.remove wire:target="exportCsv"><?php echo e(__('Export Excel Sheet')); ?></span>
                    <span wire:loading wire:target="exportCsv"><?php echo e(__('Exporting…')); ?></span>
                </button>
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/pages/hrms-reports/partials/leave-report-filters.blade.php ENDPATH**/ ?>