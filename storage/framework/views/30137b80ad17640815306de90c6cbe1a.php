
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'defaultMessage' => 'Loading...',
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
    'defaultMessage' => 'Loading...',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<div id="reusable-loading-modal"
     class="fixed inset-0 z-[99999] hidden items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-live="polite"
     aria-busy="true"
     data-loading-modal="true"
     style="display: none;">
    <div class="absolute inset-0 bg-black/60" aria-hidden="true"></div>
    <div class="relative bg-white dark:bg-bodybg rounded-lg shadow-xl max-w-sm w-full p-6 text-center">
        <div class="flex justify-center mb-4">
            <i class="ri-loader-4-line text-4xl text-primary animate-spin" aria-hidden="true"></i>
        </div>
        <p class="text-defaulttextcolor dark:text-white font-medium" data-loading-modal-message><?php echo e($defaultMessage); ?></p>
    </div>
</div>

<script>
(function() {
    var modal = document.getElementById('reusable-loading-modal');
    var messageEl = modal ? modal.querySelector('[data-loading-modal-message]') : null;
    var defaultMessage = <?php echo \Illuminate\Support\Js::from($defaultMessage)->toHtml() ?>;

    function show(detail) {
        if (!modal) return;
        var msg = (detail && detail.message) ? detail.message : defaultMessage;
        if (messageEl) messageEl.textContent = msg;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function hide() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
        if (messageEl) messageEl.textContent = defaultMessage;
    }

    window.addEventListener('loading-modal:open', function(e) {
        show(e.detail || {});
    });
    window.addEventListener('loading-modal:close', hide);

    window.showLoadingModal = function(message) {
        show({ message: message || defaultMessage });
    };
    window.hideLoadingModal = hide;
})();
</script>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-loading-modal.blade.php ENDPATH**/ ?>