<?php
    use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
    use App\Models\HrmsDesignation;
    use App\Models\HrmsProject;
    use App\Models\HrmsQuota;
    use App\Models\Province;
    use App\Support\HrmsAdPortalAccess;

    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';

    $typeId = $this->data['employeeTypeId'] ?? null;
    $scheme = $this->data['contractScheme'] ?? null;
    $provinceId = $this->data['domicileProvinceId'] ?? null;
    $maritalStatus = $this->data['maritalStatus'] ?? null;
    $spouseInService = $this->data['spouseInService'] ?? null;
    $dualNationality = $this->data['dualNationality'] ?? null;
    $firstTimePosting = $this->data['firstTimePostingInNavttc'] ?? null;
    $designationId = $this->data['designationId'] ?? null;

    $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
    $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);
    $isContract = HrmsEmployeeForm::isContractEmploymentType($typeId);
    $isResource = HrmsEmployeeForm::isResourcePersonEmploymentType($typeId);
    $isShortTerm = HrmsEmployeeForm::isShortTermEmploymentType($typeId);
    $isPsdp = HrmsEmployeeForm::isContractPsdp($typeId, $scheme);
    $isSpps = HrmsEmployeeForm::isContractSpps($typeId, $scheme);
    $showProject = $isPsdp || $isShortTerm;
    $showEmploymentFields = $isRegular || $isDeputation || $isContract || $isResource || $isShortTerm;

    $canSelectDesignation = match (true) {
        $isResource => filled($typeId),
        $isShortTerm => filled($this->data['projectId'] ?? null),
        $isRegular, $isDeputation => filled($typeId),
        $isContract => HrmsEmployeeForm::canSelectContractDesignation(fn (string $key) => $this->data[$key] ?? null),
        default => false,
    };

    $designationLabel = $isDeputation
        ? __('Deputation against the post of')
        : __('Designation');

    $payScaleLabel = $isDeputation
        ? __('Pay Scale Grade in NAVTTC')
        : __('Pay Scale Grade');

    $designationPlaceholder = filled($designationId)
        ? __('Select designation')
        : (
            $isShortTerm && ! filled($this->data['projectId'] ?? null)
                ? __('Select project first')
                : ($isContract && $isPsdp && ! filled($this->data['projectId'] ?? null)
                    ? __('Select project first')
                    : (! filled($typeId) ? __('Select type of employment first') : __('Select designation')))
        );

    $employmentTypeOptions = HrmsAdPortalAccess::employmentTypeSelectOptions();
    $provinceOptions = Province::query()->orderBy('provinceName')->pluck('provinceName', 'provinceId');
    $districtOptions = HrmsEmployeeForm::domicileDistrictOptions($provinceId);
    $quotaOptions = HrmsQuota::selectOptions();
    $projectOptions = HrmsProject::selectOptionsForEmployeeType($typeId);
    $designationOptions = HrmsDesignation::selectOptionsForEmployeeType(
        $typeId,
        $this->data['projectId'] ?? null,
        $isSpps || $isResource,
    );

    $maritalOptions = HrmsEmployeeForm::maritalStatusOptions();
    $yesNoOptions = HrmsEmployeeForm::yesNoOptions();
    $genderOptions = [
        'male' => 'Male',
        'female' => 'Female',
        'other' => 'Other',
    ];
    $bloodGroupOptions = [
        'A+' => 'A+', 'A-' => 'A-',
        'B+' => 'B+', 'B-' => 'B-',
        'AB+' => 'AB+', 'AB-' => 'AB-',
        'O+' => 'O+', 'O-' => 'O-',
    ];
    $deputationYearOptions = [
        1 => '1 year', 2 => '2 years', 3 => '3 years', 4 => '4 years', 5 => '5 years',
    ];
    $deputationTermOptions = [
        '2nd' => '2nd', '3rd' => '3rd', '4th' => '4th', '5th' => '5th',
    ];
    $contractMonthOptions = HrmsEmployeeForm::monthPeriodOptions(36);
?>


<div class="box">
    <div class="box-header">
        <div class="box-title"><?php echo e(__('Personal information')); ?></div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.fullName','label' => 'Full Name','required' => true,'errorKey' => 'data.fullName','placeholder' => 'e.g. Ali Khan','maxlength' => 50,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.fullName','label' => 'Full Name','required' => true,'errorKey' => 'data.fullName','placeholder' => 'e.g. Ali Khan','maxlength' => 50,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.fatherName','label' => 'Father\'s name','errorKey' => 'data.fatherName','placeholder' => 'e.g. Muhammad Khan','maxlength' => 150,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.fatherName','label' => 'Father\'s name','errorKey' => 'data.fatherName','placeholder' => 'e.g. Muhammad Khan','maxlength' => 150,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.maritalStatus','label' => 'Marital status','required' => true,'errorKey' => 'data.maritalStatus','colSpan' => $twoCol,'placeholder' => 'Select marital status','options' => $maritalOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.maritalStatus','label' => 'Marital status','required' => true,'errorKey' => 'data.maritalStatus','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select marital status','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($maritalOptions)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($maritalStatus === 'married'): ?>
                <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.spouseName','label' => 'Spouse Name','errorKey' => 'data.spouseName','maxlength' => 150,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.spouseName','label' => 'Spouse Name','errorKey' => 'data.spouseName','maxlength' => 150,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.spouseInService','label' => 'Whether spouse is in-service?','errorKey' => 'data.spouseInService','colSpan' => $twoCol,'placeholder' => 'Select spouse in-service status','options' => $yesNoOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.spouseInService','label' => 'Whether spouse is in-service?','errorKey' => 'data.spouseInService','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select spouse in-service status','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($yesNoOptions)]); ?>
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

                <!--[if BLOCK]><![endif]--><?php if($spouseInService === 'yes'): ?>
                    <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.spouseDepartment','label' => 'Name of department with city','required' => true,'errorKey' => 'data.spouseDepartment','placeholder' => 'e.g. Finance Department, Islamabad','maxlength' => 250,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.spouseDepartment','label' => 'Name of department with city','required' => true,'errorKey' => 'data.spouseDepartment','placeholder' => 'e.g. Finance Department, Islamabad','maxlength' => 250,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.email','label' => 'Email Address (Personal)','required' => true,'errorKey' => 'data.email','type' => 'email','placeholder' => 'name@navttc.gov.pk','maxlength' => 150,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.email','label' => 'Email Address (Personal)','required' => true,'errorKey' => 'data.email','type' => 'email','placeholder' => 'name@navttc.gov.pk','maxlength' => 150,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.officialEmail','label' => 'Email Address (Official) (If any)','errorKey' => 'data.officialEmail','type' => 'email','placeholder' => 'name@navttc.gov.pk','maxlength' => 150,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.officialEmail','label' => 'Email Address (Official) (If any)','errorKey' => 'data.officialEmail','type' => 'email','placeholder' => 'name@navttc.gov.pk','maxlength' => 150,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

            <?php if (isset($component)) { $__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-contact-number','data' => ['wireModel' => 'data.phone','label' => 'Mobile Number','required' => true,'errorKey' => 'data.phone','type' => 'mobile','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-contact-number'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.phone','label' => 'Mobile Number','required' => true,'errorKey' => 'data.phone','type' => 'mobile','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1)): ?>
<?php $attributes = $__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1; ?>
<?php unset($__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1)): ?>
<?php $component = $__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1; ?>
<?php unset($__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1); ?>
<?php endif; ?>

            <?php if (isset($component)) { $__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-contact-number','data' => ['wireModel' => 'data.officePhone','label' => 'Office Phone No. (If any)','errorKey' => 'data.officePhone','type' => 'telephone','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-contact-number'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.officePhone','label' => 'Office Phone No. (If any)','errorKey' => 'data.officePhone','type' => 'telephone','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1)): ?>
<?php $attributes = $__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1; ?>
<?php unset($__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1)): ?>
<?php $component = $__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1; ?>
<?php unset($__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1); ?>
<?php endif; ?>

            <?php if (isset($component)) { $__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-contact-number','data' => ['wireModel' => 'data.emergencyContactNumber','label' => 'Emergency contact number','required' => true,'errorKey' => 'data.emergencyContactNumber','type' => 'mobile','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-contact-number'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.emergencyContactNumber','label' => 'Emergency contact number','required' => true,'errorKey' => 'data.emergencyContactNumber','type' => 'mobile','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1)): ?>
<?php $attributes = $__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1; ?>
<?php unset($__attributesOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1)): ?>
<?php $component = $__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1; ?>
<?php unset($__componentOriginale81ae28a45f5aa02dfc9be7e2d0ce7e1); ?>
<?php endif; ?>

            <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.emergencyContactName','label' => 'Name of the person to contact in case of emergency','errorKey' => 'data.emergencyContactName','maxlength' => 150,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.emergencyContactName','label' => 'Name of the person to contact in case of emergency','errorKey' => 'data.emergencyContactName','maxlength' => 150,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.emergencyContactRelationship','label' => 'Relationship','errorKey' => 'data.emergencyContactRelationship','placeholder' => 'e.g. Father, Spouse, Sibling','maxlength' => 100,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.emergencyContactRelationship','label' => 'Relationship','errorKey' => 'data.emergencyContactRelationship','placeholder' => 'e.g. Father, Spouse, Sibling','maxlength' => 100,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.dualNationality','label' => 'Dual Nationality','errorKey' => 'data.dualNationality','colSpan' => $twoCol,'placeholder' => 'Select dual nationality','options' => $yesNoOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.dualNationality','label' => 'Dual Nationality','errorKey' => 'data.dualNationality','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select dual nationality','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($yesNoOptions)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($dualNationality === 'yes'): ?>
                <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.dualNationalityCountry','label' => 'Name of the Country','required' => true,'errorKey' => 'data.dualNationalityCountry','placeholder' => 'e.g. United Kingdom','maxlength' => 100,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.dualNationalityCountry','label' => 'Name of the Country','required' => true,'errorKey' => 'data.dualNationalityCountry','placeholder' => 'e.g. United Kingdom','maxlength' => 100,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

            <?php if (isset($component)) { $__componentOriginal974c4600032cdcfc0b83241b623550db = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal974c4600032cdcfc0b83241b623550db = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-cnic-field','data' => ['wireModel' => 'data.cnic','label' => 'CNIC No.','required' => true,'errorKey' => 'data.cnic','storeFormat' => 'formatted','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-cnic-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.cnic','label' => 'CNIC No.','required' => true,'errorKey' => 'data.cnic','storeFormat' => 'formatted','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal974c4600032cdcfc0b83241b623550db)): ?>
<?php $attributes = $__attributesOriginal974c4600032cdcfc0b83241b623550db; ?>
<?php unset($__attributesOriginal974c4600032cdcfc0b83241b623550db); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal974c4600032cdcfc0b83241b623550db)): ?>
<?php $component = $__componentOriginal974c4600032cdcfc0b83241b623550db; ?>
<?php unset($__componentOriginal974c4600032cdcfc0b83241b623550db); ?>
<?php endif; ?>

            <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.passportNo','label' => 'Passport No. (Optional)','errorKey' => 'data.passportNo','maxlength' => 50,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.passportNo','label' => 'Passport No. (Optional)','errorKey' => 'data.passportNo','maxlength' => 50,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

            <?php if (isset($component)) { $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-date-picker','data' => ['wireModel' => 'data.dateOfBirth','label' => 'Date of Birth','required' => true,'errorKey' => 'data.dateOfBirth','maxDate' => 'today','reactive' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-date-picker'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.dateOfBirth','label' => 'Date of Birth','required' => true,'errorKey' => 'data.dateOfBirth','maxDate' => 'today','reactive' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $attributes = $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $component = $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>

            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.domicileProvinceId','label' => 'Domicile (Province)','required' => true,'errorKey' => 'data.domicileProvinceId','colSpan' => $twoCol,'placeholder' => 'Select province','options' => $provinceOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.domicileProvinceId','label' => 'Domicile (Province)','required' => true,'errorKey' => 'data.domicileProvinceId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select province','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($provinceOptions)]); ?>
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

            <div wire:key="domicile-district-<?php echo e(md5((string) ($provinceId ?? ''))); ?>" class="<?php echo e($twoCol); ?>">
                <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.domicileDistrictId','label' => 'Domicile (District)','errorKey' => 'data.domicileDistrictId','colSpan' => 'col-span-12','placeholder' => filled($provinceId) ? 'Select district' : 'Select province first','disabled' => ! filled($provinceId),'options' => $districtOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.domicileDistrictId','label' => 'Domicile (District)','errorKey' => 'data.domicileDistrictId','colSpan' => 'col-span-12','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(filled($provinceId) ? 'Select district' : 'Select province first'),'disabled' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(! filled($provinceId)),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($districtOptions)]); ?>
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

            <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.placeOfBirth','label' => 'Place of Birth','errorKey' => 'data.placeOfBirth','maxlength' => 150,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.placeOfBirth','label' => 'Place of Birth','errorKey' => 'data.placeOfBirth','maxlength' => 150,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.gender','label' => 'Gender','required' => true,'errorKey' => 'data.gender','colSpan' => $twoCol,'placeholder' => 'Select gender','options' => $genderOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.gender','label' => 'Gender','required' => true,'errorKey' => 'data.gender','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select gender','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($genderOptions)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.bloodGroup','label' => 'Blood group','required' => true,'errorKey' => 'data.bloodGroup','colSpan' => $twoCol,'placeholder' => 'Select blood group','options' => $bloodGroupOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.bloodGroup','label' => 'Blood group','required' => true,'errorKey' => 'data.bloodGroup','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select blood group','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($bloodGroupOptions)]); ?>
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

            <div class="<?php echo e($twoCol); ?>">
                <?php echo $__env->make('filament.resources.hrms.employees.partials.profile-photo-upload', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            <div class="col-span-12 grid grid-cols-12 sm:gap-x-6 gap-y-3">
                <?php if (isset($component)) { $__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-textarea-field','data' => ['wireModel' => 'data.address','label' => 'Residential/Postal Address','required' => true,'errorKey' => 'data.address','placeholder' => 'Street, city, province','rows' => 3,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-textarea-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.address','label' => 'Residential/Postal Address','required' => true,'errorKey' => 'data.address','placeholder' => 'Street, city, province','rows' => 3,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

                <?php if (isset($component)) { $__componentOriginal7e6bb9f28f48bd90f48ff180eea7cbee = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7e6bb9f28f48bd90f48ff180eea7cbee = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-textarea-field','data' => ['wireModel' => 'data.permanentAddress','label' => 'Permanent Address','errorKey' => 'data.permanentAddress','placeholder' => 'Street, city, province','rows' => 3,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-textarea-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.permanentAddress','label' => 'Permanent Address','errorKey' => 'data.permanentAddress','placeholder' => 'Street, city, province','rows' => 3,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

            <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.bankBranchName','label' => 'Bank / Branch Name','errorKey' => 'data.bankBranchName','maxlength' => 255,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.bankBranchName','label' => 'Bank / Branch Name','errorKey' => 'data.bankBranchName','maxlength' => 255,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.accountNumberIban','label' => 'Account Number (IBAN)','errorKey' => 'data.accountNumberIban','maxlength' => 50,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.accountNumberIban','label' => 'Account Number (IBAN)','errorKey' => 'data.accountNumberIban','maxlength' => 50,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.accountTitle','label' => 'Title of Account','errorKey' => 'data.accountTitle','maxlength' => 150,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.accountTitle','label' => 'Title of Account','errorKey' => 'data.accountTitle','maxlength' => 150,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
        </div>

        <?php echo $__env->make('filament.resources.hrms.employees.partials.family-members-personal-section', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
</div>


<div class="box">
    <div class="box-header">
        <div class="box-title"><?php echo e(__('Employment Detail')); ?></div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.employeeTypeId','label' => 'Type of Employment','required' => true,'errorKey' => 'data.employeeTypeId','colSpan' => $twoCol,'placeholder' => 'Select type of employment','options' => $employmentTypeOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.employeeTypeId','label' => 'Type of Employment','required' => true,'errorKey' => 'data.employeeTypeId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select type of employment','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employmentTypeOptions)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($showProject): ?>
                <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.projectId','label' => 'Project Name','required' => true,'errorKey' => 'data.projectId','colSpan' => $twoCol,'placeholder' => 'Select project','options' => $projectOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.projectId','label' => 'Project Name','required' => true,'errorKey' => 'data.projectId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select project','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($projectOptions)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($showEmploymentFields): ?>
                <div wire:key="designation-<?php echo e(md5(($typeId ?? '').'|'.($this->data['projectId'] ?? '').'|'.($scheme ?? ''))); ?>" class="<?php echo e($twoCol); ?>">
                    <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.designationId','label' => $designationLabel,'required' => true,'errorKey' => 'data.designationId','colSpan' => 'col-span-12','placeholder' => $designationPlaceholder,'disabled' => ! $canSelectDesignation,'options' => $designationOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.designationId','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($designationLabel),'required' => true,'errorKey' => 'data.designationId','colSpan' => 'col-span-12','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($designationPlaceholder),'disabled' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(! $canSelectDesignation),'options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($designationOptions)]); ?>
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
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if($isRegular): ?>
                <?php if (isset($component)) { $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-date-picker','data' => ['wireModel' => 'data.governmentServiceEntryDate','label' => 'Date of Entry into Government Service','required' => true,'errorKey' => 'data.governmentServiceEntryDate','maxDate' => 'today','colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-date-picker'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.governmentServiceEntryDate','label' => 'Date of Entry into Government Service','required' => true,'errorKey' => 'data.governmentServiceEntryDate','maxDate' => 'today','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $attributes = $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $component = $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if($showEmploymentFields): ?>
                <?php if (isset($component)) { $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-date-picker','data' => ['wireModel' => 'data.joiningDate','label' => 'Date of joining in NAVTTC','required' => true,'errorKey' => 'data.joiningDate','maxDate' => 'today','reactive' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-date-picker'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.joiningDate','label' => 'Date of joining in NAVTTC','required' => true,'errorKey' => 'data.joiningDate','maxDate' => 'today','reactive' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $attributes = $__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__attributesOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8)): ?>
<?php $component = $__componentOriginal2ed3c163cecd5837e192abfb1a5064e8; ?>
<?php unset($__componentOriginal2ed3c163cecd5837e192abfb1a5064e8); ?>
<?php endif; ?>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if($showEmploymentFields && ! $isResource): ?>
                <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.payScaleGrade','label' => $payScaleLabel,'required' => true,'errorKey' => 'data.payScaleGrade','placeholder' => filled($designationId) ? 'From designation' : 'Select designation first','readonly' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.payScaleGrade','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($payScaleLabel),'required' => true,'errorKey' => 'data.payScaleGrade','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(filled($designationId) ? 'From designation' : 'Select designation first'),'readonly' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($isRegular): ?>
                <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.quotaId','label' => 'Quota','required' => true,'errorKey' => 'data.quotaId','colSpan' => $twoCol,'placeholder' => 'Select quota','options' => $quotaOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.quotaId','label' => 'Quota','required' => true,'errorKey' => 'data.quotaId','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select quota','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($quotaOptions)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($isRegular || $isDeputation): ?>
                <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.dateOfRetirement','label' => 'Date of Superannuation / Retirement','errorKey' => 'data.dateOfRetirement','placeholder' => 'dd-mm-yyyy','readonly' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.dateOfRetirement','label' => 'Date of Superannuation / Retirement','errorKey' => 'data.dateOfRetirement','placeholder' => 'dd-mm-yyyy','readonly' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($isRegular): ?>
                <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.previousDepartmentName','label' => 'Previous Department Name (In case of through proper channel appointment)','errorKey' => 'data.previousDepartmentName','placeholder' => 'Enter previous department name','maxlength' => 255,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.previousDepartmentName','label' => 'Previous Department Name (In case of through proper channel appointment)','errorKey' => 'data.previousDepartmentName','placeholder' => 'Enter previous department name','maxlength' => 255,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.previousDesignationWithBps','label' => 'Designation in previous department with BPS','errorKey' => 'data.previousDesignationWithBps','placeholder' => 'e.g. Assistant Director (BPS-17)','maxlength' => 255,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.previousDesignationWithBps','label' => 'Designation in previous department with BPS','errorKey' => 'data.previousDesignationWithBps','placeholder' => 'e.g. Assistant Director (BPS-17)','maxlength' => 255,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($isDeputation): ?>
                <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.initialDeputationPeriodYears','label' => 'Initial deputation period (in years)','required' => true,'errorKey' => 'data.initialDeputationPeriodYears','colSpan' => $twoCol,'placeholder' => 'Select period','options' => $deputationYearOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.initialDeputationPeriodYears','label' => 'Initial deputation period (in years)','required' => true,'errorKey' => 'data.initialDeputationPeriodYears','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select period','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($deputationYearOptions)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.deputationCompletionDate','label' => 'Date of Completion of deputation period','errorKey' => 'data.deputationCompletionDate','placeholder' => 'dd-mm-yyyy','readonly' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.deputationCompletionDate','label' => 'Date of Completion of deputation period','errorKey' => 'data.deputationCompletionDate','placeholder' => 'dd-mm-yyyy','readonly' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.firstTimePostingInNavttc','label' => 'Whether it is first time posting in NAVTTC?','required' => true,'errorKey' => 'data.firstTimePostingInNavttc','colSpan' => $twoCol,'placeholder' => 'Select first time posting in NAVTTC','options' => $yesNoOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.firstTimePostingInNavttc','label' => 'Whether it is first time posting in NAVTTC?','required' => true,'errorKey' => 'data.firstTimePostingInNavttc','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select first time posting in NAVTTC','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($yesNoOptions)]); ?>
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

                <!--[if BLOCK]><![endif]--><?php if($firstTimePosting === 'no'): ?>
                    <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.deputationTermNumber','label' => 'Term','required' => true,'errorKey' => 'data.deputationTermNumber','colSpan' => $twoCol,'placeholder' => 'Select term','options' => $deputationTermOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.deputationTermNumber','label' => 'Term','required' => true,'errorKey' => 'data.deputationTermNumber','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select term','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($deputationTermOptions)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.deputationFileNo','label' => 'File No.','required' => true,'errorKey' => 'data.deputationFileNo','placeholder' => 'Enter file number','maxlength' => 100,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.deputationFileNo','label' => 'File No.','required' => true,'errorKey' => 'data.deputationFileNo','placeholder' => 'Enter file number','maxlength' => 100,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if($isContract): ?>
                <?php if (isset($component)) { $__componentOriginalcbc2caace77cec4dda3299aa57f02fd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalcbc2caace77cec4dda3299aa57f02fd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.form-select-field','data' => ['wireModel' => 'data.initialContractPeriodMonths','label' => $isSpps ? __('Contract period') : __('Initial Contract period (in months)'),'required' => true,'errorKey' => 'data.initialContractPeriodMonths','colSpan' => $twoCol,'placeholder' => 'Select period','options' => $contractMonthOptions]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.form-select-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.initialContractPeriodMonths','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($isSpps ? __('Contract period') : __('Initial Contract period (in months)')),'required' => true,'errorKey' => 'data.initialContractPeriodMonths','colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol),'placeholder' => 'Select period','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($contractMonthOptions)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.contractInitialExpiryDate','label' => $isSpps ? __('Date of Contract Expiry') : __('Date of initial Contract Expiry'),'errorKey' => 'data.contractInitialExpiryDate','placeholder' => 'dd-mm-yyyy','readonly' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.contractInitialExpiryDate','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($isSpps ? __('Date of Contract Expiry') : __('Date of initial Contract Expiry')),'errorKey' => 'data.contractInitialExpiryDate','placeholder' => 'dd-mm-yyyy','readonly' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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

            <!--[if BLOCK]><![endif]--><?php if($isResource || $isShortTerm): ?>
                <?php if (isset($component)) { $__componentOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal94b8cccfb4951f82d2e6e1b6e496d6fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.resourcePersonTermDays','label' => 'Duration (days)','required' => true,'errorKey' => 'data.resourcePersonTermDays','type' => 'number','readonly' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.resourcePersonTermDays','label' => 'Duration (days)','required' => true,'errorKey' => 'data.resourcePersonTermDays','type' => 'number','readonly' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.reusable-text-field','data' => ['wireModel' => 'data.resourcePersonExpiryDate','label' => 'Date of Expiry','errorKey' => 'data.resourcePersonExpiryDate','placeholder' => 'dd-mm-yyyy','readonly' => true,'colSpan' => $twoCol]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('reusable-text-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wireModel' => 'data.resourcePersonExpiryDate','label' => 'Date of Expiry','errorKey' => 'data.resourcePersonExpiryDate','placeholder' => 'dd-mm-yyyy','readonly' => true,'colSpan' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($twoCol)]); ?>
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
        </div>
    </div>

    
    <?php if (isset($component)) { $__componentOriginalf21d6b6fc94fb9c5296fc978c09a340e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf21d6b6fc94fb9c5296fc978c09a340e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form-action-row','data' => ['wrapperClass' => 'box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0','showWhen' => 'getMissingFieldLabels().length > 0','labelsExpr' => 'getMissingFieldLabels().join(\', \')']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form-action-row'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wrapper-class' => 'box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0','show-when' => 'getMissingFieldLabels().length > 0','labels-expr' => 'getMissingFieldLabels().join(\', \')']); ?>
        <a href="<?php echo e($listUrl ?? '#'); ?>"
           class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
            <i class="ri-close-line me-1"></i>Cancel
        </a>
        <button
            type="submit"
            class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
            wire:loading.attr="disabled"
            wire:target="create"
            x-bind:disabled="!isFormValid"
            x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
        >
            <span wire:loading.remove wire:target="create" class="inline-flex items-center">
                <i class="ri-save-line me-1"></i>Save
            </span>
            <span wire:loading wire:target="create" class="inline-flex items-center">
                <i class="ri-loader-4-line animate-spin me-1"></i>Saving...
            </span>
        </button>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalf21d6b6fc94fb9c5296fc978c09a340e)): ?>
<?php $attributes = $__attributesOriginalf21d6b6fc94fb9c5296fc978c09a340e; ?>
<?php unset($__attributesOriginalf21d6b6fc94fb9c5296fc978c09a340e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalf21d6b6fc94fb9c5296fc978c09a340e)): ?>
<?php $component = $__componentOriginalf21d6b6fc94fb9c5296fc978c09a340e; ?>
<?php unset($__componentOriginalf21d6b6fc94fb9c5296fc978c09a340e); ?>
<?php endif; ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/hrms/employees/employee-form-fields.blade.php ENDPATH**/ ?>