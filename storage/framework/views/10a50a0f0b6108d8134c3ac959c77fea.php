<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'label',
    'value' => null,
    'colSpan' => null,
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
    'label',
    'value' => null,
    'colSpan' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    // Match registration_sys view pages: 12-col grid, half-width by default, full width when colSpan=2.
    $colClass = match ($colSpan) {
        2, '2', 'full' => 'col-span-12',
        3, '3' => 'col-span-12 md:col-span-4',
        default => 'col-span-12 md:col-span-6',
    };
?>


<div <?php echo e($attributes->class([$colClass])); ?>>
    <label class="ti-form-label text-xs font-semibold text-textmuted mb-1"><?php echo e($label); ?></label>
    <p class="mt-1 mb-0 hrms-detail-field__value">
        <!--[if BLOCK]><![endif]--><?php if(! $slot->isEmpty()): ?>
            <?php echo e($slot); ?>

        <?php else: ?>
            <?php echo e(filled($value) ? $value : '—'); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </p>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/detail-field.blade.php ENDPATH**/ ?>