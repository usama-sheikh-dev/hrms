
<?php
    use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
    use App\Support\HrmsEmployeeEmploymentEnd;
    use App\Support\HrmsNavttcRoleLevels;

    $employeesPaginator = $this->getTableRecords();
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->designationFilter)
        || filled($this->sortColumn)
        || filled($this->dateFrom)
        || filled($this->dateTo)
        || ($this->statusFilter ?? 'all') !== 'all';

    $statusOptions = [
        ['id' => 'all', 'name' => 'All Status'],
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];
    $designationOptions = $this->designationFilterOptions();
?>


<div>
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
                <!--[if BLOCK]><![endif]--><?php if(filled($createUrl ?? null)): ?>
                    <div class="btn-list">
                        <a href="<?php echo e($createUrl); ?>" class="ti-btn ti-btn-primary btn-wave">
                            <i class="ri-add-line me-1"></i><?php echo e($createLabel); ?>

                        </a>
                    </div>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            </div>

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

            <div class="grid grid-cols-12 gap-6 -mt-0">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-3">
                            <h5 class="box-title mb-0 shrink-0"><?php echo e($boxTitle); ?></h5>
                            <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['options' => $designationOptions,'valueField' => 'id','displayField' => 'name','wireModel' => 'designationFilter','placeholder' => 'All Designations','searchPlaceholder' => 'Search designations...','reactive' => true,'colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($designationOptions),'valueField' => 'id','displayField' => 'name','wireModel' => 'designationFilter','placeholder' => 'All Designations','searchPlaceholder' => 'Search designations...','reactive' => true,'colSpan' => '']); ?>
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
                                <div class="w-[220px] min-w-[200px] max-w-[260px] relative">
                                    <?php if (isset($component)) { $__componentOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal4d60a0b6bfd31e3a437b645fbafcc3ce = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-dropdown','data' => ['options' => $statusOptions,'valueField' => 'id','displayField' => 'name','wireModel' => 'statusFilter','placeholder' => 'All Status','searchPlaceholder' => 'Search status...','reactive' => true,'colSpan' => '']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($statusOptions),'valueField' => 'id','displayField' => 'name','wireModel' => 'statusFilter','placeholder' => 'All Status','searchPlaceholder' => 'Search status...','reactive' => true,'colSpan' => '']); ?>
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
                                        wire:model.live.debounce.300ms="listSearch"
                                        class="form-control pr-12 w-full"
                                        placeholder="Search employees..."
                                        style="padding: 0.6rem 0.75rem !important;"
                                    >
                                </div>
                                <!--[if BLOCK]><![endif]--><?php if($hasActiveFilters): ?>
                                    <button
                                        type="button"
                                        wire:click="resetFilters"
                                        class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                        title="Reset all filters"
                                    >
                                        <i class="ri-refresh-line me-1"></i>Reset Filters
                                    </button>
                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                            </div>
                        </div>

                        <div class="box-body overflow-visible" id="hrms-employees-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('fullName')">
                                                <div class="flex items-center gap-2">
                                                    <span><?php echo e(__('Employee')); ?></span>
                                                    <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('fullName') === 'asc'): ?>
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    <?php elseif($this->getSortDirection('fullName') === 'desc'): ?>
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    <?php else: ?>
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('empNumber')">
                                                <div class="flex items-center gap-2">
                                                    <span><?php echo e(__('File Number')); ?></span>
                                                    <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('empNumber') === 'asc'): ?>
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    <?php elseif($this->getSortDirection('empNumber') === 'desc'): ?>
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    <?php else: ?>
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('email')">
                                                <div class="flex items-center gap-2">
                                                    <span><?php echo e(__('Email')); ?></span>
                                                    <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('email') === 'asc'): ?>
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    <?php elseif($this->getSortDirection('email') === 'desc'): ?>
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    <?php else: ?>
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('designation')">
                                                <div class="flex items-center gap-2">
                                                    <span><?php echo e(__('Designation')); ?></span>
                                                    <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('designation') === 'asc'): ?>
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    <?php elseif($this->getSortDirection('designation') === 'desc'): ?>
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    <?php else: ?>
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                </div>
                                            </th>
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(__('Employment ends in')); ?></th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(__('Actions')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-employees-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,designationFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,toggleEmployeeStatus,confirmMarkInactive,disableEmployee,openMoreActionsModal,selectEmployeeMoreAction,backToEmployeeMoreActionsPicker,closeEmployeeActionModal,saveDisciplinaryAction,saveTransferAction,saveDeputationAction,saveTrainingAction,saveEducationAction,saveHouseRequisitionAction,saveMedicalReimbursementAction,saveExtensionAction,saveEmploymentTypeChangeAction,saveDocumentsAction,deleteEmployeeDocument,saveServiceRecordsAction,saveDeathCaseAction,deleteDeathCaseAction"
                                    >
                                        <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $employeesPaginator; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                            <?php
                                                $viewUrl = HrmsEmployeeResource::getUrl('view', ['record' => $employee]);
                                                $editUrl = HrmsEmployeeResource::canEdit($employee)
                                                    ? HrmsEmployeeResource::getUrl('edit', ['record' => $employee])
                                                    : null;
                                                $employmentEnd = HrmsEmployeeEmploymentEnd::summarize($employee);
                                            ?>
                                            <tr
                                                wire:key="employee-row-<?php echo e($employee->id); ?>"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer"
                                                onclick="if (event.target.closest('.hs-dropdown, .ti-dropdown')) return; window.location.href='<?php echo e($viewUrl); ?>'"
                                            >
                                                <td class="text-start">
                                                    <div><?php echo e($employee->full_name); ?></div>
                                                    <div class="text-xs text-defaulttextcolor/70 dark:text-defaulttextcolor/60 mt-0.5">
                                                        <?php echo e($employee->employeeCode ? __('Code: :code', ['code' => $employee->employeeCode]) : __('Code: —')); ?>

                                                    </div>
                                                </td>
                                                <td><?php echo e(filled($employee->empNumber) ? $employee->empNumber : '—'); ?></td>
                                                <td><?php echo e($employee->email ?: '—'); ?></td>
                                                <td><?php echo e($employee->designation ? HrmsNavttcRoleLevels::designationDisplayName($employee->designation, $employee) : '—'); ?></td>
                                                <td>
                                                    <!--[if BLOCK]><![endif]--><?php if($employee->isCurrentlyActive()): ?>
                                                        <span class="badge bg-success/10 text-success"><?php echo e(__('Active')); ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary/10 text-secondary"><?php echo e(__('Inactive')); ?></span>
                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                </td>
                                                <td>
                                                    <!--[if BLOCK]><![endif]--><?php if(filled($employmentEnd['badgeClasses'])): ?>
                                                        <span class="<?php echo e($employmentEnd['badgeClasses']); ?>"><?php echo e($employmentEnd['label']); ?></span>
                                                    <?php else: ?>
                                                        <?php echo e($employmentEnd['label']); ?>

                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                </td>
                                                <td onclick="event.stopPropagation()">
                                                    <?php if (isset($component)) { $__componentOriginalb34cb00bbce4002cbdfc12152e266378 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb34cb00bbce4002cbdfc12152e266378 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.table-row-actions','data' => ['dropdownId' => 'dropdownEmp'.$employee->id,'wireKey' => 'employee-dd-'.e($employee->id).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.table-row-actions'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['dropdown-id' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('dropdownEmp'.$employee->id),'wire-key' => 'employee-dd-'.e($employee->id).'']); ?>
                                                        <li>
                                                            <a href="<?php echo e($viewUrl); ?>" class="ti-dropdown-item">
                                                                <i class="ri-eye-line me-2"></i><?php echo e(__('View')); ?>

                                                            </a>
                                                        </li>
                                                        <!--[if BLOCK]><![endif]--><?php if($editUrl): ?>
                                                            <li>
                                                                <a href="<?php echo e($editUrl); ?>" class="ti-dropdown-item">
                                                                    <i class="ri-pencil-line me-2"></i><?php echo e(__('Edit')); ?>

                                                                </a>
                                                            </li>
                                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                        <!--[if BLOCK]><![endif]--><?php if(HrmsEmployeeResource::canEdit($employee)): ?>
                                                            <li><hr class="dropdown-divider my-1"></li>
                                                            <li>
                                                                <button
                                                                    type="button"
                                                                    class="ti-dropdown-item text-start w-full"
                                                                    wire:click.stop="openMoreActionsModal(<?php echo e($employee->id); ?>)"
                                                                >
                                                                    <i class="ri-more-2-line me-2"></i><?php echo e(__('More')); ?>

                                                                </button>
                                                            </li>
                                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                        <!--[if BLOCK]><![endif]--><?php if(HrmsEmployeeResource::canToggleStatus($employee)): ?>
                                                            <?php
                                                                $employeeIsActive = $employee->isCurrentlyActive();
                                                                $statusActionLabel = $employeeIsActive ? __('Inactive') : __('Active');
                                                                $statusActionTitle = $employeeIsActive ? __('Inactive') : __('Active');
                                                                $statusActionMessage = $employeeIsActive
                                                                    ? __('The employee will be marked inactive. Their record stays visible in the list.')
                                                                    : __('The employee will be marked active again.');
                                                                $statusActionIcon = $employeeIsActive ? 'ri-user-unfollow-line' : 'ri-user-follow-line';
                                                                $statusActionClass = $employeeIsActive ? 'ti-dropdown-item text-danger text-start w-full' : 'ti-dropdown-item text-success text-start w-full';
                                                                $statusActionVariant = $employeeIsActive ? 'danger' : 'primary';
                                                            ?>
                                                            <li>
                                                                <!--[if BLOCK]><![endif]--><?php if($employeeIsActive): ?>
                                                                    <button
                                                                        type="button"
                                                                        class="<?php echo e($statusActionClass); ?>"
                                                                        wire:click.stop="openInactiveModal(<?php echo e($employee->id); ?>)"
                                                                    >
                                                                        <i class="<?php echo e($statusActionIcon); ?> me-2"></i><?php echo e($statusActionLabel); ?>

                                                                    </button>
                                                                <?php else: ?>
                                                                    <button
                                                                        type="button"
                                                                        class="<?php echo e($statusActionClass); ?>"
                                                                        x-data="{ id: 'toggle-status-emp-<?php echo e($employee->id); ?>', empId: <?php echo e($employee->id); ?> }"
                                                                        @click.prevent.stop="
                                                                            const rid = id;
                                                                            const eid = empId;
                                                                            const handler = (e) => {
                                                                                if (e?.detail?.id !== rid) return;
                                                                                window.removeEventListener('confirmation-modal:result', handler);
                                                                                if (e?.detail?.accepted) { $wire.toggleEmployeeStatus(eid); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: <?php echo \Illuminate\Support\Js::from($statusActionTitle)->toHtml() ?>,
                                                                                message: <?php echo \Illuminate\Support\Js::from($statusActionMessage)->toHtml() ?>,
                                                                                acceptText: <?php echo \Illuminate\Support\Js::from($statusActionLabel)->toHtml() ?>,
                                                                                cancelText: 'Cancel',
                                                                                variant: <?php echo \Illuminate\Support\Js::from($statusActionVariant)->toHtml() ?>,
                                                                            }}));
                                                                        "
                                                                    >
                                                                        <i class="<?php echo e($statusActionIcon); ?> me-2"></i><?php echo e($statusActionLabel); ?>

                                                                    </button>
                                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                            </li>
                                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb34cb00bbce4002cbdfc12152e266378)): ?>
<?php $attributes = $__attributesOriginalb34cb00bbce4002cbdfc12152e266378; ?>
<?php unset($__attributesOriginalb34cb00bbce4002cbdfc12152e266378); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb34cb00bbce4002cbdfc12152e266378)): ?>
<?php $component = $__componentOriginalb34cb00bbce4002cbdfc12152e266378; ?>
<?php unset($__componentOriginalb34cb00bbce4002cbdfc12152e266378); ?>
<?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                            <tr>
                                                <td colspan="7" class="text-center py-4">
                                                    <p class="text-muted mb-0"><?php echo e(__('No employees found.')); ?></p>
                                                </td>
                                            </tr>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,designationFilter,statusFilter,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,toggleEmployeeStatus,confirmMarkInactive,disableEmployee"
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table-pagination','data' => ['paginator' => $employeesPaginator,'recordsPerPageModel' => 'tableRecordsPerPage']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('table-pagination'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['paginator' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employeesPaginator),'recordsPerPageModel' => 'tableRecordsPerPage']); ?>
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php echo $__env->make('filament.resources.hrms.employees.partials.employee-action-modals', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('filament.resources.hrms.employees.partials.inactive-employee-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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

    <?php echo $__env->make('filament.resources.hrms.partials.livewire-page-tail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/list-hrms-employees.blade.php ENDPATH**/ ?>