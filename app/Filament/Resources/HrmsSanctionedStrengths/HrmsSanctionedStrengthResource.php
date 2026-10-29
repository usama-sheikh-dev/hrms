<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsSanctionedStrengths;

use App\Filament\Resources\HrmsSanctionedStrengths\Pages\CreateHrmsSanctionedStrength;
use App\Filament\Resources\HrmsSanctionedStrengths\Pages\EditHrmsSanctionedStrength;
use App\Filament\Resources\HrmsSanctionedStrengths\Pages\IndexHrmsSanctionedStrengths;
use App\Filament\Resources\HrmsSanctionedStrengths\Pages\ListHrmsSanctionedStrengths;
use App\Filament\Resources\HrmsSanctionedStrengths\Pages\SeatDistributionHrmsSanctionedStrengths;
use App\Filament\Resources\HrmsSanctionedStrengths\Pages\ViewHrmsSanctionedStrength;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsSanctionedStrength;
use App\Support\Hrms;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPageAlert;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HrmsSanctionedStrengthResource extends Resource
{
    protected static ?string $model = HrmsSanctionedStrength::class;

    protected static ?string $slug = 'sanctioned-strengths';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $navigationLabel = 'Sanctioned Strengths';

    protected static ?string $modelLabel = 'Sanctioned Strength';

    protected static ?string $pluralModelLabel = 'Sanctioned Strengths';

    protected static ?int $navigationSort = 13;

    public static function form(Schema $schema): Schema
    {
        return $schema;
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
            'index' => IndexHrmsSanctionedStrengths::route('/'),
            'list' => ListHrmsSanctionedStrengths::route('/list'),
            'seat-distribution' => SeatDistributionHrmsSanctionedStrengths::route('/seat-distribution'),
            'create' => CreateHrmsSanctionedStrength::route('/create'),
            'view' => ViewHrmsSanctionedStrength::route('/{record}'),
            'edit' => EditHrmsSanctionedStrength::route('/{record}/edit'),
        ];
    }

    public static function listUrlForEmployeeType(int|string|null $employeeTypeIdOrCode = null): string
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        if (! filled($code)) {
            return static::getUrl('index');
        }

        return static::getUrl('list').'?type='.rawurlencode($code);
    }

    public static function seatDistributionUrlForEmployeeType(int|string|null $employeeTypeIdOrCode = null): string
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        if (! filled($code)) {
            return static::getUrl('index');
        }

        return static::getUrl('seat-distribution').'?type='.rawurlencode($code);
    }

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

    public static function typeQueryString(int|string|null $employeeTypeIdOrCode = null): string
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        return filled($code) ? '?type='.rawurlencode($code) : '';
    }

    /**
     * Whether Project is required / shown for this employment type
     * (Contract PSDP, Contract SPPS, Short Term — same as Designation / Employee).
     */
    public static function usesProjectType(int|string|null $employeeTypeIdOrCode): bool
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        return HrmsEmployeeTypeCatalog::usesProjectDesignations($code);
    }

    /**
     * @deprecated Use {@see usesProjectType()} — kept for call-site compatibility.
     */
    public static function isContractType(int|string|null $employeeTypeIdOrCode): bool
    {
        return static::usesProjectType($employeeTypeIdOrCode);
    }

    /**
     * Unique designation (+ project when project-scoped) within an employment type.
     */
    public static function uniquenessQuery(
        int $employeeTypeId,
        int $designationId,
        ?int $projectId,
        ?int $ignoreId = null,
    ): Builder {
        $query = HrmsSanctionedStrength::query()
            ->where('employeeTypeId', $employeeTypeId)
            ->where('designationId', $designationId);

        if ($projectId !== null && $projectId > 0) {
            $query->where('projectId', $projectId);
        } else {
            $query->whereNull('projectId');
        }

        if ($ignoreId !== null && $ignoreId > 0) {
            $query->whereKeyNot($ignoreId);
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'update');
    }

    public static function canView($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'read');
    }

    public static function canDelete($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'delete')) {
            return false;
        }

        return $record instanceof HrmsSanctionedStrength && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'update')) {
            return false;
        }

        return $record instanceof HrmsSanctionedStrength && $record->status === 'inactive';
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SANCTIONED_STRENGTHS', 'delete');
    }

    public static function flashDeleteSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsSanctionedStrength) {
            $name = $record->designation?->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been marked inactive.'
                : 'This sanctioned strength has been marked inactive.'
        );
    }

    public static function flashActivateSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsSanctionedStrength) {
            $name = $record->designation?->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been marked active.'
                : 'This sanctioned strength has been marked active.'
        );
    }
}
