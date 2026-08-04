<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'title',
    'open' => false,
    'count' => null,
    'countLabel' => null,
    'manageAction' => null,
    'compact' => true,
    'icon' => null,
    'index' => null,
    /** numbered = View-style accordion (index + subtitle + Click to expand) */
    'variant' => 'default',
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
    'open' => false,
    'count' => null,
    'countLabel' => null,
    'manageAction' => null,
    'compact' => true,
    'icon' => null,
    'index' => null,
    /** numbered = View-style accordion (index + subtitle + Click to expand) */
    'variant' => 'default',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $sectionId = 'hrms-collapse-'.uniqid();
    $isNumbered = $variant === 'numbered' || $index !== null;
    $subtitle = $countLabel;
    if ($subtitle === null && $count !== null) {
        $subtitle = $count === 1
            ? __('1 record')
            : __(':count records', ['count' => $count]);
    }
?>

<div
    class="col-span-12 hrms-emp-panel-wrap"
    x-data="{ open: <?php echo \Illuminate\Support\Js::from((bool) $open)->toHtml() ?> }"
    wire:key="<?php echo e($sectionId); ?>"
>
    <div
        class="<?php echo \Illuminate\Support\Arr::toCssClasses([
            'hrms-emp-panel',
            'hrms-emp-panel--numbered' => $isNumbered,
        ]); ?>"
        :class="{ 'hrms-emp-panel--open': open }"
    >
        <div class="hrms-emp-panel__header">
            <button
                type="button"
                class="hrms-emp-panel__toggle"
                @click="open = ! open"
                :aria-expanded="open.toString()"
            >
                <!--[if BLOCK]><![endif]--><?php if($isNumbered && $index !== null): ?>
                    <span class="hrms-emp-panel__index" aria-hidden="true"><?php echo e($index); ?></span>
                    <span class="hrms-emp-panel__text">
                        <span class="hrms-emp-panel__title"><?php echo e($index); ?>. <?php echo e($title); ?></span>
                        <!--[if BLOCK]><![endif]--><?php if(filled($subtitle)): ?>
                            <span class="hrms-emp-panel__subtitle"><?php echo e($subtitle); ?></span>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </span>
                    <span class="hrms-emp-panel__expand ms-auto">
                        <span class="hrms-emp-panel__expand-label" x-text="open ? <?php echo \Illuminate\Support\Js::from(__('Click to collapse'))->toHtml() ?> : <?php echo \Illuminate\Support\Js::from(__('Click to expand'))->toHtml() ?>"></span>
                        <i class="ri-arrow-down-s-line hrms-emp-panel__chevron-icon" :class="{ 'rotate-180': open }" aria-hidden="true"></i>
                    </span>
                <?php else: ?>
                    <!--[if BLOCK]><![endif]--><?php if(filled($icon)): ?>
                        <span class="hrms-emp-panel__icon" aria-hidden="true">
                            <i class="<?php echo e($icon); ?>"></i>
                        </span>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    <span class="hrms-emp-panel__title"><?php echo e($title); ?></span>
                    <!--[if BLOCK]><![endif]--><?php if($count !== null): ?>
                        <span class="hrms-emp-panel__count"><?php echo e($count); ?></span>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    <span class="hrms-emp-panel__chevron ms-auto" aria-hidden="true">
                        <i class="ri-arrow-down-s-line" :class="{ 'rotate-180': open }"></i>
                    </span>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            </button>

            <!--[if BLOCK]><![endif]--><?php if(filled($manageAction)): ?>
                <button
                    type="button"
                    class="ti-btn ti-btn-xs ti-btn-outline-primary !border-primary/30 btn-wave hrms-emp-panel__manage"
                    wire:click="<?php echo e($manageAction); ?>"
                >
                    <i class="ri-edit-line me-1"></i><?php echo e(__('Manage')); ?>

                </button>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>

        <div class="hrms-emp-panel__body" x-show="open" x-cloak>
            <?php echo e($slot); ?>

        </div>
    </div>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/collapsible-section.blade.php ENDPATH**/ ?>