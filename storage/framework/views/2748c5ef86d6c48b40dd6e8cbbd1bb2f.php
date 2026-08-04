<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'employee',
    'showServiceRecords' => true,
    'showHrActions' => true,
    /** When set, only render that module: posting|service_records|family_tree|extension|transfer|death_case|disciplinary|deputation|house_requisition|medical_reimbursement */
    'section' => null,
    'alwaysShow' => false,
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
    'showServiceRecords' => true,
    'showHrActions' => true,
    /** When set, only render that module: posting|service_records|family_tree|extension|transfer|death_case|disciplinary|deputation|house_requisition|medical_reimbursement */
    'section' => null,
    'alwaysShow' => false,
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
    use App\Models\HrmsEmployeeTransfer;
    use App\Support\HrmsDeathCaseOptions;
    use App\Support\HrmsDisciplinaryPenalties;
    use App\Support\HrmsHouseRequisitionOptions;
    use App\Support\HrmsMedicalReimbursementOptions;
    use App\Support\HrmsOfficeScope;

    $serviceRecords = $employee->relationLoaded('serviceRecords')
        ? $employee->serviceRecords
        : $employee->serviceRecords()->get();
    $disciplinary = $employee->relationLoaded('disciplinaryActions')
        ? $employee->disciplinaryActions
        : $employee->disciplinaryActions()->get();
    $houseRequisitions = $employee->relationLoaded('houseRequisitions')
        ? $employee->houseRequisitions
        : $employee->houseRequisitions()->get();
    $medicalReimbursements = $employee->relationLoaded('medicalReimbursements')
        ? $employee->medicalReimbursements
        : $employee->medicalReimbursements()->get();
    $transfers = $employee->relationLoaded('transfers')
        ? $employee->transfers
        : $employee->transfers()->with(HrmsEmployeeTransfer::relationNames())->get();
    $appointmentPeriods = $employee->relationLoaded('appointmentPeriods')
        ? $employee->appointmentPeriods
        : $employee->appointmentPeriods()->with('employeeType')->get();
    $deputations = $employee->relationLoaded('deputations')
        ? $employee->deputations
        : $employee->deputations()->with('deputationAgainstDesignation')->get();
    $postings = $employee->relationLoaded('postings')
        ? $employee->postings
        : $employee->postings()->get();
    $deathCases = $employee->relationLoaded('deathCases')
        ? $employee->deathCases
        : $employee->deathCases()->get();
    $familyMembers = $employee->relationLoaded('familyMembers')
        ? $employee->familyMembers
        : $employee->familyMembers()->get();
    $formatDate = fn ($date) => $date?->format('d-m-Y') ?? '—';
    $cardClass = 'rounded-lg border border-slate-200 bg-white p-4 shadow-sm';
    $gridClass = 'hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-3';
    $empty = fn (string $message) => '<p class="text-sm text-slate-500 mb-0">'.e($message).'</p>';
    $show = fn (?string $key): bool => $section === null || $section === $key;
    $isSectionMode = filled($section);
?>

<!--[if BLOCK]><![endif]--><?php if($show('family_tree') && ($familyMembers->isNotEmpty() || ($alwaysShow && $section === 'family_tree'))): ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h4 class="text-sm font-semibold text-slate-800 mb-3"><?php echo e(__('Family Tree')); ?></h4>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($familyMembers->isNotEmpty()): ?>
            <div class="<?php echo e($cardClass); ?> overflow-x-auto">
                <table class="w-full text-sm mb-0">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">
                            <th class="py-2 pe-4 font-semibold"><?php echo e(__('Name')); ?></th>
                            <th class="py-2 pe-4 font-semibold"><?php echo e(__('Date of Birth')); ?></th>
                            <th class="py-2 pe-4 font-semibold"><?php echo e(__('Gender')); ?></th>
                            <th class="py-2 font-semibold"><?php echo e(__('Relationship')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $familyMembers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr
                                wire:key="view-family-<?php echo e($row->getKey()); ?>"
                                class="<?php echo \Illuminate\Support\Arr::toCssClasses(['border-b border-slate-100' => ! $loop->last]); ?>"
                            >
                                <td class="py-3 pe-4 text-slate-800 font-medium align-top"><?php echo e($row->name ?: '—'); ?></td>
                                <td class="py-3 pe-4 text-slate-700 align-top"><?php echo e($formatDate($row->dateOfBirth)); ?></td>
                                <td class="py-3 pe-4 text-slate-700 align-top"><?php echo e(\App\Models\HrmsEmployeeFamilyMember::genderLabel($row->gender)); ?></td>
                                <td class="py-3 text-slate-700 align-top"><?php echo e(\App\Models\HrmsEmployeeFamilyMember::relationshipLabel($row->relationship)); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
                    </tbody>
                </table>
            </div>
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No family members recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('service_records') && $showServiceRecords && ($serviceRecords->isNotEmpty() || ($alwaysShow && ($section === 'service_records' || $section === null)))): ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h4 class="text-sm font-semibold text-slate-800 mb-3"><?php echo e(__('Service records')); ?></h4>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($serviceRecords->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $serviceRecords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-service-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Designation'),'value' => $row->sanctionedDesignation]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Designation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->sanctionedDesignation)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Working as'),'value' => $row->workingAsDesignation]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Working as')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->workingAsDesignation)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('From'),'value' => $formatDate($row->dateFrom)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('From')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->dateFrom))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('To'),'value' => $row->dateTo ? $formatDate($row->dateTo) : __('Present')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('To')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->dateTo ? $formatDate($row->dateTo) : __('Present'))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Current posting'),'value' => $row->isCurrent ? __('Yes') : __('No')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Current posting')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->isCurrent ? __('Yes') : __('No'))]); ?>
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
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No service records recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('posting') && $showHrActions && ($postings->isNotEmpty() || ($alwaysShow && ($section === 'posting' || $section === null)))): ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h4 class="text-sm font-semibold text-slate-800 mb-3"><?php echo e(__('Postings')); ?></h4>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($postings->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $postings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-posting-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Designation'),'value' => $row->sanctionedDesignation ?: $row->workingAsDesignation]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Designation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->sanctionedDesignation ?: $row->workingAsDesignation)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Office type / place of posting'),'value' => HrmsOfficeScope::label($row->officeScope)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Office type / place of posting')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsOfficeScope::label($row->officeScope))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Period from'),'value' => $formatDate($row->dateFrom)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Period from')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->dateFrom))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Period to'),'value' => $row->dateTo ? $formatDate($row->dateTo) : '—']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Period to')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->dateTo ? $formatDate($row->dateTo) : '—')]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Duration'),'value' => $row->duration]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Duration')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->duration)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Current'),'value' => $row->isCurrent ? __('Yes') : __('No')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Current')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->isCurrent ? __('Yes') : __('No'))]); ?>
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
                            <!--[if BLOCK]><![endif]--><?php if(filled($row->remarks)): ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Remarks'),'value' => $row->remarks,'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Remarks')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->remarks),'colSpan' => 'full']); ?>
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
                        </dl>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
            </div>
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No posting records recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($showHrActions && ! $isSectionMode && ($disciplinary->isNotEmpty() || $houseRequisitions->isNotEmpty() || $medicalReimbursements->isNotEmpty() || $transfers->isNotEmpty() || $appointmentPeriods->isNotEmpty() || $deputations->isNotEmpty() || $deathCases->isNotEmpty())): ?>
    <div class="mb-2">
        <h4 class="text-sm font-semibold text-slate-800 mb-3"><?php echo e(__('HR actions history')); ?></h4>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('disciplinary') && $showHrActions && ($disciplinary->isNotEmpty() || ($alwaysShow && ($section === 'disciplinary' || $section === null)))): ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2"><?php echo e(__('Disciplinary proceedings')); ?></h5>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($disciplinary->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $disciplinary; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-disciplinary-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Type of penalty'),'value' => HrmsDisciplinaryPenalties::typeLabel(in_array($row->severity, ['major', 'minor'], true) ? $row->severity : null)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Type of penalty')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsDisciplinaryPenalties::typeLabel(in_array($row->severity, ['major', 'minor'], true) ? $row->severity : null))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Penalty'),'value' => HrmsDisciplinaryPenalties::penaltyLabel($row->actionType)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Penalty')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsDisciplinaryPenalties::penaltyLabel($row->actionType))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Date of penalty'),'value' => $formatDate($row->actionDate)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Date of penalty')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->actionDate))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Authority'),'value' => $row->authority]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Authority')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->authority)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Remarks'),'value' => $row->remarks,'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Remarks')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->remarks),'colSpan' => 'full']); ?>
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
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No disciplinary proceedings recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('house_requisition') && $showHrActions && ($houseRequisitions->isNotEmpty() || ($alwaysShow && ($section === 'house_requisition' || $section === null)))): ?>
    <?php
        $houseBudget = \App\Support\HrmsFyBudgetService::houseSnapshot();
    ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2"><?php echo e(__('House requisitions')); ?></h5>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

        <div class="mb-3 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-3">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
                <h6 class="text-xs font-semibold text-slate-700 uppercase tracking-wide mb-0"><?php echo e(__('Budget information')); ?></h6>
                <p class="text-xs text-slate-500 mb-0">
                    <?php echo e($houseBudget['fyLabel']); ?>

                    (<?php echo e($houseBudget['fyStart']); ?> – <?php echo e($houseBudget['fyEnd']); ?>)
                </p>
            </div>
            <dl class="<?php echo e($gridClass); ?>">
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Budget allocated for the FY'),'value' => \App\Support\HrmsBudgetCalculator::formatAmount($houseBudget['budgetAllocatedRaw'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Budget allocated for the FY')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsBudgetCalculator::formatAmount($houseBudget['budgetAllocatedRaw']))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Reappropriation'),'value' => \App\Support\HrmsBudgetCalculator::formatAmount($houseBudget['reappropriationRaw'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Reappropriation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsBudgetCalculator::formatAmount($houseBudget['reappropriationRaw']))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Expenditure'),'value' => \App\Support\HrmsBudgetCalculator::formatAmount($houseBudget['expenditureRaw'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Expenditure')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsBudgetCalculator::formatAmount($houseBudget['expenditureRaw']))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Balance'),'value' => \App\Support\HrmsBudgetCalculator::formatAmount($houseBudget['balanceRaw'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Balance')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsBudgetCalculator::formatAmount($houseBudget['balanceRaw']))]); ?>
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
            <p class="text-xs text-slate-500 mt-2 mb-0">
                <?php echo e(__(':count requisition(s) recorded in this financial year.', ['count' => $houseBudget['claimCount']])); ?>

            </p>
        </div>

        <!--[if BLOCK]><![endif]--><?php if($houseRequisitions->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $houseRequisitions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-house-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Name of employee'),'value' => $row->nameOfEmployee]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name of employee')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->nameOfEmployee)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Designation'),'value' => $row->designation]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Designation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->designation)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Pay scale grade'),'value' => $row->payScaleGrade]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Pay scale grade')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->payScaleGrade)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Employment type'),'value' => $row->employmentType]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Employment type')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->employmentType)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Remaining period'),'value' => $row->remainingPeriodOfDeputationService]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Remaining period')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->remainingPeriodOfDeputationService)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Type of accommodation'),'value' => HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Type of accommodation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation))]); ?>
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
                            <!--[if BLOCK]><![endif]--><?php if($row->typeOfAccommodation === HrmsHouseRequisitionOptions::ACCOMMODATION_GOVT): ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Accommodation allotted by'),'value' => HrmsHouseRequisitionOptions::allottedByOptions()[$row->accommodationAllottedBy] ?? $row->accommodationAllottedBy]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Accommodation allotted by')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsHouseRequisitionOptions::allottedByOptions()[$row->accommodationAllottedBy] ?? $row->accommodationAllottedBy)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Allotted accommodation address'),'value' => $row->allottedAccommodationAddress,'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Allotted accommodation address')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->allottedAccommodationAddress),'colSpan' => 'full']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Standard rent rate per month'),'value' => $row->standardRentRatePerMonth]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Standard rent rate per month')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->standardRentRatePerMonth)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Paid from'),'value' => $formatDate($row->paidFromDate)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Paid from')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->paidFromDate))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Paid to'),'value' => $formatDate($row->paidToDate)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Paid to')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->paidToDate))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Standard rent paid period'),'value' => $row->standardRentPaidPeriod]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Standard rent paid period')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->standardRentPaidPeriod)]); ?>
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
                            <?php else: ?>
                                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Hiring type'),'value' => HrmsHouseRequisitionOptions::hiringTypeOptions()[$row->hiringType] ?? $row->hiringType]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Hiring type')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsHouseRequisitionOptions::hiringTypeOptions()[$row->hiringType] ?? $row->hiringType)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Name of owner'),'value' => $row->nameOfOwner]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name of owner')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->nameOfOwner)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Hired house address'),'value' => $row->hiredHouseAddress,'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Hired house address')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->hiredHouseAddress),'colSpan' => 'full']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Lease period (years)'),'value' => $row->periodOfLeaseAgreementYears]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Lease period (years)')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->periodOfLeaseAgreementYears)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Lease start date'),'value' => $formatDate($row->startDateOfLeaseAgreement)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Lease start date')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->startDateOfLeaseAgreement))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Lease end date'),'value' => $formatDate($row->endDateOfLeaseAgreement)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Lease end date')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->endDateOfLeaseAgreement))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Hiring rate'),'value' => $row->hiringRate]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Hiring rate')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->hiringRate)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Hiring paid from'),'value' => $formatDate($row->hiringPaidFromDate)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Hiring paid from')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->hiringPaidFromDate))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Hiring paid to'),'value' => $formatDate($row->hiringPaidToDate)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Hiring paid to')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->hiringPaidToDate))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Amount paid for the period'),'value' => $row->amountPaidForThePeriod]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Amount paid for the period')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->amountPaidForThePeriod)]); ?>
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
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Recorded'),'value' => $formatDate($row->createdAt)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Recorded')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->createdAt))]); ?>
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
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No house requisitions recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('medical_reimbursement') && $showHrActions && ($medicalReimbursements->isNotEmpty() || ($alwaysShow && ($section === 'medical_reimbursement' || $section === null)))): ?>
    <?php
        $medicalBudget = \App\Support\HrmsFyBudgetService::medicalSnapshot();
    ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2"><?php echo e(__('Medical reimbursements')); ?></h5>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

        <div class="mb-3 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-3">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
                <h6 class="text-xs font-semibold text-slate-700 uppercase tracking-wide mb-0"><?php echo e(__('Budget information')); ?></h6>
                <p class="text-xs text-slate-500 mb-0">
                    <?php echo e($medicalBudget['fyLabel']); ?>

                    (<?php echo e($medicalBudget['fyStart']); ?> – <?php echo e($medicalBudget['fyEnd']); ?>)
                </p>
            </div>
            <dl class="<?php echo e($gridClass); ?>">
                <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Budget allocated for the FY'),'value' => \App\Support\HrmsBudgetCalculator::formatAmount($medicalBudget['budgetAllocatedRaw'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Budget allocated for the FY')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsBudgetCalculator::formatAmount($medicalBudget['budgetAllocatedRaw']))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Reappropriation'),'value' => \App\Support\HrmsBudgetCalculator::formatAmount($medicalBudget['reappropriationRaw'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Reappropriation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsBudgetCalculator::formatAmount($medicalBudget['reappropriationRaw']))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Expenditure'),'value' => \App\Support\HrmsBudgetCalculator::formatAmount($medicalBudget['expenditureRaw'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Expenditure')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsBudgetCalculator::formatAmount($medicalBudget['expenditureRaw']))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Balance'),'value' => \App\Support\HrmsBudgetCalculator::formatAmount($medicalBudget['balanceRaw'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Balance')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(\App\Support\HrmsBudgetCalculator::formatAmount($medicalBudget['balanceRaw']))]); ?>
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
            <p class="text-xs text-slate-500 mt-2 mb-0">
                <?php echo e(__(':count reimbursement(s) recorded in this financial year.', ['count' => $medicalBudget['claimCount']])); ?>

            </p>
        </div>

        <!--[if BLOCK]><![endif]--><?php if($medicalReimbursements->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $medicalReimbursements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-medical-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Name of employee'),'value' => $row->nameOfEmployee]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Name of employee')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->nameOfEmployee)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Designation'),'value' => $row->designation]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Designation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->designation)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Pay scale grade'),'value' => $row->payScaleGrade]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Pay scale grade')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->payScaleGrade)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Employment type'),'value' => $row->employmentType]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Employment type')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->employmentType)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Reimbursement amount'),'value' => number_format((float) $row->reimbursementAmount, 2)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Reimbursement amount')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format((float) $row->reimbursementAmount, 2))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Date of sanction'),'value' => $formatDate($row->dateOfSanction)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Date of sanction')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->dateOfSanction))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Nature of treatment'),'value' => HrmsMedicalReimbursementOptions::natureLabel($row->natureOfTreatment)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Nature of treatment')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsMedicalReimbursementOptions::natureLabel($row->natureOfTreatment))]); ?>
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
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No medical reimbursements recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('transfer') && $showHrActions && ($transfers->isNotEmpty() || ($alwaysShow && ($section === 'transfer' || $section === null)))): ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2"><?php echo e(__('Transfers')); ?></h5>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($transfers->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $transfers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-transfer-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('From placement'),'value' => $row->fromPlacementSummary(),'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('From placement')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->fromPlacementSummary()),'colSpan' => 'full']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('To placement'),'value' => $row->toPlacementSummary(),'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('To placement')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->toPlacementSummary()),'colSpan' => 'full']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Effective date'),'value' => $formatDate($row->effectiveDate)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Effective date')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->effectiveDate))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Order number'),'value' => $row->orderNumber]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Order number')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->orderNumber)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Order date'),'value' => $formatDate($row->orderDate)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Order date')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->orderDate))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Status'),'value' => ucfirst((string) $row->status)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Status')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(ucfirst((string) $row->status))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Reason'),'value' => $row->reason,'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Reason')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->reason),'colSpan' => 'full']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Remarks'),'value' => $row->remarks,'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Remarks')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->remarks),'colSpan' => 'full']); ?>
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
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No transfers recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('extension') && $showHrActions && ($appointmentPeriods->isNotEmpty() || ($alwaysShow && ($section === 'extension' || $section === null)))): ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2"><?php echo e(__('Appointment periods / extensions')); ?></h5>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($appointmentPeriods->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $appointmentPeriods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-appointment-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Employment type'),'value' => $row->employeeTypeLabel()]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Employment type')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->employeeTypeLabel())]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Details'),'value' => $row->positionAtDeparture]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Details')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->positionAtDeparture)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Period from'),'value' => $formatDate($row->periodFrom)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Period from')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->periodFrom))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Period to'),'value' => $formatDate($row->periodTo)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Period to')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->periodTo))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Extension from'),'value' => $row->extensionFrom ? $formatDate($row->extensionFrom) : null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Extension from')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->extensionFrom ? $formatDate($row->extensionFrom) : null)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Extension to'),'value' => $row->extensionTo ? $formatDate($row->extensionTo) : null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Extension to')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->extensionTo ? $formatDate($row->extensionTo) : null)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Status'),'value' => ucfirst((string) $row->status)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Status')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(ucfirst((string) $row->status))]); ?>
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
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No extensions recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('deputation') && $showHrActions && ($deputations->isNotEmpty() || ($alwaysShow && ($section === 'deputation' || $section === null)))): ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2"><?php echo e(__('Deputations')); ?></h5>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($deputations->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $deputations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-deputation-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Parent office'),'value' => $row->parentOffice]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Parent office')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->parentOffice)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Designation in parent office'),'value' => $row->parentOfficeDesignation]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Designation in parent office')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->parentOfficeDesignation)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Pay scale in parent office'),'value' => $row->parentOfficePayScale]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Pay scale in parent office')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->parentOfficePayScale)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Deputation against the post of'),'value' => $row->deputationAgainstDesignation?->name]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Deputation against the post of')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->deputationAgainstDesignation?->name)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Pay scale in NAVTTC'),'value' => $row->payScaleInNavttc]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Pay scale in NAVTTC')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->payScaleInNavttc)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Initial deputation period (years)'),'value' => $row->initialDeputationPeriodYears]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Initial deputation period (years)')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->initialDeputationPeriodYears)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Date of joining in NAVTTC'),'value' => $formatDate($row->dateOfJoiningInNavttc)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Date of joining in NAVTTC')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->dateOfJoiningInNavttc))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Completion date'),'value' => $formatDate($row->dateOfCompletionOfDeputation)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Completion date')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->dateOfCompletionOfDeputation))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Expiry date'),'value' => $formatDate($row->dateOfExpiryOfDeputation)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Expiry date')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->dateOfExpiryOfDeputation))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Status'),'value' => ucfirst((string) $row->status)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Status')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(ucfirst((string) $row->status))]); ?>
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
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No deputations recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($show('death_case') && $showHrActions && ($deathCases->isNotEmpty() || ($alwaysShow && ($section === 'death_case' || $section === null)))): ?>
    <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['mb-5' => ! $isSectionMode]); ?>">
        <!--[if BLOCK]><![endif]--><?php if (! ($isSectionMode)): ?>
            <h5 class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2"><?php echo e(__('Death cases')); ?></h5>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        <!--[if BLOCK]><![endif]--><?php if($deathCases->isNotEmpty()): ?>
            <div class="space-y-3">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $deathCases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="<?php echo e($cardClass); ?>" wire:key="view-death-<?php echo e($row->getKey()); ?>">
                        <dl class="<?php echo e($gridClass); ?>">
                            <?php if (isset($component)) { $__componentOriginale82378e95da07d532d0d6ceb0f2177bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale82378e95da07d532d0d6ceb0f2177bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Date of death'),'value' => $formatDate($row->dateOfDeath)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Date of death')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->dateOfDeath))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Place of death'),'value' => $row->placeOfDeath]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Place of death')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->placeOfDeath)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Cause of death'),'value' => HrmsDeathCaseOptions::causeLabel($row->causeOfDeath)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Cause of death')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsDeathCaseOptions::causeLabel($row->causeOfDeath))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Death certificate no.'),'value' => $row->deathCertificateNo]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Death certificate no.')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->deathCertificateNo)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Intimation date'),'value' => $formatDate($row->intimationDate)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Intimation date')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($formatDate($row->intimationDate))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Next of kin'),'value' => $row->nextOfKinName]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Next of kin')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->nextOfKinName)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Relation'),'value' => HrmsDeathCaseOptions::relationLabel($row->nextOfKinRelation)]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Relation')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(HrmsDeathCaseOptions::relationLabel($row->nextOfKinRelation))]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Contact'),'value' => $row->nextOfKinContact]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Contact')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->nextOfKinContact)]); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.detail-field','data' => ['label' => __('Remarks'),'value' => $row->remarks,'colSpan' => 'full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.detail-field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Remarks')),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->remarks),'colSpan' => 'full']); ?>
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
        <?php elseif($alwaysShow): ?>
            <?php echo $empty(__('No death case records recorded yet.')); ?>

        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/employee-record-history-tables.blade.php ENDPATH**/ ?>