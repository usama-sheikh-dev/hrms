<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'paginator' => null,
    'recordsPerPageModel' => 'tableRecordsPerPage',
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
    'paginator' => null,
    'recordsPerPageModel' => 'tableRecordsPerPage',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $hasPages = $paginator && method_exists($paginator, 'hasPages') && $paginator->hasPages();
    $total = $paginator ? ($paginator->total() ?? 0) : 0;
?>

<!--[if BLOCK]><![endif]--><?php if($hasPages || $total > 0): ?>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-4 pt-4 border-t border-defaultborder dark:border-defaultborder/10">
        
        <div class="text-sm text-textmuted shrink-0">
            <?php
                $first = $paginator ? ($paginator->firstItem() ?? 0) : 0;
                $last = $paginator ? ($paginator->lastItem() ?? 0) : 0;
            ?>
            Showing <?php echo e($first); ?> to <?php echo e($last); ?> of <?php echo e($total); ?> rows
        </div>
        
        
        <div class="flex flex-wrap items-center gap-2 min-w-0 overflow-x-auto overflow-y-hidden pb-1 -mb-1">
            
            <select wire:model.live="<?php echo e($recordsPerPageModel); ?>" class="ti-form-select ti-form-select--table-page-size shrink-0">
                <option value="5">5</option>
                <option value="10">10</option>
                <option value="15">15</option>
                <option value="20">20</option>
                <option value="30">30</option>
                <option value="50">50</option>
                <option value="60">60</option>
            </select>
            
            
            <?php
                $pageName = $paginator && method_exists($paginator, 'getPageName') ? $paginator->getPageName() : 'page';
                $onFirstPage = $paginator && method_exists($paginator, 'onFirstPage') ? $paginator->onFirstPage() : true;
            ?>
            <!--[if BLOCK]><![endif]--><?php if($onFirstPage): ?>
                <button type="button" class="ti-btn ti-btn-sm bg-light text-textmuted" disabled>
                    <i class="ri-skip-back-line"></i>
                </button>
            <?php else: ?>
                <button type="button" wire:click="gotoPage(1, '<?php echo e($pageName); ?>')" class="ti-btn ti-btn-sm ti-btn-primary">
                    <i class="ri-skip-back-line"></i>
                </button>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            
            
            <!--[if BLOCK]><![endif]--><?php if($onFirstPage): ?>
                <button type="button" class="ti-btn ti-btn-sm bg-light text-textmuted" disabled>
                    <i class="ri-arrow-left-s-line"></i>
                </button>
            <?php else: ?>
                <button type="button" wire:click="previousPage('<?php echo e($pageName); ?>')" class="ti-btn ti-btn-sm ti-btn-primary">
                    <i class="ri-arrow-left-s-line"></i>
                </button>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            
            
            <?php if($paginator && method_exists($paginator, 'currentPage')): ?>
                <?php
                    $currentPage = $paginator->currentPage();
                    $lastPage = $paginator->lastPage();
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($lastPage, $currentPage + 2);
                    $pageName = method_exists($paginator, 'getPageName') ? $paginator->getPageName() : 'page';
                ?>
                
                <!--[if BLOCK]><![endif]--><?php if($startPage > 1): ?>
                    <button type="button" wire:click="gotoPage(1, '<?php echo e($pageName); ?>')" class="ti-btn ti-btn-sm bg-light">
                        1
                    </button>
                    <!--[if BLOCK]><![endif]--><?php if($startPage > 2): ?>
                        <span class="px-2 text-textmuted">...</span>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                
                <!--[if BLOCK]><![endif]--><?php for($page = $startPage; $page <= $endPage; $page++): ?>
                    <!--[if BLOCK]><![endif]--><?php if($page == $currentPage): ?>
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-primary" disabled>
                            <?php echo e($page); ?>

                        </button>
                    <?php else: ?>
                        <button type="button" wire:click="gotoPage(<?php echo e($page); ?>, '<?php echo e($pageName); ?>')" class="ti-btn ti-btn-sm bg-light">
                            <?php echo e($page); ?>

                        </button>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <?php endfor; ?><!--[if ENDBLOCK]><![endif]-->
                
                <!--[if BLOCK]><![endif]--><?php if($endPage < $lastPage): ?>
                    <!--[if BLOCK]><![endif]--><?php if($endPage < $lastPage - 1): ?>
                        <span class="px-2 text-textmuted">...</span>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    <button type="button" wire:click="gotoPage(<?php echo e($lastPage); ?>, '<?php echo e($pageName); ?>')" class="ti-btn ti-btn-sm bg-light">
                        <?php echo e($lastPage); ?>

                    </button>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                
                
                <!--[if BLOCK]><![endif]--><?php if(method_exists($paginator, 'hasMorePages') && $paginator->hasMorePages()): ?>
                    <button type="button" wire:click="nextPage('<?php echo e($pageName); ?>')" class="ti-btn ti-btn-sm ti-btn-primary">
                        <i class="ri-arrow-right-s-line"></i>
                    </button>
                <?php else: ?>
                    <button type="button" class="ti-btn ti-btn-sm bg-light text-textmuted" disabled>
                        <i class="ri-arrow-right-s-line"></i>
                    </button>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                
                
                <!--[if BLOCK]><![endif]--><?php if(method_exists($paginator, 'hasMorePages') && $paginator->hasMorePages()): ?>
                    <button type="button" wire:click="gotoPage(<?php echo e($lastPage); ?>, '<?php echo e($pageName); ?>')" class="ti-btn ti-btn-sm ti-btn-primary">
                        <i class="ri-skip-forward-line"></i>
                    </button>
                <?php else: ?>
                    <button type="button" class="ti-btn ti-btn-sm bg-light text-textmuted" disabled>
                        <i class="ri-skip-forward-line"></i>
                    </button>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/table-pagination.blade.php ENDPATH**/ ?>