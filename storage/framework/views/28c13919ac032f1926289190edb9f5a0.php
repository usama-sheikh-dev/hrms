<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wrapperClass' => 'mt-6 flex flex-col gap-2',
    'showWhen' => '',
    'labelsExpr' => '',
    'missingLabels' => [],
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
    'wrapperClass' => 'mt-6 flex flex-col gap-2',
    'showWhen' => '',
    'labelsExpr' => '',
    'missingLabels' => [],
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $missingLineClass = 'self-stretch w-full min-w-0 max-w-full text-xs text-textmuted dark:text-white/50 text-end leading-relaxed whitespace-normal break-words [overflow-wrap:anywhere]';
?>

<div class="<?php echo e($wrapperClass); ?> w-full min-w-0 max-w-full">
    <!--[if BLOCK]><![endif]--><?php if($showWhen !== '' && $labelsExpr !== ''): ?>
        <template x-if="( <?php echo $showWhen; ?> ) && String(( <?php echo $labelsExpr; ?> ) ?? '').trim().length > 0">
            <div class="<?php echo e($missingLineClass); ?>">
                <span class="font-medium">Missing:</span>
                <span x-text="<?php echo $labelsExpr; ?>"></span>
            </div>
        </template>
    <?php elseif(count($missingLabels) > 0): ?>
        <div class="<?php echo e($missingLineClass); ?>">
            <span class="font-medium">Missing:</span>
            <?php echo e(implode(', ', $missingLabels)); ?>

        </div>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

    <div class="flex w-full min-w-0 max-w-full flex-wrap justify-end gap-2 self-stretch">
        <?php echo e($slot); ?>

    </div>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/form-action-row.blade.php ENDPATH**/ ?>