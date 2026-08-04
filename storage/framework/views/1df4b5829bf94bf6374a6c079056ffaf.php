<?php
    $showDashboardFilter = auth()->check()
        && request()->routeIs('filament.admin.pages.dashboard')
        && ! request()->has('v1');
?>

<?php if($showDashboardFilter): ?>
    <button type="button"
        id="hrms-dashboard-filter-trigger"
        class="nvqf-header-dropdown-toggle hrms-dashboard-filter-trigger ti-btn ti-btn-sm ti-btn-outline-primary btn-wave waves-effect waves-light !my-0 whitespace-nowrap transition-colors bg-white dark:bg-bodybg inline-flex items-center gap-1 relative"
        data-hs-overlay="#hrms-dashboard-filter-panel"
        aria-expanded="false"
        aria-controls="hrms-dashboard-filter-panel"
        aria-label="<?php echo e(__('Open dashboard filters')); ?>">
        <i class="ri-filter-3-line align-middle text-[0.9375rem] leading-none" aria-hidden="true"></i>
        <span class="hidden sm:inline"><?php echo e(__('Filter')); ?></span>
    </button>
<?php endif; ?>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms-dashboard-filter-trigger.blade.php ENDPATH**/ ?>