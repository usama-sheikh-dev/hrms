<?php

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\CreateHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\EditHrmsOrgUnit;
use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrgUnits;
use App\Filament\Resources\HrmsOrgUnits\Schemas\HrmsOrgUnitForm;
use App\Filament\Resources\HrmsOrgUnits\Tables\HrmsOrgUnitsTable;
use App\Models\HrmsOrgUnit;
use App\Support\Hrms;
use App\Support\HrmsOrganogram;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsOrgUnitResource extends Resource
{
    protected static ?string $model = HrmsOrgUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'HQ Organogram';

    protected static ?string $modelLabel = 'Organogram unit';

    protected static ?string $pluralModelLabel = 'Organogram units';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return HrmsOrgUnitsTable::configure($table, static::levelFromRequest());
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsOrgUnits::route('/'),
            'create' => CreateHrmsOrgUnit::route('/create'),
            'edit' => EditHrmsOrgUnit::route('/{record}/edit'),
        ];
    }

    public static function listUrlForLevel(string $level): string
    {
        return static::getUrl('index', ['level' => $level]);
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return Hrms::can($user, 'HRMS_ORG_UNITS', 'read')
            || Hrms::can($user, 'HRMS_DEPARTMENTS', 'read');
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return Hrms::can($user, 'HRMS_ORG_UNITS', 'create')
            || Hrms::can($user, 'HRMS_DEPARTMENTS', 'create');
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        return Hrms::can($user, 'HRMS_ORG_UNITS', 'update')
            || Hrms::can($user, 'HRMS_DEPARTMENTS', 'update');
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();
        if (! Hrms::can($user, 'HRMS_ORG_UNITS', 'delete') && ! Hrms::can($user, 'HRMS_DEPARTMENTS', 'delete')) {
            return false;
        }

        if (! $record instanceof HrmsOrgUnit) {
            return false;
        }

        return HrmsOrganogram::canDeleteUnit($record);
    }

    public static function canDeleteAny(): bool
    {
        $user = auth()->user();

        return Hrms::can($user, 'HRMS_ORG_UNITS', 'delete')
            || Hrms::can($user, 'HRMS_DEPARTMENTS', 'delete');
    }

    public static function deleteSuccessNotification(Model|array|null $record): Notification
    {
        $name = $record instanceof HrmsOrgUnit ? $record->name : ($record['name'] ?? null);

        return Notification::make()
            ->success()
            ->title('Unit removed')
            ->body(filled($name) ? "\"{$name}\" was marked inactive." : 'Organogram unit was marked inactive.');
    }

    public static function levelFromRequest(): string
    {
        $level = (string) request()->query('level', HrmsOrganogram::LEVEL_WING);

        return array_key_exists($level, HrmsOrganogram::LEVEL_LABELS) ? $level : HrmsOrganogram::LEVEL_WING;
    }
}
