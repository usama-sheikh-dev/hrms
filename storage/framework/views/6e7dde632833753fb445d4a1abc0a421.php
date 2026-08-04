

<?php $__env->startSection('styles'); ?>
  

<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>

<?php $__env->startSection('error-body'); ?>
<body>
<?php $__env->stopSection(); ?>
        <div class="page error-bg">
            <!-- Start::error-page -->
            <div class="error-page">
                <div class="container">
                    <div class="my-auto">
                        <div class="grid grid-cols-11 items-center justify-center h-full">
                        <div class="xl:col-span-2 lg:col-span-2 md:col-span-1 col-span-12"></div>
                        <div class="xl:col-span-7 lg:col-span-7 md:col-span-9 col-span-12 px-2">
                                <p class="error-text mb-4">500</p>
                                <p class="text-[1.5rem] font-normal mb-2">Something went wrong!</p>
                                <p class="text-[15px] mb-[3rem] text-textmuted dark:text-textmuted/50">We’re experiencing a temporary system issue. Please try again later.</p>
                                <a href="<?php echo e(url('/')); ?>" class="ti-btn ti-btn-primary"><i class="ri-arrow-left-line align-middle me-1 inline-block"></i> BACK TO HOME PAGE</a>
                            </div>
                        <div class="xl:col-span-2 lg:col-span-2 md:col-span-1 col-span-12"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?><?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.custom-master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/errors/500.blade.php ENDPATH**/ ?>