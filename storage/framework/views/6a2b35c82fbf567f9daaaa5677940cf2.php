<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'current',
    'sectionLabel' => null,
    'sectionUrl' => null,
    'dashboardHref' => null,
    /** Match registration_sys: lists use "Dashboard", view pages use "Home". */
    'rootLabel' => 'Dashboard',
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
    'current',
    'sectionLabel' => null,
    'sectionUrl' => null,
    'dashboardHref' => null,
    /** Match registration_sys: lists use "Dashboard", view pages use "Home". */
    'rootLabel' => 'Dashboard',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $dashboardHref ??= route('filament.admin.pages.dashboard');
?>


<div <?php echo e($attributes->class('flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2')); ?>>
    <div>
        <nav>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="<?php echo e($dashboardHref); ?>"><?php echo e($rootLabel); ?></a>
                </li>
                <!--[if BLOCK]><![endif]--><?php if(filled($sectionLabel) && filled($sectionUrl)): ?>
                    <li class="breadcrumb-item">
                        <a href="<?php echo e($sectionUrl); ?>"><?php echo e($sectionLabel); ?></a>
                    </li>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <li class="breadcrumb-item active" aria-current="page"><?php echo e($current); ?></li>
            </ol>
        </nav>
    </div>
    <!--[if BLOCK]><![endif]--><?php if(isset($actions)): ?>
        <?php ($__breadcrumbActions = trim((string) $actions)); ?>
        <!--[if BLOCK]><![endif]--><?php if($__breadcrumbActions !== ''): ?>
            
            <div class="btn-list">
                <?php echo e($actions); ?>

            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-page-breadcrumb.blade.php ENDPATH**/ ?>