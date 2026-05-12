<?php

namespace App\Filament\Resources\HrmsDesignations;

use App\Filament\Resources\HrmsDesignations\Pages\CreateHrmsDesignation;
use App\Filament\Resources\HrmsDesignations\Pages\EditHrmsDesignation;
use App\Filament\Resources\HrmsDesignations\Pages\ListHrmsDesignations;
use App\Filament\Resources\HrmsDesignations\Schemas\HrmsDesignationForm;
use App\Filament\Resources\HrmsDesignations\Tables\HrmsDesignationsTable;
use App\Models\HrmsDesignation;
use App\Support\Hrms;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmsDesignationResource extends Resource
{
    protected static ?string $model = HrmsDesignation::class;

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
            'index' => ListHrmsDesignations::route('/'),
            'create' => CreateHrmsDesignation::route('/create'),
            'edit' => EditHrmsDesignation::route('/{record}/edit'),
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
}
