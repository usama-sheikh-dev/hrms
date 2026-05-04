<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    // Override the view to use your custom Blade template
    protected string $view = 'filament.resources.users.create-user';

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Set email_verified_at and otp_verified if user is being created by admin
        if (!isset($data['email_verified_at'])) {
            $data['email_verified_at'] = now();
        }
        
        if (!isset($data['otp_verified'])) {
            $data['otp_verified'] = true;
        }
        
        return $data;
    }
}
