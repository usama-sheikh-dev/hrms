<?php
    use App\Support\HrmsReportCatalog;
?>

<div class="<?php echo \Illuminate\Support\Arr::toCssClasses(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses())); ?>">
    <?php echo $__env->make('filament.pages.hrms-reports.common-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item">
                            <a href="<?php echo e(\App\Filament\Resources\Dashboard\Pages\Dashboard::getUrl()); ?>"><?php echo e(__('Dashboard')); ?></a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo e(__('Reports')); ?></li>
                    </ol>
                </nav>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 pb-2">
                <!--[if BLOCK]><![endif]--><?php $__currentLoopData = HrmsReportCatalog::cards(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="min-w-0">
                        <a href="<?php echo e($card['pageClass']::getUrl()); ?>" class="hrms-report-card-link h-full">
                            <div class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                                'hrms-reports-index-card hrms-reports-index-card--'.$card['variant'],
                                'box bg-white',
                            ]); ?>">
                                <div class="hrms-reports-index-card__body">
                                    <div class="flex items-start gap-3 mb-1">
                                        <div class="hrms-reports-index-card__icon">
                                            <i class="<?php echo e($card['icon']); ?>"></i>
                                        </div>
                                        <div class="min-w-0 flex-grow-1">
                                            <h2 class="text-[1.05rem] font-semibold tracking-tight leading-snug mb-1 text-slate-800"><?php echo e(__($card['title'])); ?></h2>
                                            <p class="text-[0.8125rem] leading-relaxed text-textmuted m-0 line-clamp-2"><?php echo e(__($card['description'])); ?></p>
                                        </div>
                                    </div>
                                    <div class="hrms-reports-index-card__cta border-t border-slate-100">
                                        <span><?php echo e(__('Open report')); ?></span>
                                        <i class="ti ti-arrow-right"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><!--[if ENDBLOCK]><![endif]-->
            </div>
        </div>
    </div>

    <?php echo $__env->make('filament.resources.hrms.partials.livewire-page-tail', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/pages/hrms-reports/index.blade.php ENDPATH**/ ?>