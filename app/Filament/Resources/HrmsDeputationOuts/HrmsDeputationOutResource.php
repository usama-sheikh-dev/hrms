<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDeputationOuts;

use App\Filament\Resources\HrmsDeputationOuts\Pages\ListHrmsDeputationOuts;
use App\Filament\Resources\HrmsDeputationOuts\Pages\ViewHrmsDeputationOut;
use App\Models\HrmsDeputationOut;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsRouting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmsDeputationOutResource extends Resource
{
    protected static ?string $model = HrmsDeputationOut::class;

    protected static ?string $slug = HrmsRouting::RESOURCE_DEPUTATION_EMPLOYEES;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?string $navigationLabel = 'Deputation Out';

    protected static ?string $modelLabel = 'Deputation Out';

    protected static ?string $pluralModelLabel = 'Deputation Out';

    protected static ?int $navigationSort = 13;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsDeputationOuts::route('/'),
            'view' => ViewHrmsDeputationOut::route('/{record}'),
        ];
    }

    public static function canViewAny(): bool
    {
        return HrmsAdPortalAccess::canAccessDeputation();
    }

    public static function canView($record): bool
    {
        return HrmsAdPortalAccess::canAccessDeputation();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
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
