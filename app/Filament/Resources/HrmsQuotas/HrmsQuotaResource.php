<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsQuotas;

use App\Filament\Resources\HrmsQuotas\Pages\CreateHrmsQuota;
use App\Filament\Resources\HrmsQuotas\Pages\EditHrmsQuota;
use App\Filament\Resources\HrmsQuotas\Pages\ListHrmsQuotas;
use App\Filament\Resources\HrmsQuotas\Pages\ViewHrmsQuota;
use App\Filament\Resources\HrmsQuotas\Schemas\HrmsQuotaForm;
use App\Models\HrmsQuota;
use App\Support\Hrms;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsQuotaResource extends Resource
{
    protected static ?string $model = HrmsQuota::class;

    protected static ?string $slug = 'quotas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Quotas';

    protected static ?string $modelLabel = 'Quota';

    protected static ?string $pluralModelLabel = 'Quotas';

    public static function form(Schema $schema): Schema
    {
        return HrmsQuotaForm::configure($schema, isCreate: false);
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
            'index' => ListHrmsQuotas::route('/'),
            'create' => CreateHrmsQuota::route('/create'),
            'view' => ViewHrmsQuota::route('/{record}'),
            'edit' => EditHrmsQuota::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_QUOTAS', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_QUOTAS', 'create');
    }

    public static function canView($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_QUOTAS', 'read');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_QUOTAS', 'update');
    }

    public static function canDisable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_QUOTAS', 'update')) {
            return false;
        }

        return $record instanceof HrmsQuota && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_QUOTAS', 'update')) {
            return false;
        }

        return $record instanceof HrmsQuota && $record->status === 'inactive';
    }

    public static function canDelete($record): bool
    {
        return static::canDisable($record);
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_QUOTAS', 'delete');
    }

    public static function deleteSuccessNotification(Model|array|null $record): Notification
    {
        $name = null;

        if ($record instanceof HrmsQuota) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        $body = filled($name)
            ? $name.' has been marked inactive.'
            : 'This quota has been marked inactive.';

        return Notification::make()
            ->success()
            ->title('Quota disabled')
            ->body($body);
    }
}
