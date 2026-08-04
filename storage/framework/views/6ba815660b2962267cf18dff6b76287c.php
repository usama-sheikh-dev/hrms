<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select options',
    'searchPlaceholder' => 'Search...',
    'label' => '',
    'compact' => true,
    'fullWidth' => false,
    'defer' => false,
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
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select options',
    'searchPlaceholder' => 'Search...',
    'label' => '',
    'compact' => true,
    'fullWidth' => false,
    'defer' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<div class="<?php echo \Illuminate\Support\Arr::toCssClasses([
    'hrms-list-filter-multiselect',
    $fullWidth ? 'w-full min-w-0 max-w-none' : 'shrink-0 '.($compact ? 'min-w-[11rem] max-w-[14rem]' : 'min-w-[14rem] max-w-[18rem]'),
]); ?>">
    <?php if (isset($component)) { $__componentOriginal776b9fe2ddaa9ab5381728c8848b59bf = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal776b9fe2ddaa9ab5381728c8848b59bf = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-multiselect-dropdown','data' => ['options' => $options,'valueField' => 'id','displayField' => 'name','wireModel' => $wireModel,'placeholder' => $placeholder,'searchPlaceholder' => $searchPlaceholder,'label' => $label,'defer' => $defer,'helperText' => '','colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-multiselect-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($options),'valueField' => 'id','displayField' => 'name','wireModel' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($wireModel),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($placeholder),'searchPlaceholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($searchPlaceholder),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($label),'defer' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($defer),'helperText' => '','colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal776b9fe2ddaa9ab5381728c8848b59bf)): ?>
<?php $attributes = $__attributesOriginal776b9fe2ddaa9ab5381728c8848b59bf; ?>
<?php unset($__attributesOriginal776b9fe2ddaa9ab5381728c8848b59bf); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal776b9fe2ddaa9ab5381728c8848b59bf)): ?>
<?php $component = $__componentOriginal776b9fe2ddaa9ab5381728c8848b59bf; ?>
<?php unset($__componentOriginal776b9fe2ddaa9ab5381728c8848b59bf); ?>
<?php endif; ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/list-filter-multiselect.blade.php ENDPATH**/ ?>