<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Tables;

use App\Support\Hrms;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HrmsLeaveRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['employee.department', 'leaveType'])->orderByDesc('startDate')->orderByDesc('id'))
            ->columns([
                TextColumn::make('employee.employeeCode')
                    ->label('Code')
                    ->placeholder('—'),
                TextColumn::make('employee.full_name')
                    ->label('Employee'),
                TextColumn::make('leaveType.name')
                    ->label('Type')
                    ->placeholder('—'),
                TextColumn::make('startDate')
                    ->label('From')
                    ->date(),
                TextColumn::make('endDate')
                    ->label('To')
                    ->date(),
                TextColumn::make('totalDays')
                    ->label('Days')
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (): bool => Hrms::can(auth()->user(), 'HRMS_LEAVE', 'update')),
            ])
            ->recordActionsColumnLabel('Actions');
    }
}
