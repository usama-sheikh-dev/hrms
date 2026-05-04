<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Add User')
                ->icon('heroicon-o-user-plus'),
        ];
    }

    // Override the view to use your custom Blade template
    protected string $view = 'filament.resources.users.list-users';

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }
}
