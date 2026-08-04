
<?php
    $pid = isset($idPrefix) && $idPrefix !== '' ? $idPrefix . '-' : '';
    $user = Auth::check() ? Auth::user() : null;
    $profilePicture = $user ? ($user->profile_picture ?? null) : null;
    $profilePictureUrl = $profilePicture ? asset('storage/' . $profilePicture) : null;
    $labelledBy = $ariaLabelledBy ?? 'mainHeaderProfile';
    $alpineControlled = (bool) ($alpineControlled ?? false);
    $ulClass = trim(
        'main-header-dropdown ti-dropdown-menu pt-0 overflow-hidden header-profile-dropdown border border-defaultborder dark:border-defaultborder/10 rounded-md shadow-lg bg-white dark:bg-bodybg '
        . ($alpineControlled ? '' : 'hs-dropdown-menu hidden ')
        . ($menuClass ?? '')
    );
?>
<ul
    <?php if(! empty($menuId)): ?> id="<?php echo e($menuId); ?>" <?php endif; ?>
    class="<?php echo e($ulClass); ?>"
    aria-labelledby="<?php echo e($labelledBy); ?>"
    role="menu"
    <?php if($alpineControlled): ?>
        x-ref="profileMenu"
        x-cloak
        style="display: none; visibility: hidden;"
        @click.stop
    <?php endif; ?>
>
    <li>
        <div class="ti-dropdown-item text-center border-b border-defaultborder dark:border-defaultborder/10 block py-3 pointer-events-none">
            <div class="flex flex-col items-center gap-2">
                <img
                    id="<?php echo e($pid); ?>dropdown-profile-picture"
                    src="<?php echo e($profilePictureUrl ?? ''); ?>"
                    alt="<?php echo e($user->name ?? 'User'); ?>"
                    class="h-16 w-16 rounded-full object-contain bg-primary/5 border-2 border-defaultborder dark:border-defaultborder/10 p-1"
                    style="<?php echo e($profilePictureUrl ? '' : 'display: none;'); ?>"
                    onerror="this.onerror=null; this.style.display='none'; const icon=document.getElementById('<?php echo e($pid); ?>dropdown-profile-icon'); if(icon) icon.style.display='flex';"
                >
                <div class="h-16 w-16 rounded-full bg-primary/10 flex items-center justify-center text-primary" style="<?php echo e($profilePictureUrl ? 'display: none;' : ''); ?>" id="<?php echo e($pid); ?>dropdown-profile-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-8 w-8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <span class="font-semibold text-defaulttextcolor dark:text-defaulttextcolor" id="<?php echo e($pid); ?>dropdown-profile-name">
                    <?php echo e(Auth::check() && Auth::user() ? (Auth::user()->name ?? 'User') : 'Guest'); ?>

                </span>
                <?php if(Auth::check() && Auth::user() && Auth::user()->email): ?>
                    <span class="block text-xs text-textmuted dark:text-textmuted/50" id="<?php echo e($pid); ?>dropdown-profile-email">
                        <?php echo e(Auth::user()->email); ?>

                    </span>
                <?php endif; ?>
            </div>
        </div>
    </li>
    <li>
        <?php
            $profileUrl = \App\Filament\Resources\Profiles\Pages\Profile::getUrl();
        ?>
        <a class="ti-dropdown-item flex items-center gap-0" href="<?php echo e($profileUrl); ?>" role="menuitem">
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary me-2" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </span>
            <span>Profile</span>
        </a>
    </li>
    <li>
        <a class="ti-dropdown-item flex items-center gap-0" href="<?php echo e(\App\Filament\Resources\ChangePassword\Pages\ChangePassword::getUrl()); ?>" role="menuitem">
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary me-2" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                </svg>
            </span>
            <span>Change Password</span>
        </a>
    </li>
    <li>
        <hr class="dropdown-divider">
    </li>
    <li>
        <form action="<?php echo e(filament()->getLogoutUrl()); ?>" method="post" class="inline-block w-full">
            <?php echo csrf_field(); ?>
            <button type="submit" class="ti-dropdown-item flex w-full items-center gap-0 text-left" role="menuitem">
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary me-2" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-[1.125rem] w-[1.125rem]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                    </svg>
                </span>
                <span>Log Out</span>
            </button>
        </form>
    </li>
</ul>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/layouts/components/profile-dropdown-menu.blade.php ENDPATH**/ ?>