<div class="<?php echo \Illuminate\Support\Arr::toCssClasses(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-report-page'], $this->getPageClasses())); ?>">
    <?php echo $__env->make('filament.pages.hrms-reports.common-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <?php echo $__env->make('filament.pages.hrms-reports.partials.header', ['reportTitle' => __('Employee Analytics')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible mb-6">
                <?php echo $__env->make('filament.pages.hrms-reports.partials.employee-analytics-filters', [
                    'officeTypeOptions' => $officeTypeOptions,
                    'orgRegionalOfficeOptions' => $orgRegionalOfficeOptions,
                    'orgSubOfficeOptions' => $orgSubOfficeOptions,
                    'orgWingOptions' => $orgWingOptions,
                    'orgSectionOptions' => $orgSectionOptions,
                    'orgSubSection1Options' => $orgSubSection1Options,
                    'orgSubSection2Options' => $orgSubSection2Options,
                    'designationOptions' => $designationOptions,
                    'bpsBandOptions' => $bpsBandOptions,
                    'appointmentModeOptions' => $appointmentModeOptions,
                    'qualificationOptions' => $qualificationOptions,
                    'statusCheckboxOptions' => $statusCheckboxOptions,
                    'inactiveReasonCheckboxOptions' => $inactiveReasonCheckboxOptions,
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            <!--[if BLOCK]><![endif]--><?php if($this->showExportColumns): ?>
                <?php echo $__env->make('filament.pages.hrms-reports.partials.employee-analytics-export-fields', [
                    'exportColumnCatalog' => $exportColumnCatalog,
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->

            <!--[if BLOCK]><![endif]--><?php if($this->filtersApplied): ?>
                <div class="grid grid-cols-12 gap-6">
                    <?php echo $__env->make('filament.pages.hrms-reports.partials.employee-analytics-list', [
                        'exportColumnCatalog' => $exportColumnCatalog,
                    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>
    </div>

    <?php echo $__env->make('filament.resources.hrms.partials.livewire-page-tail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/pages/hrms-reports/workforce-analytics.blade.php ENDPATH**/ ?>