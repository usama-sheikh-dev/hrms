<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component
{
    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    public bool $showPassword = false;

    protected $rules = [
        'login' => ['required', 'string'],
        'password' => ['required', 'string'],
    ];

    public function togglePassword(): void
    {
        $this->showPassword = ! $this->showPassword;
    }

    public function login(): void
    {
        $this->validate();

        // Rate limiting check
        $throttleKey = Str::transliterate(Str::lower($this->login).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        // Determine login type (email or username)
        $loginType = filter_var($this->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Check if user exists
        $user = \App\Models\User::where($loginType, $this->login)->first();

        if (! $user) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'login' => $loginType === 'email'
                    ? 'The email you entered does not match our records.'
                    : 'The username you entered does not match our records.',
            ]);
        }

        // Check password
        if (! \Illuminate\Support\Facades\Hash::check($this->password, $user->password)) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'password' => 'The password you entered is incorrect.',
            ]);
        }

        // Attempt login
        if (! Auth::attempt([$loginType => $this->login, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        // Clear rate limiter on success
        RateLimiter::clear($throttleKey);

        // Regenerate session
        request()->session()->regenerate();

        session()->flash('success', 'Login successful! Welcome back.');

        // Check OTP verification and approval status
        $user = Auth::user();
        if (Schema::hasTable('tbl_institute_users')) {
            $user->load('instituteUser');
        }

        // Check if user has INST_REG_INST_USER role
        $isInstituteUser = $user->hasRole('INST_REG_INST_USER');

        // Only enforce OTP verification for institute users
        if ($isInstituteUser && ! $user->otpVerified) {
            $this->redirect(route('otp.verify', ['email' => $user->email]), navigate: false);

            return;
        }

        // Only check approval status for institute users
        if ($isInstituteUser && $user->approve != 1) {
            Auth::logout();
            session()->flash('error', 'Your account is pending approval. Please wait for administrator approval.');

            return;
        }

        // Redirect to Filament dashboard
        $this->redirect('/admin/dashboard', navigate: false);
    }

    public function render()
    {
        // Redirect if already authenticated
        if (Auth::check()) {
            return redirect('/admin/dashboard');
        }

        return view('livewire.auth.login')
            ->layout('filament.layouts.base');
    }
}
