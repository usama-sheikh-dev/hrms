{{--
    Reusable modal: "Preparing download…" / "Preparing presentation…" with optional error state.
    Use anywhere you trigger a Livewire download or presentation.

    Usage:
        <x-preparing-download-modal />
        Or with custom id: <x-preparing-download-modal id="my-preparing-modal" />

    Buttons: add data-preparing="pdf" or data-preparing="presentation" to open the modal, then call your Livewire method (e.g. wire:click="downloadPdf(...)").
    Backend: on success dispatch 'download-assessment-pdf-direct' with { url, filename }; on error dispatch 'download-preparation-error' with { message }.
--}}
@props([
    'id' => 'download-preparing-modal',
])

<div {{ $attributes->merge(['class' => 'preparing-download-modal-wrapper']) }}>
    <div id="{{ $id }}"
         class="fixed inset-0 z-[99999] overflow-y-auto hidden"
         aria-hidden="true"
         role="dialog"
         aria-labelledby="{{ $id }}-message">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-black/60 transition-opacity preparing-download-modal-backdrop" data-preparing-modal-id="{{ $id }}"></div>
            <div class="relative bg-white dark:bg-bodybg rounded-lg shadow-xl max-w-sm w-full p-6 text-center">
                <div data-prep-spinner class="animate-spin rounded-full h-10 w-10 border-2 border-primary border-t-transparent mx-auto mb-4"></div>
                <p class="text-defaulttextcolor font-medium" data-prep-message id="{{ $id }}-message">Preparing your download…</p>
                <p class="text-danger text-sm mt-2 hidden" data-prep-error></p>
                <button type="button" data-prep-close class="hidden ti-btn ti-btn-primary ti-btn-sm mt-4 preparing-download-modal-close" data-preparing-modal-id="{{ $id }}">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function() {
    var modalId = @js($id);

    function getModal() {
        return document.getElementById(modalId);
    }

    function getEl(qs) {
        var el = getModal();
        return el ? el.querySelector(qs) : null;
    }

    function showPreparingModal(type) {
        var el = getModal();
        if (!el) return;
        var modalErr = getEl('[data-prep-error]');
        var modalCloseBtn = getEl('[data-prep-close]');
        var modalSpinner = getEl('[data-prep-spinner]');
        var modalMsg = getEl('[data-prep-message]');
        if (modalErr) { modalErr.classList.add('hidden'); modalErr.textContent = ''; }
        if (modalCloseBtn) modalCloseBtn.classList.add('hidden');
        if (modalSpinner) modalSpinner.classList.remove('hidden');
        var msg = (type === 'presentation') ? 'Preparing your presentation…' : 'Preparing your PDF…';
        if (modalMsg) modalMsg.textContent = msg;
        el.classList.remove('hidden');
    }

    function hidePreparingModal() {
        var el = getModal();
        if (el) el.classList.add('hidden');
    }

    function showPreparingError(message) {
        var el = getModal();
        if (!el) return;
        var modalSpinner = getEl('[data-prep-spinner]');
        var modalMsg = getEl('[data-prep-message]');
        var modalErr = getEl('[data-prep-error]');
        var modalCloseBtn = getEl('[data-prep-close]');
        if (modalSpinner) modalSpinner.classList.add('hidden');
        if (modalMsg) modalMsg.textContent = 'Error';
        if (modalErr) {
            modalErr.textContent = message || 'An error occurred.';
            modalErr.classList.remove('hidden');
        }
        if (modalCloseBtn) modalCloseBtn.classList.remove('hidden');
    }

    function onDownloadReady(payload) {
        if (payload && payload.url) {
            var link = document.createElement('a');
            link.href = payload.url;
            link.download = payload.filename || 'download';
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        hidePreparingModal();
    }

    function onDownloadError(payload) {
        var msg = (payload && payload.message) ? payload.message : 'An error occurred.';
        showPreparingError(msg);
    }

    /* Capture phase: must run before bubble is stopped (e.g. <td onclick="event.stopPropagation()"> on action cells). */
    document.body.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-preparing]');
        if (btn) showPreparingModal(btn.getAttribute('data-preparing'));
    }, true);

    document.body.addEventListener('click', function(e) {
        if (e.target.classList.contains('preparing-download-modal-close')) {
            var id = e.target.getAttribute('data-preparing-modal-id');
            if (id === modalId) hidePreparingModal();
        }
    });

    document.addEventListener('livewire:init', function() {
        Livewire.on('download-assessment-pdf-direct', function(event) {
            var payload = event && event[0] ? event[0] : event;
            onDownloadReady(payload);
        });
        Livewire.on('download-preparation-error', function(event) {
            var payload = event && event[0] ? event[0] : event;
            onDownloadError(payload);
        });
    });
    if (typeof Livewire !== 'undefined' && Livewire.initialized) {
        Livewire.on('download-assessment-pdf-direct', function(event) {
            var payload = event && event[0] ? event[0] : event;
            onDownloadReady(payload);
        });
        Livewire.on('download-preparation-error', function(event) {
            var payload = event && event[0] ? event[0] : event;
            onDownloadError(payload);
        });
    }

    window['hidePreparingModal_' + modalId] = hidePreparingModal;
    window.hideDownloadPreparingModal = hidePreparingModal;
})();
</script>
@endpush
