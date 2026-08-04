<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'exportColumnCatalog' => [],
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
    'exportColumnCatalog' => [],
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $groupedColumns = collect($exportColumnCatalog)->groupBy('group');
    $catalogByKey = collect($exportColumnCatalog)->keyBy('key');
    $selectedColumns = collect($this->selectedExportColumns)
        ->map(fn (string $key) => $catalogByKey->get($key))
        ->filter(fn ($col) => is_array($col))
        ->values();
?>

<div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-visible mb-6">
    <div class="box-header border-b border-slate-100 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h5 class="box-title mb-0 font-semibold"><?php echo e(__('Export fields')); ?></h5>
        </div>
        <div class="flex flex-wrap items-center gap-2 ms-auto">
            <span class="text-[11px] text-slate-400">
                <?php echo e(__(':count selected', ['count' => count($this->selectedExportColumns)])); ?>

            </span>
            <button type="button" class="ti-btn ti-btn-xs ti-btn-light" wire:click="selectAllExportColumns"><?php echo e(__('All')); ?></button>
            <button type="button" class="ti-btn ti-btn-xs ti-btn-light" wire:click="resetExportColumns"><?php echo e(__('Clear')); ?></button>
        </div>
    </div>

    <div class="box-body px-4 py-4">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            
            <div class="lg:col-span-6 space-y-2">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $groupedColumns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $columns): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $groupKey = (string) $group;
                        $isOpen = $this->openExportSection === $groupKey;
                        $groupSelectedCount = collect($columns)
                            ->filter(fn (array $col): bool => in_array($col['key'], $this->selectedExportColumns, true))
                            ->count();
                    ?>
                    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden" wire:key="export-group-<?php echo e(md5($groupKey)); ?>">
                        <button
                            type="button"
                            wire:click="toggleExportSection(<?php echo e(json_encode($groupKey)); ?>)"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2.5 text-start hover:bg-slate-50 transition-colors"
                        >
                            <span class="text-sm font-semibold text-slate-800"><?php echo e($group); ?></span>
                            <span class="flex items-center gap-2 shrink-0">
                                <!--[if BLOCK]><![endif]--><?php if($groupSelectedCount > 0): ?>
                                    <span class="text-[11px] font-medium text-primary bg-primary/10 rounded-full px-1.5 py-0.5">
                                        <?php echo e($groupSelectedCount); ?>

                                    </span>
                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                <i class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                    'ri-arrow-down-s-line text-slate-400 text-lg transition-transform',
                                    'rotate-180' => $isOpen,
                                ]); ?>"></i>
                            </span>
                        </button>

                        <!--[if BLOCK]><![endif]--><?php if($isOpen): ?>
                            <div class="border-t border-slate-100 px-3 py-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $columns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $column): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $checked = in_array($column['key'], $this->selectedExportColumns, true);
                                        ?>
                                        <label
                                            wire:key="export-col-<?php echo e($column['key']); ?>"
                                            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                                'flex items-center gap-2 rounded-lg border px-2.5 py-2 text-sm cursor-pointer transition-colors',
                                                'border-primary/40 bg-primary/5 text-slate-800' => $checked,
                                                'border-slate-200 bg-slate-50/80 text-slate-700 hover:border-slate-300' => ! $checked,
                                            ]); ?>"
                                        >
                                            <input
                                                type="checkbox"
                                                value="<?php echo e($column['key']); ?>"
                                                wire:model.live="selectedExportColumns"
                                                class="rounded border-slate-300 text-primary focus:ring-primary"
                                            >
                                            <span class="leading-snug"><?php echo e($column['label']); ?></span>
                                        </label>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                                </div>
                            </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
            </div>

            
            <div class="lg:col-span-6">
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 h-full min-h-[16rem] flex flex-col">
                    <div class="flex items-center justify-between gap-2 px-3 py-2.5 border-b border-slate-200 bg-white rounded-t-xl">
                        <h6 class="mb-0 text-sm font-semibold text-slate-800"><?php echo e(__('Selected fields')); ?></h6>
                        <span class="text-[11px] text-slate-400">
                            <?php echo e(__(':count selected', ['count' => $selectedColumns->count()])); ?>

                        </span>
                    </div>
                    <div class="flex-1 px-3 py-3 space-y-2 overflow-y-auto max-h-[28rem]">
                        <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $selectedColumns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $column): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <div
                                wire:key="export-selected-<?php echo e($column['key']); ?>"
                                class="flex items-center justify-between gap-2 rounded-lg border border-primary/30 bg-white px-2.5 py-2 text-sm text-slate-800"
                            >
                                <div class="min-w-0">
                                    <span class="font-medium"><?php echo e($column['label']); ?></span>
                                    <div class="text-[11px] text-slate-400 truncate"><?php echo e($column['group']); ?></div>
                                </div>
                                <button
                                    type="button"
                                    class="ti-btn ti-btn-xs ti-btn-light shrink-0"
                                    wire:click="toggleExportColumn(<?php echo e(json_encode($column['key'])); ?>)"
                                    title="<?php echo e(__('Remove')); ?>"
                                >
                                    <i class="ri-close-line"></i>
                                </button>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="h-full flex items-center justify-center text-center text-sm text-slate-400 px-4 py-10">
                                <?php echo e(__('Select fields from the sections on the left.')); ?>

                            </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-4 mt-4 border-t border-slate-100">
            <button
                type="button"
                wire:click="applyFilters"
                wire:loading.attr="disabled"
                wire:target="applyFilters"
                class="ti-btn ti-btn-sm ti-btn-primary btn-wave hrms-list-filter-action-btn"
            >
                <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="applyFilters"></i>
                <i class="ti ti-loader-2 animate-spin me-1" wire:loading wire:target="applyFilters"></i>
                <?php echo e(__('Create excel sheet')); ?>

            </button>
        </div>
    </div>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/pages/hrms-reports/partials/employee-analytics-export-fields.blade.php ENDPATH**/ ?>