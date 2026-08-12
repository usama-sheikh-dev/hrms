<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAccommodationTypes;

use App\Filament\Resources\HrmsAccommodationTypes\Pages\CreateHrmsAccommodationType;
use App\Filament\Resources\HrmsAccommodationTypes\Pages\EditHrmsAccommodationType;
use App\Filament\Resources\HrmsAccommodationTypes\Pages\ListHrmsAccommodationTypes;
use App\Filament\Resources\HrmsAccommodationTypes\Pages\ViewHrmsAccommodationType;
use App\Filament\Resources\HrmsAccommodationTypes\Schemas\HrmsAccommodationTypeForm;
use App\Models\HrmsAccommodationType;
use App\Support\Hrms;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsAccommodationTypeResource extends Resource
{
    protected static ?string $model = HrmsAccommodationType::class;

    protected static ?string $slug = 'accommodation-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Accommodation Types';

    protected static ?string $modelLabel = 'Accommodation type';

    protected static ?string $pluralModelLabel = 'Accommodation types';

    public static function form(Schema $schema): Schema
    {
        return HrmsAccommodationTypeForm::configure($schema, isCreate: false);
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
            'index' => ListHrmsAccommodationTypes::route('/'),
            'create' => CreateHrmsAccommodationType::route('/create'),
            'view' => ViewHrmsAccommodationType::route('/{record}'),
            'edit' => EditHrmsAccommodationType::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ACCOMMODATION_TYPES', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ACCOMMODATION_TYPES', 'create');
    }

    public static function canView($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ACCOMMODATION_TYPES', 'read');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ACCOMMODATION_TYPES', 'update');
    }

    public static function canDisable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_ACCOMMODATION_TYPES', 'update')) {
            return false;
        }

        return $record instanceof HrmsAccommodationType && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_ACCOMMODATION_TYPES', 'update')) {
            return false;
        }

        return $record instanceof HrmsAccommodationType && $record->status === 'inactive';
    }

    public static function canDelete($record): bool
    {
        return static::canDisable($record);
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ACCOMMODATION_TYPES', 'delete');
    }

    public static function deleteSuccessNotification(Model|array|null $record): Notification
    {
        $name = null;

        if ($record instanceof HrmsAccommodationType) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        $body = filled($name)
            ? $name.' has been marked inactive.'
            : 'This accommodation type has been marked inactive.';

        return Notification::make()
            ->success()
            ->title('Accommodation type disabled')
            ->body($body);
    }
}
