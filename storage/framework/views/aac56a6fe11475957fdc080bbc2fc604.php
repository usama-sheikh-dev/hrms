<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'employee',
    'roleLabel' => '—',
    'placementSteps' => [],
    /** cards = separate panels (admin employee view, Wings-style); unified = single card (profile & ESS) */
    'layout' => 'unified',
    /** When set, used in the hero heading instead of full_name (e.g. admin view page). */
    'headingName' => null,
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
    'employee',
    'roleLabel' => '—',
    'placementSteps' => [],
    /** cards = separate panels (admin employee view, Wings-style); unified = single card (profile & ESS) */
    'layout' => 'unified',
    /** When set, used in the hero heading instead of full_name (e.g. admin view page). */
    'headingName' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    /** @var \App\Models\HrmsEmployee $employee */
    $yesNoLabel = fn (?string $value): string => match ($value) {
        'yes' => __('Yes'),
        'no' => __('No'),
        default => '—',
    };
    $maritalStatusLabel = fn (?string $value): string => match ($value) {
        'married', 'yes' => __('Married'),
        'single', 'no' => __('Single'),
        default => '—',
    };
    $personalFields = [
        ['label' => __("Father's name"), 'value' => $employee->fatherName],
        ['label' => __('Marital status'), 'value' => $maritalStatusLabel($employee->maritalStatus)],
        ['label' => __('Spouse Name'), 'value' => $employee->spouseName, 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true)],
        ['label' => __('Whether spouse is in-service?'), 'value' => $yesNoLabel($employee->spouseInService), 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true)],
        ['label' => __('Name of department with city'), 'value' => $employee->spouseDepartment, 'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true) && $employee->spouseInService === 'yes'],
        ['label' => __('Mobile Number'), 'value' => $employee->phone],
        ['label' => __('Office Phone No. (If any)'), 'value' => $employee->officePhone],
        ['label' => __('Emergency contact number'), 'value' => $employee->emergencyContactNumber],
        ['label' => __('Emergency contact name'), 'value' => $employee->emergencyContactName],
        ['label' => __('Emergency contact relationship'), 'value' => $employee->emergencyContactRelationship],
        ['label' => __('Dual Nationality'), 'value' => $yesNoLabel($employee->dualNationality)],
        ['label' => __('Name of the Country'), 'value' => $employee->dualNationalityCountry, 'visible' => $employee->dualNationality === 'yes'],
        ['label' => __('CNIC No.'), 'value' => $employee->cnic],
        ['label' => __('Passport No. (Optional)'), 'value' => $employee->passportNo],
        ['label' => __('Domicile (Province)'), 'value' => $employee->domicileProvince?->provinceName],
        ['label' => __('Domicile (District)'), 'value' => $employee->domicileDistrict?->districtName],
        ['label' => __('Place of Birth'), 'value' => $employee->placeOfBirth],
        ['label' => __('Date of Birth'), 'value' => $employee->dateOfBirth?->format('d-m-Y') ?? '—'],
        ['label' => __('Gender'), 'value' => $employee->gender ? ucfirst($employee->gender) : '—'],
        ['label' => __('Blood group'), 'value' => $employee->bloodGroup],
        ['label' => __('Chronic Disease (if any)'), 'value' => $employee->chronicDisease],
        [
            'label' => __('Inactive Reason'),
            'value' => $employee->inactiveReason,
            'visible' => ! $employee->isCurrentlyActive() && filled($employee->inactiveReason),
        ],
        [
            'label' => __('Inactive Date'),
            'value' => $employee->inactiveDate?->format('d-m-Y'),
            'visible' => ! $employee->isCurrentlyActive() && filled($employee->inactiveDate),
        ],
        ['label' => __('Bank / Branch Name'), 'value' => $employee->bankBranchName],
        ['label' => __('Title of Account'), 'value' => $employee->accountTitle],
        ['label' => __('Account Number (IBAN)'), 'value' => $employee->accountNumberIban],
    ];
    $positionLabel = $employee->designation
        ? trim($employee->designation->name.(filled($employee->designation->payScaleGrade) ? ' — '.$employee->designation->payScaleGrade : ''))
        : $employee->position?->name;
    $isActive = $employee->isActive && $employee->status === 'active';
    $statusClasses = $isActive
        ? 'badge bg-success/10 text-success'
        : 'badge bg-secondary/10 text-secondary';
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $profileUrl = filled($employee->profilePhoto)
        ? asset('storage/'.$employee->profilePhoto)
        : null;
    $placementPath = \App\Support\HrmsEmployeeOrgPlacement::formatPlacementPath(
        $employee->orgHeadId,
        $employee->orgRegionalOfficeId ?? null,
        $employee->orgSubOfficeId ?? null,
        $employee->orgWingId,
        $employee->orgSectionId,
        $employee->orgSubSection1Id,
        $employee->orgSubSection2Id,
    );
    $fieldGrid = 'hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-3';
    $fieldGridBasic = 'hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-2';
    $heroName = filled($headingName) ? $headingName : ($employee->full_name ?: '—');
    $employeeTypeTerms = \App\Support\HrmsEmployeeTypeTerms::resolveForEmployee($employee);
    $employeeTypeDuration = $employeeTypeTerms['duration'] ?? $employee->duration;
    $employeeTypeEndDate = filled($employeeTypeTerms['dateOfRetirement'] ?? null)
        ? \Carbon\Carbon::parse($employeeTypeTerms['dateOfRetirement'])->format('M j, Y')
        : ($employee->dateOfRetirement?->format('M j, Y') ?? '—');
    $employmentEnd = \App\Support\HrmsEmployeeEmploymentEnd::summarize($employee);
    $employmentEndsIn = $employmentEnd['label'];
    $employmentEndsBadgeClasses = $employmentEnd['badgeClasses'];
?>

<!--[if BLOCK]><![endif]--><?php if($layout === 'cards'): ?>
    <?php
        $educationRows = $employee->relationLoaded('educations')
            ? $employee->educations
            : $employee->educations()->with('qualification')->get();
        $recordCardClass = 'rounded-lg border border-slate-200/80 bg-slate-50/50 p-3';
        $moduleCounts = [
            'posting' => $employee->postings->count(),
            'service_records' => $employee->serviceRecords->count(),
            'family_tree' => $employee->familyMembers->count(),
            'extension' => $employee->appointmentPeriods->count(),
            'transfer' => $employee->transfers->count(),
            'death_case' => ($employee->relationLoaded('deathCases') ? $employee->deathCases : $employee->deathCases()->get())->count(),
            'disciplinary' => $employee->disciplinaryActions->count(),
            'deputation' => $employee->deputations->count(),
            'education' => max($educationRows->count(), filled($employee->qualificationId) || filled($employee->degreeName) ? 1 : 0),
            'training' => $employee->trainings->count(),
            'documents' => $employee->documents->count(),
            'house_requisition' => $employee->houseRequisitions->count(),
            'medical_reimbursement' => $employee->medicalReimbursements->count(),
        ];
        $personalFieldCount = collect($personalFields)
            ->filter(fn (array $field): bool => ! array_key_exists('visible', $field) || $field['visible'])
            ->count() + 4; // email, official email, residential, permanent
        $postingFieldCount = 7; // role, designation, type, joining, ends-in, duration, end date
        $recordsLabel = fn (int $count): string => $count === 1
            ? __('1 record')
            : __(':count records', ['count' => $count]);
    ?>
    <div class="grid grid-cols-12 gap-2 hrms-employee-view-sections hrms-employee-panels">
        
        <div class="col-span-12">
            <div class="hrms-emp-hero">
                <div class="hrms-emp-hero__main">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <h2 class="hrms-employee-view-summary__name mb-0"><?php echo e($heroName); ?></h2>
                        <span class="<?php echo e($statusClasses); ?>"><?php echo e($statusLabel); ?></span>
                    </div>
                    <!--[if BLOCK]><![endif]--><?php if(filled($employee->employeeCode)): ?>
                        <p class="hrms-employee-view-summary__code mb-0"><code><?php echo e($employee->employeeCode); ?></code></p>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
                <dl class="hrms-emp-hero__meta">
                    <div>
                        <dt><?php echo e(__('Designation')); ?></dt>
                        <dd><?php echo e($positionLabel ?: '—'); ?></dd>
                    </div>
                    <div>
                        <dt><?php echo e(__('Employee type')); ?></dt>
                        <dd><?php echo e($employee->employeeType?->name ?: '—'); ?></dd>
                    </div>
                </dl>
            </div>
        </div>

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 1,'title' => __('Personal information'),'count' => $personalFieldCount,'countLabel' => __(':count field(s)', ['count' => $personalFieldCount]),'open' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 1,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Personal information')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($personalFieldCount),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':count field(s)', ['count' => $personalFieldCount])),'open' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
            <dl class="<?php echo e($fieldGrid); ?>">
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Email')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Email'))]); ?>
                    <!--[if BLOCK]><![endif]--><?php if(filled($employee->email)): ?>
                        <a href="mailto:<?php echo e($employee->email); ?>" class="text-primary hover:underline break-all"><?php echo e($employee->email); ?></a>
                    <?php else: ?>
                        —
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Official email'),'value' => $employee->officialEmail]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Official email')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->officialEmail)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $personalFields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <!--[if BLOCK]><![endif]--><?php if(! array_key_exists('visible', $field) || $field['visible']): ?>
                        <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => $field['label'],'value' => $field['value']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($field['label']),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($field['value'])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Residential / postal address'),'colSpan' => '2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Residential / postal address')),'col-span' => '2']); ?><?php echo e($employee->address ?: '—'); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Permanent address'),'colSpan' => '2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Permanent address')),'col-span' => '2']); ?><?php echo e($employee->permanentAddress ?: '—'); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
            </dl>

            <div class="mt-5 pt-4 border-t border-slate-100">
                <h4 class="text-sm font-semibold text-slate-800 mb-1"><?php echo e(__('Family Tree')); ?></h4>
                <p class="text-sm text-slate-600 mb-3"><?php echo e(__('Detail of Family Members')); ?></p>
                <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'family_tree','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'family_tree','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 2,'title' => __('Posting Details'),'count' => $postingFieldCount,'countLabel' => __(':count field(s)', ['count' => $postingFieldCount])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 2,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Posting Details')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($postingFieldCount),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__(':count field(s)', ['count' => $postingFieldCount]))]); ?>
            <dl class="<?php echo e($fieldGrid); ?> mb-3">
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('NAVTTC role'),'value' => $roleLabel]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('NAVTTC role')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($roleLabel)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Designation / post'),'value' => $positionLabel]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Designation / post')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($positionLabel)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Employee type'),'value' => $employee->employeeType?->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Employee type')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->employeeType?->name)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Joining date')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Joining date'))]); ?>
                    <?php echo e($employee->joiningDate?->format('M j, Y') ?? '—'); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Employment ends in')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Employment ends in'))]); ?>
                    <!--[if BLOCK]><![endif]--><?php if(filled($employmentEndsBadgeClasses)): ?>
                        <span class="<?php echo e($employmentEndsBadgeClasses); ?>"><?php echo e($employmentEndsIn); ?></span>
                    <?php else: ?>
                        <?php echo e($employmentEndsIn); ?>

                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Duration (remaining)'),'value' => $employeeTypeDuration]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Duration (remaining)')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employeeTypeDuration)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('End date')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('End date'))]); ?><?php echo e($employeeTypeEndDate); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
            </dl>
            <!--[if BLOCK]><![endif]--><?php if(filled($placementPath)): ?>
                <p class="hrms-hierarchy-path mb-3 break-words"><?php echo e($placementPath); ?></p>
            <?php elseif(count($placementSteps) > 0): ?>
                <ol class="hrms-employee-org-steps list-none ps-0 mb-3">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $placementSteps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="hrms-employee-org-steps__item">
                            <span class="hrms-employee-org-steps__label"><?php echo e($step['label']); ?></span>
                            <span class="hrms-employee-org-steps__value"><?php echo e($step['name']); ?></span>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </ol>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'posting','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'posting','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 3,'title' => __('Service Records'),'count' => $moduleCounts['service_records'],'countLabel' => $recordsLabel($moduleCounts['service_records'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 3,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Service Records')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['service_records']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['service_records']))]); ?>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'service_records','alwaysShow' => true,'showHrActions' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'service_records','always-show' => true,'show-hr-actions' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 4,'title' => __('Extension'),'count' => $moduleCounts['extension'],'countLabel' => $recordsLabel($moduleCounts['extension'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 4,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Extension')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['extension']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['extension']))]); ?>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'extension','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'extension','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 5,'title' => __('Transfer'),'count' => $moduleCounts['transfer'],'countLabel' => $recordsLabel($moduleCounts['transfer'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 5,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Transfer')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['transfer']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['transfer']))]); ?>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'transfer','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'transfer','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 6,'title' => __('Death Case'),'count' => $moduleCounts['death_case'],'countLabel' => $recordsLabel($moduleCounts['death_case'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 6,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Death Case')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['death_case']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['death_case']))]); ?>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'death_case','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'death_case','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 7,'title' => __('Disciplinary Proceedings'),'count' => $moduleCounts['disciplinary'],'countLabel' => $recordsLabel($moduleCounts['disciplinary'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 7,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Disciplinary Proceedings')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['disciplinary']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['disciplinary']))]); ?>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'disciplinary','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'disciplinary','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 8,'title' => __('Deputation'),'count' => $moduleCounts['deputation'],'countLabel' => $recordsLabel($moduleCounts['deputation'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 8,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Deputation')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['deputation']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['deputation']))]); ?>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'deputation','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'deputation','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 9,'title' => __('Education'),'count' => $moduleCounts['education'],'countLabel' => $recordsLabel($moduleCounts['education'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 9,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Education')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['education']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['education']))]); ?>
            <!--[if BLOCK]><![endif]--><?php if($educationRows->isNotEmpty()): ?>
                <div class="space-y-2">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $educationRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $education): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="<?php echo e($recordCardClass); ?>">
                            <dl class="<?php echo e($fieldGrid); ?>">
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Highest Qualification'),'value' => $education->qualification?->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Highest Qualification')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($education->qualification?->name)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Name of Degree'),'value' => $education->degreeName]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name of Degree')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($education->degreeName)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Specialization'),'value' => $education->specialization]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Specialization')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($education->specialization)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Technical Qualification / Courses'),'value' => $education->technicalQualification,'colSpan' => '2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Technical Qualification / Courses')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($education->technicalQualification),'col-span' => '2']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                            </dl>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php else: ?>
                <dl class="<?php echo e($fieldGrid); ?>">
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Highest Qualification'),'value' => $employee->hrQualification?->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Highest Qualification')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->hrQualification?->name)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Name of Degree'),'value' => $employee->degreeName]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name of Degree')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->degreeName)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Specialization'),'value' => $employee->specialization]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Specialization')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->specialization)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Technical Qualification / Courses'),'value' => $employee->technicalQualification,'colSpan' => '2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Technical Qualification / Courses')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->technicalQualification),'col-span' => '2']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                </dl>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 10,'title' => __('Training'),'count' => $moduleCounts['training'],'countLabel' => $recordsLabel($moduleCounts['training'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 10,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Training')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['training']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['training']))]); ?>
            <!--[if BLOCK]><![endif]--><?php if($employee->trainings->isNotEmpty()): ?>
                <div class="space-y-2">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $employee->trainings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $training): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="<?php echo e($recordCardClass); ?>">
                            <dl class="<?php echo e($fieldGrid); ?>">
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Title'),'value' => $training->title]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Title')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->title)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Local / Foreign'),'value' => $training->locationTypeLabel()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Local / Foreign')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->locationTypeLabel())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Organized by'),'value' => $training->organizedBy]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Organized by')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->organizedBy)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Country / City'),'value' => $training->countryCity]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Country / City')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->countryCity)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('From'),'value' => $training->dateFrom?->format('d-m-Y')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('From')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->dateFrom?->format('d-m-Y'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('To'),'value' => $training->dateTo?->format('d-m-Y')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('To')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->dateTo?->format('d-m-Y'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                            </dl>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php else: ?>
                <p class="text-sm text-slate-500 mb-0"><?php echo e(__('No trainings recorded.')); ?></p>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 11,'title' => __('Documents'),'count' => $moduleCounts['documents'],'countLabel' => $recordsLabel($moduleCounts['documents'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 11,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Documents')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['documents']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['documents']))]); ?>
            <!--[if BLOCK]><![endif]--><?php if($employee->documents->isNotEmpty()): ?>
                <div class="space-y-2">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $employee->documents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $doc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $downloadUrl = filled($doc->filePath) ? route('file.download', ['path' => $doc->filePath]) : null;
                        ?>
                        <div class="<?php echo e($recordCardClass); ?>">
                            <dl class="<?php echo e($fieldGrid); ?>">
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Document type'),'value' => $doc->documentType]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Document type')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($doc->documentType)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('File name'),'value' => $doc->fileName]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('File name')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($doc->fileName)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Uploaded'),'value' => $doc->createdAt?->format('d-m-Y')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Uploaded')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($doc->createdAt?->format('d-m-Y'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                            </dl>
                            <!--[if BLOCK]><![endif]--><?php if($downloadUrl): ?>
                                <div class="mt-3 flex items-center gap-2 flex-wrap">
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave"
                                        onclick="window.openMediaPreview && window.openMediaPreview(<?php echo \Illuminate\Support\Js::from($doc->fileName)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($doc->filePath)->toHtml() ?>)"
                                    >
                                        <i class="ri-eye-line me-1"></i><?php echo e(__('View')); ?>

                                    </button>
                                    <a href="<?php echo e($downloadUrl); ?>" class="ti-btn ti-btn-sm ti-btn-primary btn-wave">
                                        <i class="ri-download-2-line me-1"></i><?php echo e(__('Download')); ?>

                                    </a>
                                </div>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php else: ?>
                <p class="text-sm text-slate-500 mb-0"><?php echo e(__('No documents uploaded.')); ?></p>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 12,'title' => __('House Requisition'),'count' => $moduleCounts['house_requisition'],'countLabel' => $recordsLabel($moduleCounts['house_requisition'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 12,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('House Requisition')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['house_requisition']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['house_requisition']))]); ?>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'house_requisition','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'house_requisition','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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

        
        <?php if (isset($component)) { $__componentOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b6713ffaf8fe2d9602e10bcdac484e5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.collapsible-section','data' => ['variant' => 'numbered','index' => 13,'title' => __('Medical Reimbursement'),'count' => $moduleCounts['medical_reimbursement'],'countLabel' => $recordsLabel($moduleCounts['medical_reimbursement'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.collapsible-section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'numbered','index' => 13,'title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Medical Reimbursement')),'count' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($moduleCounts['medical_reimbursement']),'count-label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($recordsLabel($moduleCounts['medical_reimbursement']))]); ?>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'medical_reimbursement','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'medical_reimbursement','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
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
    <div class="hrms-employee-details-unified box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
        
        <div class="hrms-employee-details-unified__hero px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6">
                <!--[if BLOCK]><![endif]--><?php if($profileUrl): ?>
                    <img src="<?php echo e($profileUrl); ?>" alt="" class="hrms-employee-view-summary__photo shrink-0" />
                <?php else: ?>
                    <div class="hrms-employee-view-summary__photo hrms-employee-view-summary__photo--placeholder shrink-0">
                        <i class="ri-user-line" aria-hidden="true"></i>
                    </div>
                <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-3 mb-1">
                        <h2 class="hrms-employee-view-summary__name mb-0"><?php echo e($heroName); ?></h2>
                        <span class="<?php echo e($statusClasses); ?>"><?php echo e($statusLabel); ?></span>
                    </div>
                    <!--[if BLOCK]><![endif]--><?php if(filled($employee->employeeCode)): ?>
                        <p class="hrms-employee-view-summary__code mb-2">
                            <code><?php echo e($employee->employeeCode); ?></code>
                        </p>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                    <!--[if BLOCK]><![endif]--><?php if(filled($employee->email)): ?>
                        <p class="text-sm text-slate-600 mb-0">
                            <i class="ri-mail-line me-1 align-middle text-slate-400"></i>
                            <a href="mailto:<?php echo e($employee->email); ?>" class="text-primary hover:underline break-all"><?php echo e($employee->email); ?></a>
                        </p>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            </div>
        </div>

        
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading"><?php echo e(__('Personal information')); ?></h3>
            <dl class="<?php echo e($fieldGrid); ?>">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $personalFields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <!--[if BLOCK]><![endif]--><?php if(! array_key_exists('visible', $field) || $field['visible']): ?>
                        <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => $field['label'],'value' => $field['value']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($field['label']),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($field['value'])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Residential / postal address'),'colSpan' => '2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Residential / postal address')),'col-span' => '2']); ?><?php echo e($employee->address ?: '—'); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Permanent address'),'colSpan' => '2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Permanent address')),'col-span' => '2']); ?><?php echo e($employee->permanentAddress ?: '—'); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
            </dl>
        </div>

        
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading"><?php echo e(__('Family Tree')); ?></h3>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee,'section' => 'family_tree','alwaysShow' => true,'showServiceRecords' => false]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee),'section' => 'family_tree','always-show' => true,'show-service-records' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
        </div>

        
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading"><?php echo e(__('Employment information')); ?></h3>
            <dl class="<?php echo e($fieldGrid); ?> mb-4">
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('NAVTTC role'),'value' => $roleLabel]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('NAVTTC role')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($roleLabel)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Designation'),'value' => $positionLabel]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Designation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($positionLabel)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Employee type'),'value' => $employee->employeeType?->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Employee type')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->employeeType?->name)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Joining date')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Joining date'))]); ?>
                    <?php echo e($employee->joiningDate?->format('M j, Y') ?? '—'); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Employment ends in')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Employment ends in'))]); ?>
                    <!--[if BLOCK]><![endif]--><?php if(filled($employmentEndsBadgeClasses)): ?>
                        <span class="<?php echo e($employmentEndsBadgeClasses); ?>"><?php echo e($employmentEndsIn); ?></span>
                    <?php else: ?>
                        <?php echo e($employmentEndsIn); ?>

                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Duration (remaining)'),'value' => $employeeTypeDuration]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Duration (remaining)')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employeeTypeDuration)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('End date')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('End date'))]); ?><?php echo e($employeeTypeEndDate); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
            </dl>
            <!--[if BLOCK]><![endif]--><?php if(filled($placementPath)): ?>
                <dl class="<?php echo e($fieldGrid); ?> mb-4">
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Organogram path'),'colSpan' => '2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Organogram path')),'col-span' => '2']); ?><?php echo e($placementPath); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                </dl>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            <!--[if BLOCK]><![endif]--><?php if(count($placementSteps) > 0): ?>
                <ol class="hrms-employee-org-steps list-none ps-0 mb-0 max-w-3xl">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $placementSteps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="hrms-employee-org-steps__item">
                            <span class="hrms-employee-org-steps__label"><?php echo e($step['label']); ?></span>
                            <span class="hrms-employee-org-steps__value"><?php echo e($step['name']); ?></span>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </ol>
            <?php elseif(! filled($placementPath)): ?>
                <p class="text-sm text-slate-500 mb-0"><?php echo e(__('No organogram placement recorded.')); ?></p>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>

        
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading"><?php echo e(__('Service history')); ?></h3>
            <?php if (isset($component)) { $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.employee-record-history-tables','data' => ['employee' => $employee]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.employee-record-history-tables'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['employee' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $attributes = $__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__attributesOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8)): ?>
<?php $component = $__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8; ?>
<?php unset($__componentOriginaled55ea718e3a177ca78dbf9c01f2d2e8); ?>
<?php endif; ?>
            <?php
                $historyEmptyUnified = $employee->serviceRecords->isEmpty()
                    && $employee->disciplinaryActions->isEmpty()
                    && $employee->transfers->isEmpty()
                    && $employee->appointmentPeriods->isEmpty()
                    && $employee->deputations->isEmpty()
                    && $employee->houseRequisitions->isEmpty()
                    && $employee->medicalReimbursements->isEmpty()
                    && $employee->postings->isEmpty();
            ?>
            <!--[if BLOCK]><![endif]--><?php if($historyEmptyUnified): ?>
                <p class="text-sm text-slate-500 mb-0"><?php echo e(__('No service records recorded yet.')); ?></p>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>

        
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading"><?php echo e(__('Education')); ?></h3>
            <?php
                $educationRowsUnified = $employee->relationLoaded('educations')
                    ? $employee->educations
                    : $employee->educations()->with('qualification')->get();
            ?>
            <!--[if BLOCK]><![endif]--><?php if($educationRowsUnified->isNotEmpty()): ?>
                <div class="space-y-3">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $educationRowsUnified; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $education): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                            <dl class="<?php echo e($fieldGrid); ?>">
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Highest Qualification'),'value' => $education->qualification?->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Highest Qualification')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($education->qualification?->name)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Name of Degree'),'value' => $education->degreeName]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name of Degree')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($education->degreeName)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Specialization'),'value' => $education->specialization]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Specialization')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($education->specialization)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Technical Qualification / Courses'),'value' => $education->technicalQualification,'colSpan' => '2']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Technical Qualification / Courses')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($education->technicalQualification),'col-span' => '2']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                            </dl>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php else: ?>
                <dl class="<?php echo e($fieldGrid); ?>">
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Highest Qualification'),'value' => $employee->hrQualification?->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Highest Qualification')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->hrQualification?->name)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Name of Degree'),'value' => $employee->degreeName]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name of Degree')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->degreeName)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Specialization'),'value' => $employee->specialization]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Specialization')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->specialization)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Technical Qualification / Courses'),'value' => $employee->technicalQualification]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Technical Qualification / Courses')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($employee->technicalQualification)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                </dl>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>

        
        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-b border-slate-100">
            <h3 class="hrms-employee-details-unified__heading"><?php echo e(__('Documents')); ?></h3>
            <!--[if BLOCK]><![endif]--><?php if($employee->documents->isNotEmpty()): ?>
                <div class="space-y-3">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $employee->documents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $doc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            $downloadUrl = filled($doc->filePath) ? route('file.download', ['path' => $doc->filePath]) : null;
                        ?>
                        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                            <dl class="<?php echo e($fieldGrid); ?>">
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Document type'),'value' => $doc->documentType]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Document type')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($doc->documentType)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('File name'),'value' => $doc->fileName]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('File name')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($doc->fileName)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Uploaded'),'value' => $doc->createdAt?->format('d-m-Y')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Uploaded')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($doc->createdAt?->format('d-m-Y'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                            </dl>
                            <!--[if BLOCK]><![endif]--><?php if($downloadUrl): ?>
                                <div class="mt-3 flex items-center gap-2 flex-wrap">
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave"
                                        onclick="window.openMediaPreview && window.openMediaPreview(<?php echo \Illuminate\Support\Js::from($doc->fileName)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($doc->filePath)->toHtml() ?>)"
                                    >
                                        <i class="ri-eye-line me-1"></i><?php echo e(__('View')); ?>

                                    </button>
                                    <a href="<?php echo e($downloadUrl); ?>" class="ti-btn ti-btn-sm ti-btn-primary btn-wave">
                                        <i class="ri-download-2-line me-1"></i><?php echo e(__('Download')); ?>

                                    </a>
                                </div>
                            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php else: ?>
                <p class="text-sm text-slate-500 mb-0"><?php echo e(__('No documents uploaded.')); ?></p>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>

        <div class="hrms-employee-details-unified__section px-4 py-4 md:px-6 md:py-5 border-t border-slate-100">
            <h3 class="hrms-employee-details-unified__heading"><?php echo e(__('Trainings')); ?></h3>
            <!--[if BLOCK]><![endif]--><?php if($employee->trainings->isNotEmpty()): ?>
                <div class="space-y-3">
                    <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $employee->trainings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $training): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                            <dl class="<?php echo e($fieldGrid); ?>">
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Title'),'value' => $training->title]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Title')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->title)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Local / Foreign'),'value' => $training->locationTypeLabel()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Local / Foreign')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->locationTypeLabel())]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Organized by'),'value' => $training->organizedBy]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Organized by')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->organizedBy)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Country / City'),'value' => $training->countryCity]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Country / City')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->countryCity)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('From'),'value' => $training->dateFrom?->format('d-m-Y')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('From')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->dateFrom?->format('d-m-Y'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('To'),'value' => $training->dateTo?->format('d-m-Y')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('To')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($training->dateTo?->format('d-m-Y'))]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $attributes = $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__attributesOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc)): ?>
<?php $component = $__componentOriginale82378e95da07d532d0d6ceb0f2177bc; ?>
<?php unset($__componentOriginale82378e95da07d532d0d6ceb0f2177bc); ?>
<?php endif; ?>
                            </dl>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php else: ?>
                <p class="text-sm text-slate-500 mb-0"><?php echo e(__('No trainings recorded.')); ?></p>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/employee-details-sections.blade.php ENDPATH**/ ?>