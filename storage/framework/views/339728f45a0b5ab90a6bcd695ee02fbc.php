<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'type' => 'success', // success, error, warning, info
    'message' => '',
    'dismissible' => true,
    'autoDismiss' => false,
    'dismissTimeout' => 5000,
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
    'type' => 'success', // success, error, warning, info
    'message' => '',
    'dismissible' => true,
    'autoDismiss' => false,
    'dismissTimeout' => 5000,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $message = html_entity_decode(trim((string) $message), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $message = str_replace(['&quot;', '&apos;', '&#039;', '&#39;'], ['"', "'", "'", "'"], $message);
    $message = preg_replace('/^["\']([^"\']+)["\'](\s)/u', '$1$2', (string) $message) ?? $message;
?>

<!--[if BLOCK]><![endif]--><?php if($message): ?>
    <div class="row mb-4">
        <div class="col-xl-12">
            <!--[if BLOCK]><![endif]--><?php if($type === 'success'): ?>
                <div class="alert alert-success alert-dismissible fade show custom-alert-icon shadow-sm flex items-center" 
                     role="alert" wire:key="success-alert" 
                     <?php if($autoDismiss): ?> data-auto-dismiss="<?php echo e($dismissTimeout); ?>" x-data x-init="setTimeout(() => { $wire.closeAlert(); }, <?php echo e($dismissTimeout); ?>)" <?php endif; ?>>
                    <div>
                        <svg class="fill-success me-1" xmlns="http://www.w3.org/2000/svg" height="1.5rem" viewBox="0 0 24 24" width="1.5rem" fill="#000000">
                            <path d="M0 0h24v24H0V0zm0 0h24v24H0V0z" fill="none" />
                            <path d="M16.59 7.58L10 14.17l-3.59-3.58L5 12l5 5 8-8zM12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8z" />
                        </svg>
                    </div>
                    <div><?php echo e($message); ?></div>
                    <!--[if BLOCK]><![endif]--><?php if($dismissible): ?>
                        <div class="ms-auto">
                            <div class="mx-1 my-1">
                                <button type="button" class="inline-flex rounded-sm focus:outline-none focus:ring-0 focus:ring-offset-0" wire:click="closeAlert">
                                    <span class="sr-only">Dismiss</span>
                                    <svg class="h-3 w-3" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M0.92524 0.687069C1.126 0.486219 1.39823 0.373377 1.68209 0.373377C1.96597 0.373377 2.2382 0.486219 2.43894 0.687069L8.10514 6.35813L13.7714 0.687069C13.8701 0.584748 13.9882 0.503105 14.1188 0.446962C14.2494 0.39082 14.3899 0.361248 14.5321 0.360026C14.6742 0.358783 14.8151 0.38589 14.9468 0.439762C15.0782 0.493633 15.1977 0.573197 15.2983 0.673783C15.3987 0.774389 15.4784 0.894026 15.5321 1.02568C15.5859 1.15736 15.6131 1.29845 15.6118 1.44071C15.6105 1.58297 15.5809 1.72357 15.5248 1.85428C15.4688 1.98499 15.3872 2.10324 15.2851 2.20206L9.61883 7.87312L15.2851 13.5441C15.4801 13.7462 15.588 14.0168 15.5854 14.2977C15.5831 14.5787 15.4705 14.8474 15.272 15.046C15.0735 15.2449 14.805 15.3574 14.5244 15.3599C14.2437 15.3623 13.9733 15.2543 13.7714 15.0591L8.10514 9.38812L2.43894 15.0591C2.23704 15.2543 1.96663 15.3623 1.68594 15.3599C1.40526 15.3574 1.13677 15.2449 0.938279 15.046C0.739807 14.8474 0.627232 14.5787 0.624791 14.2977C0.62235 14.0168 0.730236 13.7462 0.92524 13.5441L6.59144 7.87312L0.92524 2.20206C0.724562 2.00115 0.611816 1.72867 0.611816 1.44457C0.611816 1.16047 0.724562 0.887983 0.92524 0.687069Z" fill="currentColor" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php elseif($type === 'error'): ?>
                <div class="alert alert-danger alert-dismissible fade show custom-alert-icon shadow-sm flex items-center" 
                     role="alert" wire:key="error-alert"
                     <?php if($autoDismiss): ?> data-auto-dismiss="<?php echo e($dismissTimeout); ?>" x-data x-init="setTimeout(() => { $wire.closeAlert(); }, <?php echo e($dismissTimeout); ?>)" <?php endif; ?>>
                    <div>
                        <svg class="fill-danger me-1" xmlns="http://www.w3.org/2000/svg" height="1.5rem" viewBox="0 0 24 24" width="1.5rem" fill="#000000">
                            <path d="M0 0h24v24H0z" fill="none" />
                            <path d="M15.73 3H8.27L3 8.27v7.46L8.27 21h7.46L21 15.73V8.27L15.73 3zM12 17.3c-.72 0-1.3-.58-1.3-1.3 0-.72.58-1.3 1.3-1.3.72 0 1.3.58 1.3 1.3 0 .72-.58 1.3-1.3 1.3zm1-4.3h-2V7h2v6z" />
                        </svg>
                    </div>
                    <div><?php echo e($message); ?></div>
                    <!--[if BLOCK]><![endif]--><?php if($dismissible): ?>
                        <div class="ms-auto">
                            <div class="mx-1 my-1">
                                <button type="button" class="inline-flex rounded-sm focus:outline-none focus:ring-0 focus:ring-offset-0" wire:click="closeAlert">
                                    <span class="sr-only">Dismiss</span>
                                    <svg class="h-3 w-3" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M0.92524 0.687069C1.126 0.486219 1.39823 0.373377 1.68209 0.373377C1.96597 0.373377 2.2382 0.486219 2.43894 0.687069L8.10514 6.35813L13.7714 0.687069C13.8701 0.584748 13.9882 0.503105 14.1188 0.446962C14.2494 0.39082 14.3899 0.361248 14.5321 0.360026C14.6742 0.358783 14.8151 0.38589 14.9468 0.439762C15.0782 0.493633 15.1977 0.573197 15.2983 0.673783C15.3987 0.774389 15.4784 0.894026 15.5321 1.02568C15.5859 1.15736 15.6131 1.29845 15.6118 1.44071C15.6105 1.58297 15.5809 1.72357 15.5248 1.85428C15.4688 1.98499 15.3872 2.10324 15.2851 2.20206L9.61883 7.87312L15.2851 13.5441C15.4801 13.7462 15.588 14.0168 15.5854 14.2977C15.5831 14.5787 15.4705 14.8474 15.272 15.046C15.0735 15.2449 14.805 15.3574 14.5244 15.3599C14.2437 15.3623 13.9733 15.2543 13.7714 15.0591L8.10514 9.38812L2.43894 15.0591C2.23704 15.2543 1.96663 15.3623 1.68594 15.3599C1.40526 15.3574 1.13677 15.2449 0.938279 15.046C0.739807 14.8474 0.627232 14.5787 0.624791 14.2977C0.62235 14.0168 0.730236 13.7462 0.92524 13.5441L6.59144 7.87312L0.92524 2.20206C0.724562 2.00115 0.611816 1.72867 0.611816 1.44457C0.611816 1.16047 0.724562 0.887983 0.92524 0.687069Z" fill="currentColor" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php elseif($type === 'warning'): ?>
                <div class="alert alert-warning alert-dismissible fade show custom-alert-icon shadow-sm flex items-center" 
                     role="alert" wire:key="warning-alert"
                     <?php if($autoDismiss): ?> data-auto-dismiss="<?php echo e($dismissTimeout); ?>" x-data x-init="setTimeout(() => { $wire.closeAlert(); }, <?php echo e($dismissTimeout); ?>)" <?php endif; ?>>
                    <div>
                        <svg class="fill-warning me-1" xmlns="http://www.w3.org/2000/svg" height="1.5rem" viewBox="0 0 24 24" width="1.5rem" fill="#000000">
                            <path d="M0 0h24v24H0z" fill="none" />
                            <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z" />
                        </svg>
                    </div>
                    <div><?php echo e($message); ?></div>
                    <!--[if BLOCK]><![endif]--><?php if($dismissible): ?>
                        <div class="ms-auto">
                            <div class="mx-1 my-1">
                                <button type="button" class="inline-flex rounded-sm focus:outline-none focus:ring-0 focus:ring-offset-0" wire:click="closeAlert">
                                    <span class="sr-only">Dismiss</span>
                                    <svg class="h-3 w-3" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M0.92524 0.687069C1.126 0.486219 1.39823 0.373377 1.68209 0.373377C1.96597 0.373377 2.2382 0.486219 2.43894 0.687069L8.10514 6.35813L13.7714 0.687069C13.8701 0.584748 13.9882 0.503105 14.1188 0.446962C14.2494 0.39082 14.3899 0.361248 14.5321 0.360026C14.6742 0.358783 14.8151 0.38589 14.9468 0.439762C15.0782 0.493633 15.1977 0.573197 15.2983 0.673783C15.3987 0.774389 15.4784 0.894026 15.5321 1.02568C15.5859 1.15736 15.6131 1.29845 15.6118 1.44071C15.6105 1.58297 15.5809 1.72357 15.5248 1.85428C15.4688 1.98499 15.3872 2.10324 15.2851 2.20206L9.61883 7.87312L15.2851 13.5441C15.4801 13.7462 15.588 14.0168 15.5854 14.2977C15.5831 14.5787 15.4705 14.8474 15.272 15.046C15.0735 15.2449 14.805 15.3574 14.5244 15.3599C14.2437 15.3623 13.9733 15.2543 13.7714 15.0591L8.10514 9.38812L2.43894 15.0591C2.23704 15.2543 1.96663 15.3623 1.68594 15.3599C1.40526 15.3574 1.13677 15.2449 0.938279 15.046C0.739807 14.8474 0.627232 14.5787 0.624791 14.2977C0.62235 14.0168 0.730236 13.7462 0.92524 13.5441L6.59144 7.87312L0.92524 2.20206C0.724562 2.00115 0.611816 1.72867 0.611816 1.44457C0.611816 1.16047 0.724562 0.887983 0.92524 0.687069Z" fill="currentColor" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php elseif($type === 'info'): ?>
                <div class="alert alert-info alert-dismissible fade show custom-alert-icon shadow-sm flex items-center" 
                     role="alert" wire:key="info-alert"
                     <?php if($autoDismiss): ?> data-auto-dismiss="<?php echo e($dismissTimeout); ?>" x-data x-init="setTimeout(() => { $wire.closeAlert(); }, <?php echo e($dismissTimeout); ?>)" <?php endif; ?>>
                    <div>
                        <svg class="fill-info me-1" xmlns="http://www.w3.org/2000/svg" height="1.5rem" viewBox="0 0 24 24" width="1.5rem" fill="#000000">
                            <path d="M0 0h24v24H0z" fill="none" />
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z" />
                        </svg>
                    </div>
                    <div><?php echo e($message); ?></div>
                    <!--[if BLOCK]><![endif]--><?php if($dismissible): ?>
                        <div class="ms-auto">
                            <div class="mx-1 my-1">
                                <button type="button" class="inline-flex rounded-sm focus:outline-none focus:ring-0 focus:ring-offset-0" wire:click="closeAlert">
                                    <span class="sr-only">Dismiss</span>
                                    <svg class="h-3 w-3" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M0.92524 0.687069C1.126 0.486219 1.39823 0.373377 1.68209 0.373377C1.96597 0.373377 2.2382 0.486219 2.43894 0.687069L8.10514 6.35813L13.7714 0.687069C13.8701 0.584748 13.9882 0.503105 14.1188 0.446962C14.2494 0.39082 14.3899 0.361248 14.5321 0.360026C14.6742 0.358783 14.8151 0.38589 14.9468 0.439762C15.0782 0.493633 15.1977 0.573197 15.2983 0.673783C15.3987 0.774389 15.4784 0.894026 15.5321 1.02568C15.5859 1.15736 15.6131 1.29845 15.6118 1.44071C15.6105 1.58297 15.5809 1.72357 15.5248 1.85428C15.4688 1.98499 15.3872 2.10324 15.2851 2.20206L9.61883 7.87312L15.2851 13.5441C15.4801 13.7462 15.588 14.0168 15.5854 14.2977C15.5831 14.5787 15.4705 14.8474 15.272 15.046C15.0735 15.2449 14.805 15.3574 14.5244 15.3599C14.2437 15.3623 13.9733 15.2543 13.7714 15.0591L8.10514 9.38812L2.43894 15.0591C2.23704 15.2543 1.96663 15.3623 1.68594 15.3599C1.40526 15.3574 1.13677 15.2449 0.938279 15.046C0.739807 14.8474 0.627232 14.5787 0.624791 14.2977C0.62235 14.0168 0.730236 13.7462 0.92524 13.5441L6.59144 7.87312L0.92524 2.20206C0.724562 2.00115 0.611816 1.72867 0.611816 1.44457C0.611816 1.16047 0.724562 0.887983 0.92524 0.687069Z" fill="currentColor" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
                </div>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </div>
    </div>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<!--[if BLOCK]><![endif]--><?php if($autoDismiss && $message): ?>
    <?php $__env->startPush('scripts'); ?>
    <script>
        (function() {
            // Auto-dismiss when alert-timeout event is dispatched
            if (typeof Livewire !== 'undefined') {
                document.addEventListener('livewire:init', () => {
                    Livewire.on('alert-timeout', () => {
                        setTimeout(() => {
                            if (typeof window.Livewire.find('<?php echo e($_instance->getId()); ?>') !== 'undefined' && typeof window.Livewire.find('<?php echo e($_instance->getId()); ?>').closeAlert === 'function') {
                                window.Livewire.find('<?php echo e($_instance->getId()); ?>').closeAlert();
                            }
                        }, <?php echo e($dismissTimeout); ?>);
                    });
                });
            }
            
            // Auto-dismiss alerts with data-auto-dismiss attribute
            function setupAutoDismiss() {
                document.querySelectorAll('.alert[data-auto-dismiss]:not([data-dismiss-setup])').forEach(function(alert) {
                    const timeout = parseInt(alert.getAttribute('data-auto-dismiss')) || 5000;
                    alert.setAttribute('data-dismiss-setup', 'true');
                    
                    setTimeout(() => {
                        const closeButton = alert.querySelector('button[wire\\:click="closeAlert"]');
                        if (closeButton) {
                            // Try to find the Livewire component
                            const wireElement = closeButton.closest('[wire\\:id]');
                            if (wireElement && typeof Livewire !== 'undefined') {
                                const wireId = wireElement.getAttribute('wire:id');
                                if (wireId) {
                                    const component = Livewire.find(wireId);
                                    if (component && typeof component.closeAlert === 'function') {
                                        component.closeAlert();
                                        return;
                                    }
                                }
                            }
                            // Fallback: trigger click
                            closeButton.click();
                        }
                    }, timeout);
                });
            }
            
            // Run immediately and on page load
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', setupAutoDismiss);
            } else {
                setupAutoDismiss();
            }
            
            // Run after Livewire updates
            if (typeof Livewire !== 'undefined') {
                document.addEventListener('livewire:init', () => {
                    Livewire.hook('morph.updated', () => {
                        setTimeout(setupAutoDismiss, 100);
                    });
                });
                
                // Also run when Livewire is already initialized
                if (Livewire.initialized) {
                    setTimeout(setupAutoDismiss, 100);
                }
            }
        })();
    </script>
    <?php $__env->stopPush(); ?>
<?php endif; ?><!--[if ENDBLOCK]><![endif]-->

<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/alert.blade.php ENDPATH**/ ?>