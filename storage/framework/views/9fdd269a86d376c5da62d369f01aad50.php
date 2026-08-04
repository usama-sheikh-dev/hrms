<!DOCTYPE html>
<html lang="en" dir="ltr" data-nav-layout="vertical" data-vertical-style="overlay" class="light" data-header-styles="light" data-menu-styles="light">

    <head>

        <!-- META DATA -->
		<meta charset="UTF-8">
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="Description" content="<?php echo e(config('app.name', 'HRMS')); ?> — <?php echo e(config('app.tagline', 'Human Resources Management System')); ?>">
        <meta name="Author" content="Spruko Technologies Private Limited">
        <meta name="keywords" content="template admin, dashboard, laravel template, admin panel laravel, admin dashboard template, template dashboard, laravel, laravel vite, admin, laravel framework, tailwind css, laravel dashboard, dashboard admin template, laravel tailwind, tailwind admin template, dashboard tailwind, tailwind dashboard, tailwind dashboard template">

        <!-- TITLE -->
		<title><?php echo e(config('app.name', 'HRMS')); ?></title>

        <!-- FAVICON -->
        <link rel="icon" href="<?php echo e(asset('images/navttcfavicon.png')); ?>" type="image/png">

        <!-- ICONS CSS -->
        <link href="<?php echo e(asset('build/assets/icon-fonts/icons.css')); ?>" rel="stylesheet">
        
        <!-- APP SCSS -->
        <?php echo app('Illuminate\Foundation\Vite')(['resources/sass/app.scss']); ?>


        <!-- APP CSS -->
        <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css']); ?>

        <?php echo $__env->yieldPushContent('styles'); ?>
        
        <!-- Prevent FOUC (Flash of Unstyled Content) -->
        <style>
            /* Prevent layout shift during initial load */
            html {
                visibility: hidden;
            }
            html.loaded {
                visibility: visible;
            }
        </style>
        <script>
            // Mark HTML as loaded immediately to prevent FOUC
            (function() {
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', function() {
                        document.documentElement.classList.add('loaded');
                    });
                } else {
                    document.documentElement.classList.add('loaded');
                }
            })();
        </script>

	</head>

    <?php echo $__env->yieldContent('error-body'); ?>

        <?php echo $__env->yieldContent('content'); ?>

        <!-- SCRIPTS -->
        <!-- MAIN JS - Moved to bottom to prevent blocking render -->
        <script src="<?php echo e(asset('build/assets/authentication-main.js')); ?>" defer></script>

        <?php echo $__env->yieldContent('scripts'); ?>

        <!-- END SCRIPTS -->

	</body>
</html>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/layouts/custom-master.blade.php ENDPATH**/ ?>