<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'tabs' => [],
    'active' => '',
    'ariaLabel' => null,
    'wireMethod' => 'setActiveTab',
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
    'tabs' => [],
    'active' => '',
    'ariaLabel' => null,
    'wireMethod' => 'setActiveTab',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>


<div class="grid grid-cols-12 gap-2 mb-1">
    <div class="col-span-12">
        <div class="box">
            <div class="box-body py-2">
                <nav
                    aria-label="<?php echo e($ariaLabel ?? __('Sections')); ?>"
                    <?php echo e($attributes->class([
                        'flex flex-wrap items-center gap-x-4 gap-y-2 rtl:space-x-reverse --prevent-on-load-init',
                    ])); ?>

                    role="tablist"
                >
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tab): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $tabId = (string) ($tab['id'] ?? '');
                            $isActive = $active === $tabId;
                        ?>
                        <button
                            type="button"
                            wire:click="<?php echo e($wireMethod); ?>('<?php echo e($tabId); ?>')"
                            wire:loading.attr="disabled"
                            wire:target="<?php echo e($wireMethod); ?>"
                            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'py-2 px-1 inline-flex items-center gap-2 text-sm whitespace-nowrap border-b-[3px] transition-colors',
                                'border-primary text-primary font-semibold' => $isActive,
                                'border-transparent text-defaulttextcolor dark:text-[#8c9097] dark:text-white/50 hover:text-primary' => ! $isActive,
                            ]); ?>"
                            role="tab"
                            aria-selected="<?php echo e($isActive ? 'true' : 'false'); ?>"
                        >
                            <!--[if BLOCK]><![endif]--><?php if(! empty($tab['icon'])): ?>
                                <i class="<?php echo e($tab['icon']); ?> me-1" aria-hidden="true"></i>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                            <?php echo e($tab['label'] ?? $tabId); ?>

                        </button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </nav>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/module-tabs.blade.php ENDPATH**/ ?>