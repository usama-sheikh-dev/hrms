<?php
    $sidebarBadgeLogo = file_exists(public_path('images/navttclogo.png'))
        ? asset('images/navttclogo.png')
        : asset('images/navttcfavicon.png');
?>

<aside class="app-sidebar nvqf-sidebar" id="sidebar">
    <div class="main-sidebar-header sidebar-brand-header">
        <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl('dashboard')); ?>" class="header-logo sidebar-brand-header__link block w-full no-underline text-inherit transition-opacity hover:opacity-[0.98]">
            <div class="logo-area">
                <div class="logo-badge" aria-hidden="true">
                    <img src="<?php echo e($sidebarBadgeLogo); ?>" alt="" class="logo-badge__img" width="40" height="40" loading="eager" decoding="async">
                </div>
                <div class="logo-name"><?php echo e(config('app.name', 'HRMS')); ?></div>
                    <div class="logo-sub"><?php echo e(config('app.tagline', 'Human Resources Management System')); ?></div>
            </div>
        </a>
    </div>

    <div class="main-sidebar nvqf-sidebar__body">
        <div id="sidebar-scroll" class="nvqf-sidebar__scroll">
            <nav class="main-menu-container nav nav-pills flex-col sub-open nvqf-sidebar__nav">
                <div class="slide-left" id="slide-left">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24"><path d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z"></path></svg>
                </div>

                <ul class="main-menu">
                    <?php
                        $sidebarUser = auth()->user();
                        $canHrms = $sidebarUser && \App\Support\Hrms::can($sidebarUser);
                        $isEssOnly = $sidebarUser && \App\Support\Hrms::isEssOnlyUser($sidebarUser);
                    ?>

                    <?php if($isEssOnly): ?>
                        <li class="slide__category slide__category--ess"><span class="category-name"><?php echo e(__('Self-service')); ?></span></li>

                        <li class="slide <?php echo e(request()->routeIs('filament.admin.pages.dashboard') ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl('dashboard')); ?>" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.pages.dashboard') ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'dashboard']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'dashboard']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Dashboard')); ?></span>
                                <span class="nav-count"><?php echo e(__('Live')); ?></span>
                            </a>
                        </li>

                        <?php if(\App\Filament\Pages\MyHrmsLeave::canAccess()): ?>
                            <li class="slide <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_LEAVE_REQUESTS) ? 'active' : ''); ?>">
                                <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_LEAVE_REQUESTS)); ?>" class="side-menu__item <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_LEAVE_REQUESTS) ? 'active' : ''); ?>">
                                    <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'leave']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'leave']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                    <span class="side-menu__label"><?php echo e(__('Leave')); ?></span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if(\App\Filament\Pages\MyHrmsAttendance::canAccess()): ?>
                            <li class="slide <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_ATTENDANCE) ? 'active' : ''); ?>">
                                <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_ATTENDANCE)); ?>" class="side-menu__item <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_ATTENDANCE) ? 'active' : ''); ?>">
                                    <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'attendance']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'attendance']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                    <span class="side-menu__label"><?php echo e(__('Attendance')); ?></span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if(\App\Filament\Pages\MyHrmsKnowledgeHub::canAccess()): ?>
                            <li class="slide <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : ''); ?>">
                                <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB)); ?>" class="side-menu__item <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : ''); ?>">
                                    <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'knowledge_hub']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'knowledge_hub']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                    <span class="side-menu__label"><?php echo e(__('Knowledge Hub')); ?></span>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php else: ?>
                    <?php
                        $isAdPortalUser = $canHrms && \App\Support\HrmsAdPortalAccess::isAssistantDirector($sidebarUser);
                        $showOrgNav = $canHrms && \App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_ORG_UNITS', $sidebarUser);
                        $showEmployeeNav = $canHrms && \App\Support\Hrms::can($sidebarUser, 'HRMS_EMPLOYEES', 'read');
                        $showHouseReqNav = $canHrms && $isAdPortalUser && \App\Support\HrmsAdPortalAccess::canManageHouseRequisition($sidebarUser);
                        $showMedicalNav = $canHrms && $isAdPortalUser && \App\Support\HrmsAdPortalAccess::canManageMedicalReimbursement($sidebarUser);
                        $showAttendanceNav = $canHrms && \App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_ATTENDANCE', $sidebarUser);
                        $showLeaveNav = $canHrms && \App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_LEAVE', $sidebarUser);
                        $showJobsNav = $canHrms && \App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_RECRUITMENT', $sidebarUser);
                        $showKnowledgeHubAdmin = $canHrms && \App\Support\Hrms::can($sidebarUser, 'HRMS_KNOWLEDGE_HUB', 'read');
                        $showKnowledgeHubSelf = ! $showKnowledgeHubAdmin && \App\Filament\Pages\MyHrmsKnowledgeHub::canAccess();
                        $showReportsNav = $canHrms && \App\Support\Hrms::can($sidebarUser, 'HRMS_REPORTS', 'read');
                        $showSettingsNav = $canHrms && \App\Support\HrmsSettingsNav::userCanSeeAny();

                        $showWorkforceSection = $showEmployeeNav || $showHouseReqNav || $showMedicalNav || $showAttendanceNav || $showLeaveNav;
                        $showTalentSection = $showJobsNav || $showKnowledgeHubAdmin || $showKnowledgeHubSelf;
                        $showInsightsSection = $showReportsNav || $showSettingsNav;
                    ?>

                    
                    <li class="slide__category slide__category--accent-overview"><span class="category-name"><?php echo e(__('Overview')); ?></span></li>

                    <li class="slide <?php echo e(request()->routeIs('filament.admin.pages.dashboard') ? 'active' : ''); ?>">
                        <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl('dashboard')); ?>" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.pages.dashboard') ? 'active' : ''); ?>">
                            <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'dashboard']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'dashboard']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                            <span class="side-menu__label"><?php echo e(__('Dashboard')); ?></span>
                            <span class="nav-count"><?php echo e(__('Live')); ?></span>
                        </a>
                    </li>

                    <?php if($showOrgNav): ?>
                        <?php
                            $orgMenuOpen = \App\Support\HrmsOrganogram::sidebarOrganizationMenuIsOpen();
                        ?>
                        <li class="slide has-sub <?php echo e($orgMenuOpen ? 'open active' : ''); ?>">
                            <a href="javascript:void(0);" class="side-menu__item <?php echo e($orgMenuOpen ? 'active' : ''); ?>" aria-expanded="<?php echo e($orgMenuOpen ? 'true' : 'false'); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'organization']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'organization']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Organization')); ?></span>
                                <i class="fe fe-chevron-right side-menu__angle" aria-hidden="true"></i>
                            </a>
                            <ul class="slide-menu child1" <?php if($orgMenuOpen): ?> style="display: block;" <?php endif; ?>>
                                <?php $__currentLoopData = \App\Support\HrmsOrganogram::sidebarLevels(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $orgLevel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $orgActive = \App\Support\HrmsOrganogram::routeIsActiveLevel($orgLevel);
                                        $orgUrl = \App\Support\HrmsOrganogram::sidebarUrlForLevel($orgLevel);
                                        $orgLabel = __(\App\Support\HrmsOrganogram::LEVEL_LABELS[$orgLevel] ?? $orgLevel);
                                    ?>
                                    <li class="slide <?php echo e($orgActive ? 'active' : ''); ?>">
                                        <a href="<?php echo e($orgUrl); ?>" class="side-menu__item <?php echo e($orgActive ? 'active' : ''); ?>" aria-label="<?php echo e($orgLabel); ?>"><?php echo e($orgLabel); ?></a>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        </li>
                    <?php endif; ?>

                    
                    <?php if($showWorkforceSection): ?>
                        <li class="slide__category slide__category--accent-administration"><span class="category-name"><?php echo e(__('Workforce')); ?></span></li>

                        <?php if($showEmployeeNav): ?>
                        <li class="slide <?php echo e(request()->routeIs('filament.admin.resources.employee.*') && ! in_array(request()->query('focus'), ['house_requisition', 'medical_reimbursement'], true) ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_EMPLOYEES)); ?>" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.resources.employee.*') && ! in_array(request()->query('focus'), ['house_requisition', 'medical_reimbursement'], true) ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'employee']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'employee']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Employee')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if($showHouseReqNav): ?>
                        <li class="slide <?php echo e(request()->routeIs('filament.admin.resources.employee.*') && request()->query('focus') === 'house_requisition' ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_EMPLOYEES)); ?>?focus=house_requisition" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.resources.employee.*') && request()->query('focus') === 'house_requisition' ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'employee']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'employee']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('House Requisition')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if($showMedicalNav): ?>
                        <li class="slide <?php echo e(request()->routeIs('filament.admin.resources.employee.*') && request()->query('focus') === 'medical_reimbursement' ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_EMPLOYEES)); ?>?focus=medical_reimbursement" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.resources.employee.*') && request()->query('focus') === 'medical_reimbursement' ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'employee']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'employee']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Medical Reimbursement')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if($showAttendanceNav): ?>
                        <li class="slide <?php echo e(request()->routeIs('filament.admin.resources.attendances.*') ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_ATTENDANCES)); ?>" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.resources.attendances.*') ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'attendance']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'attendance']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Attendance')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if($showLeaveNav): ?>
                        <li class="slide <?php echo e(request()->routeIs('filament.admin.resources.'.\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS.'.*') ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS)); ?>" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.resources.'.\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS.'.*') ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'leave']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'leave']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Leave Management')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>
                    <?php endif; ?>

                    
                    <?php if($showTalentSection): ?>
                        <li class="slide__category slide__category--accent-talent"><span class="category-name"><?php echo e(__('Talent & Learning')); ?></span></li>

                        <?php if($showJobsNav): ?>
                        <li class="slide <?php echo e(request()->routeIs('filament.admin.resources.jobs.*') ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_JOBS)); ?>" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.resources.jobs.*') ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'jobs']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'jobs']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Job postings')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if($showKnowledgeHubAdmin): ?>
                        <li class="slide <?php echo e(request()->routeIs('filament.admin.resources.knowledge-hub.*') ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_KNOWLEDGE_HUB)); ?>" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.resources.knowledge-hub.*') ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'knowledge_hub']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'knowledge_hub']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Knowledge Hub')); ?></span>
                            </a>
                        </li>
                        <?php elseif($showKnowledgeHubSelf): ?>
                        <li class="slide <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB)); ?>" class="side-menu__item <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'knowledge_hub']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'knowledge_hub']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Knowledge Hub')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(\App\Filament\Pages\HrmsSanctionedStrength::canAccess()): ?>
                        <li class="slide <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_SANCTIONED_STRENGTH) ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_SANCTIONED_STRENGTH)); ?>" class="side-menu__item <?php echo e(\App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_SANCTIONED_STRENGTH) ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'sanctioned_strength']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'sanctioned_strength']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Sanctioned Strength')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(\App\Support\Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read')): ?>
                        <li class="slide <?php echo e(request()->routeIs('filament.admin.pages.reports*') ? 'active' : ''); ?>">
                            <a href="<?php echo e(\App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_REPORTS)); ?>" class="side-menu__item <?php echo e(request()->routeIs('filament.admin.pages.reports*') ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'reports']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'reports']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Reports')); ?></span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if($showSettingsNav): ?>
                        <?php
                            $settingsMenuOpen = \App\Support\HrmsSettingsNav::sidebarMenuIsOpen();
                        ?>
                        <li class="slide has-sub <?php echo e($settingsMenuOpen ? 'open active' : ''); ?>">
                            <a href="javascript:void(0);" class="side-menu__item <?php echo e($settingsMenuOpen ? 'active' : ''); ?>">
                                <?php if (isset($component)) { $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.sidebar-icon','data' => ['name' => 'settings']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.sidebar-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'settings']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $attributes = $__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__attributesOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287)): ?>
<?php $component = $__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287; ?>
<?php unset($__componentOriginal7cf11a0d3e3ffcc73b17e4b05875d287); ?>
<?php endif; ?>
                                <span class="side-menu__label"><?php echo e(__('Settings')); ?></span>
                                <i class="fe fe-chevron-right side-menu__angle" aria-hidden="true"></i>
                            </a>
                            <ul class="slide-menu child1" <?php if($settingsMenuOpen): ?> style="display: block;" <?php endif; ?>>
                                <?php $__currentLoopData = \App\Support\HrmsSettingsNav::items(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $settingsItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php if(\App\Support\Hrms::can(auth()->user(), $settingsItem['permission'], 'read')): ?>
                                        <?php
                                            $settingsIsPage = ($settingsItem['kind'] ?? 'resource') === 'page';
                                            $settingsActive = $settingsIsPage
                                                ? \App\Support\HrmsRouting::routeIsFilamentPage($settingsItem['slug'])
                                                : \App\Support\HrmsRouting::routeIsFilamentResource($settingsItem['slug']);
                                            $settingsUrl = $settingsIsPage
                                                ? \App\Support\HrmsRouting::pageUrl($settingsItem['slug'])
                                                : \App\Support\HrmsRouting::resourceIndexUrl($settingsItem['slug']);
                                            $settingsLabel = __($settingsItem['label']);
                                        ?>
                                        <li class="slide <?php echo e($settingsActive ? 'active' : ''); ?>">
                                            <a href="<?php echo e($settingsUrl); ?>" class="side-menu__item <?php echo e($settingsActive ? 'active' : ''); ?>" aria-label="<?php echo e($settingsLabel); ?>"><?php echo e($settingsLabel); ?></a>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        </li>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php endif; ?>
                </ul>

                <div class="slide-right" id="slide-right"><svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24"><path d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z"></path></svg></div>
            </nav>
        </div>

        <?php if(auth()->guard()->check()): ?>
            <?php
                $sidebarUser = auth()->user();
                $sidebarParts = preg_split('/\s+/', trim((string) ($sidebarUser->name ?? ''))) ?: [];
                $sidebarInitials = '';
                foreach (array_slice($sidebarParts, 0, 2) as $sidebarPart) {
                    $sidebarInitials .= strtoupper(substr($sidebarPart, 0, 1));
                }
                $sidebarInitials = $sidebarInitials !== '' ? $sidebarInitials : 'U';
                $sidebarRoleLabel = $sidebarUser->getRoles()->first()?->roleName ?? __('User');
            ?>
            <div class="sidebar-footer nvqf-sidebar-footer-row flex w-full min-w-0 shrink-0 items-stretch">
                <div
                    class="nvqf-sidebar-profile-dropdown relative z-[104] flex min-w-0 flex-1 flex-col"
                    x-data="{
                        open: false,
                        docHandler: null,
                        toggle(event) {
                            event.preventDefault();
                            event.stopPropagation();
                            if (this.open) {
                                this.close();
                                return;
                            }
                            this.openMenu();
                        },
                        openMenu() {
                            const btn = this.$refs.profileToggle;
                            const menu = this.$refs.profileMenu;
                            if (! btn || ! menu) return;

                            if (menu.parentElement !== document.body) {
                                document.body.appendChild(menu);
                            }

                            const rect = btn.getBoundingClientRect();
                            const width = 224;
                            let left = rect.left;
                            if (left + width > window.innerWidth - 8) {
                                left = Math.max(8, window.innerWidth - width - 8);
                            }

                            menu.style.cssText = [
                                'position:fixed',
                                'left:' + left + 'px',
                                'bottom:' + Math.max(8, window.innerHeight - rect.top + 6) + 'px',
                                'top:auto',
                                'right:auto',
                                'width:' + width + 'px',
                                'z-index:1080',
                                'display:block',
                                'opacity:1',
                                'visibility:visible',
                                'margin:0',
                                'height:auto',
                            ].join(';');

                            this.open = true;
                            btn.setAttribute('aria-expanded', 'true');

                            queueMicrotask(() => {
                                this.docHandler = (ev) => {
                                    if (btn.contains(ev.target) || menu.contains(ev.target)) {
                                        return;
                                    }
                                    this.close();
                                };
                                document.addEventListener('click', this.docHandler, true);
                            });
                        },
                        close() {
                            this.open = false;
                            const btn = this.$refs.profileToggle;
                            const menu = this.$refs.profileMenu;
                            if (btn) btn.setAttribute('aria-expanded', 'false');
                            if (menu) {
                                menu.style.display = 'none';
                                menu.style.visibility = 'hidden';
                            }
                            if (this.docHandler) {
                                document.removeEventListener('click', this.docHandler, true);
                                this.docHandler = null;
                            }
                        }
                    }"
                    @keydown.escape.window="close()"
                >
                    <button
                        type="button"
                        id="nvqfSidebarProfileToggle"
                        x-ref="profileToggle"
                        class="nvqf-sidebar-profile-toggle header-link w-full border-0 bg-transparent p-0 m-0 text-left rounded-md focus:outline-none"
                        @click="toggle($event)"
                        aria-expanded="false"
                        aria-haspopup="menu"
                        aria-controls="nvqfSidebarProfileMenu"
                        aria-label="<?php echo e(__('Open account menu')); ?>">
                        <div class="user-chip">
                            <div class="avatar" aria-hidden="true"><?php echo e($sidebarInitials); ?></div>
                            <div class="user-chip-text">
                                <div class="user-name"><?php echo e($sidebarUser->name); ?></div>
                                <div class="user-role"><?php echo e($sidebarRoleLabel); ?></div>
                            </div>
                        </div>
                    </button>
                    <?php echo $__env->make('layouts.components.profile-dropdown-menu', [
                        'idPrefix' => 'sidebar',
                        'ariaLabelledBy' => 'nvqfSidebarProfileToggle',
                        'menuId' => 'nvqfSidebarProfileMenu',
                        'alpineControlled' => true,
                        'menuClass' => 'nvqf-sidebar-profile-menu',
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
                <div class="nvqf-sidebar-footer-collapse flex shrink-0 items-stretch border-s border-defaultborder dark:border-white/10 bg-[#f1f5f9] dark:bg-slate-900/50">
                    <button
                        type="button"
                        class="sidemenu-toggle nvqf-sidebar-collapse-btn flex w-full min-w-[2.75rem] items-center justify-center px-2 py-2 text-primary hover:bg-black/[0.04] dark:hover:bg-white/[0.06] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary/40"
                        title="Show less information"
                        aria-label="Show less information">
                        <i class="ri-arrow-left-double-line nvqf-sidebar-collapse-icon nvqf-sidebar-collapse-icon--expanded text-[1.25rem] leading-none" aria-hidden="true"></i>
                        <i class="ri-arrow-right-double-line nvqf-sidebar-collapse-icon nvqf-sidebar-collapse-icon--collapsed hidden text-[1.25rem] leading-none" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</aside>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/layouts/components/sidebar.blade.php ENDPATH**/ ?>