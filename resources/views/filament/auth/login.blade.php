@push('styles')
@include('filament.auth.partials.auth-page-styles-content')
@endpush

@include('filament.auth.partials.auth-page-scripts')

<div class="nvqf-login-page">
    @include('filament.auth.partials.auth-icon-warmup')
    <div class="nvqf-login-shell">
        @include('filament.auth.partials.auth-brand-panel')

        <main class="nvqf-panel-form">
            <div class="nvqf-form-header">
                <h1>Sign In</h1>
                <p>Enter your credentials to continue</p>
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

            <form wire:submit="authenticate">
                {{ $this->form }}

                @if(filament()->hasPasswordReset())
                    <div class="nvqf-forgot-password-wrap">
                        <a href="{{ filament()->getRequestPasswordResetUrl() }}" class="nvqf-forgot-password-link">
                            Forgot Password?
                        </a>
                    </div>
                @endif

                <div class="grid mt-4">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="authenticate"
                        class="nvqf-btn-login opacity-100 disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none"
                    >
                        <span wire:loading.remove wire:target="authenticate" class="inline-flex items-center">
                            Login
                        </span>
                        <span wire:loading wire:target="authenticate" class="inline-flex items-center">
                            <span class="loading me-2">
                                <i class="ri-loader-2-fill text-[1rem] animate-spin" aria-hidden="true"></i>
                            </span>
                            <span>Signing in...</span>
                        </span>
                    </button>
                </div>
            </form>
        </main>
    </div>
</div>
