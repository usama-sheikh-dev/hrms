<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wireModel' => '',
    'label' => '',
    'required' => false,
    'errorKey' => null,
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    'infoText' => null,
    'disabled' => false,
    'options' => [],
    'placeholder' => null,
    'reactive' => true,
    'searchPlaceholder' => 'Search...',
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
    'wireModel' => '',
    'label' => '',
    'required' => false,
    'errorKey' => null,
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    'infoText' => null,
    'disabled' => false,
    'options' => [],
    'placeholder' => null,
    'reactive' => true,
    'searchPlaceholder' => 'Search...',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    use App\Support\HrmsSelectOptions;

    $normalizedOptions = HrmsSelectOptions::list($options ?? []);
    $resolvedPlaceholder = filled($placeholder)
        ? (string) $placeholder
        : HrmsSelectOptions::placeholderFor((string) $label);
?>

<?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['wireModel' => $wireModel,'label' => $label,'required' => $required,'errorKey' => $errorKey,'colSpan' => $colSpan,'infoText' => $infoText,'disabled' => $disabled,'placeholder' => $resolvedPlaceholder,'searchPlaceholder' => $searchPlaceholder,'options' => $normalizedOptions,'reactive' => $reactive]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($wireModel),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($label),'required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($required),'errorKey' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($errorKey),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($colSpan),'infoText' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($infoText),'disabled' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($disabled),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($resolvedPlaceholder),'searchPlaceholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($searchPlaceholder),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($normalizedOptions),'reactive' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($reactive)]); ?>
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
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/form-select-field.blade.php ENDPATH**/ ?>