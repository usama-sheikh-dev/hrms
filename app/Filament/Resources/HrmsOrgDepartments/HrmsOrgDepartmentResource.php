<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgDepartments;

use App\Filament\Resources\HrmsOrgDepartments\Pages\CreateHrmsOrgDepartment;
use App\Filament\Resources\HrmsOrgDepartments\Pages\EditHrmsOrgDepartment;
use App\Filament\Resources\HrmsOrgDepartments\Pages\ListHrmsOrgDepartments;
use App\Filament\Resources\HrmsOrgDepartments\Schemas\HrmsOrgDepartmentForm;
use App\Models\HrmsOrgDepartment;
use App\Support\Hrms;
use App\Support\HrmsPageAlert;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsOrgDepartmentResource extends Resource
{
    protected static ?string $model = HrmsOrgDepartment::class;

    protected static ?string $slug = 'org-departments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Sections/Portfolios';

    protected static ?string $modelLabel = 'Section/Portfolio';

    protected static ?string $pluralModelLabel = 'Sections/Portfolios';

    public static function form(Schema $schema): Schema
    {
        return HrmsOrgDepartmentForm::configure($schema, isCreate: false);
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
            'index' => ListHrmsOrgDepartments::route('/'),
            'create' => CreateHrmsOrgDepartment::route('/create'),
            'edit' => EditHrmsOrgDepartment::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ORG_DEPARTMENTS', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ORG_DEPARTMENTS', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ORG_DEPARTMENTS', 'update');
    }

    public static function canDisable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_ORG_DEPARTMENTS', 'update')) {
            return false;
        }

        return $record instanceof HrmsOrgDepartment && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_ORG_DEPARTMENTS', 'update')) {
            return false;
        }

        return $record instanceof HrmsOrgDepartment && $record->status === 'inactive';
    }

    public static function canDelete($record): bool
    {
        return static::canDisable($record);
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_ORG_DEPARTMENTS', 'delete');
    }

    public static function flashDeleteSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsOrgDepartment) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been marked inactive.'
                : 'This Section/Portfolio has been marked inactive.'
        );
    }
}
