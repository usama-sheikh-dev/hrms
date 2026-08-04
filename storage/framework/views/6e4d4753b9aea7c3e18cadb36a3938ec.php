<?php $__env->startPush('styles'); ?>
<style>
    .page {
        min-height: 95vh !important;
    }

    img.h-24.w-auto.object-contain.opacity-90 {
        height: 60px;
    }
</style>
<?php $__env->stopPush(); ?>

<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <?php if (isset($component)) { $__componentOriginala928a4f018200c6523f7f1144f3d3963 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala928a4f018200c6523f7f1144f3d3963 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-page-breadcrumb','data' => ['current' => 'Profile','class' => 'mb-2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-page-breadcrumb'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('Profile'),'class' => 'mb-2']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala928a4f018200c6523f7f1144f3d3963)): ?>
<?php $attributes = $__attributesOriginala928a4f018200c6523f7f1144f3d3963; ?>
<?php unset($__attributesOriginala928a4f018200c6523f7f1144f3d3963); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala928a4f018200c6523f7f1144f3d3963)): ?>
<?php $component = $__componentOriginala928a4f018200c6523f7f1144f3d3963; ?>
<?php unset($__componentOriginala928a4f018200c6523f7f1144f3d3963); ?>
<?php endif; ?>

            <?php if (isset($component)) { $__componentOriginal5194778a3a7b899dcee5619d0610f5cf = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5194778a3a7b899dcee5619d0610f5cf = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.alert','data' => ['type' => $alertType ?? '','message' => $alertMessage ?? '','dismissible' => true,'autoDismiss' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('alert'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['type' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($alertType ?? ''),'message' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($alertMessage ?? ''),'dismissible' => true,'autoDismiss' => true]); ?>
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

            <div class="grid grid-cols-12 gap-x-6">
                <div class="xl:col-span-12 col-span-12">
                    <div class="box profile-card">
                        <div class="profile-banner-img relative flex items-center justify-center">
                            <div class="flex items-center justify-center profile-banner-logo-badge relative z-10">
                                <img src="<?php echo e(asset('images/navttclogo.png')); ?>" alt="NAVTTC Logo" class="h-24 w-auto object-contain opacity-90">
                            </div>
                        </div>
                        <div class="box-body pb-0 relative">
                            <div class="grid grid-cols-12 sm:gap-x-6 profile-content">
                                <div class="xl:col-span-4 col-span-12">
                                    <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                        <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10">
                                            <div class="text-center" wire:key="profile-picture-wrapper-<?php echo e($existingProfilePicture ?? 'none'); ?>">
                                                <?php
                                                    $profilePicUrl = $existingProfilePicture
                                                        ? asset('storage/' . $existingProfilePicture) . ($profilePictureVersion ? '?v=' . $profilePictureVersion : '')
                                                        : asset('images/no-image.png');
                                                ?>
                                                <input type="file" id="avatar-profile-picture-input" accept="image/jpeg,image/jpg,image/png,image/webp" class="hidden" aria-hidden="true">
                                                <button type="button" onclick="document.getElementById('avatar-profile-picture-input').click()" class="relative inline-block focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 rounded-full" aria-label="Change profile picture">
                                                    <span class="avatar avatar-xxl avatar-rounded" wire:ignore>
                                                        <img src="<?php echo e($profilePicUrl); ?>" alt="Profile Picture" id="sidebar-profile-picture" data-profile-picture class="object-contain w-full h-full" onerror="this.onerror=null; this.src='<?php echo e(asset('images/no-image.png')); ?>';">
                                                    </span>
                                                    <span class="absolute bottom-0 right-0 flex h-8 w-8 items-center justify-center rounded-full bg-blue-500 text-white shadow ring-2 ring-white dark:ring-defaultborder" title="Change profile picture">
                                                        <i class="ri-camera-line text-base"></i>
                                                    </span>
                                                </button>
                                                <div id="avatar-upload-error" class="text-danger text-xs mt-2 hidden"></div>
                                                <!--[if BLOCK]><![endif]--><?php $__errorArgs = ['profilePicture'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                                    <div class="text-danger text-xs mt-2"><?php echo e($message); ?></div>
                                                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
                                                <h5 class="font-semibold mb-1" id="sidebar-profile-name"><?php echo e($name ?: Auth::user()->name ?? 'User'); ?></h5>
                                                <span class="block font-medium text-textmuted dark:text-textmuted/50 mb-2" id="sidebar-profile-username"><?php echo e($username ?: Auth::user()->username ?? ''); ?></span>
                                                <p class="text-xs mb-0 text-textmuted dark:text-textmuted/50">
                                                    <span><i class="ri-mail-line me-1 align-middle"></i><span id="sidebar-profile-email"><?php echo e($email ?: Auth::user()->email ?? ''); ?></span></span>
                                                </p>
                                            </div>
                                        </div>
                                        <div class="p-4 pb-1 flex flex-wrap justify-between">
                                            <div class="font-medium text-[15px] text-defaulttextcolor dark:text-white">
                                                Basic Info :
                                            </div>
                                        </div>
                                        <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10 p-0">
                                            <ul class="ti-list-group list-group-flush !border-0">
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div><span class="font-medium me-2">User Name :</span><span class="text-textmuted dark:text-textmuted/50"><?php echo e($name ?: 'N/A'); ?></span></div>
                                                </li>
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div><span class="font-medium me-2">Username :</span><span class="text-textmuted dark:text-textmuted/50"><?php echo e($username ?: 'N/A'); ?></span></div>
                                                </li>
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div><span class="font-medium me-2">Email :</span><span class="text-textmuted dark:text-textmuted/50"><?php echo e($email ?: 'N/A'); ?></span></div>
                                                </li>
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div><span class="font-medium me-2">User Type :</span><span class="text-textmuted dark:text-textmuted/50"><?php echo e($roleLabels ?: 'N/A'); ?></span></div>
                                                </li>
                                                <!--[if BLOCK]><![endif]--><?php if($showHrmsEmployeeDetails && $hrmsEmployee): ?>
                                                    <li class="ti-list-group-item pt-2 border-0">
                                                        <div><span class="font-medium me-2"><?php echo e(__('Employee code')); ?> :</span><span class="text-textmuted dark:text-textmuted/50"><?php echo e($hrmsEmployee->employeeCode ?: 'N/A'); ?></span></div>
                                                    </li>
                                                    <li class="ti-list-group-item pt-2 border-0">
                                                        <div><span class="font-medium me-2"><?php echo e(__('Designation')); ?> :</span><span class="text-textmuted dark:text-textmuted/50"><?php echo e($hrmsEmployee->designation?->name ?? 'N/A'); ?></span></div>
                                                    </li>
                                                    <li class="ti-list-group-item pt-2 border-0">
                                                        <div><span class="font-medium me-2"><?php echo e(__('NAVTTC role')); ?> :</span><span class="text-textmuted dark:text-textmuted/50"><?php echo e($hrmsRoleLabel); ?></span></div>
                                                    </li>
                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                <!--[if BLOCK]><![endif]--><?php if($linkedEmployeeLabel): ?>
                                                    <li class="ti-list-group-item pt-2 border-0">
                                                        <div>
                                                            <span class="font-medium me-2"><?php echo e(__('HR record')); ?> :</span>
                                                            <!--[if BLOCK]><![endif]--><?php if($linkedEmployeeUrl): ?>
                                                                <a href="<?php echo e($linkedEmployeeUrl); ?>" class="text-primary hover:underline"><?php echo e($linkedEmployeeLabel); ?></a>
                                                            <?php else: ?>
                                                                <span class="text-textmuted dark:text-textmuted/50"><?php echo e($linkedEmployeeLabel); ?></span>
                                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                        </div>
                                                    </li>
                                                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div>
                                                        <span class="font-medium me-2">Account Status :</span>
                                                        <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['badge', $this->accountStatusBadgeClass]); ?>"><?php echo e($this->accountStatusBadgeLabel); ?></span>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="xl:col-span-8 col-span-12">
                                    <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                        <div class="box-body space-y-4">
                                            <!--[if BLOCK]><![endif]--><?php if($showHrmsEmployeeDetails && $this->profileEmployee()): ?>
                                                <div class="hrms-ui-ref profile-employee-details" wire:key="profile-employee-panels-<?php echo e($this->profileEmployee()->id); ?>">
                                                    <?php if (isset($component)) { $__componentOriginal9cbc685bff08ba1751b1bc76344a202f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9cbc685bff08ba1751b1bc76344a202f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-details-sections','data' => ['layout' => 'cards','employee' => $this->profileEmployee(),'roleLabel' => $hrmsRoleLabel,'placementSteps' => $hrmsPlacementSteps]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-details-sections'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['layout' => 'cards','employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($this->profileEmployee()),'role-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($hrmsRoleLabel),'placement-steps' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($hrmsPlacementSteps)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9cbc685bff08ba1751b1bc76344a202f)): ?>
<?php $attributes = $__attributesOriginal9cbc685bff08ba1751b1bc76344a202f; ?>
<?php unset($__attributesOriginal9cbc685bff08ba1751b1bc76344a202f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9cbc685bff08ba1751b1bc76344a202f)): ?>
<?php $component = $__componentOriginal9cbc685bff08ba1751b1bc76344a202f; ?>
<?php unset($__componentOriginal9cbc685bff08ba1751b1bc76344a202f); ?>
<?php endif; ?>
                                                </div>

                                                <div class="hrms-ui-ref profile-employee-records hrms-employee-panels" wire:key="profile-records-panel">
                                                    <?php
                                                        $canEditServiceRecords = $this->canEditMyServiceRecords();
                                                    ?>
                                                    <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 14,'title' => __('My records'),'countLabel' => $canEditServiceRecords ? __('Add or update your service history') : __('View your service history'),'open' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 14,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('My records')),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($canEditServiceRecords ? __('Add or update your service history') : __('View your service history')),'open' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
                                                        <div class="space-y-3">
                                                            <div class="rounded-lg border border-slate-200/80 bg-slate-50/50 p-3">
                                                                <h4 class="font-semibold text-[15px] mb-3"><?php echo e(__('Service records')); ?></h4>
                                                                <?php echo $__env->make('filament.resources.hrms.employees.partials.service-records-repeater', [
                                                                    'canEditServiceRecords' => $canEditServiceRecords,
                                                                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                                                            </div>
                                                            <!--[if BLOCK]><![endif]--><?php if($canEditServiceRecords): ?>
                                                                <div class="flex justify-end">
                                                                    <button type="button" class="ti-btn ti-btn-primary btn-wave" wire:click="saveMyEmployeeRecords" wire:loading.attr="disabled">
                                                                        <span wire:loading.remove wire:target="saveMyEmployeeRecords"><?php echo e(__('Save records')); ?></span>
                                                                        <span wire:loading wire:target="saveMyEmployeeRecords"><?php echo e(__('Saving…')); ?></span>
                                                                    </button>
                                                                </div>
                                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                                        </div>
                                                     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5)): ?>
<?php $attributes = $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5; ?>
<?php unset($__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5)): ?>
<?php $component = $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5; ?>
<?php unset($__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5); ?>
<?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <ul class="ti-list-group list-group-flush border rounded-3">
                                                    <li class="ti-list-group-item p-4">
                                                        <span class="font-medium text-[15px] block mb-3"><span class="me-1">&#10024;</span><?php echo e(__('About Info')); ?></span>
                                                        <p class="text-textmuted dark:text-textmuted/50 mb-0">
                                                            <?php echo e(__('Your login account details. No linked HR employee record was found for this account.')); ?>

                                                        </p>
                                                    </li>
                                                    <li class="ti-list-group-item p-4">
                                                        <span class="font-medium text-[15px] block mb-3"><?php echo e(__('Account Overview')); ?></span>
                                                        <div class="grid grid-cols-12 sm:gap-x-4 gap-y-3">
                                                            <div class="xl:col-span-6 col-span-12">
                                                                <div class="flex items-start gap-3">
                                                                    <span class="avatar avatar-sm avatar-rounded !text-primary p-1 bg-primary/10 flex-shrink-0">
                                                                        <i class="ri-user-line align-middle text-[15px]"></i>
                                                                    </span>
                                                                    <div>
                                                                        <span class="font-medium text-defaulttextcolor block text-sm mb-1"><?php echo e(__('Full Name')); ?></span>
                                                                        <span class="text-textmuted dark:text-textmuted/50 text-sm"><?php echo e($name ?: 'N/A'); ?></span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="xl:col-span-6 col-span-12">
                                                                <div class="flex items-start gap-3">
                                                                    <span class="avatar avatar-sm avatar-rounded !text-info p-1 bg-info/10 flex-shrink-0">
                                                                        <i class="ri-mail-line align-middle text-[15px]"></i>
                                                                    </span>
                                                                    <div>
                                                                        <span class="font-medium text-defaulttextcolor block text-sm mb-1"><?php echo e(__('Email')); ?></span>
                                                                        <span class="text-textmuted dark:text-textmuted/50 text-sm"><?php echo e($email ?: 'N/A'); ?></span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="xl:col-span-6 col-span-12">
                                                                <div class="flex items-start gap-3">
                                                                    <span class="avatar avatar-sm avatar-rounded !text-secondary p-1 bg-secondary/10 flex-shrink-0">
                                                                        <i class="ri-at-line align-middle text-[15px]"></i>
                                                                    </span>
                                                                    <div>
                                                                        <span class="font-medium text-defaulttextcolor block text-sm mb-1"><?php echo e(__('Username')); ?></span>
                                                                        <span class="text-textmuted dark:text-textmuted/50 text-sm"><?php echo e($username ?: 'N/A'); ?></span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="xl:col-span-6 col-span-12">
                                                                <div class="flex items-start gap-3">
                                                                    <span class="avatar avatar-sm avatar-rounded !text-primarytint3color p-1 bg-primarytint3color/10 flex-shrink-0">
                                                                        <i class="ri-shield-user-line align-middle text-[15px]"></i>
                                                                    </span>
                                                                    <div>
                                                                        <span class="font-medium text-defaulttextcolor block text-sm mb-1"><?php echo e(__('Roles')); ?></span>
                                                                        <span class="text-textmuted dark:text-textmuted/50 text-sm"><?php echo e($roleLabels ?: 'N/A'); ?></span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                </ul>
                                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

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

<?php $__env->startPush('scripts'); ?>
<script>
    (function() {
        const PROFILE_LIVEWIRE_COMPONENT_ID = <?php echo \Illuminate\Support\Js::from($this->getId())->toHtml() ?>;
        const DEFAULT_PROFILE_URL = <?php echo \Illuminate\Support\Js::from(asset('images/no-image.png'))->toHtml() ?>;
        const MAX_SIZE_BYTES = 2 * 1024 * 1024;
        const ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        let avatarUploadInFlight = false;

        function getProfileLivewireComponent() {
            if (typeof window.Livewire === 'undefined' || !PROFILE_LIVEWIRE_COMPONENT_ID) return null;
            return window.Livewire.find(PROFILE_LIVEWIRE_COMPONENT_ID);
        }

        function resolveProfilePictureUrl(payload) {
            if (!payload) return null;
            if (typeof payload === 'string') return payload;
            if (Array.isArray(payload)) return payload[0]?.profilePictureUrl ?? payload[0] ?? null;
            return payload.profilePictureUrl ?? null;
        }

        function setSidebarProfilePicture(url) {
            const resolved = url || DEFAULT_PROFILE_URL;
            const sidebarImg = document.getElementById('sidebar-profile-picture');
            if (sidebarImg) sidebarImg.src = resolved;
            document.querySelectorAll('[data-profile-picture]').forEach(function(el) {
                el.src = resolved;
            });
        }

        function setInlineUploadError(message) {
            const errorEl = document.getElementById('avatar-upload-error');
            if (!errorEl) return;
            if (message) {
                errorEl.textContent = message;
                errorEl.classList.remove('hidden');
            } else {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
            }
        }

        function validateProfilePictureFile(file) {
            if (!file) return 'Please select an image file.';
            if (!ALLOWED_TYPES.includes(file.type)) return 'Invalid format. Use JPG, JPEG, PNG or WEBP.';
            if (file.size > MAX_SIZE_BYTES) return 'Image must be 2MB or smaller.';
            return null;
        }

        function bindAvatarProfilePictureInput() {
            const input = document.getElementById('avatar-profile-picture-input');
            const btn = input && input.nextElementSibling;
            if (!input || input.dataset.profileBound === '1') return;
            input.dataset.profileBound = '1';

            input.addEventListener('change', function() {
                if (avatarUploadInFlight) return;

                const file = this.files && this.files[0];
                const err = validateProfilePictureFile(file);
                if (err) {
                    setInlineUploadError(err);
                    this.value = '';
                    return;
                }

                const comp = getProfileLivewireComponent();
                if (!comp) {
                    setInlineUploadError('Unable to save. Please refresh and try again.');
                    this.value = '';
                    return;
                }

                setInlineUploadError('');
                avatarUploadInFlight = true;
                if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
                window.dispatchEvent(new CustomEvent('loading-modal:open', { detail: { message: 'Updating profile...' } }));

                const reader = new FileReader();
                reader.onload = function(e) {
                    setSidebarProfilePicture(e.target.result);
                };
                reader.readAsDataURL(file);

                function closeModal() {
                    avatarUploadInFlight = false;
                    window.dispatchEvent(new CustomEvent('loading-modal:close'));
                    if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
                    input.value = '';
                }

                comp.upload('profilePicture', file, function() {
                    comp.call('saveProfilePicture').then(function(result) {
                        const url = resolveProfilePictureUrl(result);
                        if (url) setSidebarProfilePicture(url);
                        closeModal();
                    }).catch(function() {
                        closeModal();
                        setInlineUploadError('Failed to save profile picture. Please try again.');
                    });
                }, function() {
                    closeModal();
                    setInlineUploadError('Upload failed. Please try again.');
                });
            });
        }

        function initProfilePictureHandlers() {
            bindAvatarProfilePictureInput();

            if (window.__hrmsProfilePictureHooked) return;
            window.__hrmsProfilePictureHooked = true;

            Livewire.on('profile-updated', function(payload) {
                const url = resolveProfilePictureUrl(payload);
                if (url) setSidebarProfilePicture(url);
            });
        }

        function openProfileTabFromQuery() {
            const tab = new URLSearchParams(window.location.search).get('tab');
            const comp = getProfileLivewireComponent();
            if (!comp) return;

            if (tab === 'records') {
                comp.call('setProfileTab', 'records');
            } else if (tab === 'employee') {
                comp.call('setProfileTab', 'employee');
            }
        }

        document.addEventListener('livewire:init', initProfilePictureHandlers);
        document.addEventListener('DOMContentLoaded', function() {
            bindAvatarProfilePictureInput();
            openProfileTabFromQuery();
        });
        document.addEventListener('livewire:navigated', function() {
            setTimeout(function() {
                bindAvatarProfilePictureInput();
                openProfileTabFromQuery();
            }, 100);
        });
    })();
</script>
<?php $__env->stopPush(); ?>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/profiles/profile.blade.php ENDPATH**/ ?>