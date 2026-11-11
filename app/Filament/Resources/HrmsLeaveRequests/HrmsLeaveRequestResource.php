<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests;

use App\Filament\Resources\HrmsLeaveRequests\Pages\CreateHrmsLeaveRequest;
use App\Filament\Resources\HrmsLeaveRequests\Pages\EditHrmsLeaveRequest;
use App\Filament\Resources\HrmsLeaveRequests\Pages\ListHrmsLeaveRequests;
use App\Filament\Resources\HrmsLeaveRequests\Pages\ViewHrmsLeaveRequest;
use App\Filament\Resources\HrmsLeaveRequests\Schemas\HrmsLeaveRequestForm;
use App\Filament\Resources\HrmsLeaveRequests\Tables\HrmsLeaveRequestsTable;
use App\Models\HrmsLeaveRequest;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsRouting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmsLeaveRequestResource extends Resource
{
    protected static ?string $model = HrmsLeaveRequest::class;

    protected static ?string $slug = HrmsRouting::RESOURCE_LEAVE_REQUESTS;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Leave Management';

    protected static ?string $modelLabel = 'Leave record';

    protected static ?string $pluralModelLabel = 'Leave records';

    protected static ?int $navigationSort = 14;

    public static function form(Schema $schema): Schema
    {
        return HrmsLeaveRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmsLeaveRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsLeaveRequests::route('/'),
            'create' => CreateHrmsLeaveRequest::route('/create'),
            'view' => ViewHrmsLeaveRequest::route('/{record}'),
            'edit' => EditHrmsLeaveRequest::route('/{record}/edit'),
        ];
    }

    /**
     * /admin/leave-management — HRMS_EMPLOYEE (ESS) only. Admin/AD get 403.
     * Listing stays scoped to the signed-in employee's own records.
     */
    public static function canViewAny(): bool
    {
        $user = auth()->user();

        if (! Hrms::isEssOnlyUser($user)) {
            return false;
        }

        if (! Hrms::can($user, 'HRMS_LEAVE', 'read')) {
            return false;
        }

        return HrmsLeaveAccess::authEmployeeId($user) !== null;
    }

    public static function canAccess(): bool
    {
        return static::canViewAny() || static::canCreate();
    }

    /**
     * Create Leave is hidden for HRMS_EMPLOYEE (ESS) — view-only leave list.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canView($record): bool
    {
        $user = auth()->user();

        if (! Hrms::isEssOnlyUser($user) || ! Hrms::can($user, 'HRMS_LEAVE', 'read')) {
            return false;
        }

        return HrmsLeaveAccess::authEmployeeId($user) === (int) $record->employeeId;
    }

    /**
     * Edit / Update is hidden for HRMS_EMPLOYEE (ESS) — view-only leave list.
     */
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
