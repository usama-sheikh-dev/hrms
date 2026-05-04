@push('styles')
<style>
    html, body {
        height: 100%;
        margin: 0;
        padding: 0;
        overflow: hidden;
    }
    .fi-simple-main-ctn,
    .fi-simple-main,
    .fi-simple-layout {
        height: 100vh !important;
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .authentication.authentication-cover-main {
        min-height: 100vh !important;
        height: 100vh !important;
    }
</style>
@endpush

<div class="grid grid-cols-12 authentication authentication-cover-main mx-0" style="min-height: 100vh; height: 100vh; overflow: hidden;">
    <!-- Full Page Content -->
    <div class="col-span-12 bg-white" style="height: 100vh; overflow-y: auto;">
        <div class="flex items-center justify-center h-full p-4">
            <div class="w-100" style="max-width: 450px;">
                <div class="box border border-defaultborder dark:border-defaultborder/10">
                    <div class="box-body p-[3rem]">
                        <!-- Header -->
                        <div class="text-center mb-6">
                            <h3 class="text-xl font-bold mb-2 text-center text-defaulttextcolor">Verify OTP</h3>
                            <p class="mb-4 text-textmuted dark:text-textmuted/50 opacity-70 font-normal text-center">
                                Enter the OTP sent to your email address<br>
                                <span class="font-normal">اپنے ای میل پر بھیجا گیا OTP درج کریں</span>
                            </p>
                            @if($email)
                                <p class="text-sm text-textmuted dark:text-textmuted/50 mb-2">
                                    <strong>Email:</strong> {{ $email }}
                                </p>
                            @endif
                        </div>

                        <!-- Success Message (when OTP is resent) -->
                        @if(session('otp_resent'))
                            <div class="alert alert-success mb-4 text-center">
                                <p class="mb-0">OTP has been resent to your email. Please check your inbox.</p>
                            </div>
                        @endif

                        <!-- Success Message (when redirected from registration) -->
                        @if(session('registration_success'))
                            <div class="alert alert-success mb-4 text-center">
                                <p class="mb-0">{{ session('registration_message', 'Institute Registration successful! Please verify your email with the OTP sent to your inbox.') }}</p>
                            </div>
                        @endif

                        <!-- Message when redirected from login (email not verified) -->
                        @if(session('otp_redirect_message'))
                            <div class="alert alert-warning mb-4 text-center">
                                <p class="mb-0">{{ session('otp_redirect_message') }}</p>
                            </div>
                        @endif

                        <!-- Error Messages -->
                        @error('otp')
                            <div class="alert alert-danger mb-4">
                                {{ $message }}
                            </div>
                        @enderror
                        @error('email')
                            <div class="alert alert-danger mb-4">
                                {{ $message }}
                            </div>
                        @enderror

                        <!-- OTP Form -->
                        <form wire:submit="verifyOtp">
                            <div class="mb-4">
                                <label for="otp" class="form-label">OTP Code</label>
                                <input 
                                    type="text" 
                                    id="otp"
                                    wire:model="otp"
                                    class="form-control text-center text-lg font-bold letter-spacing-2" 
                                    placeholder="Enter 6-digit OTP"
                                    maxlength="6"
                                    autocomplete="off"
                                    autofocus
                                    required
                                    
                                >
                                <input type="hidden" wire:model="email">
                            </div>

                            <button type="submit" class="ti-btn ti-btn-primary btn-wave w-full mb-3">
                                <i class="ri-check-line me-2"></i>
                                Verify OTP
                            </button>
                        </form>

                        <!-- Resend OTP Section -->
                        <div class="mt-6 pt-6 border-t border-defaultborder dark:border-defaultborder/10 text-center">
                            <p class="text-sm text-textmuted dark:text-textmuted/50 mb-2">
                                Didn't receive the email?
                            </p>
                            <button 
                                type="button"
                                wire:click="resendOtp"
                                wire:loading.attr="disabled"
                                wire:target="resendOtp"
                                class="ti-btn ti-btn-outline-primary btn-wave"
                                id="resendBtn"
                            >
                                <i class="ri-mail-send-line me-2" wire:loading.remove wire:target="resendOtp"></i>
                                <i class="ri-loader-4-line animate-spin me-2" wire:loading wire:target="resendOtp"></i>
                                <span wire:loading.remove wire:target="resendOtp">Resend OTP</span>
                                <span wire:loading wire:target="resendOtp">Sending…</span>
                            </button>
                        </div>

                        <!-- Back to Login -->
                        <div class="mt-4 text-center">
                            <a href="{{ route('filament.admin.auth.login') }}" 
                               class="text-primary hover:underline text-sm">
                                <i class="ri-arrow-left-line me-1"></i>
                                Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-focus OTP input
        const otpInput = document.getElementById('otp');
        if (otpInput) {
            otpInput.focus();
        }

        // Listen for OTP resent event
        window.addEventListener('otp-resent', function() {
            // Show success message or update UI
            console.log('OTP resent successfully');
        });

        // Format OTP input (only numbers, max 6 digits)
        if (otpInput) {
            otpInput.addEventListener('input', function(e) {
                // Remove non-numeric characters
                this.value = this.value.replace(/[^0-9]/g, '');
                // Limit to 6 digits
                if (this.value.length > 6) {
                    this.value = this.value.slice(0, 6);
                }
            });
        }

        // Prevent back button navigation - always redirect to login
        // Push current state to history to prevent back navigation
        if (window.history && window.history.pushState) {
            window.history.pushState(null, null, window.location.href);
        }
        
        // Listen for popstate (back/forward button)
        window.addEventListener('popstate', function(event) {
            // Always redirect to login when back button is clicked
            window.location.href = '{{ route("filament.admin.auth.login") }}';
        });

        // Override browser back button behavior
        window.addEventListener('pageshow', function(event) {
            // If page was loaded from cache (back button), redirect to login
            if (event.persisted) {
                window.location.href = '{{ route("filament.admin.auth.login") }}';
            }
        });

        // Prevent navigation to other pages until OTP is verified
        // Intercept all link clicks and form submissions
        document.addEventListener('click', function(e) {
            const target = e.target.closest('a');
            if (target && target.href) {
                const href = target.href;
                // Allow navigation to login page only
                if (!href.includes('otp-verify') && !href.includes('login') && !href.includes('register')) {
                    e.preventDefault();
                    e.stopPropagation();
                    // Redirect to login instead
                    window.location.href = '{{ route("filament.admin.auth.login") }}';
                    return false;
                }
            }
        }, true);

        // Prevent form submissions that would navigate away (except OTP verification form)
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form && form.tagName === 'FORM') {
                // Allow OTP verification form to submit
                const otpForm = form.querySelector('input[name="otp"]') || form.querySelector('#otp');
                if (!otpForm) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }
        }, true);
    });
</script>
@endpush

