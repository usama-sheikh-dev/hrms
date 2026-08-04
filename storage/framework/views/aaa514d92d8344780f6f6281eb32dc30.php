<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'records',
    'showDate' => true,
    'canEdit' => false,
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
    'records',
    'showDate' => true,
    'canEdit' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    use App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource;

    $colspan = ($showDate ? 7 : 6) + 1; // + Actions
    $loadingTargets = 'tableSearch,statusFilter,reportDay,calendarMonth,dateFrom,dateTo,tableRecordsPerPage,sortTableColumn,resetFilters,exportCsv,setActiveTab,gotoPage,nextPage,previousPage';
?>

<div class="table-bordered overflow-auto relative min-h-[120px]">
    <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
            <tr>
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = [
                    ['key' => 'employee', 'label' => 'Name'],
                    ['key' => 'title', 'label' => 'Title'],
                    ['key' => 'wing', 'label' => 'Wing'],
                    ...($showDate ? [['key' => 'attendanceDate', 'label' => 'Date']] : []),
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'checkInTime', 'label' => 'In'],
                    ['key' => 'checkOutTime', 'label' => 'Out'],
                ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <th
                        scope="col"
                        class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700"
                        wire:click="sortTableColumn('<?php echo e($col['key']); ?>')"
                    >
                        <div class="flex items-center gap-2">
                            <span><?php echo e(__($col['label'])); ?></span>
                            <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection($col['key']) === 'asc'): ?>
                                <i class="ri-arrow-up-s-line text-primary"></i>
                            <?php elseif($this->getSortDirection($col['key']) === 'desc'): ?>
                                <i class="ri-arrow-down-s-line text-primary"></i>
                            <?php else: ?>
                                <i class="ri-arrow-up-down-line text-gray-400"></i>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                    </th>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(__('Actions')); ?></th>
            </tr>
        </thead>
        <tbody
            wire:key="hrms-attendance-table-body-<?php echo e($showDate ? 'monthly' : 'daily'); ?>"
            wire:loading.class="opacity-50"
            wire:target="<?php echo e($loadingTargets); ?>"
        >
            <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $displayName = $row->employeeName ?: ($row->employee?->full_name ?? '');
                    $editUrl = ($canEdit && HrmsAttendanceResource::canEdit($row))
                        ? HrmsAttendanceResource::getUrl('edit', ['record' => $row])
                        : null;
                    $formatTime = static function (?string $time): string {
                        if (! $time) {
                            return '—';
                        }
                        try {
                            return \Carbon\Carbon::parse($time)->format('g:i A');
                        } catch (\Throwable) {
                            return substr($time, 0, 5);
                        }
                    };
                    $formatDate = static function ($date): string {
                        if (! $date) {
                            return '—';
                        }
                        try {
                            return $date instanceof \Carbon\Carbon
                                ? $date->format('d-m-Y')
                                : \Carbon\Carbon::parse((string) $date)->format('d-m-Y');
                        } catch (\Throwable) {
                            return (string) $date;
                        }
                    };
                ?>
                <tr
                    wire:key="hrms-att-row-<?php echo e($row->id); ?>"
                    class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                        'hover:bg-gray-50 dark:hover:bg-gray-800/50',
                        'cursor-pointer' => filled($editUrl),
                    ]); ?>"
                    <?php if(filled($editUrl)): ?>
                        onclick="if (event.target.closest('.hs-dropdown')) return; window.location.href='<?php echo e($editUrl); ?>'"
                        style="cursor: pointer;"
                    <?php endif; ?>
                >
                    <td class="text-start">
                        <div><?php echo e($displayName ?: '—'); ?></div>
                    </td>
                    <td><?php echo e($row->employeeTitle ?: '—'); ?></td>
                    <td><?php echo e($row->wing ?: '—'); ?></td>
                    <!--[if BLOCK]><![endif]--><?php if($showDate): ?>
                        <td class="tabular-nums"><?php echo e($formatDate($row->attendanceDate)); ?></td>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    <td>
                        <?php echo $__env->make('filament.pages.hrms-reports.partials.status-badge', ['status' => $row->statusLabel()], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </td>
                    <td class="tabular-nums"><?php echo e($formatTime($row->checkInTime ? (string) $row->checkInTime : null)); ?></td>
                    <td class="tabular-nums"><?php echo e($formatTime($row->checkOutTime ? (string) $row->checkOutTime : null)); ?></td>
                    <td <?php if(filled($editUrl)): ?> onclick="event.stopPropagation()" <?php endif; ?>>
                        <!--[if BLOCK]><![endif]--><?php if(filled($editUrl)): ?>
                            <div
                                class="hs-dropdown ti-dropdown"
                                wire:key="hrms-att-dd-<?php echo e($row->id); ?>"
                                data-hs-dropdown-strategy="fixed"
                            >
                                <button
                                    type="button"
                                    class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                    id="dropdownAtt<?php echo e($row->id); ?>"
                                    aria-expanded="false"
                                >
                                    <?php echo e(__('Actions')); ?><i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                </button>
                                <ul
                                    class="hs-dropdown-menu ti-dropdown-menu hidden"
                                    aria-labelledby="dropdownAtt<?php echo e($row->id); ?>"
                                >
                                    <li>
                                        <a href="<?php echo e($editUrl); ?>" class="ti-dropdown-item">
                                            <i class="ri-pencil-line me-2"></i><?php echo e(__('Edit')); ?>

                                        </a>
                                    </li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <span class="text-textmuted text-sm">—</span>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="<?php echo e($colspan); ?>" class="text-center py-4">
                        <p class="text-muted mb-0"><?php echo e(__('No attendance records for the selected filters.')); ?></p>
                    </td>
                </tr>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </tbody>
    </table>

    <div
        wire:loading.flex
        wire:target="<?php echo e($loadingTargets); ?>"
        class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
    >
        <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
            <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
            <span class="text-sm font-semibold"><?php echo e(__('Loading table...')); ?></span>
        </div>
    </div>
</div>

<?php if (isset($component)) { $__componentOriginale43a0c64c2ca4729d3c5b59fae0856df = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale43a0c64c2ca4729d3c5b59fae0856df = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table-pagination','data' => ['paginator' => $records,'recordsPerPageModel' => 'tableRecordsPerPage']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('table-pagination'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['paginator' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($records),'recordsPerPageModel' => 'tableRecordsPerPage']); ?>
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
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/attendances/partials/attendance-list-table.blade.php ENDPATH**/ ?>