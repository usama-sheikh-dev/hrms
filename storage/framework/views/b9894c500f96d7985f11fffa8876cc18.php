
<?php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
    use App\Support\HrmsAttendanceTabs;

    $activeTab = $activeTab ?? $this->attendanceViewTab;
    $isDaily = $activeTab === ListHrmsAttendances::TAB_DAILY || $activeTab === HrmsAttendanceTabs::DAILY;
    $isMonthly = $activeTab === ListHrmsAttendances::TAB_MONTHLY || $activeTab === HrmsAttendanceTabs::MONTHLY;
    $boxTitle = $boxTitle ?? ($isDaily ? __('Daily Attendance') : __('Monthly Attendance'));
    $statusOptions = $statusOptions ?? [];
    $showReset = (bool) ($showReset ?? false);
    $showExport = (bool) ($showExport ?? true);
?>

<div class="box-header flex items-center justify-between flex-wrap gap-3">
    <h5 class="box-title mb-0 shrink-0"><?php echo e($boxTitle); ?></h5>
    <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
        <!--[if BLOCK]><![endif]--><?php if($isDaily): ?>
            <?php if (isset($component)) { $__componentOriginale112bafebec35b0df969ee292f413dc6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale112bafebec35b0df969ee292f413dc6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.list-filter-single-date','data' => ['wireModel' => 'reportDay','label' => __('Date'),'maxDate' => 'today']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.list-filter-single-date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'reportDay','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Date')),'maxDate' => 'today']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale112bafebec35b0df969ee292f413dc6)): ?>
<?php $attributes = $__attributesOriginale112bafebec35b0df969ee292f413dc6; ?>
<?php unset($__attributesOriginale112bafebec35b0df969ee292f413dc6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale112bafebec35b0df969ee292f413dc6)): ?>
<?php $component = $__componentOriginale112bafebec35b0df969ee292f413dc6; ?>
<?php unset($__componentOriginale112bafebec35b0df969ee292f413dc6); ?>
<?php endif; ?>
        <?php elseif($isMonthly): ?>
            <?php if (isset($component)) { $__componentOriginale112bafebec35b0df969ee292f413dc6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale112bafebec35b0df969ee292f413dc6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.list-filter-single-date','data' => ['wireModel' => 'dateFrom','label' => __('From'),'maxDate' => 'today','placeholder' => 'From date']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.list-filter-single-date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'dateFrom','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('From')),'maxDate' => 'today','placeholder' => 'From date']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale112bafebec35b0df969ee292f413dc6)): ?>
<?php $attributes = $__attributesOriginale112bafebec35b0df969ee292f413dc6; ?>
<?php unset($__attributesOriginale112bafebec35b0df969ee292f413dc6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale112bafebec35b0df969ee292f413dc6)): ?>
<?php $component = $__componentOriginale112bafebec35b0df969ee292f413dc6; ?>
<?php unset($__componentOriginale112bafebec35b0df969ee292f413dc6); ?>
<?php endif; ?>
            <?php if (isset($component)) { $__componentOriginale112bafebec35b0df969ee292f413dc6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale112bafebec35b0df969ee292f413dc6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.list-filter-single-date','data' => ['wireModel' => 'dateTo','label' => __('To'),'maxDate' => 'today','placeholder' => 'To date']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.list-filter-single-date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'dateTo','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('To')),'maxDate' => 'today','placeholder' => 'To date']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale112bafebec35b0df969ee292f413dc6)): ?>
<?php $attributes = $__attributesOriginale112bafebec35b0df969ee292f413dc6; ?>
<?php unset($__attributesOriginale112bafebec35b0df969ee292f413dc6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale112bafebec35b0df969ee292f413dc6)): ?>
<?php $component = $__componentOriginale112bafebec35b0df969ee292f413dc6; ?>
<?php unset($__componentOriginale112bafebec35b0df969ee292f413dc6); ?>
<?php endif; ?>
            <div class="hrms-list-filter-month shrink-0 w-[220px] min-w-[200px] max-w-[260px]">
                <label class="sr-only" for="hrms-attendance-month"><?php echo e(__('Month')); ?></label>
                <input
                    type="month"
                    id="hrms-attendance-month"
                    wire:model.live="calendarMonth"
                    max="<?php echo e(now()->format('Y-m')); ?>"
                    class="form-control w-full hrms-list-filter-control"
                    title="<?php echo e(__('Month')); ?>"
                    style="height: 38px; min-height: 38px; max-height: 38px; box-sizing: border-box; padding: 0 0.75rem !important; line-height: 36px;"
                >
            </div>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

        <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
            <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['options' => $statusOptions,'valueField' => 'id','displayField' => 'name','wireModel' => 'statusFilter','placeholder' => ''.e(__('All Status')).'','searchPlaceholder' => ''.e(__('Search status...')).'','reactive' => true,'colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($statusOptions),'valueField' => 'id','displayField' => 'name','wireModel' => 'statusFilter','placeholder' => ''.e(__('All Status')).'','searchPlaceholder' => ''.e(__('Search status...')).'','reactive' => true,'colSpan' => '']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $attributes = $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce)): ?>
<?php $component = $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce; ?>
<?php unset($__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce); ?>
<?php endif; ?>
        </div>

        <div class="relative w-full max-w-[300px] sm:w-[300px]">
            <input
                type="search"
                wire:model.live.debounce.300ms="tableSearch"
                class="form-control pr-12 w-full"
                placeholder="<?php echo e(__('Search name, title, wing...')); ?>"
                style="padding: 0.6rem 0.75rem !important;"
            >
        </div>

        <!--[if BLOCK]><![endif]--><?php if($showReset): ?>
            <button
                type="button"
                wire:click="resetFilters"
                class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                title="<?php echo e(__('Reset all filters')); ?>"
            >
                <i class="ri-refresh-line me-1"></i><?php echo e(__('Reset Filters')); ?>

            </button>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

        <!--[if BLOCK]><![endif]--><?php if($showExport): ?>
            <button
                wire:click="exportCsv"
                wire:loading.attr="disabled"
                type="button"
                class="ti-btn ti-btn-outline-primary btn-wave"
            >
                <i class="ri-file-excel-2-line me-1" wire:loading.remove wire:target="exportCsv"></i>
                <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="exportCsv"></i>
                <span wire:loading.remove wire:target="exportCsv"><?php echo e(__('Export Excel')); ?></span>
                <span wire:loading wire:target="exportCsv"><?php echo e(__('Exporting…')); ?></span>
            </button>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/attendances/partials/attendance-list-filters.blade.php ENDPATH**/ ?>