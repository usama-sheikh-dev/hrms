<?php
    use App\Services\Nvqf\NvqfSystemSwitcherService;

    $targets = app(NvqfSystemSwitcherService::class)->switchTargetsFor(auth()->user());
    $toggleId = 'nvqfSystemSwitcherToggle';
?>

<?php if($targets->isNotEmpty()): ?>
    <div class="nvqf-system-switcher-dropdown nvqf-header-dropdown-wrap relative">
        <button type="button"
            id="<?php echo e($toggleId); ?>"
            class="nvqf-header-dropdown-toggle nvqf-system-switcher-toggle ti-btn ti-btn-sm ti-btn-outline-primary btn-wave waves-effect waves-light !my-0 whitespace-nowrap transition-colors bg-white dark:bg-bodybg inline-flex items-center gap-1"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="nvqfSystemSwitcherMenu"
            aria-label="<?php echo e(__('Switch NVQF system')); ?>">
            <i class="ri-arrow-left-right-line align-middle text-[0.9375rem] leading-none" aria-hidden="true"></i>
            <span><?php echo e(__('Switch System')); ?></span>
            <i class="ri-arrow-down-s-line align-middle text-[0.9375rem] leading-none opacity-70" aria-hidden="true"></i>
        </button>
        <ul id="nvqfSystemSwitcherMenu"
            class="nvqf-header-dropdown-menu nvqf-system-switcher-menu m-0 hidden list-none"
            role="menu"
            aria-labelledby="<?php echo e($toggleId); ?>">
            <li class="nvqf-header-dropdown-section" role="none"><?php echo e(__('Switch to')); ?></li>
            <?php $__currentLoopData = $targets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $target): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li role="none">
                    <a href="<?php echo e($target->url); ?>"
                        class="nvqf-header-dropdown-option"
                        role="menuitem"
                        aria-label="<?php echo e($target->name); ?>">
                        <i class="ri-external-link-line nvqf-header-dropdown-option__icon" aria-hidden="true"></i>
                        <span class="nvqf-header-dropdown-option__label"><?php echo e($target->name); ?></span>
                    </a>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
<?php endif; ?>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/nvqf-system-switcher.blade.php ENDPATH**/ ?>