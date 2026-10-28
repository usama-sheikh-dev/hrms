<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs;

use App\Filament\Resources\HrmsJobs\Pages\CreateHrmsJob;
use App\Filament\Resources\HrmsJobs\Pages\EditHrmsJob;
use App\Filament\Resources\HrmsJobs\Pages\ListHrmsJobs;
use App\Filament\Resources\HrmsJobs\Pages\ViewHrmsJob;
use App\Filament\Resources\HrmsJobs\Schemas\HrmsJobForm;
use App\Models\HrmsJob;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmsJobResource extends Resource
{
    protected static ?string $model = HrmsJob::class;

    protected static ?string $slug = 'jobs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Job postings';

    protected static ?string $modelLabel = 'Job posting';

    protected static ?string $pluralModelLabel = 'Job postings';

    protected static ?int $navigationSort = 45;

    public static function form(Schema $schema): Schema
    {
        return HrmsJobForm::configure($schema);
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
            'index' => ListHrmsJobs::route('/'),
            'create' => CreateHrmsJob::route('/create'),
            'view' => ViewHrmsJob::route('/{record}'),
            'edit' => EditHrmsJob::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_RECRUITMENT', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_RECRUITMENT', 'create');
    }

    public static function canView($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_RECRUITMENT', 'read');
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();
        if (! Hrms::can($user, 'HRMS_RECRUITMENT', 'update')) {
            return false;
        }

        $ownerId = $record instanceof HrmsJob ? (int) ($record->postedBy ?? 0) : 0;

        return HrmsAdPortalAccess::canMutateOwnedRecord($user, $ownerId > 0 ? $ownerId : null);
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();
        if (! Hrms::can($user, 'HRMS_RECRUITMENT', 'delete')) {
            return false;
        }

        $ownerId = $record instanceof HrmsJob ? (int) ($record->postedBy ?? 0) : 0;

        return HrmsAdPortalAccess::canMutateOwnedRecord($user, $ownerId > 0 ? $ownerId : null);
    }

    public static function canDeleteAny(): bool
    {
        // ADs must delete per-record (own postings only); Admin may bulk-delete.
        $user = auth()->user();
        if (! Hrms::can($user, 'HRMS_RECRUITMENT', 'delete')) {
            return false;
        }

        return HrmsAdPortalAccess::isAdmin($user);
    }
}
