<?php

namespace App\Filament\Resources\HrmsDesignations;

use App\Filament\Resources\HrmsDesignations\Pages\CreateHrmsDesignation;
use App\Filament\Resources\HrmsDesignations\Pages\EditHrmsDesignation;
use App\Filament\Resources\HrmsDesignations\Pages\IndexHrmsDesignations;
use App\Filament\Resources\HrmsDesignations\Pages\ListHrmsDesignations;
use App\Filament\Resources\HrmsDesignations\Pages\ViewHrmsDesignation;
use App\Filament\Resources\HrmsDesignations\Schemas\HrmsDesignationForm;
use App\Filament\Resources\HrmsDesignations\Tables\HrmsDesignationsTable;
use App\Models\HrmsDesignation;
use App\Support\Hrms;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsDesignationResource extends Resource
{
    protected static ?string $model = HrmsDesignation::class;

    protected static ?string $slug = 'designations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Designations';

    protected static ?string $modelLabel = 'Designation';

    protected static ?string $pluralModelLabel = 'Designations';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return HrmsDesignationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmsDesignationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => IndexHrmsDesignations::route('/'),
            'list' => ListHrmsDesignations::route('/list'),
            'create' => CreateHrmsDesignation::route('/create'),
            'edit' => EditHrmsDesignation::route('/{record}/edit'),
            'view' => ViewHrmsDesignation::route('/{record}'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DESIGNATIONS', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DESIGNATIONS', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DESIGNATIONS', 'update');
    }

    public static function canView($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DESIGNATIONS', 'read');
    }

    public static function canDelete($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_DESIGNATIONS', 'delete')) {
            return false;
        }

        return $record->status === 'active';
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DESIGNATIONS', 'delete');
    }

    /**
     * Success toast after a designation is marked inactive from the edit screen.
     */
    public static function deleteSuccessNotification(Model|array|null $record): Notification
    {
        $name = null;

        if ($record instanceof HrmsDesignation) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        $body = filled($name)
            ? $name.' has been marked inactive.'
            : 'This designation has been marked inactive.';

        return Notification::make()
            ->success()
            ->title('Designation removed')
            ->body($body);
    }
}
