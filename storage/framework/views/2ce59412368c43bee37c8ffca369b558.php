<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wireModel' => 'reportDay',
    'label' => 'Date',
    'maxDate' => 'today',
    'placeholder' => 'dd-mm-yyyy',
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
    'wireModel' => 'reportDay',
    'label' => 'Date',
    'maxDate' => 'today',
    'placeholder' => 'dd-mm-yyyy',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>


<div class="hrms-list-filter-single-date shrink-0 w-[220px] min-w-[200px] max-w-[260px]">
    <label class="sr-only" for="hrms-single-date-<?php echo e(str_replace('.', '-', $wireModel)); ?>"><?php echo e($label); ?></label>
    <?php if (isset($component)) { $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-date-picker','data' => ['id' => 'hrms-single-date-'.str_replace('.', '-', $wireModel),'wireModel' => $wireModel,'label' => '','placeholder' => $placeholder,'maxDate' => $maxDate,'required' => false,'wireLive' => true,'colSpan' => 'w-full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-date-picker'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('hrms-single-date-'.str_replace('.', '-', $wireModel)),'wireModel' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($wireModel),'label' => '','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($placeholder),'maxDate' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($maxDate),'required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'wireLive' => true,'colSpan' => 'w-full']); ?>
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
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/list-filter-single-date.blade.php ENDPATH**/ ?>