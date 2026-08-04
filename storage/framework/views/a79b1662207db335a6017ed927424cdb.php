<div class="mt-2 pt-5 border-t border-slate-200 col-span-full w-full">
    <h3 class="text-sm font-semibold text-slate-800 mb-1"><?php echo e(__('Family Tree')); ?></h3>
    <p class="text-sm text-slate-600 mb-3"><?php echo e(__('Detail of Family Members')); ?></p>
    <?php echo $__env->make('filament.resources.hrms.employees.partials.family-members-repeater', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/partials/family-members-personal-section.blade.php ENDPATH**/ ?>