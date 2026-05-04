<?php

namespace App\Filament\Resources\UserManagement;

use App\Filament\Resources\UserManagement\Pages\CreateUserManagement;
use App\Filament\Resources\UserManagement\Pages\EditUserManagement;
use App\Filament\Resources\UserManagement\Pages\ListUserManagement;
use App\Filament\Resources\UserManagement\Pages\ViewUserManagement;
use App\Filament\Resources\UserManagement\Schemas\UserManagementForm;
use App\Filament\Resources\UserManagement\Tables\UserManagementTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserManagementResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;
    
    protected static ?string $navigationLabel = 'User Management';
    
    protected static ?string $modelLabel = 'User';
    
    protected static ?string $pluralModelLabel = 'Users';
    
    protected static ?int $navigationSort = 5;

    // Only allow Super Admin (1) and Registration Admin (4) to access
    public static function canViewAny(): bool
    {
        $user = auth()->user();
        return $user && $user->hasRole('INST_REG_ADMIN');
    }

    public static function form(Schema $schema): Schema
    {
        return UserManagementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserManagementTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserManagement::route('/'),
            'create' => CreateUserManagement::route('/create'),
            'edit' => EditUserManagement::route('/{record}/edit'),
            'view' => ViewUserManagement::route('/{record}'),
        ];
    }
    
    public static function canDelete($record): bool
    {
        $user = auth()->user();
        // Prevent deleting yourself
        if ($user && $user->id === $record->id) {
            return false;
        }
        return $user && $user->hasRole('INST_REG_ADMIN');
    }
}
