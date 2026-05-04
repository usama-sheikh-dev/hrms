<?php

namespace App\Filament\Resources\ChangePassword\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePassword extends Page
{
    protected static ?string $title = 'Change Password';

    protected static ?string $navigationLabel = 'Change Password';

    protected static ?int $navigationSort = 11;

    protected static string $routePath = 'change-password';

    protected static ?string $slug = 'change-password';

    protected string $view = 'filament.resources.changepassword.chage-password';

    // Use custom layout like Dashboard
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public $current_password = '';
    public $new_password = '';
    public $new_password_confirmation = '';
    public $alertMessage = '';
    public $alertType = ''; // 'success' or 'error'

    public function updatePassword()
    {
        try {
            $user = Auth::user();

            $validated = $this->validate([
                'current_password' => ['required', 'string', function ($attribute, $value, $fail) use ($user) {
                    if (!Hash::check($value, $user->password)) {
                        $fail('The current password is incorrect.');
                    }
                }],
                'new_password' => ['required', 'string', 'confirmed', Password::defaults()],
            ]);

            $user->password = Hash::make($validated['new_password']);
            $user->save();

            // Clear password fields
            $this->current_password = '';
            $this->new_password = '';
            $this->new_password_confirmation = '';

            $this->alertType = 'success';
            $this->alertMessage = 'Password changed successfully!';
            
            // Clear alert after 5 seconds
            $this->dispatch('alert-timeout');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->alertType = 'error';
            // Get first validation error message
            $errors = $e->errors();
            $this->alertMessage = !empty($errors) ? reset($errors)[0] : 'Validation failed. Please check your input.';
            $this->dispatch('alert-timeout');
        } catch (\Exception $e) {
            $this->alertType = 'error';
            $this->alertMessage = 'An error occurred while changing your password.';
            $this->dispatch('alert-timeout');
        }
    }

    public function closeAlert()
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public static function canAccess(): bool
    {
        return Auth::check();
    }
}

