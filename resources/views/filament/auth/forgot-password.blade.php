@push('styles')
@include('filament.auth.partials.auth-page-styles-content')
{{-- Forgot-only spacing: login has remember + forgot-link above the button; this page has one field so needs explicit gap. --}}
<style>
    .nvqf-login-page.nvqf-forgot-page form > .fi-sc,
    .nvqf-login-page.nvqf-forgot-page form > .fi-grid {
        margin-bottom: 1.5rem !important;
    }

    .nvqf-login-page.nvqf-forgot-page .nvqf-auth-actions {
        display: grid !important;
        width: 100% !important;
        margin-top: 0.5rem !important;
    }

    .nvqf-login-page.nvqf-forgot-page .fi-fo-field,
    .nvqf-login-page.nvqf-forgot-page .fi-fo-field-wrp,
    .nvqf-login-page.nvqf-forgot-page .fi-grid-col,
    .nvqf-login-page.nvqf-forgot-page .fi-sc-component {
        margin-bottom: 0 !important;
    }
</style>
@endpush

@include('filament.auth.partials.auth-page-scripts')

<div class="nvqf-login-page nvqf-forgot-page">
    @include('filament.auth.partials.auth-icon-warmup')
    <div class="nvqf-login-shell">
        @include('filament.auth.partials.auth-brand-panel')

        <main class="nvqf-panel-form">
            <div class="nvqf-form-header">
                <h1>Forgot Password</h1>
                <p>
                    Enter your email or username to receive a reset link<br>
                    <span class="nvqf-auth-subtitle-urdu">اپنا ای میل یا یوزر نیم درج کریں</span>
                </p>
            </div>

            @if($this->alertMessage)
                <div class="nvqf-login-alert">
                    @include('filament.auth.partials.auth-alert', [
                        'type' => $this->alertType,
                        'message' => $this->alertMessage,
                        'autoDismiss' => true,
                        'dismissTimeout' => 5000,
                    ])
                </div>
            @endif

            <form wire:submit="sendResetLink">
                {{ $this->form }}

                <div class="nvqf-auth-actions">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="sendResetLink"
                        class="nvqf-btn-login opacity-100 disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none"
                    >
                        <span wire:loading.remove wire:target="sendResetLink" class="inline-flex items-center">
                            Send Reset Link
                        </span>
                        <span wire:loading wire:target="sendResetLink" class="inline-flex items-center">
                            <span class="loading me-2">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin" aria-hidden="true"></i>
                            </span>
                            <span>Sending...</span>
                        </span>
                    </button>
                </div>
            </form>

            <div class="nvqf-form-footer">
                <p>Remember your password? <a href="{{ filament()->getLoginUrl() }}">Sign In</a></p>
            </div>
        </main>
    </div>
</div>
