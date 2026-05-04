{{--
    Reusable modal: “Preparing certificate for print…” then opens the browser print dialog
    for the certificate page loaded in a same-origin hidden iframe.

    Usage:
        @include or <x-certificate-print-preparing-modal />

    Trigger from a button:
        <button type="button" class="ti-btn ..." data-certificate-print-url="{{ $url }}" title="Print certificate">
            <i class="ti ti-printer"></i>
        </button>

    The URL should NOT include autoprint=1 (this component calls print() after the iframe loads).
--}}
@props([
    'id' => 'certificate-print-preparing-modal',
])

<div {{ $attributes->merge(['class' => 'certificate-print-preparing-modal-wrapper']) }}>
    <div id="{{ $id }}"
         class="fixed inset-0 z-[10060] overflow-y-auto hidden"
         aria-hidden="true"
         role="dialog"
         aria-labelledby="{{ $id }}-title"
         aria-busy="true">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-black/50 transition-opacity certificate-print-modal-backdrop"
                 data-certificate-print-modal-id="{{ $id }}"
                 aria-hidden="true"></div>
            <div class="relative bg-white dark:bg-bodybg rounded-lg shadow-xl max-w-md w-full p-6 text-center">
                <div class="animate-spin rounded-full h-10 w-10 border-2 border-primary border-t-transparent mx-auto mb-4"
                     data-certificate-print-spinner></div>
                <p class="text-defaulttextcolor font-medium" id="{{ $id }}-title" data-certificate-print-message>
                    Preparing certificate for print…
                </p>
                <p class="text-danger text-sm mt-2 hidden" data-certificate-print-error></p>
                <iframe id="{{ $id }}-iframe"
                        class="pointer-events-none fixed -left-[9999px] top-0 h-px w-px border-0 opacity-0"
                        title="Certificate print preview"></iframe>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var modalId = @js($id);
    var delayMs = 600;

    function getModal() {
        return document.getElementById(modalId);
    }

    function getIframe() {
        return document.getElementById(modalId + '-iframe');
    }

    function showModal() {
        var el = getModal();
        if (!el) return;
        var err = el.querySelector('[data-certificate-print-error]');
        var msg = el.querySelector('[data-certificate-print-message]');
        var sp = el.querySelector('[data-certificate-print-spinner]');
        if (err) {
            err.classList.add('hidden');
            err.textContent = '';
        }
        if (msg) msg.textContent = 'Preparing certificate for print…';
        if (sp) sp.classList.remove('hidden');
        el.classList.remove('hidden');
        el.setAttribute('aria-hidden', 'false');
    }

    function hideModal() {
        var el = getModal();
        if (!el) return;
        el.classList.add('hidden');
        el.setAttribute('aria-hidden', 'true');
        var iframe = getIframe();
        if (iframe) {
            iframe.onload = null;
            iframe.onerror = null;
            iframe.src = 'about:blank';
        }
    }

    function showError(message) {
        var el = getModal();
        if (!el) return;
        var err = el.querySelector('[data-certificate-print-error]');
        var sp = el.querySelector('[data-certificate-print-spinner]');
        var msg = el.querySelector('[data-certificate-print-message]');
        if (sp) sp.classList.add('hidden');
        if (msg) msg.textContent = 'Could not prepare print';
        if (err) {
            err.textContent = message || 'Failed to load certificate.';
            err.classList.remove('hidden');
        }
    }

    function runPrintFromIframe() {
        var iframe = getIframe();
        if (!iframe || !iframe.contentWindow) {
            hideModal();
            return;
        }
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch (e) {
            console.warn('Certificate print:', e);
        }
        setTimeout(hideModal, 300);
    }

    function openCertificatePrint(url) {
        if (!url) return;
        showModal();
        var iframe = getIframe();
        if (!iframe) {
            showError('Print frame is missing.');
            return;
        }

        var done = false;
        function finish() {
            if (done) return;
            done = true;
            runPrintFromIframe();
        }

        iframe.onload = null;
        iframe.onerror = null;
        iframe.onload = function () {
            setTimeout(finish, delayMs);
        };
        iframe.onerror = function () {
            showError('Could not load the certificate page.');
        };

        iframe.src = url;

        setTimeout(function () {
            if (done) return;
            try {
                if (iframe.contentDocument && iframe.contentDocument.readyState === 'complete') {
                    finish();
                }
            } catch (e) {
                /* cross-origin — should not happen for same admin URL */
            }
        }, 12000);

        setTimeout(function () {
            if (done) return;
            showError('Timed out loading the certificate. Try opening the print page in a new tab.');
        }, 15000);
    }

    document.body.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-certificate-print-url]');
        if (!btn) return;
        e.preventDefault();
        var url = btn.getAttribute('data-certificate-print-url');
        if (url) openCertificatePrint(url);
    });

    document.body.addEventListener('click', function (e) {
        if (e.target.classList.contains('certificate-print-modal-backdrop')) {
            var id = e.target.getAttribute('data-certificate-print-modal-id');
            if (id === modalId) hideModal();
        }
    });

    window.CertificatePrintModal = {
        open: openCertificatePrint,
        close: hideModal
    };
})();
</script>
@endpush
