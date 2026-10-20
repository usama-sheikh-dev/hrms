<?php

namespace App\Filament\Resources\HrmsEmployees;

use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;
use App\Filament\Resources\HrmsEmployees\Pages\EditHrmsEmployee;
use App\Filament\Resources\HrmsEmployees\Pages\ListHrmsEmployees;
use App\Filament\Resources\HrmsEmployees\Pages\ManageHrmsEmployeeModule;
use App\Filament\Resources\HrmsEmployees\Pages\MoreHrmsEmployeeActions;
use App\Filament\Resources\HrmsEmployees\Pages\ViewHrmsEmployee;
use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Filament\Resources\HrmsEmployees\Tables\HrmsEmployeesTable;
use App\Models\HrmsEmployee;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsPageAlert;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsEmployeeResource extends Resource
{
    protected static ?string $model = HrmsEmployee::class;

    protected static ?string $slug = 'employee';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Employee';

    protected static ?string $modelLabel = 'Employee';

    protected static ?string $pluralModelLabel = 'Employee';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return HrmsEmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmsEmployeesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsEmployees::route('/'),
            'create' => CreateHrmsEmployee::route('/create'),
            // Dedicated More hub + module pages before bare {record} so path segments stay unambiguous.
            'more' => MoreHrmsEmployeeActions::route('/{record}/more'),
            'module' => ManageHrmsEmployeeModule::route('/{record}/modules/{module}'),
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
        if (! static::canViewAny()) {
            return false;
        }

        return $record instanceof HrmsEmployee
            ? HrmsAdPortalAccess::canAccessEmployee($record)
            : true;
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'create');
    }

    public static function canEdit($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'update')) {
            return false;
        }

        return $record instanceof HrmsEmployee
            ? HrmsAdPortalAccess::canAccessEmployee($record)
            : true;
    }

    public static function canDelete($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'delete')) {
            return false;
        }

        if ($record instanceof HrmsEmployee && ! HrmsAdPortalAccess::canAccessEmployee($record)) {
            return false;
        }

        return (bool) $record->isActive;
    }

    /**
     * Allow marking active employees inactive, or inactive employees active.
     */
    public static function canToggleStatus($record): bool
    {
        if (! $record instanceof HrmsEmployee) {
            return false;
        }

        if (! HrmsAdPortalAccess::canAccessEmployee($record)) {
            return false;
        }

        if ($record->isCurrentlyActive()) {
            return static::canDelete($record) || static::canEdit($record);
        }

        return static::canEdit($record);
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'delete');
    }

    /**
     * Flash list banner after an employee is removed from the active list (soft delete via isActive).
     */
    public static function flashDisableSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsEmployee) {
            $name = $record->full_name;
        } elseif (is_array($record)) {
            $name = filled($record['fullName'] ?? null) ? trim((string) $record['fullName']) : null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been disabled and removed from the active employee list.'
                : 'This employee has been disabled and removed from the active list.'
        );
    }

    /** @deprecated Use flashDisableSuccess() */
    public static function flashDeleteSuccess(Model|array|null $record): void
    {
        static::flashDisableSuccess($record);
    }
}
