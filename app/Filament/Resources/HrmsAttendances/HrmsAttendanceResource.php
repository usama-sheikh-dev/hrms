<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances;

use App\Filament\Resources\HrmsAttendances\Pages\CreateHrmsAttendance;
use App\Filament\Resources\HrmsAttendances\Pages\EditHrmsAttendance;
use App\Filament\Resources\HrmsAttendances\Pages\ListHrmsAttendances;
use App\Filament\Resources\HrmsAttendances\Pages\ViewHrmsEmployeeAttendance;
use App\Filament\Resources\HrmsAttendances\Schemas\HrmsAttendanceForm;
use App\Filament\Resources\HrmsAttendances\Tables\HrmsAttendancesTable;
use App\Models\HrmsAttendance;
use App\Support\Hrms;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmsAttendanceResource extends Resource
{
    protected static ?string $model = HrmsAttendance::class;

    protected static ?string $slug = 'attendances';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Attendance';

    protected static ?string $modelLabel = 'Attendance';

    protected static ?string $pluralModelLabel = 'Attendance Records';

    protected static ?int $navigationSort = 13;

    public static function form(Schema $schema): Schema
    {
        return HrmsAttendanceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmsAttendancesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsAttendances::route('/'),
            'create' => CreateHrmsAttendance::route('/create'),
            'employee' => ViewHrmsEmployeeAttendance::route('/employee/{employee}'),
            'edit' => EditHrmsAttendance::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        if (Hrms::isEssOnlyUser($user)) {
            return false;
        }

        return Hrms::can($user, 'HRMS_ATTENDANCE', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update');
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
