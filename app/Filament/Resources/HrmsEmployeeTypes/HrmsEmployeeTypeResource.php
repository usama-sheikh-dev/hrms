<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployeeTypes;

use App\Filament\Resources\HrmsEmployeeTypes\Pages\CreateHrmsEmployeeType;
use App\Filament\Resources\HrmsEmployeeTypes\Pages\EditHrmsEmployeeType;
use App\Filament\Resources\HrmsEmployeeTypes\Pages\ListHrmsEmployeeTypes;
use App\Filament\Resources\HrmsEmployeeTypes\Schemas\HrmsEmployeeTypeForm;
use App\Models\HrmsEmployeeType;
use App\Support\Hrms;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsEmployeeTypeResource extends Resource
{
    protected static ?string $model = HrmsEmployeeType::class;

    protected static ?string $slug = 'employee-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Employee types';

    protected static ?string $modelLabel = 'Employee type';

    protected static ?string $pluralModelLabel = 'Employee types';

    protected static ?int $navigationSort = 12;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return HrmsEmployeeTypeForm::configure($schema, isCreate: false);
    }

    public static function table(Table $table): Table
    {
        return $table;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsEmployeeTypes::route('/'),
            'create' => CreateHrmsEmployeeType::route('/create'),
            'edit' => EditHrmsEmployeeType::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return false;
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEE_TYPES', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEE_TYPES', 'update');
    }

    public static function canDisable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_EMPLOYEE_TYPES', 'update')) {
            return false;
        }

        return $record instanceof HrmsEmployeeType && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_EMPLOYEE_TYPES', 'update')) {
            return false;
        }

        return $record instanceof HrmsEmployeeType && $record->status === 'inactive';
    }

    public static function canDelete($record): bool
    {
        return static::canDisable($record);
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_EMPLOYEE_TYPES', 'delete');
    }

    public static function deleteSuccessNotification(Model|array|null $record): Notification
    {
        $name = null;

        if ($record instanceof HrmsEmployeeType) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        $body = filled($name)
            ? 'You marked "'.$name.'" as inactive.'
            : 'This Employee type was marked as inactive.';

        return Notification::make()
            ->success()
            ->title('Employee type disabled')
            ->body($body);
    }
}
