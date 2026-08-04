{{--
    Reusable full-screen loading modal. Opens/closes via custom events.
    Use for "Updating…", "Saving…", "Processing…" etc.

    Usage:
        <x-reusable-loading-modal />

    Open:  window.dispatchEvent(new CustomEvent('loading-modal:open',  { detail: { message: 'Updating profile...' } }));
    Close: window.dispatchEvent(new CustomEvent('loading-modal:close'));
    Default message: "Loading..."
--}}
@props([
    'defaultMessage' => 'Loading...',
])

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
        <p class="text-defaulttextcolor dark:text-white font-medium" data-loading-modal-message>{{ $defaultMessage }}</p>
    </div>
</div>

<script>
(function() {
    var modal = document.getElementById('reusable-loading-modal');
    var messageEl = modal ? modal.querySelector('[data-loading-modal-message]') : null;
    var defaultMessage = @js($defaultMessage);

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
