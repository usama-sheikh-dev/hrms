<?php

namespace App\Filament\Resources\UserManagement\Pages;

use App\Filament\Resources\UserManagement\UserManagementResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUserManagement extends ViewRecord
{
    protected static string $resource = UserManagementResource::class;

    protected static ?string $title = 'View User';

    // Override the view to use your custom Blade template
    protected string $view = 'filament.resources.user-management.view-user-management';

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int | string $record): void
    {
        parent::mount($record);
        
        // Eager load relationships
        $this->record->load(['convenorInfo.wing', 'convenorInfo.designation', 'assessorInfo']);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->url($this->getResource()::getUrl('edit', ['record' => $this->record])),
        ];
    }
}

