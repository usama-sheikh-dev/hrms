<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests;

use App\Filament\Resources\HrmsLeaveRequests\Pages\CreateHrmsLeaveRequest;
use App\Filament\Resources\HrmsLeaveRequests\Pages\EditHrmsLeaveRequest;
use App\Filament\Resources\HrmsLeaveRequests\Pages\ListHrmsLeaveRequests;
use App\Filament\Resources\HrmsLeaveRequests\Schemas\HrmsLeaveRequestForm;
use App\Filament\Resources\HrmsLeaveRequests\Tables\HrmsLeaveRequestsTable;
use App\Models\HrmsLeaveRequest;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmsLeaveRequestResource extends Resource
{
    protected static ?string $model = HrmsLeaveRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Leave';

    protected static ?string $modelLabel = 'Leave request';

    protected static ?string $pluralModelLabel = 'Leave requests';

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
            'edit' => EditHrmsLeaveRequest::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_LEAVE', 'read');
    }

    public static function canCreate(): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_LEAVE', 'create')) {
            return false;
        }

        if (HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user())) {
            return true;
        }

        return HrmsLeaveAccess::authEmployeeId(auth()->user()) !== null;
    }

    public static function canEdit($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_LEAVE', 'update')) {
            return false;
        }

        if ($record->status !== 'pending') {
            return false;
        }

        if (HrmsLeaveAccess::isHrOrAdmin(auth()->user())) {
            return false;
        }

        return HrmsLeaveAccess::authEmployeeId(auth()->user()) === (int) $record->employeeId;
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
