<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsPayScales;

use App\Filament\Resources\HrmsPayScales\Pages\CreateHrmsPayScale;
use App\Filament\Resources\HrmsPayScales\Pages\EditHrmsPayScale;
use App\Filament\Resources\HrmsPayScales\Pages\IndexHrmsPayScales;
use App\Filament\Resources\HrmsPayScales\Pages\ListHrmsPayScales;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use App\Support\Hrms;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsPageAlert;
use App\Support\HrmsPayScaleGrades;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsPayScaleResource extends Resource
{
    protected static ?string $model = HrmsPayScale::class;

    protected static ?string $slug = 'pay-scales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Pay Scales';

    protected static ?string $modelLabel = 'Pay Scale';

    protected static ?string $pluralModelLabel = 'Pay Scales';

    protected static ?int $navigationSort = 12;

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
            'index' => IndexHrmsPayScales::route('/'),
            'list' => ListHrmsPayScales::route('/list'),
            'create' => CreateHrmsPayScale::route('/create'),
            'edit' => EditHrmsPayScale::route('/{record}/edit'),
        ];
    }

    /**
     * List URL scoped to an employment-type hub card.
     * Uses a stable type code in the query string (?type=contract).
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

    /** Query string to keep employment-type context on view/edit links. */
    public static function typeQueryString(int|string|null $employeeTypeIdOrCode = null): string
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        return filled($code) ? '?type='.rawurlencode($code) : '';
    }

    /**
     * Placeholder hint matching designation pay-scale abbreviations for the type.
     */
    public static function namePlaceholderForType(int|string|null $employeeTypeIdOrCode): string
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        return match ($code) {
            HrmsEmployeeTypeCatalog::CODE_REGULAR,
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => 'e.g. BPS-17',
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_1 => 'e.g. SPPS-II',
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_2 => 'e.g. PPS-08',
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => 'e.g. SPPS-II',
            HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON => 'e.g. Lump-Sum Pay',
            default => 'e.g. BPS-17',
        };
    }

    /**
     * Human-readable format tip for the locked employment type.
     */
    public static function nameFormatHintForType(int|string|null $employeeTypeIdOrCode): string
    {
        $code = static::resolveEmployeeTypeCode($employeeTypeIdOrCode);

        return match ($code) {
            HrmsEmployeeTypeCatalog::CODE_REGULAR,
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => __('Use BPS-{n} (e.g. BPS-1, BPS-2).'),
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_1 => __('Use SPPS-{nn} (e.g. SPPS-I, SPPS-II).'),
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_2 => __('Use PPS-{nn} (e.g. PPS-01, PPS-02).'),
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => __('Use SPPS-{nn} (e.g. SPPS-I, SPPS-II).'),
            HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON => __('Use text (e.g. Lump-Sum Pay).'),
            default => __('Enter the pay scale grade abbreviation used on designations.'),
        };
    }

    /**
     * Normalize pay-scale name when it matches a known abbreviation; otherwise keep as entered.
     * Format hints are guidance only — any non-empty name is allowed.
     *
     * @return array{ok: bool, name: string, message: ?string}
     */
    public static function normalizeAndValidateName(string $raw, int|string|null $employeeTypeIdOrCode = null): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['ok' => false, 'name' => '', 'message' => __('Pay Scale Grade is required.')];
        }

        $normalized = HrmsPayScaleGrades::normalize($trimmed) ?? $trimmed;

        return ['ok' => true, 'name' => $normalized, 'message' => null];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'update');
    }

    public static function canView($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'read');
    }

    public static function canDelete($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'delete')) {
            return false;
        }

        return $record instanceof HrmsPayScale && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'update')) {
            return false;
        }

        return $record instanceof HrmsPayScale && $record->status === 'inactive';
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PAY_SCALES', 'delete');
    }

    public static function flashDeleteSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsPayScale) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been marked inactive.'
                : 'This pay scale has been marked inactive.'
        );
    }

    public static function flashActivateSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsPayScale) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been marked active.'
                : 'This pay scale has been marked active.'
        );
    }
}
