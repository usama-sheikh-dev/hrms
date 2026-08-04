<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'title',
    /** inline: title + controls on one row. toolbar: title + filters same row. stacked-toolbar: title on top, filters below. */
    'layout' => 'inline',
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
    'title',
    /** inline: title + controls on one row. toolbar: title + filters same row. stacked-toolbar: title on top, filters below. */
    'layout' => 'inline',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $hasFiltersRow = isset($filters);
?>

<!--[if BLOCK]><![endif]--><?php if($layout === 'toolbar'): ?>
    <div <?php echo e($attributes->class([
        'box-header flex items-center justify-between flex-wrap gap-3',
        'hrms-list-box-header hrms-list-box-header--toolbar overflow-visible',
    ])); ?>>
        <h5 class="box-title mb-0 shrink-0"><?php echo e($title); ?></h5>
        <div class="hrms-list-box-header__toolbar flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
            <?php echo e($slot); ?>

        </div>
    </div>
<?php elseif($layout === 'stacked-toolbar'): ?>
    <div <?php echo e($attributes->class([
        'box-header flex flex-col items-start gap-3',
        'hrms-list-box-header hrms-list-box-header--stacked-toolbar overflow-visible',
    ])); ?>>
        <h5 class="box-title mb-0 w-full shrink-0"><?php echo e($title); ?></h5>
        
        <div class="hrms-list-box-header__toolbar w-full min-w-0 flex items-center gap-2 flex-wrap justify-end overflow-visible">
            <?php echo e($slot); ?>

        </div>
    </div>
<?php elseif($hasFiltersRow): ?>
    <div <?php echo e($attributes->class([
        'box-header flex flex-col items-start gap-3',
        'hrms-list-box-header hrms-list-box-header--stacked overflow-visible',
    ])); ?>>
        <h5 class="box-title mb-0 w-full"><?php echo e($title); ?></h5>
        <div class="hrms-list-box-header__toolbar w-full min-w-0">
            <!--[if BLOCK]><![endif]--><?php if(isset($filters) && trim((string) $filters) !== ''): ?>
                <?php if (isset($component)) { $__componentOriginaleed7779918493448e2251cf8cb3afaf1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaleed7779918493448e2251cf8cb3afaf1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.list-filter-toolbar','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.list-filter-toolbar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
                     <?php $__env->slot('fields', null, []); ?> <?php echo e($filters); ?> <?php $__env->endSlot(); ?>
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaleed7779918493448e2251cf8cb3afaf1)): ?>
<?php $attributes = $__attributesOriginaleed7779918493448e2251cf8cb3afaf1; ?>
<?php unset($__attributesOriginaleed7779918493448e2251cf8cb3afaf1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaleed7779918493448e2251cf8cb3afaf1)): ?>
<?php $component = $__componentOriginaleed7779918493448e2251cf8cb3afaf1; ?>
<?php unset($__componentOriginaleed7779918493448e2251cf8cb3afaf1); ?>
<?php endif; ?>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            <!--[if BLOCK]><![endif]--><?php if(trim((string) $slot) !== ''): ?>
                <div class="mt-2"><?php echo e($slot); ?></div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>
    </div>
<?php else: ?>
    <div <?php echo e($attributes->class([
        'box-header flex items-center justify-between flex-wrap gap-3',
        'hrms-list-box-header hrms-list-box-header--inline overflow-visible',
    ])); ?>>
        <h5 class="box-title mb-0 shrink-0"><?php echo e($title); ?></h5>
        <div class="hrms-list-box-header__tools flex flex-wrap items-center gap-3 justify-end flex-1 min-w-0">
            <?php echo e($slot); ?>

        </div>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/list-box-header.blade.php ENDPATH**/ ?>