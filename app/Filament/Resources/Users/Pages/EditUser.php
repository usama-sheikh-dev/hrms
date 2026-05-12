<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    // Override the view to use your custom Blade template
    protected string $view = 'filament.resources.users.edit-user';

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    protected function getHeaderActions(): array
    {
        return [
            HrmsDeleteAction::make()
                ->before(function () {
                    // Prevent deleting yourself
                    if ($this->record->id === auth()->id()) {
                        throw new \Exception('You cannot delete your own account.');
                    }
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Remove password from data if not provided (keep existing)
        if (!isset($data['password']) || empty($data['password'])) {
            unset($data['password']);
        }
        
        return $data;
    }
}
