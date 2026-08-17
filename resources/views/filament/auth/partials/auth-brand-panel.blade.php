<aside class="nvqf-panel-brand" aria-label="NAVTTC welcome">
    <div class="nvqf-panel-brand-inner">
        <div class="nvqf-brand-logo">
            <img src="{{ asset('images/navttclogo.png') }}" alt="NAVTTC Logo" width="115" height="auto" loading="lazy" decoding="async">
        </div>

        <h2 class="nvqf-brand-welcome-title">Welcome to NAVTTC Online Human Resource Management System</h2>
        <p class="nvqf-brand-welcome-urdu">نیوٹک آن لائن ہیومن ریسورسز مینجمنٹ سسٹم میں خوش آمدید</p>
        <p class="nvqf-brand-mission">
            Our mission is to provide direction, support, and an enabling environment to the public and
            private sectors to implement training for skills development, enhancing social and economic progress.
        </p>

        <div class="nvqf-brand-info">
            <p>
                <span class="nvqf-brand-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                    </svg>
                </span>
                Need help? Call us at <strong>0800-88866</strong>
            </p>
            <p class="nvqf-brand-info-sub">(Available: Mon - Fri, 8:30 AM - 4:30 PM)</p>
        </div>

        <div class="nvqf-brand-info">
            <p>
                <span class="nvqf-brand-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                        <polyline points="22,6 12,13 2,6" />
                    </svg>
                </span>
                Email us at <strong>hr@navttc.gov.pk</strong>
            </p>
        </div>

        @php
            $hasQrInstructionRoute = \Illuminate\Support\Facades\Route::has('filament.admin.pages.QR-instruction');
            $hasDownloadGuideRoute = \Illuminate\Support\Facades\Route::has('filament.admin.pages.download-registration-pdf');
            $qrCodeRoute = $hasQrInstructionRoute ? route('filament.admin.pages.QR-instruction') : null;
            $downloadGuideRoute = $hasDownloadGuideRoute ? route('filament.admin.pages.download-registration-pdf') : null;
        @endphp
        @if($hasQrInstructionRoute || $hasDownloadGuideRoute)
            <div class="nvqf-brand-qr-block">
                <h3 class="nvqf-brand-qr-title">HRMS help &amp; resources</h3>
                <div class="nvqf-brand-qr-box">
                    @if($hasQrInstructionRoute && class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode'))
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(100)->errorCorrection('H')->generate($qrCodeRoute) !!}
                    @else
                        <div class="nvqf-brand-qr-placeholder">QR Code<br>Placeholder</div>
                    @endif
                </div>
                <p class="nvqf-brand-qr-note">
                    @if($downloadGuideRoute)
                        Or click
                        <a href="{{ $downloadGuideRoute }}" target="_blank" rel="noopener">here</a>
                        to open in a new tab.
                    @endif
                </p>
            </div>
        @endif

        <p class="nvqf-brand-footer">NAVTTC · Human Resource Management System</p>
    </div>
</aside>
