<?php

namespace App\Filament\Auth\Pages;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Filament\Auth\Pages\PasswordReset\ResetPassword as BaseResetPassword;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class ResetPassword extends BaseResetPassword
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.auth.reset-password';

    protected static string $layout = 'filament-panels::components.layout.simple';

    protected Width|string|null $maxContentWidth = Width::Full;

    public string $alertMessage = '';

    public string $alertType = '';

    public ?string $current_password = '';

    public function mount(?string $email = null, ?string $token = null): void
    {
        if (Filament::auth()->check()) {
            redirect()->intended(Filament::getUrl());
        }

        $this->token = $token ?? request()->query('token');
        $this->email = $email ?? request()->query('email');

        $this->form->fill();
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    protected function getLayoutData(): array
    {
        return [
            'hasTopbar' => false,
            'maxContentWidth' => Width::Full,
            'maxWidth' => Width::Full,
        ];
    }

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

    /**
     * Custom Blade owns the full page — prevent Filament default content schema merge.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getCurrentPasswordFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        return TextInput::make('current_password')
            ->label('Old Password')
            ->placeholder('Enter your current password')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('New Password')
            ->placeholder('Enter your new password')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('new-password')
            ->required()
            ->rule(PasswordRule::default())
            ->same('passwordConfirmation')
            ->extraInputAttributes(['tabindex' => 2]);
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label('Confirm New Password')
            ->placeholder('Confirm your new password')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('new-password')
            ->required()
            ->dehydrated(false)
            ->extraInputAttributes(['tabindex' => 3]);
    }

    /**
     * @return array<int, \Filament\Actions\Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    public function resetPassword(): ?PasswordResetResponse
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->alertType = 'error';
            $this->alertMessage = 'Too many attempts. Please try again in '
                . $exception->secondsUntilAvailable . ' seconds.';

            return null;
        }

        $data = $this->form->getState();
        $currentPassword = $data['current_password'] ?? $this->current_password;
        $newPassword = $data['password'] ?? $this->password;

        if (empty($this->email) || empty($this->token)) {
            $this->alertType = 'error';
            $this->alertMessage = 'This password reset link is invalid or has expired.';

            return null;
        }

        $user = User::where('email', $this->email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'password' => 'We could not find an account for this reset link.',
            ]);
        }

        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The old password is incorrect.',
            ]);
        }

        if ($newPassword === $currentPassword) {
            throw ValidationException::withMessages([
                'password' => 'New password must be different from your old password.',
            ]);
        }

        $status = Password::broker(Filament::getAuthPasswordBroker())->reset(
            [
                'email' => $this->email,
                'token' => $this->token,
                'password' => $newPassword,
            ],
            function (User $user) use ($newPassword): void {
                $user->forceFill([
                    $user->getAuthPasswordName() => $newPassword,
                    $user->getRememberTokenName() => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::INVALID_TOKEN) {
            throw ValidationException::withMessages([
                'password' => 'This password reset link is invalid or has expired.',
            ]);
        }

        if ($status === Password::INVALID_USER) {
            throw ValidationException::withMessages([
                'password' => 'We could not find an account for this reset link.',
            ]);
        }

        if ($status !== Password::PASSWORD_RESET) {
            $this->alertType = 'error';
            $this->alertMessage = 'Unable to reset your password. Please request a new reset link.';

            return null;
        }

        if (Auth::check()) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }

        session()->flash(
            'password_reset_success',
            'Your password has been updated successfully. Please sign in using your new password.'
        );

        return app(PasswordResetResponse::class);
    }
}
