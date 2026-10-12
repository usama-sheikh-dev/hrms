<?php

namespace App\Filament\Resources\HrmsDesignations;

use App\Filament\Resources\HrmsDesignations\Pages\CreateHrmsDesignation;
use App\Filament\Resources\HrmsDesignations\Pages\EditHrmsDesignation;
use App\Filament\Resources\HrmsDesignations\Pages\IndexHrmsDesignations;
use App\Filament\Resources\HrmsDesignations\Pages\ListHrmsDesignations;
use App\Filament\Resources\HrmsDesignations\Schemas\HrmsDesignationForm;
use App\Filament\Resources\HrmsDesignations\Tables\HrmsDesignationsTable;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Support\Hrms;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPageAlert;
use BackedEnum;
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
        ];
    }

    /**
     * List URL scoped to an employment-type hub card (Regular, Deputation, …).
     * Uses a stable type code in the query string (?type=contract).
     * Without a type, returns the designations hub (not the bare /list page).
     */
    public static function listUrlForEmployeeType(int|string|null $employeeTypeIdOrCode = null): string
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        if (! filled($code)) {
            return static::getUrl('index');
        }

        return static::getUrl('list').'?type='.rawurlencode($code);
    }

    /**
     * Resolve the employment type a designation belongs to (FK, then pivot).
     */
    public static function employeeTypeIdForDesignation(?HrmsDesignation $designation): ?int
    {
        if (! $designation) {
            return null;
        }

        if (filled($designation->employeeTypeId)) {
            return (int) $designation->employeeTypeId;
        }

        if (! $designation->relationLoaded('employeeTypes')) {
            $designation->load('employeeTypes');
        }

        $pivotId = $designation->employeeTypes->first()?->id;

        return filled($pivotId) ? (int) $pivotId : null;
    }

    /**
     * Accept a numeric type id or a stable code (e.g. contract) and return the code.
     */
    public static function resolveEmployeeTypeCode(int|string|null $employeeTypeIdOrCode): ?string
    {
        if (! filled($employeeTypeIdOrCode) || (string) $employeeTypeIdOrCode === 'all') {
            return null;
        }

        $value = HrmsEmployeeTypeCatalog::canonicalizeCode(trim((string) $employeeTypeIdOrCode))
            ?? trim((string) $employeeTypeIdOrCode);

        if (ctype_digit($value)) {
            $code = HrmsEmployeeType::query()->whereKey((int) $value)->value('code');

            return filled($code) ? (string) $code : null;
        }

        $exists = HrmsEmployeeType::query()->where('code', $value)->exists();

        return $exists ? $value : null;
    }

    /**
     * Accept a numeric type id or a stable code and return the type id.
     */
    public static function resolveEmployeeTypeId(int|string|null $employeeTypeIdOrCode): ?int
    {
        if (! filled($employeeTypeIdOrCode) || (string) $employeeTypeIdOrCode === 'all') {
            return null;
        }

        $value = HrmsEmployeeTypeCatalog::canonicalizeCode(trim((string) $employeeTypeIdOrCode))
            ?? trim((string) $employeeTypeIdOrCode);

        if (ctype_digit($value)) {
            $id = (int) $value;

            return HrmsEmployeeType::query()->whereKey($id)->exists() ? $id : null;
        }

        $id = HrmsEmployeeType::query()->where('code', $value)->value('id');

        return filled($id) ? (int) $id : null;
    }

    public static function createUrlForEmployeeType(int|string|null $employeeTypeIdOrCode = null): string
    {
        $createUrl = static::getUrl('create');
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        if (! filled($code)) {
            return $createUrl;
        }

        return $createUrl.'?type='.rawurlencode($code);
    }

    /** Query string to keep employment-type context on edit links. */
    public static function typeQueryString(int|string|null $employeeTypeIdOrCode = null): string
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        return filled($code) ? '?type='.rawurlencode($code) : '';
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

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_DESIGNATIONS', 'update')) {
            return false;
        }

        if (! $record instanceof HrmsDesignation) {
            return false;
        }

        return $record->status === 'inactive';
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_DESIGNATIONS', 'delete');
    }

    /**
     * Flash list banner after a designation is marked inactive from the edit screen.
     */
    public static function flashDeleteSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsDesignation) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been marked inactive.'
                : 'This designation has been marked inactive.'
        );
    }

    /**
     * Flash list banner after a designation is marked active again.
     */
    public static function flashActivateSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsDesignation) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been marked active.'
                : 'This designation has been marked active.'
        );
    }
}
