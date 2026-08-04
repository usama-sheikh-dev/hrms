
<?php
    $raw = is_string($key ?? null) ? ($mom[$key] ?? null) : null;
?>
<!--[if BLOCK]><![endif]--><?php if($raw !== null): ?>
    <?php $v = (float) $raw; $up = $v >= 0; ?>
    <span class="kpi-trend-chip shrink-0 <?php echo e($up ? 'chip-up' : 'chip-down'); ?>" data-carousel-trend="<?php echo e($key); ?>"><?php echo e($up ? '▲' : '▼'); ?> <?php echo e(number_format(abs($v), 1)); ?>%</span>
<?php else: ?>
    <span class="kpi-trend-chip chip-neutral nvqf-ref-kpi-trend-muted shrink-0" aria-hidden="true">—</span>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/dashboard/partials/kpi-trend-chip.blade.php ENDPATH**/ ?>