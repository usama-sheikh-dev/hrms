<?php

namespace App\Filament\Auth\Pages;

use App\Models\Institute;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use App\Jobs\SendVerifyEmailJob;

class OtpVerify extends Page
{
    protected static ?string $title = 'Verify OTP';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.auth.otp-verify';

    protected static ?string $slug = 'otp-verify';

    // Allow both guests and authenticated users - exclude auth middleware
    protected static string | array $routeMiddleware = [];
    
    protected static string | array $withoutRouteMiddleware = [
        \Filament\Http\Middleware\Authenticate::class,
    ];

    public $email = '';
    public $otp = '';

    public function mount(): void
    {
        // Get email from query parameter, authenticated user, or session
        $this->email = request()->email ?? auth()->user()->email ?? session('email') ?? '';
        
        // If no email is provided, redirect to login
        if (empty($this->email)) {
            $this->redirect(route('filament.admin.auth.login'), navigate: false);
            return;
        }
        
        // Verify that user exists and is not already verified
        $user = User::where('email', $this->email)->with('instituteUser')->first();
        
        if (!$user) {
            // User not found, redirect to login
            session()->flash('error', 'User not found. Please register again.');
            $this->redirect(route('filament.admin.auth.login'), navigate: false);
            return;
        }
        
        // If user is already verified, redirect to dashboard
        if ($user->otpVerified) {
            // User already verified, log them in and redirect to dashboard
            Auth::login($user);
            session()->forget('on_otp_verification');
            session()->forget('otp_email');
            $this->redirect('/admin/dashboard', navigate: false);
            return;
        }
        
        // Mark that user is on OTP verification page in session
        session()->put('on_otp_verification', true);
        session()->put('otp_email', $this->email);
        
        // Ensure user is logged out if they somehow got authenticated
        if (Auth::check() && Auth::user()->email === $this->email && !Auth::user()->otpVerified) {
            Auth::logout();
        }
    }

    /**
     * Auth pages rely on Filament's "simple" layout wrappers.
     * Keep them on Filament's base layout, while we load our theme assets
     * globally via Filament render hooks (tracked for Livewire Navigate).
     */
    protected static string $layout = 'filament-panels::components.layout.base';

    protected function getLayoutData(): array
    {
        return [];
    }

    public function verifyOtp()
    {
        $this->validate([
            'otp' => 'required|numeric',
            'email' => 'required|email'
        ]);

        $user = User::where('email', $this->email)->with('instituteUser')->first();

        if (!$user || !$user->instituteUser) {
            $this->addError('otp', 'User not found.');
            return;
        }

        $enteredOtp = trim((string) $this->otp);
        $userOtp = trim((string) ($user->instituteUser->otp ?? ''));

        if ($userOtp !== $enteredOtp) {
            $this->addError('otp', 'Invalid OTP. Please check and try again.');
            return;
        }

        if (!$user->instituteUser->otpExpiresAt || $user->instituteUser->otpExpiresAt < now()) {
            $this->addError('otp', 'OTP has expired. Please request a new one.');
            return;
        }

        // Mark email verified in login table
        $user->update([
            'emailVerifiedAt' => now(),
        ]);

        // Update OTP verification status in tbl_institute_users
        $user->instituteUser->update([
            'otpExpiresAt' => null,
            'otpVerified' => true,
            'approve' => 0, // remain pending until super admin approves
        ]);

        // Clear OTP verification session flags
        session()->forget('on_otp_verification');
        session()->forget('otp_email');
        session()->forget('otp_redirect_message');
        session()->forget('registration_success');
        session()->forget('registration_message');

        // Now log in the user after successful verification
        Auth::login($user);

        // Redirect to dashboard after successful verification
        return $this->redirect('/admin/dashboard', navigate: false);
    }

    public function resendOtp()
    {
        if (!$this->email) {
            $this->addError('email', 'Email is required.');
            return;
        }

        $user = User::where('email', $this->email)->with('instituteUser')->first();

        if (!$user || !$user->instituteUser) {
            $this->addError('email', 'User not found.');
            return;
        }

        $otp = random_int(100000, 999999);

        // Update OTP in tbl_institute_users table
        $user->instituteUser->update([
            'otp' => (string)$otp,
            'otpExpiresAt' => now()->addMinutes(10),
        ]);

        try {
            if (config('mail.default') === 'log') {
                \Log::info('OTP resent for ' . $user->email . ' is: ' . $otp . ' (mail driver=log — not queued)');
            } else {
                SendVerifyEmailJob::dispatch(
                    $user->email,
                    (string) $otp,
                    Institute::idForEmailActivityUser($user),
                    User::class,
                    (int) $user->getKey(),
                );
                \Log::info('OTP verify email queued for: ' . $user->email);
            }
            session()->flash('otp_resent', true);
            $this->dispatch('otp-resent');
        } catch (\Exception $e) {
            \Log::error('Failed to queue OTP email: ' . $e->getMessage());
            $this->addError('email', 'Failed to send OTP email. Please try again.');
        }
    }
}

