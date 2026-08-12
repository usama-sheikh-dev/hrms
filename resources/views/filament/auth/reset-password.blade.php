@push('styles')
@include('filament.auth.partials.auth-page-styles-content')
{{-- Reset-only spacing between Filament fields and submit button (do not rely on Tailwind mt-*). --}}
<style>
    .nvqf-login-page.nvqf-reset-page form > .fi-sc,
    .nvqf-login-page.nvqf-reset-page form > .fi-grid {
        margin-bottom: 1.5rem !important;
        gap: 1.25rem !important;
    }

    .nvqf-login-page.nvqf-reset-page .nvqf-auth-actions {
        display: grid !important;
        width: 100% !important;
        margin-top: 0.5rem !important;
    }
</style>
@endpush

@include('filament.auth.partials.auth-page-scripts')

<div class="nvqf-login-page nvqf-reset-page">
    @include('filament.auth.partials.auth-icon-warmup')
    <div class="nvqf-login-shell">
        @include('filament.auth.partials.auth-brand-panel')

        <main class="nvqf-panel-form">
            <div class="nvqf-form-header">
                <h1>Reset Password</h1>
                <p>
                    Enter your current password and choose a new one<br>
                    <span class="nvqf-auth-subtitle-urdu">اپنا نیا پاس ورڈ سیٹ کریں</span>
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

            <form wire:submit="resetPassword">
                {{ $this->form }}

                <div class="nvqf-auth-actions">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="resetPassword"
                        class="nvqf-btn-login opacity-100 disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none"
                    >
                        <span wire:loading.remove wire:target="resetPassword" class="inline-flex items-center">
                            Update Password
                        </span>
                        <span wire:loading wire:target="resetPassword" class="inline-flex items-center">
                            <span class="loading me-2">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin" aria-hidden="true"></i>
                            </span>
                            <span>Updating...</span>
                        </span>
                    </button>
                </div>
            </form>

            <div class="nvqf-form-footer">
                <p><a href="{{ filament()->getLoginUrl() }}">Back to Sign In</a></p>
            </div>
        </main>
    </div>
</div>
