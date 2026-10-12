<?php

namespace App\Filament\Auth\Pages;

use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected string $view = 'filament.auth.login';

    /**
     * Use Filament simple layout (full width) so auth CSS targeting
     * .fi-simple-layout / .fi-simple-main applies — same for login/forgot/reset.
     */
    protected static string $layout = 'filament-panels::components.layout.simple';

    protected Width|string|null $maxContentWidth = Width::Full;

    // Alert properties
    public $alertMessage = '';

    public $alertType = ''; // 'success' or 'error'

    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    protected function getLayoutData(): array
    {
        return [
            'hasTopbar' => false,
            'maxContentWidth' => Width::Full,
            'maxWidth' => Width::Full,
        ];
    }

    public function mount(): void
    {
        // Check if session expired and show alert
        if (session()->has('session_expired')) {
            $this->alertType = 'warning';
            $this->alertMessage = 'Your session has expired. Please log in again.';
            session()->forget('session_expired');
        }

        if (session()->has('sso_error')) {
            $this->alertType = 'error';
            $this->alertMessage = (string) session('sso_error');
            session()->forget('sso_error');
        }

        if (session()->has('hrms_access_denied')) {
            $this->alertType = 'error';
            $this->alertMessage = (string) trans('auth.failed');
            session()->forget('hrms_access_denied');
        }

        if (session()->has('password_reset_success')) {
            $this->alertType = 'success';
            $this->alertMessage = (string) session('password_reset_success');
            session()->forget('password_reset_success');
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('Email or Username')
            ->placeholder('Enter your email or username')
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes([
                'tabindex' => 1,
                'placeholder' => 'Enter your email or username',
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Password')
            ->placeholder('Enter your password')
            ->password()
            ->revealable()
            ->autocomplete('current-password')
            ->required()
            ->extraInputAttributes([
                'tabindex' => 2,
                'placeholder' => 'Enter your password',
            ]);
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->label('Remember me')
            ->inline()
            ->extraInputAttributes(['tabindex' => 3]);
    }

    /**
     * Submit is rendered in `filament.auth.login` (palette primary button). Avoid duplicate Filament footer actions.
     *
     * @return array<int, \Filament\Actions\Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();

        // Rate limiting check
        $throttleKey = Str::transliterate(Str::lower($data['login']).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'data.login' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        // Determine login type (email or username)
        $loginType = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Check if user exists
        $user = \App\Models\User::where($loginType, $data['login'])->first();

        if (! $user) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'data.login' => $loginType === 'email'
                    ? 'The email you entered does not match our records.'
                    : 'The username you entered does not match our records.',
            ]);
        }

        if (($user->status ?? 1) == 2) {
            RateLimiter::hit($throttleKey);
            // Show alert instead of validation error
            $this->alertType = 'error';
            $this->alertMessage = 'Your account has been suspended.';
            $this->dispatch('alert-timeout');

            return null;
        }

        // Check password
        if (! \Illuminate\Support\Facades\Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'data.password' => 'The password you entered is incorrect.',
            ]);
        }

        if (! \App\Support\Hrms::mayLoginToPanel($user)) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'data.login' => trans('auth.failed'),
            ]);
        }

        // Attempt login through Filament's panel guard so the session persists correctly.
        if (! Filament::auth()->attempt([$loginType => $data['login'], 'password' => $data['password']], $data['remember'] ?? false)) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'data.login' => trans('auth.failed'),
            ]);
        }

        // Clear rate limiter on success
        RateLimiter::clear($throttleKey);

        // Regenerate session
        request()->session()->regenerate();

        // OTP enforcement removed: all authenticated users proceed after successful login.
        return app(LoginResponse::class);
    }
}
