<?php

namespace App\Filament\Resources\HrmsEmployees;

use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;
use App\Filament\Resources\HrmsEmployees\Pages\EditHrmsEmployee;
use App\Filament\Resources\HrmsEmployees\Pages\ListHrmsEmployees;
use App\Filament\Resources\HrmsEmployees\Pages\ViewHrmsEmployee;
use App\Filament\Resources\HrmsEmployees\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Filament\Resources\HrmsEmployees\Tables\HrmsEmployeesTable;
use App\Models\HrmsEmployee;
use App\Support\Hrms;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsEmployeeResource extends Resource
{
    protected static ?string $model = HrmsEmployee::class;

    protected static ?string $slug = 'employees';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Employees';

    protected static ?string $modelLabel = 'Employee';

    protected static ?string $pluralModelLabel = 'Employees';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return HrmsEmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmsEmployeesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DocumentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsEmployees::route('/'),
            'create' => CreateHrmsEmployee::route('/create'),
            'view' => ViewHrmsEmployee::route('/{record}'),
            'edit' => EditHrmsEmployee::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'read');
    }

    public static function canView($record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'update');
    }

    public static function canDelete($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'delete')) {
            return false;
        }

        return (bool) $record->isActive;
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'delete');
    }

    /**
     * Success toast after an employee is removed from the active list (soft delete via isActive).
     */
    public static function disableSuccessNotification(Model|array|null $record): Notification
    {
        $name = null;

        if ($record instanceof HrmsEmployee) {
            $name = $record->full_name;
        } elseif (is_array($record)) {
            $name = trim(($record['firstName'] ?? '').' '.($record['lastName'] ?? '')) ?: null;
        }

        $body = filled($name)
            ? '"'.$name.'" has been disabled and removed from the active employee list.'
            : 'This employee has been disabled and removed from the active list.';

        return Notification::make()
            ->success()
            ->title(__('Employee disabled'))
            ->body($body);
    }

    /** @deprecated Use disableSuccessNotification() */
    public static function deleteSuccessNotification(Model|array|null $record): Notification
    {
        return static::disableSuccessNotification($record);
    }
}
