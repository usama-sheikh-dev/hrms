<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'officeTypeOptions' => [],
    'orgRegionalOfficeOptions' => [],
    'orgSubOfficeOptions' => [],
    'orgWingOptions' => [],
    'orgSectionOptions' => [],
    'orgSubSection1Options' => [],
    'orgSubSection2Options' => [],
    'designationOptions' => [],
    'bpsBandOptions' => [],
    'appointmentModeOptions' => [],
    'qualificationOptions' => [],
    'statusCheckboxOptions' => [],
    'inactiveReasonCheckboxOptions' => [],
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
    'officeTypeOptions' => [],
    'orgRegionalOfficeOptions' => [],
    'orgSubOfficeOptions' => [],
    'orgWingOptions' => [],
    'orgSectionOptions' => [],
    'orgSubSection1Options' => [],
    'orgSubSection2Options' => [],
    'designationOptions' => [],
    'bpsBandOptions' => [],
    'appointmentModeOptions' => [],
    'qualificationOptions' => [],
    'statusCheckboxOptions' => [],
    'inactiveReasonCheckboxOptions' => [],
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    use App\Models\HrmsInactiveReason;

    $showInactiveReasons = in_array('inactive', $this->statusFilters ?? [], true);
    $inactiveReasonOptions = $inactiveReasonCheckboxOptions !== []
        ? $inactiveReasonCheckboxOptions
        : HrmsInactiveReason::checkboxOptions();

    // Fixed filter order — Inactive reason is rendered separately (avoids Livewire morph reuse).
    $allDropdowns = [
        [
            'label' => __('Regional office'),
            'wireModel' => 'orgRegionalOfficeFilters',
            'options' => $orgRegionalOfficeOptions,
            'placeholder' => __('All regional offices'),
            'searchPlaceholder' => __('Search regional offices...'),
        ],
        [
            'label' => __('Sub office'),
            'wireModel' => 'orgSubOfficeFilters',
            'options' => $orgSubOfficeOptions,
            'placeholder' => __('All sub offices'),
            'searchPlaceholder' => __('Search sub offices...'),
        ],
        [
            'label' => __('Wing / DG'),
            'wireModel' => 'orgWingFilters',
            'options' => $orgWingOptions,
            'placeholder' => __('All wings'),
            'searchPlaceholder' => __('Search wings...'),
        ],
        [
            'label' => __('Section / Director'),
            'wireModel' => 'orgSectionFilters',
            'options' => $orgSectionOptions,
            'placeholder' => __('All sections'),
            'searchPlaceholder' => __('Search sections...'),
        ],
        [
            'label' => __('Deputy Director (DD)'),
            'wireModel' => 'orgSubSection1Filters',
            'options' => $orgSubSection1Options,
            'placeholder' => __('All DD'),
            'searchPlaceholder' => __('Search DD...'),
        ],
        [
            'label' => __('Assistant Director (AD)'),
            'wireModel' => 'orgSubSection2Filters',
            'options' => $orgSubSection2Options,
            'placeholder' => __('All AD'),
            'searchPlaceholder' => __('Search AD...'),
        ],
        [
            'label' => __('Designation'),
            'wireModel' => 'designationFilters',
            'options' => $designationOptions,
            'placeholder' => __('All designations'),
            'searchPlaceholder' => __('Search designations...'),
        ],
        [
            'label' => __('BPS scale'),
            'wireModel' => 'bpsBandFilters',
            'options' => $bpsBandOptions,
            'placeholder' => __('All BPS scales'),
            'searchPlaceholder' => __('Search BPS...'),
        ],
        [
            'label' => __('Employment type'),
            'wireModel' => 'appointmentModeFilters',
            'options' => $appointmentModeOptions,
            'placeholder' => __('All employment types'),
            'searchPlaceholder' => __('Search employment types...'),
        ],
        [
            'label' => __('Status'),
            'wireModel' => 'statusFilters',
            'options' => $statusCheckboxOptions,
            'placeholder' => __('All statuses'),
            'searchPlaceholder' => __('Search status...'),
        ],
        [
            'label' => __('Education'),
            'wireModel' => 'qualificationFilters',
            'options' => $qualificationOptions,
            'placeholder' => __('All education / qualifications'),
            'searchPlaceholder' => __('Search education...'),
        ],
    ];
?>

<div class="hrms-workforce-analytics-filters">
    <?php if (isset($component)) { $__componentOriginaldd3fc12e29dc39a36eaec6512789dabf = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaldd3fc12e29dc39a36eaec6512789dabf = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.list-box-header','data' => ['title' => __('Employee reports'),'layout' => 'stacked-toolbar','class' => 'overflow-visible border-b border-slate-200 pb-0']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.list-box-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Employee reports')),'layout' => 'stacked-toolbar','class' => 'overflow-visible border-b border-slate-200 pb-0']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaldd3fc12e29dc39a36eaec6512789dabf)): ?>
<?php $attributes = $__attributesOriginaldd3fc12e29dc39a36eaec6512789dabf; ?>
<?php unset($__attributesOriginaldd3fc12e29dc39a36eaec6512789dabf); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaldd3fc12e29dc39a36eaec6512789dabf)): ?>
<?php $component = $__componentOriginaldd3fc12e29dc39a36eaec6512789dabf; ?>
<?php unset($__componentOriginaldd3fc12e29dc39a36eaec6512789dabf); ?>
<?php endif; ?>

    <div class="hrms-employee-advanced-search bg-slate-50/70">
        <div class="hrms-employee-advanced-search__body px-4 py-4 md:px-5 md:py-5 space-y-5">
            <div class="hrms-employee-advanced-search__grid">
                <?php if (isset($component)) { $__componentOriginal187210015d451bfd47775db293d0cd95 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal187210015d451bfd47775db293d0cd95 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.list-filter-dropdown','data' => ['options' => array_merge([['id' => '', 'name' => __('All Office Types')]], $officeTypeOptions),'wireModel' => 'officeType','placeholder' => __('All Office Types'),'searchPlaceholder' => __('Search Office Types...'),'label' => __('Office type'),'fullWidth' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.list-filter-dropdown'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(array_merge([['id' => '', 'name' => __('All Office Types')]], $officeTypeOptions)),'wireModel' => 'officeType','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('All Office Types')),'searchPlaceholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Search Office Types...')),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Office type')),'fullWidth' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal187210015d451bfd47775db293d0cd95)): ?>
<?php $attributes = $__attributesOriginal187210015d451bfd47775db293d0cd95; ?>
<?php unset($__attributesOriginal187210015d451bfd47775db293d0cd95); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal187210015d451bfd47775db293d0cd95)): ?>
<?php $component = $__componentOriginal187210015d451bfd47775db293d0cd95; ?>
<?php unset($__componentOriginal187210015d451bfd47775db293d0cd95); ?>
<?php endif; ?>

                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = $allDropdowns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dropdown): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div wire:key="ea-filter-<?php echo e($dropdown['wireModel']); ?>">
                        <?php if (isset($component)) { $__componentOriginal25851d59e3215782beead4a58fe7b79c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal25851d59e3215782beead4a58fe7b79c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.list-filter-multiselect','data' => ['options' => $dropdown['options'],'wireModel' => $dropdown['wireModel'],'placeholder' => $dropdown['placeholder'],'searchPlaceholder' => $dropdown['searchPlaceholder'],'label' => $dropdown['label'],'fullWidth' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.list-filter-multiselect'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($dropdown['options']),'wireModel' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($dropdown['wireModel']),'placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($dropdown['placeholder']),'searchPlaceholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($dropdown['searchPlaceholder']),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($dropdown['label']),'fullWidth' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal25851d59e3215782beead4a58fe7b79c)): ?>
<?php $attributes = $__attributesOriginal25851d59e3215782beead4a58fe7b79c; ?>
<?php unset($__attributesOriginal25851d59e3215782beead4a58fe7b79c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal25851d59e3215782beead4a58fe7b79c)): ?>
<?php $component = $__componentOriginal25851d59e3215782beead4a58fe7b79c; ?>
<?php unset($__componentOriginal25851d59e3215782beead4a58fe7b79c); ?>
<?php endif; ?>
                    </div>

                    <!--[if BLOCK]><![endif]--><?php if($dropdown['wireModel'] === 'statusFilters' && $showInactiveReasons): ?>
                        <div wire:key="ea-filter-inactiveReasonFilters">
                            <?php if (isset($component)) { $__componentOriginal25851d59e3215782beead4a58fe7b79c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal25851d59e3215782beead4a58fe7b79c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.hrms.list-filter-multiselect','data' => ['options' => $inactiveReasonOptions,'wireModel' => 'inactiveReasonFilters','placeholder' => __('All inactive reasons'),'searchPlaceholder' => __('Search inactive reasons...'),'label' => __('Inactive reason'),'fullWidth' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('hrms.list-filter-multiselect'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($inactiveReasonOptions),'wireModel' => 'inactiveReasonFilters','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('All inactive reasons')),'searchPlaceholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Search inactive reasons...')),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Inactive reason')),'fullWidth' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal25851d59e3215782beead4a58fe7b79c)): ?>
<?php $attributes = $__attributesOriginal25851d59e3215782beead4a58fe7b79c; ?>
<?php unset($__attributesOriginal25851d59e3215782beead4a58fe7b79c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal25851d59e3215782beead4a58fe7b79c)): ?>
<?php $component = $__componentOriginal25851d59e3215782beead4a58fe7b79c; ?>
<?php unset($__componentOriginal25851d59e3215782beead4a58fe7b79c); ?>
<?php endif; ?>
                        </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <button
                    type="button"
                    wire:click="resetFilters"
                    wire:loading.attr="disabled"
                    class="ti-btn ti-btn-sm ti-btn-secondary btn-wave hrms-list-filter-action-btn"
                >
                    <i class="ri-refresh-line me-1"></i><?php echo e(__('Clear all')); ?>

                </button>
                <button
                    type="button"
                    wire:click="showFieldsPanel"
                    wire:loading.attr="disabled"
                    class="ti-btn ti-btn-sm ti-btn-primary btn-wave hrms-list-filter-action-btn"
                >
                    <i class="ri-layout-column-line me-1"></i><?php echo e(__('Show fields')); ?>

                </button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/pages/hrms-reports/partials/employee-analytics-filters.blade.php ENDPATH**/ ?>