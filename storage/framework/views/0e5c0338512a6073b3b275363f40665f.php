
<?php
    $projectsPaginator = $this->getTableRecords();
    $projectResource = $projectResourceClass
        ?? \App\Filament\Resources\HrmsPositionProjects\HrmsPositionProjectResource::class;
    $disableModalTitle = $disableModalTitle ?? 'Inactive';
    $enableModalTitle = $enableModalTitle ?? 'Enable project';
    $hasActiveFilters = filled($this->listSearch)
        || filled($this->sortColumn)
        || ($this->statusFilter ?? 'all') !== 'all';

    $statusOptions = [
        ['id' => 'all', 'name' => 'All Status'],
        ['id' => 'active', 'name' => 'Active'],
        ['id' => 'inactive', 'name' => 'Inactive'],
    ];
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
                                        placeholder="Search code or name..."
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

                        <div class="box-body" id="hrms-position-projects-list-box-body">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('code')">
                                                <div class="flex items-center gap-2">
                                                    <span><?php echo e(__('Code')); ?></span>
                                                    <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('code') === 'asc'): ?>
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    <?php elseif($this->getSortDirection('code') === 'desc'): ?>
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    <?php else: ?>
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('name')">
                                                <div class="flex items-center gap-2">
                                                    <span><?php echo e(__('Name')); ?></span>
                                                    <!--[if BLOCK]><![endif]--><?php if($this->getSortDirection('name') === 'asc'): ?>
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    <?php elseif($this->getSortDirection('name') === 'desc'): ?>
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
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80"><?php echo e(__('Actions')); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:key="hrms-position-projects-table-body"
                                        wire:loading.class="opacity-50"
                                        wire:target="listSearch,tableRecordsPerPage,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,disableProject,enableProject"
                                    >
                                        <!--[if BLOCK]><![endif]--><?php $__empty_1 = true; $__currentLoopData = $projectsPaginator; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $project): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                            <?php
                                                $viewUrl = $projectResource::getUrl('view', ['record' => $project]);
                                                $editUrl = $projectResource::canEdit($project)
                                                    ? $projectResource::getUrl('edit', ['record' => $project])
                                                    : null;
                                                $canDisable = $projectResource::canDisable($project);
                                                $canEnable = $projectResource::canEnable($project);
                                            ?>
                                            <tr
                                                wire:key="hrms-position-project-row-<?php echo e($project->id); ?>"
                                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer"
                                                onclick="if (event.target.closest('.hs-dropdown')) return; window.location.href='<?php echo e($viewUrl); ?>'"
                                                style="cursor: pointer;"
                                            >
                                                <td class="text-start">
                                                    <div><?php echo e($project->code ?: '—'); ?></div>
                                                </td>
                                                <td class="text-start">
                                                    <div><?php echo e($project->name); ?></div>
                                                </td>
                                                <td>
                                                    <!--[if BLOCK]><![endif]--><?php if($project->status === 'active'): ?>
                                                        <span class="badge bg-success/10 text-success"><?php echo e(__('Active')); ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary/10 text-secondary"><?php echo e(__('Inactive')); ?></span>
                                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                </td>
                                                <td onclick="event.stopPropagation()">
                                                    <div
                                                        class="hs-dropdown ti-dropdown"
                                                        wire:key="hrms-position-project-dd-<?php echo e($project->id); ?>"
                                                        data-hs-dropdown-strategy="fixed"
                                                    >
                                                        <button
                                                            type="button"
                                                            class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                                            id="dropdownProject<?php echo e($project->id); ?>"
                                                            aria-expanded="false"
                                                        >
                                                            <?php echo e(__('Actions')); ?><i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                        </button>
                                                        <ul
                                                            class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                            aria-labelledby="dropdownProject<?php echo e($project->id); ?>"
                                                        >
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
                                                            <!--[if BLOCK]><![endif]--><?php if($canDisable): ?>
                                                                <li>
                                                                    <button
                                                                        type="button"
                                                                        class="ti-dropdown-item text-danger text-start w-full"
                                                                        x-data="{ confirmId: 'disable-project-<?php echo e($project->id); ?>', projectId: <?php echo e($project->id); ?> }"
                                                                        x-on:click.prevent.stop="
                                                                            const rid = confirmId;
                                                                            const pid = projectId;
                                                                            const dd = $el.closest('.hs-dropdown');
                                                                            if (dd && window.HSDropdown) {
                                                                                try {
                                                                                    const inst = window.HSDropdown.getInstance(dd, true);
                                                                                    if (inst && typeof inst.close === 'function') inst.close();
                                                                                } catch (_) {}
                                                                            }
                                                                            const handler = (e) => {
                                                                                if (e?.detail?.id !== rid) return;
                                                                                window.removeEventListener('confirmation-modal:result', handler);
                                                                                if (e?.detail?.accepted) { $wire.disableProject(pid); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: <?php echo \Illuminate\Support\Js::from($disableModalTitle)->toHtml() ?>,
                                                                                message: 'This will hide the project from selection lists. Existing records keep their stored project.',
                                                                                acceptText: 'Inactive',
                                                                                cancelText: 'Cancel',
                                                                                variant: 'danger',
                                                                            }}));
                                                                        "
                                                                    >
                                                                        <i class="ri-forbid-line me-2"></i><?php echo e(__('Inactive')); ?>

                                                                    </button>
                                                                </li>
                                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                            <!--[if BLOCK]><![endif]--><?php if($canEnable): ?>
                                                                <li>
                                                                    <button
                                                                        type="button"
                                                                        class="ti-dropdown-item text-success text-start w-full"
                                                                        x-data="{ confirmId: 'enable-project-<?php echo e($project->id); ?>', projectId: <?php echo e($project->id); ?> }"
                                                                        x-on:click.prevent.stop="
                                                                            const rid = confirmId;
                                                                            const pid = projectId;
                                                                            const dd = $el.closest('.hs-dropdown');
                                                                            if (dd && window.HSDropdown) {
                                                                                try {
                                                                                    const inst = window.HSDropdown.getInstance(dd, true);
                                                                                    if (inst && typeof inst.close === 'function') inst.close();
                                                                                } catch (_) {}
                                                                            }
                                                                            const handler = (e) => {
                                                                                if (e?.detail?.id !== rid) return;
                                                                                window.removeEventListener('confirmation-modal:result', handler);
                                                                                if (e?.detail?.accepted) { $wire.enableProject(pid); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: <?php echo \Illuminate\Support\Js::from($enableModalTitle)->toHtml() ?>,
                                                                                message: 'This will make the project available again in selection lists.',
                                                                                acceptText: 'Enable',
                                                                                cancelText: 'Cancel',
                                                                                variant: 'primary',
                                                                            }}));
                                                                        "
                                                                    >
                                                                        <i class="ri-checkbox-circle-line me-2"></i><?php echo e(__('Enable')); ?>

                                                                    </button>
                                                                </li>
                                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-4">
                                                    <p class="text-muted mb-0"><?php echo e($emptyMessage ?? __('No projects found.')); ?></p>
                                                </td>
                                            </tr>
                                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="listSearch,tableRecordsPerPage,statusFilter,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,disableProject,enableProject"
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table-pagination','data' => ['paginator' => $projectsPaginator,'recordsPerPageModel' => 'tableRecordsPerPage']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('table-pagination'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['paginator' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($projectsPaginator),'recordsPerPageModel' => 'tableRecordsPerPage']); ?>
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

    <?php echo $__env->make('filament.resources.hrms.partials.livewire-page-tail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/position-projects/list-hrms-position-projects.blade.php ENDPATH**/ ?>