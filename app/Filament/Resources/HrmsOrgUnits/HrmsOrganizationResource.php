<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgUnits;

use App\Filament\Resources\HrmsOrgUnits\Pages\ListHrmsOrganization;
use App\Support\Hrms;
use App\Support\HrmsOrganogram;
use BackedEnum;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Single Organization hub (Visit-style tabs for Head / Wings / Directors / DD / AD).
 * Create / View / Edit stay on the level-specific resources.
 */
class HrmsOrganizationResource extends Resource
{
    protected static ?string $model = \App\Models\HrmsOrgUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Organization';

    protected static ?string $modelLabel = 'Organization';

    protected static ?string $pluralModelLabel = 'Organization';

    protected static bool $shouldRegisterNavigation = false;

    public static function getSlug(?Panel $panel = null): string
    {
        return 'organization';
    }

    public static function organogramLevel(): string
    {
        return HrmsOrganogram::LEVEL_HEAD;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsOrganization::route('/'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ORG_UNITS', 'read');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
