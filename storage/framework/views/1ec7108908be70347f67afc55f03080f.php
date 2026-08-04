<?php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $officeScopeOptions = $this->officeScopeOptionsForActionModals();
    $designations = $this->designationOptionsForActionModals();
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $modal = $this->activeEmployeeActionModal;
    $postingScope = $this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
    $postingDesignations = $modal === 'posting' ? $this->postingDesignationOptions() : [];
    $postingUsesProject = $modal === 'posting' && $this->postingUsesProjectPositions();
    $postingProjectOptions = $modal === 'posting' && $postingUsesProject ? $this->postingProjectOptions() : [];
    $postingAllowsTimeScale = $modal === 'posting' && $this->postingSelectedDesignationAllowsTimeScale();
    $moreActions = [
        [
            'key' => 'posting',
            'title' => __('Posting Details'),
            'description' => __('Assign place of posting, designation, section, and charge details.'),
            'icon' => 'ri-building-line',
            'iconClass' => 'text-emerald-600 bg-emerald-50',
            'available' => true,
        ],
        [
            'key' => 'service_records',
            'title' => __('Service Records'),
            'description' => __('Add past and current posting / service history rows.'),
            'icon' => 'ri-file-list-3-line',
            'iconClass' => 'text-sky-600 bg-sky-50',
            'available' => true,
        ],
        [
            'key' => 'extension',
            'title' => __('Extension'),
            'description' => __('Extend contract, deputation, or fixed-term appointment.'),
            'icon' => 'ri-calendar-schedule-line',
            'iconClass' => 'text-cyan-600 bg-cyan-50',
            'available' => true,
        ],
        [
            'key' => 'transfer',
            'title' => __('Transfer'),
            'description' => __('Record movement between organogram placements or designations.'),
            'icon' => 'ri-arrow-left-right-line',
            'iconClass' => 'text-blue-600 bg-blue-50',
            'available' => true,
        ],
        [
            'key' => 'death_case',
            'title' => __('Death Case'),
            'description' => __('Record death case details for the employee.'),
            'icon' => 'ri-heart-pulse-line',
            'iconClass' => 'text-slate-600 bg-slate-100',
            'available' => true,
        ],
        [
            'key' => 'disciplinary',
            'title' => __('Disciplinary Proceedings'),
            'description' => __('Record major/minor penalties, date, and authority.'),
            'icon' => 'ri-error-warning-line',
            'iconClass' => 'text-amber-600 bg-amber-50',
            'available' => true,
        ],
        [
            'key' => 'deputation',
            'title' => __('Deputation'),
            'description' => __('Record deputation periods and extensions.'),
            'icon' => 'ri-exchange-line',
            'iconClass' => 'text-violet-600 bg-violet-50',
            'available' => true,
        ],
        [
            'key' => 'education',
            'title' => __('Education'),
            'description' => __('Highest qualification, degree, specialization, and courses.'),
            'icon' => 'ri-book-open-line',
            'iconClass' => 'text-indigo-600 bg-indigo-50',
            'available' => true,
        ],
        [
            'key' => 'education_training',
            'title' => __('Training'),
            'description' => __('Add local or foreign training records.'),
            'icon' => 'ri-graduation-cap-line',
            'iconClass' => 'text-teal-600 bg-teal-50',
            'available' => true,
        ],
        [
            'key' => 'documents',
            'title' => __('Documents'),
            'description' => __('Upload and manage employee documents.'),
            'icon' => 'ri-folder-user-line',
            'iconClass' => 'text-orange-600 bg-orange-50',
            'available' => true,
        ],
        [
            'key' => 'house_requisition',
            'title' => __('House Requisition'),
            'description' => __('Record govt-owned or hired accommodation requisition.'),
            'icon' => 'ri-home-4-line',
            'iconClass' => 'text-rose-600 bg-rose-50',
            'available' => \App\Support\HrmsAdPortalAccess::canManageHouseRequisition(),
        ],
        [
            'key' => 'medical_reimbursement',
            'title' => __('Medical Reimbursement'),
            'description' => __('Record medical reimbursement claims.'),
            'icon' => 'ri-hospital-line',
            'iconClass' => 'text-pink-600 bg-pink-50',
            'available' => \App\Support\HrmsAdPortalAccess::canManageMedicalReimbursement(),
        ],
    ];

    if (\App\Support\HrmsAdPortalAccess::canAccessHospitalRegistrationForm()) {
        $moreActions[] = [
            'key' => 'hospital_registration',
            'title' => __('Hospital Registration Form'),
            'description' => '',
            'icon' => 'ri-hospital-line',
            'iconClass' => 'text-red-600 bg-red-50',
            'available' => true,
        ];
    }
?>

<!--[if BLOCK]><![endif]--><?php if(filled($modal)): ?>
    <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4" wire:keydown.escape.window="$wire.closeEmployeeActionModal()">
        <div class="<?php echo \Illuminate\Support\Arr::toCssClasses([
            'hrms-employee-action-modal hrms-ref-form-user-mgmt-layout w-full max-h-[90vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl',
            'max-w-5xl' => in_array($modal, ['posting', 'picker', 'house_requisition', 'documents', 'education', 'service_records', 'death_case', 'transfer', 'hospital_registration'], true),
            'max-w-2xl' => ! in_array($modal, ['posting', 'picker', 'house_requisition', 'documents', 'education', 'service_records', 'death_case', 'transfer', 'hospital_registration'], true),
        ]); ?>" @click.stop>
            <!--[if BLOCK]><![endif]--><?php if($modal === 'picker'): ?>
                <div class="flex items-start justify-between gap-3 mb-1">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-1"><?php echo e(__('More actions')); ?></h3>
                        <p class="text-sm text-slate-600 mb-0"><?php echo e($this->actionEmployeeLabel); ?></p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="<?php echo e(__('Close')); ?>"
                        aria-label="<?php echo e(__('Close')); ?>"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <p class="text-sm text-slate-500 mb-4 mt-3"><?php echo e(__('Choose a module to update for this employee.')); ?></p>
                <!--[if BLOCK]><![endif]--><?php if(filled($this->employeeActionNotice)): ?>
                    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        <?php echo e($this->employeeActionNotice); ?>

                    </div>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $moreActions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button
                            type="button"
                            wire:click="selectEmployeeMoreAction('<?php echo e($action['key']); ?>')"
                            wire:loading.attr="disabled"
                            class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'flex items-start gap-3 w-full text-start rounded-xl border p-4 shadow-sm transition-colors',
                                'border-slate-200 bg-white hover:border-primary/40 hover:bg-primary/5' => $action['available'],
                                'border-slate-100 bg-slate-50 opacity-80' => ! $action['available'],
                            ]); ?>"
                        >
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg <?php echo e($action['iconClass']); ?>">
                                <i class="<?php echo e($action['icon']); ?> text-lg"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-900">
                                    <?php echo e($action['title']); ?>

                                    <!--[if BLOCK]><![endif]--><?php if (! ($action['available'])): ?>
                                        <span class="ms-1 text-[10px] font-medium uppercase tracking-wide text-slate-400"><?php echo e(__('Missing Implementation')); ?></span>
                                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                </span>
                                <!--[if BLOCK]><![endif]--><?php if(filled($action['description'] ?? null)): ?>
                                    <span class="block text-xs text-slate-500 mt-1"><?php echo e($action['description']); ?></span>
                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                            </span>
                            <i class="ri-arrow-right-s-line text-slate-400 text-lg shrink-0 mt-1"></i>
                        </button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </div>
                <div class="flex justify-end">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal"><?php echo e(__('Close')); ?></button>
                </div>
            <?php elseif($modal === 'posting'): ?>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="<?php echo e(__('Back')); ?>">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0"><?php echo e(__('Posting Details')); ?></h3>
                            <p class="text-sm text-slate-600 mb-0 truncate"><?php echo e($this->actionEmployeeLabel); ?></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="<?php echo e(__('Close')); ?>"
                        aria-label="<?php echo e(__('Close')); ?>"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <div class="mb-4">
                    <h4 class="text-sm font-semibold text-slate-800 mb-3"><?php echo e(__('Posting')); ?></h4>
                    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                        <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'postingForm.employeeTypeName','label' => __('Type of Employment'),'errorKey' => 'postingForm.employeeTypeName','readonly' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.employeeTypeName','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Type of Employment')),'errorKey' => 'postingForm.employeeTypeName','readonly' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>

                        <!--[if BLOCK]><![endif]--><?php if($postingUsesProject): ?>
                            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.projectId','label' => __('Project Name'),'errorKey' => 'postingForm.projectId','colSpan' => $twoCol,'placeholder' => __('Select project'),'options' => $postingProjectOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.projectId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Project Name')),'errorKey' => 'postingForm.projectId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Select project')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($postingProjectOptions)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.designationId','label' => __('NAVTTC Role / Designation in NAVTTC'),'required' => true,'errorKey' => 'postingForm.designationId','colSpan' => $twoCol,'placeholder' => filled($this->postingForm['employeeTypeId'] ?? null) ? __('Select role') : __('Employment type missing on employee'),'options' => $postingDesignations]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.designationId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('NAVTTC Role / Designation in NAVTTC')),'required' => true,'errorKey' => 'postingForm.designationId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(filled($this->postingForm['employeeTypeId'] ?? null) ? __('Select role') : __('Employment type missing on employee')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($postingDesignations)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>

                        <!--[if BLOCK]><![endif]--><?php if($postingAllowsTimeScale): ?>
                            <div class="col-span-12 rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 mb-3 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        wire:model.live="postingForm.timeScaleEnabled"
                                        class="form-check-input"
                                    />
                                    <span><?php echo e(__('Time Scale')); ?></span>
                                </label>
                                <!--[if BLOCK]><![endif]--><?php if($this->postingForm['timeScaleEnabled'] ?? false): ?>
                                    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                        <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'postingForm.timeScaleBps','label' => __('Time Scale BPS'),'errorKey' => 'postingForm.timeScaleBps','type' => 'number','min' => 1,'max' => 22,'placeholder' => __('e.g. 17'),'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.timeScaleBps','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Time Scale BPS')),'errorKey' => 'postingForm.timeScaleBps','type' => 'number','min' => 1,'max' => 22,'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('e.g. 17')),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                                        <div class="<?php echo e($twoCol); ?>">
                                            <label class="ti-form-label mb-2 block"><?php echo e(__('Date of Time Scale')); ?></label>
                                            <input
                                                type="text"
                                                wire:model.live="postingForm.timeScaleDate"
                                                class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['postingForm.timeScaleDate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                                placeholder="dd-mm-yyyy"
                                                autocomplete="off"
                                            />
                                            <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['postingForm.timeScaleDate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                                <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                                        </div>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-2 mb-0">
                                        <?php echo e(__('Incumbent pay scale is elevated, but pay scale of the post remains unchanged.')); ?>

                                    </p>
                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                            </div>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.officeScope','label' => __('Office Type / Place of Posting'),'required' => false,'errorKey' => 'postingForm.officeScope','colSpan' => $twoCol,'options' => $officeScopeOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.officeScope','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Office Type / Place of Posting')),'required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'errorKey' => 'postingForm.officeScope','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($officeScopeOptions)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>

                        <!--[if BLOCK]><![endif]--><?php if($postingScope === HrmsOfficeScope::REGIONAL_OFFICE || $postingScope === HrmsOfficeScope::SUB_OFFICE): ?>
                            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.orgRegionalOfficeId','label' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]),'errorKey' => 'postingForm.orgRegionalOfficeId','colSpan' => $twoCol,'options' => $this->postingOrgOptions(HrmsOrganogram::LEVEL_REGIONAL_OFFICE)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.orgRegionalOfficeId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE])),'errorKey' => 'postingForm.orgRegionalOfficeId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgOptions(HrmsOrganogram::LEVEL_REGIONAL_OFFICE))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <!--[if BLOCK]><![endif]--><?php if($postingScope === HrmsOfficeScope::SUB_OFFICE): ?>
                            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.orgSubOfficeId','label' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE]),'errorKey' => 'postingForm.orgSubOfficeId','colSpan' => $twoCol,'options' => $this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_OFFICE)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.orgSubOfficeId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE])),'errorKey' => 'postingForm.orgSubOfficeId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_OFFICE))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <!--[if BLOCK]><![endif]--><?php if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_WING)): ?>
                            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.orgWingId','label' => __('Wing'),'required' => $this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_WING),'errorKey' => 'postingForm.orgWingId','colSpan' => $twoCol,'placeholder' => __('Select wing'),'options' => $this->postingOrgOptions(HrmsOrganogram::LEVEL_WING)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.orgWingId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Wing')),'required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_WING)),'errorKey' => 'postingForm.orgWingId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Select wing')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgOptions(HrmsOrganogram::LEVEL_WING))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <!--[if BLOCK]><![endif]--><?php if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SECTION)): ?>
                            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.orgSectionId','label' => __(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION]),'required' => $this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SECTION),'errorKey' => 'postingForm.orgSectionId','colSpan' => $twoCol,'options' => $this->postingOrgOptions(HrmsOrganogram::LEVEL_SECTION)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.orgSectionId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION])),'required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SECTION)),'errorKey' => 'postingForm.orgSectionId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgOptions(HrmsOrganogram::LEVEL_SECTION))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <!--[if BLOCK]><![endif]--><?php if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_1)): ?>
                            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.orgSubSection1Id','label' => __('Deputy Director'),'required' => $this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1),'errorKey' => 'postingForm.orgSubSection1Id','colSpan' => $twoCol,'placeholder' => __('Select deputy director'),'options' => $this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.orgSubSection1Id','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Deputy Director')),'required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)),'errorKey' => 'postingForm.orgSubSection1Id','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Select deputy director')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_1))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <!--[if BLOCK]><![endif]--><?php if($this->postingOrgLevelVisible(HrmsOrganogram::LEVEL_SUB_SECTION_2)): ?>
                            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'postingForm.orgSubSection2Id','label' => __('Assistant Director'),'required' => $this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2),'errorKey' => 'postingForm.orgSubSection2Id','colSpan' => $twoCol,'placeholder' => __('Select assistant director'),'options' => $this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.orgSubSection2Id','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Assistant Director')),'required' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgLevelRequired(\App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)),'errorKey' => 'postingForm.orgSubSection2Id','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Select assistant director')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingOrgOptions(HrmsOrganogram::LEVEL_SUB_SECTION_2))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <!--[if BLOCK]><![endif]--><?php if($this->postingUsesPeriodFields()): ?>
                            <div class="<?php echo e($twoCol); ?>">
                                <label class="ti-form-label mb-2 block">
                                    <?php echo e(__('Joining Date / Period From')); ?> <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    wire:model.live="postingForm.dateFrom"
                                    class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['postingForm.dateFrom'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                    placeholder="dd-mm-yyyy"
                                    autocomplete="off"
                                    readonly
                                    data-max-date="today"
                                />
                                <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['postingForm.dateFrom'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                            </div>

                            <div class="<?php echo e($twoCol); ?>">
                                <label class="ti-form-label mb-2 block"><?php echo e(__('Period To')); ?></label>
                                <input
                                    type="text"
                                    wire:model.live="postingForm.dateTo"
                                    class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['postingForm.dateTo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                                    placeholder="dd-mm-yyyy"
                                    autocomplete="off"
                                    readonly
                                />
                                <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['postingForm.dateTo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                    <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                            </div>

                            <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'postingForm.duration','label' => $this->postingDurationUnitLabel(),'errorKey' => 'postingForm.duration','type' => 'number','readonly' => true,'placeholder' => __('Auto from period'),'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.duration','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->postingDurationUnitLabel()),'errorKey' => 'postingForm.duration','type' => 'number','readonly' => true,'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Auto from period')),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

                        <!--[if BLOCK]><![endif]--><?php if($this->postingIsAdminPool()): ?>
                            <?php if (isset($component)) { $__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-textarea-field','data' => ['wireModel' => 'postingForm.remarks','label' => __('Description'),'required' => true,'errorKey' => 'postingForm.remarks','placeholder' => __('Enter Admin Pool details'),'rows' => 4,'colSpan' => 'col-span-12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-textarea-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'postingForm.remarks','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Description')),'required' => true,'errorKey' => 'postingForm.remarks','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Enter Admin Pool details')),'rows' => 4,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('col-span-12')]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee)): ?>
<?php $attributes = $__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee; ?>
<?php unset($__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee)): ?>
<?php $component = $__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee; ?>
<?php unset($__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee); ?>
<?php endif; ?>
                        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal"><?php echo e(__('Close')); ?></button>
                    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="savePostingAction" wire:loading.attr="disabled"><?php echo e(__('Save')); ?></button>
                </div>
            <?php elseif($modal === 'disciplinary'): ?>
                <?php
                    $penaltyTypeOptions = \App\Support\HrmsDisciplinaryPenalties::typeOptions();
                    $penaltyOptions = \App\Support\HrmsDisciplinaryPenalties::penaltyOptions($this->disciplinaryForm['penaltyType'] ?? null);
                ?>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="<?php echo e(__('Back')); ?>">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0"><?php echo e(__('Disciplinary proceedings')); ?></h3>
                            <p class="text-sm text-slate-600 mb-0 truncate"><?php echo e($this->actionEmployeeLabel); ?></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="<?php echo e(__('Close')); ?>"
                        aria-label="<?php echo e(__('Close')); ?>"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'disciplinaryForm.penaltyType','label' => __('Type of Penalty'),'required' => true,'errorKey' => 'disciplinaryForm.penaltyType','colSpan' => $twoCol,'options' => $penaltyTypeOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'disciplinaryForm.penaltyType','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Type of Penalty')),'required' => true,'errorKey' => 'disciplinaryForm.penaltyType','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($penaltyTypeOptions)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                    <div wire:key="disciplinary-penalty-<?php echo e(md5((string) ($this->disciplinaryForm['penaltyType'] ?? ''))); ?>" class="<?php echo e($twoCol); ?>">
                        <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'disciplinaryForm.penalty','label' => __('Penalty'),'required' => true,'errorKey' => 'disciplinaryForm.penalty','colSpan' => 'col-span-12','options' => $penaltyOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'disciplinaryForm.penalty','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Penalty')),'required' => true,'errorKey' => 'disciplinaryForm.penalty','colSpan' => 'col-span-12','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($penaltyOptions)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                    </div>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('Date of Penalty')); ?> <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model.live="disciplinaryForm.dateOfPenalty"
                            class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['disciplinaryForm.dateOfPenalty'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                        />
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['disciplinaryForm.dateOfPenalty'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'disciplinaryForm.authority','label' => __('Authority'),'errorKey' => 'disciplinaryForm.authority','placeholder' => __('Authority that imposed the penalty'),'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'disciplinaryForm.authority','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Authority')),'errorKey' => 'disciplinaryForm.authority','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Authority that imposed the penalty')),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-textarea-field','data' => ['wireModel' => 'disciplinaryForm.remarks','label' => __('Remarks'),'errorKey' => 'disciplinaryForm.remarks','placeholder' => __('Specification (if any)'),'rows' => 3,'colSpan' => 'col-span-12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-textarea-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'disciplinaryForm.remarks','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Remarks')),'errorKey' => 'disciplinaryForm.remarks','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Specification (if any)')),'rows' => 3,'colSpan' => 'col-span-12']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee)): ?>
<?php $attributes = $__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee; ?>
<?php unset($__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee)): ?>
<?php $component = $__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee; ?>
<?php unset($__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee); ?>
<?php endif; ?>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal"><?php echo e(__('Close')); ?></button>
                    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="saveDisciplinaryAction" wire:loading.attr="disabled"><?php echo e(__('Save')); ?></button>
                </div>
            <?php elseif($modal === 'education'): ?>
                <?php echo $__env->make('filament.resources.hrms.employees.partials.education-action-modal', ['twoCol' => $twoCol], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($modal === 'education_training'): ?>
                <?php
                    $trainingLocationOptions = \App\Models\HrmsEmployeeTraining::locationTypeOptions();
                ?>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="<?php echo e(__('Back')); ?>">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0"><?php echo e(__('Trainings')); ?></h3>
                            <p class="text-sm text-slate-600 mb-0 truncate"><?php echo e($this->actionEmployeeLabel); ?></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="<?php echo e(__('Close')); ?>"
                        aria-label="<?php echo e(__('Close')); ?>"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <h4 class="text-sm font-semibold text-slate-800 mb-3"><?php echo e(__('Add training')); ?></h4>
                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'trainingForm.title','label' => __('Title'),'required' => true,'errorKey' => 'trainingForm.title','placeholder' => __('Training title'),'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'trainingForm.title','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Title')),'required' => true,'errorKey' => 'trainingForm.title','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Training title')),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'trainingForm.locationType','label' => __('Local / Foreign'),'errorKey' => 'trainingForm.locationType','colSpan' => $twoCol,'options' => $trainingLocationOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'trainingForm.locationType','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Local / Foreign')),'errorKey' => 'trainingForm.locationType','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($trainingLocationOptions)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'trainingForm.organizedBy','label' => __('Organized by'),'errorKey' => 'trainingForm.organizedBy','placeholder' => __('Organizing body'),'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'trainingForm.organizedBy','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Organized by')),'errorKey' => 'trainingForm.organizedBy','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Organizing body')),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'trainingForm.countryCity','label' => __('Country / City Name'),'errorKey' => 'trainingForm.countryCity','placeholder' => __('Country or city'),'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'trainingForm.countryCity','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Country / City Name')),'errorKey' => 'trainingForm.countryCity','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Country or city')),'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('From')); ?></label>
                        <input
                            type="text"
                            wire:model.live="trainingForm.dateFrom"
                            class="form-control w-full hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                        />
                    </div>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('To')); ?></label>
                        <input
                            type="text"
                            wire:model.live="trainingForm.dateTo"
                            class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['trainingForm.dateTo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                        />
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['trainingForm.dateTo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal"><?php echo e(__('Close')); ?></button>
                    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="saveTrainingAction" wire:loading.attr="disabled"><?php echo e(__('Save training')); ?></button>
                </div>
            <?php elseif($modal === 'house_requisition'): ?>
                <?php echo $__env->make('filament.resources.hrms.employees.partials.house-requisition-modal', ['twoCol' => $twoCol], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($modal === 'medical_reimbursement'): ?>
                <?php echo $__env->make('filament.resources.hrms.employees.partials.medical-reimbursement-modal', ['twoCol' => $twoCol], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($modal === 'extension'): ?>
                <?php echo $__env->make('filament.resources.hrms.employees.partials.extension-action-modal', ['twoCol' => $twoCol], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($modal === 'documents'): ?>
                <?php echo $__env->make('filament.resources.hrms.employees.partials.documents-action-modal', ['twoCol' => $twoCol], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($modal === 'service_records'): ?>
                <?php echo $__env->make('filament.resources.hrms.employees.partials.service-records-action-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($modal === 'death_case'): ?>
                <?php echo $__env->make('filament.resources.hrms.employees.partials.death-case-action-modal', ['twoCol' => $twoCol], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($modal === 'hospital_registration'): ?>
                <?php echo $__env->make('filament.resources.hrms.employees.partials.hospital-registration-action-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php elseif($modal === 'transfer'): ?>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="<?php echo e(__('Back')); ?>">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0"><?php echo e(__('Transfer action')); ?></h3>
                            <p class="text-sm text-slate-600 mb-0 truncate"><?php echo e($this->actionEmployeeLabel); ?></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="<?php echo e(__('Close')); ?>"
                        aria-label="<?php echo e(__('Close')); ?>"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-3 mb-4">
                    <?php echo $__env->make('filament.resources.hrms.employees.partials.transfer-placement-fields', [
                        'side' => 'from',
                        'title' => __('From placement'),
                        'officeScopeOptions' => $officeScopeOptions,
                        'designationOptions' => $designations,
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php echo $__env->make('filament.resources.hrms.employees.partials.transfer-placement-fields', [
                        'side' => 'to',
                        'title' => __('To placement'),
                        'officeScopeOptions' => $officeScopeOptions,
                        'designationOptions' => $designations,
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <div>
                        <label class="ti-form-label text-xs mb-1"><?php echo e(__('Order number')); ?></label>
                        <input type="text" wire:model.blur="transferForm.orderNumber" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1"><?php echo e(__('Order date')); ?></label>
                        <input type="date" wire:model.live="transferForm.orderDate" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1"><?php echo e(__('Effective date')); ?> <span class="text-danger">*</span></label>
                        <input type="date" wire:model.live="transferForm.effectiveDate" class="form-control w-full text-sm" />
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['transferForm.effectiveDate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-danger text-xs"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['transferForm.toOrgWingId'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span class="text-danger text-xs block"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                    <div>
                        <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'transferForm.status','label' => __('Status'),'colSpan' => '','options' => [
                                'pending' => __('Pending'),
                                'approved' => __('Approved'),
                                'completed' => __('Completed'),
                                'cancelled' => __('Cancelled'),
                            ]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'transferForm.status','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Status')),'colSpan' => '','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute([
                                'pending' => __('Pending'),
                                'approved' => __('Approved'),
                                'completed' => __('Completed'),
                                'cancelled' => __('Cancelled'),
                            ])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                    </div>
                    <div class="xl:col-span-2">
                        <label class="ti-form-label text-xs mb-1"><?php echo e(__('Reason')); ?></label>
                        <textarea wire:model.blur="transferForm.reason" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                    <div class="xl:col-span-2">
                        <label class="ti-form-label text-xs mb-1"><?php echo e(__('Remarks')); ?></label>
                        <textarea wire:model.blur="transferForm.remarks" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal"><?php echo e(__('Close')); ?></button>
                    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="saveTransferAction" wire:loading.attr="disabled"><?php echo e(__('Save')); ?></button>
                </div>
            <?php elseif($modal === 'deputation'): ?>
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="<?php echo e(__('Back')); ?>">
                            <i class="ri-arrow-left-line"></i>
                        </button>
                        <div class="min-w-0">
                            <h3 class="text-lg font-semibold text-slate-900 mb-0"><?php echo e(__('Deputation action')); ?></h3>
                            <p class="text-sm text-slate-600 mb-0 truncate"><?php echo e($this->actionEmployeeLabel); ?></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="<?php echo e(__('Close')); ?>"
                        aria-label="<?php echo e(__('Close')); ?>"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'deputationForm.parentOffice','label' => __('Parent Office'),'required' => true,'errorKey' => 'deputationForm.parentOffice','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.parentOffice','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Parent Office')),'required' => true,'errorKey' => 'deputationForm.parentOffice','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'deputationForm.parentOfficeDesignation','label' => __('Designation in parent office'),'required' => true,'errorKey' => 'deputationForm.parentOfficeDesignation','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.parentOfficeDesignation','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Designation in parent office')),'required' => true,'errorKey' => 'deputationForm.parentOfficeDesignation','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'deputationForm.parentOfficePayScale','label' => __('Pay scale in parent office'),'errorKey' => 'deputationForm.parentOfficePayScale','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.parentOfficePayScale','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Pay scale in parent office')),'errorKey' => 'deputationForm.parentOfficePayScale','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'deputationForm.occupationalGroupCtp','label' => __('Occupational Group & CTP (if any)'),'errorKey' => 'deputationForm.occupationalGroupCtp','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.occupationalGroupCtp','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Occupational Group & CTP (if any)')),'errorKey' => 'deputationForm.occupationalGroupCtp','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('Date of Entry into Government Service')); ?> <span class="text-danger">*</span></label>
                        <input type="text" wire:model.live="deputationForm.dateOfEntryIntoGovtService" class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['deputationForm.dateOfEntryIntoGovtService'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['deputationForm.dateOfEntryIntoGovtService'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('Date of Superannuation / Retirement')); ?></label>
                        <input type="text" wire:model.live="deputationForm.dateOfSuperannuation" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                    </div>
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => '','label' => __('Initial deputation period (in years)'),'required' => true,'errorKey' => 'deputationForm.initialDeputationPeriodYears','colSpan' => $twoCol,'type' => 'number','min' => 1,'max' => 10,'step' => 1,'placeholder' => 'e.g. 3','wire:model.live' => 'deputationForm.initialDeputationPeriodYears']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => '','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Initial deputation period (in years)')),'required' => true,'errorKey' => 'deputationForm.initialDeputationPeriodYears','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'type' => 'number','min' => 1,'max' => 10,'step' => 1,'placeholder' => 'e.g. 3','wire:model.live' => 'deputationForm.initialDeputationPeriodYears']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('Date of joining in NAVTTC')); ?> <span class="text-danger">*</span></label>
                        <input type="text" wire:model.live="deputationForm.dateOfJoiningInNavttc" class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['deputationForm.dateOfJoiningInNavttc'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['deputationForm.dateOfJoiningInNavttc'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('Date of Completion of deputation period')); ?> <span class="text-danger">*</span></label>
                        <input type="text" wire:model.defer="deputationForm.dateOfCompletionOfDeputation" class="form-control w-full bg-slate-50 <?php $__errorArgs = ['deputationForm.dateOfCompletionOfDeputation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['deputationForm.dateOfCompletionOfDeputation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                    <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'deputationForm.deputationAgainstDesignationId','label' => __('Deputation against the post of'),'required' => true,'errorKey' => 'deputationForm.deputationAgainstDesignationId','colSpan' => $twoCol,'placeholder' => __('Select designation'),'options' => $this->deputationDesignationOptions()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.deputationAgainstDesignationId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Deputation against the post of')),'required' => true,'errorKey' => 'deputationForm.deputationAgainstDesignationId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Select designation')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->deputationDesignationOptions())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'deputationForm.payScaleInNavttc','label' => __('Pay Scale in NAVTTC'),'errorKey' => 'deputationForm.payScaleInNavttc','colSpan' => $twoCol,'placeholder' => __('Select pay scale'),'options' => \App\Support\HrmsPayScaleGrades::selectOptions()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.payScaleInNavttc','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Pay Scale in NAVTTC')),'errorKey' => 'deputationForm.payScaleInNavttc','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Select pay scale')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsPayScaleGrades::selectOptions())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'deputationForm.firstTimePostingInNavttc','label' => __('Whether it is first time posting in NAVTTC?'),'required' => true,'errorKey' => 'deputationForm.firstTimePostingInNavttc','colSpan' => $twoCol,'options' => \App\Models\HrmsDeputation::firstTimeOptions()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.firstTimePostingInNavttc','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Whether it is first time posting in NAVTTC?')),'required' => true,'errorKey' => 'deputationForm.firstTimePostingInNavttc','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Models\HrmsDeputation::firstTimeOptions())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                    <!--[if BLOCK]><![endif]--><?php if(($this->deputationForm['firstTimePostingInNavttc'] ?? null) === 'no'): ?>
                        <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'deputationForm.deputationTermNumber','label' => __('If No (Term: 2nd, 3rd..)'),'required' => true,'errorKey' => 'deputationForm.deputationTermNumber','colSpan' => $twoCol,'placeholder' => __('Select term'),'options' => \App\Models\HrmsDeputation::termOptions()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.deputationTermNumber','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('If No (Term: 2nd, 3rd..)')),'required' => true,'errorKey' => 'deputationForm.deputationTermNumber','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Select term')),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Models\HrmsDeputation::termOptions())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $attributes = $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9)): ?>
<?php $component = $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9; ?>
<?php unset($__componentOriginalcbc2caace77cec4dda3299aa57f02fd9); ?>
<?php endif; ?>
                        <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'deputationForm.deputationFileNo','label' => __('File No.'),'required' => true,'errorKey' => 'deputationForm.deputationFileNo','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'deputationForm.deputationFileNo','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('File No.')),'required' => true,'errorKey' => 'deputationForm.deputationFileNo','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => '','label' => __('Extension for further period of'),'errorKey' => 'deputationForm.extensionFurtherPeriodYears','colSpan' => $twoCol,'type' => 'number','min' => 1,'max' => 10,'step' => 1,'placeholder' => 'e.g. 2','wire:model.live' => 'deputationForm.extensionFurtherPeriodYears']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => '','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Extension for further period of')),'errorKey' => 'deputationForm.extensionFurtherPeriodYears','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'type' => 'number','min' => 1,'max' => 10,'step' => 1,'placeholder' => 'e.g. 2','wire:model.live' => 'deputationForm.extensionFurtherPeriodYears']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $attributes = $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe)): ?>
<?php $component = $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe; ?>
<?php unset($__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe); ?>
<?php endif; ?>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('Extended with effect from')); ?></label>
                        <input type="text" wire:model.live="deputationForm.extendedWithEffectFrom" class="form-control w-full hrms-flatpickr-date-input" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                    </div>
                    <div class="<?php echo e($twoCol); ?>">
                        <label class="ti-form-label mb-2 block"><?php echo e(__('Date of Expiry of deputation period')); ?></label>
                        <input type="text" wire:model.live="deputationForm.dateOfExpiryOfDeputation" class="form-control w-full hrms-flatpickr-date-input <?php $__errorArgs = ['deputationForm.dateOfExpiryOfDeputation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="dd-mm-yyyy" autocomplete="off" readonly />
                        <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['deputationForm.dateOfExpiryOfDeputation'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal"><?php echo e(__('Close')); ?></button>
                    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="saveDeputationAction" wire:loading.attr="disabled"><?php echo e(__('Save')); ?></button>
                </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/partials/employee-action-modals.blade.php ENDPATH**/ ?>