<?php

namespace App\Filament\Resources\HrmsDepartments;

use App\Filament\Resources\HrmsDepartments\Pages\CreateHrmsDepartment;
use App\Filament\Resources\HrmsDepartments\Pages\EditHrmsDepartment;
use App\Filament\Resources\HrmsDepartments\Pages\ListHrmsDepartments;
use App\Filament\Resources\HrmsDepartments\Schemas\HrmsDepartmentForm;
use App\Filament\Resources\HrmsDepartments\Tables\HrmsDepartmentsTable;
use App\Models\HrmsDepartment;
use App\Support\Hrms;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsDepartmentResource extends Resource
{
    protected static ?string $model = HrmsDepartment::class;

    protected static ?string $slug = 'departments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Departments';

    protected static ?string $modelLabel = 'Department';

    protected static ?string $pluralModelLabel = 'Departments';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return HrmsDepartmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmsDepartmentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsDepartments::route('/'),
            'create' => CreateHrmsDepartment::route('/create'),
            'edit' => EditHrmsDepartment::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DEPARTMENTS', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DEPARTMENTS', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DEPARTMENTS', 'update');
    }

    public static function canDelete($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_DEPARTMENTS', 'delete')) {
            return false;
        }

        return $record->status === 'active';
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DEPARTMENTS', 'delete');
    }

    /**
     * Success toast after a department is removed from the active list (soft delete).
     */
    public static function deleteSuccessNotification(Model|array|null $record): Notification
    {
        $name = null;

        if ($record instanceof HrmsDepartment) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        $body = filled($name)
            ? 'You deleted the "'.$name.'" successfully.'
            : 'You deleted this department successfully.';

        return Notification::make()
            ->success()
            ->title('Department Deleted')
            ->body($body);
    }
}
