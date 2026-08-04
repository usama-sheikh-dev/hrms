
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'dropdownId',
    'wireKey' => null,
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
    'dropdownId',
    'wireKey' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $resolvedWireKey = filled($wireKey) ? $wireKey : 'hrms-row-dd-'.$dropdownId;
?>

<div
    <?php echo e($attributes->class(['hs-dropdown', 'ti-dropdown', '--prevent-on-load-init'])); ?>

    wire:key="<?php echo e($resolvedWireKey); ?>"
    data-table-actions-dropdown
    data-hs-dropdown-strategy="fixed"
>
    <button
        type="button"
        class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
        id="<?php echo e($dropdownId); ?>"
        aria-expanded="false"
    >
        Actions<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
    </button>
    <ul class="hs-dropdown-menu ti-dropdown-menu hidden" aria-labelledby="<?php echo e($dropdownId); ?>">
        <?php echo e($slot); ?>

    </ul>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/table-row-actions.blade.php ENDPATH**/ ?>