<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'placeholder' => '',
    'type' => 'text', // Input type
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12', // Default to col-span-6
    'step' => null, // Step for number inputs
    'min' => null, // Min value for number inputs
    'max' => null, // Max value for number inputs
    'maxlength' => null, // Max length for text inputs
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'infoText' => null, // Optional help text for info icon tooltip
    'readonly' => false, // Non-editable; prefer over disabled so Livewire wire:model still syncs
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
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'placeholder' => '',
    'type' => 'text', // Input type
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12', // Default to col-span-6
    'step' => null, // Step for number inputs
    'min' => null, // Min value for number inputs
    'max' => null, // Max value for number inputs
    'maxlength' => null, // Max length for text inputs
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'infoText' => null, // Optional help text for info icon tooltip
    'readonly' => false, // Non-editable; prefer over disabled so Livewire wire:model still syncs
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $name = $name ?? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel);
    $hasExplicitNameAttr = $attributes->has('name') || $attributes->has(':name') || $attributes->has('x-bind:name');
?>

<div class="<?php echo e($colSpan); ?>">
    <label class="ti-form-label">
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
    <input
        type="<?php echo e($type); ?>"
        <?php if(!empty($wireModel)): ?> wire:model.defer="<?php echo e($wireModel); ?>" <?php endif; ?>
        <?php if(!$hasExplicitNameAttr && !empty($name)): ?> name="<?php echo e($name); ?>" <?php endif; ?>
        style="padding: 0.6rem 0.75rem !important;"
        <?php if($readonly): ?> readonly <?php endif; ?>
        <?php if($type === 'time' && ! $readonly): ?>
            
            onclick="try { if (typeof this.showPicker === 'function') { this.showPicker(); } } catch (e) {}"
        <?php endif; ?>
        <?php echo e($attributes->merge([
            'class' => 'form-control '
                . ($readonly ? 'bg-light cursor-default ' : ($type === 'time' ? 'cursor-pointer ' : ''))
                . (($errors->has($errorKey ?? $wireModel)) ? 'border-danger ring-2 ring-red-500' : ''),
        ])); ?>

        <?php if($placeholder): ?> placeholder="<?php echo e($placeholder); ?>" <?php endif; ?>
        <?php if($step !== null): ?> step="<?php echo e($step); ?>" <?php endif; ?>
        <?php if($min !== null): ?> min="<?php echo e($min); ?>" <?php endif; ?>
        <?php if($max !== null): ?> max="<?php echo e($max); ?>" <?php endif; ?>
        <?php if($maxlength !== null): ?> maxlength="<?php echo e($maxlength); ?>" <?php endif; ?>
        <?php if($required && !$readonly): ?> required <?php endif; ?>
    >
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


<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-text-field.blade.php ENDPATH**/ ?>