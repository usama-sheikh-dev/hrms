<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;
    
    protected static ?string $navigationLabel = 'Users';
    
    protected static ?string $modelLabel = 'User';
    
    protected static ?string $pluralModelLabel = 'Users';
    
    protected static ?int $navigationSort = 2;
    
    // Hide from navigation - we use UserManagement instead
    protected static bool $shouldRegisterNavigation = false;
    
    // Only allow Super Admin (1) and Registration Admin (4) to access
    public static function canViewAny(): bool
    {
        $user = auth()->user();
        return $user && $user->hasRole('INST_REG_ADMIN');
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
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
            'index' => ListUsers::route('/all'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
    
    public static function canCreate(): bool
    {
        $user = auth()->user();
        return $user && $user->hasRole('INST_REG_ADMIN');
    }
    
    public static function canEdit($record): bool
    {
        $user = auth()->user();
        return $user && $user->hasRole('INST_REG_ADMIN');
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
