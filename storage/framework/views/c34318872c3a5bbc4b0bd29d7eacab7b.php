
<div>
    <?php
        $user = auth()->user();
        $showLegacyHrmsDashboard = request()->has('v1');
    ?>

    <!--[if BLOCK]><![endif]--><?php if($user && \App\Support\Hrms::isEssOnlyUser($user)): ?>
        <?php echo $__env->make('filament.resources.dashboard.hrms-ess-dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php elseif($user && \App\Support\Hrms::can($user)): ?>
        <!--[if BLOCK]><![endif]--><?php if($showLegacyHrmsDashboard): ?>
            <?php echo $__env->make('filament.resources.dashboard.hrms-home-v1', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php else: ?>
            <?php echo $__env->make('filament.resources.dashboard.hrms-home-v2', [
                'dashboardData' => $this->dashboardData,
                'keyMetrics' => $this->keyMetrics,
                'registrationGeoData' => $this->registrationGeoData,
            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    <?php else: ?>
        <?php echo $__env->make('filament.resources.dashboard.admin-home', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/resources/dashboard/dashboard-switcher.blade.php ENDPATH**/ ?>