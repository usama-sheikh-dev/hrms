<?php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $leavePaginator */
?>

<div class="data-table-wrapper hrms-leave-report-table-wrap table-bordered overflow-x-auto overflow-y-visible relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover hrms-leave-report-table">
        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
            <tr>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('employee')">
                    <div class="flex items-center gap-2">
                        <span><?php echo e(__('Employee')); ?></span>
                        <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('employee') === 'asc'): ?>
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        <?php elseif($this->getSortDirection('employee') === 'desc'): ?>
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        <?php else: ?>
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(__('Employment type')); ?></th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(__('Leave type')); ?></th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
                    <div class="flex items-center gap-2">
                        <span><?php echo e(__('Status')); ?></span>
                        <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('status') === 'asc'): ?>
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        <?php elseif($this->getSortDirection('status') === 'desc'): ?>
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        <?php else: ?>
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('startDate')">
                    <div class="flex items-center gap-2">
                        <span><?php echo e(__('From')); ?></span>
                        <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('startDate') === 'asc'): ?>
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        <?php elseif($this->getSortDirection('startDate') === 'desc'): ?>
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        <?php else: ?>
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('endDate')">
                    <div class="flex items-center gap-2">
                        <span><?php echo e(__('To')); ?></span>
                        <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('endDate') === 'asc'): ?>
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        <?php elseif($this->getSortDirection('endDate') === 'desc'): ?>
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        <?php else: ?>
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </th>
                <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('totalDays')">
                    <div class="flex items-center justify-end gap-2">
                        <span><?php echo e(__('Days')); ?></span>
                        <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('totalDays') === 'asc'): ?>
                            <i class="ri-arrow-up-s-line text-primary"></i>
                        <?php elseif($this->getSortDirection('totalDays') === 'desc'): ?>
                            <i class="ri-arrow-down-s-line text-primary"></i>
                        <?php else: ?>
                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </th>
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(__('Reason')); ?></th>
            </tr>
        </thead>
        <tbody
            wire:loading.class="opacity-50"
            wire:target="tableSearch,statusFilter,leaveTypeFilter,employeeTypeFilter,dateFrom,dateTo,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,gotoPage,nextPage,previousPage"
        >
            <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $leavePaginator; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $st = (string) ($row->status ?? '');
                    $badgeClass = match ($st) {
                        'approved' => 'bg-success/10 text-success',
                        'pending' => 'bg-warning/10 text-warning',
                        'rejected' => 'bg-danger/10 text-danger',
                        'cancelled' => 'bg-slate-200 text-slate-700',
                        default => 'bg-secondary/10 text-secondary',
                    };
                    $empName = $row->employee?->full_name ?? '';
                ?>
                <tr wire:key="hrms-leave-report-row-<?php echo e($row->id); ?>" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <td class="font-medium align-middle">
                        <div><?php echo e($empName !== '' ? $empName : '—'); ?></div>
                        <!--[if BLOCK]><![endif]--><?php if(filled($row->employee?->employeeCode)): ?>
                            <div class="font-mono text-xs text-slate-500 mt-0.5"><?php echo e($row->employee->employeeCode); ?></div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </td>
                    <td class="align-middle"><?php echo e($row->employee?->employeeType?->name ?? '—'); ?></td>
                    <td class="align-middle"><?php echo e(\App\Support\HrmsLeaveNature::displayForLeaveRequest($row)); ?></td>
                    <td class="align-middle whitespace-nowrap">
                        <span class="badge <?php echo e($badgeClass); ?>"><?php echo e($st !== '' ? ucfirst($st) : '—'); ?></span>
                    </td>
                    <td class="align-middle whitespace-nowrap"><?php echo e($row->startDate?->format('M j, Y') ?? '—'); ?></td>
                    <td class="align-middle whitespace-nowrap"><?php echo e($row->endDate?->format('M j, Y') ?? '—'); ?></td>
                    <td class="text-end align-middle tabular-nums"><?php echo e($row->totalDays ?? '—'); ?></td>
                    <td class="text-sm align-middle max-w-[14rem] truncate" title="<?php echo e($row->reason ?? ''); ?>"><?php echo e($row->reason ?? '—'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                        <?php echo e(__('No leave records for the selected filters.')); ?>

                    </td>
                </tr>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </tbody>
    </table>
</div>
<?php if (isset($component)) { $__componentOriginale43a0c64c2ca4729d3c5b59fae0856df = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale43a0c64c2ca4729d3c5b59fae0856df = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table-pagination','data' => ['class' => 'hrms-ref-table-pagination px-4 py-3 border-t border-slate-100','paginator' => $leavePaginator,'recordsPerPageModel' => 'tableRecordsPerPage']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('table-pagination'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'hrms-ref-table-pagination px-4 py-3 border-t border-slate-100','paginator' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($leavePaginator),'recordsPerPageModel' => 'tableRecordsPerPage']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale43a0c64c2ca4729d3c5b59fae0856df)): ?>
<?php $attributes = $__attributesOriginale43a0c64c2ca4729d3c5b59fae0856df; ?>
<?php unset($__attributesOriginale43a0c64c2ca4729d3c5b59fae0856df); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale43a0c64c2ca4729d3c5b59fae0856df)): ?>
<?php $component = $__componentOriginale43a0c64c2ca4729d3c5b59fae0856df; ?>
<?php unset($__componentOriginale43a0c64c2ca4729d3c5b59fae0856df); ?>
<?php endif; ?>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/pages/hrms-reports/partials/leave-report-table.blade.php ENDPATH**/ ?>