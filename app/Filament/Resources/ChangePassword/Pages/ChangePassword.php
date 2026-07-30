<?php

declare(strict_types=1);

namespace App\Filament\Resources\ChangePassword\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ChangePassword extends Page
{
    protected static ?string $title = 'Change Password';

    protected static ?string $navigationLabel = 'Change Password';

    protected static ?int $navigationSort = 11;

    protected static string $routePath = 'change-password';

    protected static ?string $slug = 'change-password';

    protected string $view = 'filament.resources.changepassword.change-password';

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public string $alertMessage = '';

    public string $alertType = '';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public function updatePassword(): void
    {
        try {
            $user = Auth::user();

            $validated = $this->validate([
                'current_password' => ['required', 'string', function ($attribute, $value, $fail) use ($user): void {
                    if (! Hash::check($value, $user->password)) {
                        $fail(__('The current password is incorrect.'));
                    }
                }],
                'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
            ]);

            $user->password = Hash::make($validated['new_password']);
            $user->save();

            $this->reset(['current_password', 'new_password', 'new_password_confirmation']);

            $this->alertType = 'success';
            $this->alertMessage = __('Password changed successfully.');
            $this->dispatch('alert-timeout');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->alertType = 'error';
            $this->alertMessage = ! empty($errors) ? (string) reset($errors)[0] : __('Validation failed. Please check your input.');
            $this->dispatch('alert-timeout');
        } catch (\Throwable) {
            $this->alertType = 'error';
            $this->alertMessage = __('An error occurred while changing your password.');
            $this->dispatch('alert-timeout');
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }
}
