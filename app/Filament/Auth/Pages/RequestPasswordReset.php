<?php

namespace App\Filament\Auth\Pages;

use App\Jobs\SendPasswordResetEmailJob;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.auth.forgot-password';

    protected static string $layout = 'filament-panels::components.layout.simple';

    protected Width|string|null $maxContentWidth = Width::Full;

    public string $alertMessage = '';

    public string $alertType = '';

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
     * Custom Blade owns the full page — do not render Filament's default auth content schema
     * (that would merge/duplicate form UI on top of our NVQF shell).
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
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

    /**
     * @return array<int, \Filament\Actions\Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    public function request(): void
    {
        $this->sendResetLink();
    }

    public function sendResetLink(): void
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->alertType = 'error';
            $this->alertMessage = 'Too many password reset attempts. Please try again in '
                . $exception->secondsUntilAvailable . ' seconds.';

            return;
        }

        $data = $this->form->getState();
        $user = $this->resolveUserFromLogin($data['login']);

        if (empty($user->email)) {
            throw ValidationException::withMessages([
                'data.login' => 'This account does not have an email address on file. Please contact support.',
            ]);
        }

        $status = Password::broker(Filament::getAuthPasswordBroker())->sendResetLink(
            ['email' => $user->email],
            function (User $user, string $token): void {
                $resetUrl = Filament::getResetPasswordUrl($token, $user);
                $expireMinutes = (int) config(
                    'auth.passwords.' . config('auth.defaults.passwords') . '.expire',
                    60
                );

                SendPasswordResetEmailJob::dispatch(
                    $user->email,
                    $user->Name ?? $user->name ?? 'User',
                    $resetUrl,
                    $expireMinutes,
                    $user->loginId,
                );
            },
        );

        if ($status === Password::RESET_THROTTLED) {
            $this->alertType = 'error';
            $this->alertMessage = 'Please wait before requesting another password reset link.';

            return;
        }

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'data.login' => 'We could not send a password reset link. Please try again.',
            ]);
        }

        $this->alertType = 'success';
        $this->alertMessage = 'A password reset link has been sent to your email address.';
        $this->form->fill();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        $user = $this->resolveUserFromLogin($data['login']);

        return [
            'email' => $user->email,
        ];
    }

    protected function resolveUserFromLogin(string $login): User
    {
        $loginType = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($loginType, $login)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'data.login' => $loginType === 'email'
                    ? 'The email you entered does not match our records.'
                    : 'The username you entered does not match our records.',
            ]);
        }

        return $user;
    }
}
