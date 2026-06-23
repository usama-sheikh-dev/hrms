<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAppointmentTypes;

use App\Filament\Resources\HrmsAppointmentTypes\Pages\CreateHrmsAppointmentType;
use App\Filament\Resources\HrmsAppointmentTypes\Pages\EditHrmsAppointmentType;
use App\Filament\Resources\HrmsAppointmentTypes\Pages\ListHrmsAppointmentTypes;
use App\Filament\Resources\HrmsAppointmentTypes\Schemas\HrmsAppointmentTypeForm;
use App\Models\HrmsEmployeeType;
use App\Support\Hrms;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsAppointmentTypeResource extends Resource
{
    protected static ?string $model = HrmsEmployeeType::class;

    protected static ?string $slug = 'appointment-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Appointment types';

    protected static ?string $modelLabel = 'Appointment type';

    protected static ?string $pluralModelLabel = 'Appointment types';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return HrmsAppointmentTypeForm::configure($schema, isCreate: false);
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
            'index' => ListHrmsAppointmentTypes::route('/'),
            'create' => CreateHrmsAppointmentType::route('/create'),
            'edit' => EditHrmsAppointmentType::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_APPOINTMENT_TYPES', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_APPOINTMENT_TYPES', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_APPOINTMENT_TYPES', 'update');
    }

    public static function canDisable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_APPOINTMENT_TYPES', 'update')) {
            return false;
        }

        return $record instanceof HrmsEmployeeType && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_APPOINTMENT_TYPES', 'update')) {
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
        return Hrms::can(auth()->user(), 'HRMS_APPOINTMENT_TYPES', 'delete');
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
            : 'This appointment type was marked as inactive.';

        return Notification::make()
            ->success()
            ->title('Appointment type disabled')
            ->body($body);
    }
}
