<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wireModel' => '',
    'label' => '',
    'required' => false,
    'errorKey' => null,
    'placeholder' => '',
    'rows' => 4,
    'colSpan' => 'col-span-12',
    'infoText' => null,
    'hideLabel' => false,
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
    'placeholder' => '',
    'rows' => 4,
    'colSpan' => 'col-span-12',
    'infoText' => null,
    'hideLabel' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<div class="<?php echo e($colSpan); ?>">
    <!--[if BLOCK]><![endif]--><?php if(! $hideLabel && filled($label)): ?>
        <label class="ti-form-label mb-2 block">
            <?php echo e($label); ?>

            <!--[if BLOCK]><![endif]--><?php if($infoText): ?>
                <?php if (isset($component)) { $__componentOriginalec15eb680f75fe3c6374def7494cba23 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalec15eb680f75fe3c6374def7494cba23 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.field-info-icon','data' => ['text' => $infoText]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('field-info-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($infoText)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalec15eb680f75fe3c6374def7494cba23)): ?>
<?php $attributes = $__attributesOriginalec15eb680f75fe3c6374def7494cba23; ?>
<?php unset($__attributesOriginalec15eb680f75fe3c6374def7494cba23); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalec15eb680f75fe3c6374def7494cba23)): ?>
<?php $component = $__componentOriginalec15eb680f75fe3c6374def7494cba23; ?>
<?php unset($__componentOriginalec15eb680f75fe3c6374def7494cba23); ?>
<?php endif; ?>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            <!--[if BLOCK]><![endif]--><?php if($required): ?>
                <span class="text-danger">*</span>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </label>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    <textarea
        wire:model.live="<?php echo e($wireModel); ?>"
        rows="<?php echo e($rows); ?>"
        <?php if($hideLabel && ($placeholder || $label)): ?> aria-label="<?php echo e($placeholder ?: $label); ?>" <?php endif; ?>
        <?php if($placeholder): ?> placeholder="<?php echo e($placeholder); ?>" <?php endif; ?>
        <?php echo e($attributes->class([
            'form-control w-full',
            'border-danger' => $errors->has($errorKey ?? $wireModel),
        ])); ?>

    ></textarea>
    <!--[if BLOCK]><![endif]--><?php $__errorArgs = [$errorKey ?? $wireModel];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
    <?php echo e($slot); ?>

</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/form-textarea-field.blade.php ENDPATH**/ ?>