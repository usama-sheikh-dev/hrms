<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'editUrl' => null,
    'listUrl' => null,
    'editLabel' => 'Edit',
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
    'editUrl' => null,
    'listUrl' => null,
    'editLabel' => 'Edit',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>


<!--[if BLOCK]><![endif]--><?php if(filled($editUrl)): ?>
    <a href="<?php echo e($editUrl); ?>" class="ti-btn ti-btn-primary btn-wave">
        <i class="ri-pencil-line me-1"></i><?php echo e($editLabel); ?>

    </a>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<!--[if BLOCK]><![endif]--><?php if(filled($listUrl)): ?>
    <a href="<?php echo e($listUrl); ?>" class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
        <i class="ri-arrow-left-line me-1"></i><?php echo e(__('Back')); ?>

    </a>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php echo e($slot); ?>

<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/view-page-actions.blade.php ENDPATH**/ ?>