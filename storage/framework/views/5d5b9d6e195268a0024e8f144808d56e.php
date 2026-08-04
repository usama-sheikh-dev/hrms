<?php
    use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
    use App\Support\Hrms;

    $isDaily = $this->attendanceViewTab === ListHrmsAttendances::TAB_DAILY;
    $listBoxTitle = $isDaily ? __('Daily Attendance') : __('Monthly Attendance');
    $canEditList = Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update');
?>

<div class="<?php echo \Illuminate\Support\Arr::toCssClasses(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses())); ?>">
    <?php echo $__env->make('filament.pages.hrms-reports.common-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php if (isset($component)) { $__componentOriginal70be6e548d168884b91f327c5165b785 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal70be6e548d168884b91f327c5165b785 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.toast','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.toast'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal70be6e548d168884b91f327c5165b785)): ?>
<?php $attributes = $__attributesOriginal70be6e548d168884b91f327c5165b785; ?>
<?php unset($__attributesOriginal70be6e548d168884b91f327c5165b785); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal70be6e548d168884b91f327c5165b785)): ?>
<?php $component = $__componentOriginal70be6e548d168884b91f327c5165b785; ?>
<?php unset($__componentOriginal70be6e548d168884b91f327c5165b785); ?>
<?php endif; ?>

    <div
        wire:loading.flex
        wire:target="importFile"
        class="fixed inset-0 z-[12000] items-center justify-center bg-black/35 backdrop-blur-[2px]"
        aria-live="polite"
        aria-busy="true"
    >
        <div class="flex flex-col items-center gap-3 rounded-xl bg-white px-8 py-6 shadow-2xl border border-slate-200">
            <span class="inline-block size-11 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin" role="status" aria-label="<?php echo e(__('Importing attendance')); ?>"></span>
            <p class="text-sm font-semibold text-slate-800 mb-0"><?php echo e(__('Importing attendance…')); ?></p>
        </div>
    </div>

    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="<?php echo e(route('filament.admin.pages.dashboard')); ?>">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo e($breadcrumbLabel); ?></li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex flex-wrap items-center gap-2">
                    <!--[if BLOCK]><![endif]--><?php if(filled($createUrl ?? null)): ?>
                        <a href="<?php echo e($createUrl); ?>" class="ti-btn ti-btn-primary btn-wave">
                            <i class="ri-add-line me-1"></i><?php echo e($createLabel); ?>

                        </a>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    <!--[if BLOCK]><![endif]--><?php if(!empty($canImportAttendance)): ?>
                        <div
                            class="inline-flex"
                            x-data
                            @attendance-import-reset-file.window="if ($refs.attImportFile) { $refs.attImportFile.value = ''; }"
                        >
                            <input
                                type="file"
                                wire:model="importFile"
                                x-ref="attImportFile"
                                accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                                class="sr-only"
                                tabindex="-1"
                            >
                            <button
                                type="button"
                                @click.prevent="$refs.attImportFile.click()"
                                wire:loading.attr="disabled"
                                wire:target="importFile"
                                class="ti-btn ti-btn-outline-primary btn-wave shrink-0"
                            >
                                <span wire:loading.remove wire:target="importFile">
                                    <i class="ri-upload-2-line" style="padding-right: 10px; !importent"></i><?php echo e(__('Import')); ?>

                                </span>
                                <span wire:loading wire:target="importFile">
                                    <i class="ri-loader-4-line animate-spin me-1"></i><?php echo e(__('Importing…')); ?>

                                </span>
                            </button>
                        </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            </div>

            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['importFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <div class="mb-3 rounded-lg border border-danger/20 bg-danger/5 px-4 py-2 text-danger text-sm" role="alert"><?php echo e($message); ?></div>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->

            <?php if (isset($component)) { $__componentOriginal5194778a3a7b899dcee5619d0610f5cf = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5194778a3a7b899dcee5619d0610f5cf = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.alert','data' => ['type' => $this->alertType ?? '','message' => $this->alertMessage ?? '','dismissible' => true,'autoDismiss' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('alert'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['type' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->alertType ?? ''),'message' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->alertMessage ?? ''),'dismissible' => true,'autoDismiss' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5194778a3a7b899dcee5619d0610f5cf)): ?>
<?php $attributes = $__attributesOriginal5194778a3a7b899dcee5619d0610f5cf; ?>
<?php unset($__attributesOriginal5194778a3a7b899dcee5619d0610f5cf); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5194778a3a7b899dcee5619d0610f5cf)): ?>
<?php $component = $__componentOriginal5194778a3a7b899dcee5619d0610f5cf; ?>
<?php unset($__componentOriginal5194778a3a7b899dcee5619d0610f5cf); ?>
<?php endif; ?>

            <?php if (isset($component)) { $__componentOriginalfc6a54b76b506a89cd45e9f196c5f435 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfc6a54b76b506a89cd45e9f196c5f435 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.module-tabs','data' => ['wireMethod' => 'setActiveTab','active' => $this->attendanceViewTab,'tabs' => [
                    ['id' => ListHrmsAttendances::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => ListHrmsAttendances::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ],'ariaLabel' => __('Attendance views')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.module-tabs'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireMethod' => 'setActiveTab','active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->attendanceViewTab),'tabs' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute([
                    ['id' => ListHrmsAttendances::TAB_DAILY, 'label' => __('Daily'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => ListHrmsAttendances::TAB_MONTHLY, 'label' => __('Monthly'), 'icon' => 'ti ti-calendar-stats'],
                ]),'ariaLabel' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Attendance views'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfc6a54b76b506a89cd45e9f196c5f435)): ?>
<?php $attributes = $__attributesOriginalfc6a54b76b506a89cd45e9f196c5f435; ?>
<?php unset($__attributesOriginalfc6a54b76b506a89cd45e9f196c5f435); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfc6a54b76b506a89cd45e9f196c5f435)): ?>
<?php $component = $__componentOriginalfc6a54b76b506a89cd45e9f196c5f435; ?>
<?php unset($__componentOriginalfc6a54b76b506a89cd45e9f196c5f435); ?>
<?php endif; ?>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box relative" id="attendances-box">
                        <?php echo $__env->make('filament.resources.hrms.attendances.partials.attendance-list-filters', [
                            'boxTitle' => $listBoxTitle,
                            'activeTab' => $this->attendanceViewTab,
                            'statusOptions' => $statusOptions,
                            'showReset' => $showFiltersReset,
                            'showExport' => true,
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                        <div class="box-body" id="hrms-attendances-list-box-body" wire:key="attendance-view-<?php echo e($this->attendanceViewTab); ?>">
                            <!--[if BLOCK]><![endif]--><?php if($isDaily): ?>
                                <?php echo $__env->make('filament.resources.hrms.attendances.partials.attendance-list-table', [
                                    'records' => $this->getDailyRecords(),
                                    'showDate' => false,
                                    'canEdit' => $canEditList,
                                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php else: ?>
                                <?php echo $__env->make('filament.resources.hrms.attendances.partials.attendance-list-table', [
                                    'records' => $this->getMonthlyRecords(),
                                    'showDate' => true,
                                    'canEdit' => $canEditList,
                                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </div>

                        <div
                            wire:loading.flex
                            wire:target="setActiveTab"
                            class="absolute inset-0 z-[1105] flex items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md pointer-events-auto rounded-sm"
                            aria-live="polite"
                            aria-busy="true"
                        >
                            <div class="flex flex-col items-center gap-2 rounded-md bg-white dark:bg-bodybg px-5 py-3 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                <span
                                    class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
                                    role="status"
                                    aria-label="<?php echo e(__('Loading list')); ?>"
                                ></span>
                                <span class="text-sm font-semibold"><?php echo e(__('Loading list…')); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php echo $__env->make('filament.resources.hrms.partials.livewire-page-tail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php if (isset($component)) { $__componentOriginal1b1844a4a09126dff1f6839714e7400f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1b1844a4a09126dff1f6839714e7400f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.flatpickr-date-init','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.flatpickr-date-init'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1b1844a4a09126dff1f6839714e7400f)): ?>
<?php $attributes = $__attributesOriginal1b1844a4a09126dff1f6839714e7400f; ?>
<?php unset($__attributesOriginal1b1844a4a09126dff1f6839714e7400f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1b1844a4a09126dff1f6839714e7400f)): ?>
<?php $component = $__componentOriginal1b1844a4a09126dff1f6839714e7400f; ?>
<?php unset($__componentOriginal1b1844a4a09126dff1f6839714e7400f); ?>
<?php endif; ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/attendances/list-hrms-attendances.blade.php ENDPATH**/ ?>