<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Tables;

use App\Models\HrmsAttendance;
use App\Services\Hrms\HrmsAttendanceService;
use App\Support\Hrms;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use LogicException;

class HrmsAttendancesTable
{
    public static function configure(Table $table): Table
    {
        $monthOptions = [];
        for ($i = 0; $i < 18; $i++) {
            $d = now()->subMonths($i);
            $monthOptions[$d->format('Y-m')] = $d->format('M Y');
        }

        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['employee.department'])->orderByDesc('attendanceDate')->orderByDesc('id'))
            ->columns([
                TextColumn::make('employee.employeeCode')
                    ->label('Code')
                    ->searchable(),
                TextColumn::make('employee.full_name')
                    ->label('Employee')
                    ->searchable(['employee.firstName', 'employee.lastName']),
                TextColumn::make('employee.department.name')
                    ->label('Department')
                    ->placeholder('—'),
                TextColumn::make('attendanceDate')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('checkInTime')
                    ->label('Check-in')
                    ->placeholder('—'),
                TextColumn::make('checkOutTime')
                    ->label('Check-out')
                    ->placeholder('—'),
                TextColumn::make('totalHours')
                    ->label('Hours')
                    ->placeholder('—')
                    ->alignEnd(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'present' => 'Present',
                        'absent' => 'Absent',
                        'late' => 'Late',
                        'half_day' => 'Half day',
                        'on_leave' => 'On leave',
                        default => '—',
                    }),
            ])
            ->filters([
                SelectFilter::make('employeeId')
                    ->label('Employee')
                    ->relationship(
                        name: 'employee',
                        titleAttribute: 'lastName',
                        modifyQueryUsing: fn ($query) => $query
                            ->where('isActive', true)
                            ->orderBy('lastName'),
                    )
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'present' => 'Present',
                        'absent' => 'Absent',
                        'late' => 'Late',
                        'half_day' => 'Half day',
                        'on_leave' => 'On leave',
                    ]),
                SelectFilter::make('calendarMonth')
                    ->label('Month')
                    ->options($monthOptions)
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}$/', $value)) {
                            return $query;
                        }
                        [$y, $m] = explode('-', $value);

                        return $query
                            ->whereYear('attendanceDate', (int) $y)
                            ->whereMonth('attendanceDate', (int) $m);
                    }),
            ])
            ->recordActions([
                Action::make('checkInRow')
                    ->label('Check in')
                    ->icon('heroicon-o-arrow-right-start-on-rectangle')
                    ->color('success')
                    ->visible(function (HrmsAttendance $record): bool {
                        if (! Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update')) {
                            return false;
                        }
                        if ($record->checkInTime !== null) {
                            return false;
                        }

                        return $record->attendanceDate instanceof Carbon
                            && $record->attendanceDate->isToday();
                    })
                    ->requiresConfirmation()
                    ->action(function (HrmsAttendance $record): void {
                        try {
                            app(HrmsAttendanceService::class)->checkIn(
                                (int) $record->employeeId,
                                null,
                                now(),
                                (int) auth()->id()
                            );
                            Notification::make()->success()->title('Check-in recorded')->send();
                        } catch (LogicException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                Action::make('checkOutRow')
                    ->label('Check out')
                    ->icon('heroicon-o-arrow-left-start-on-rectangle')
                    ->color('warning')
                    ->visible(function (HrmsAttendance $record): bool {
                        if (! Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update')) {
                            return false;
                        }
                        if ($record->checkInTime === null || $record->checkOutTime !== null) {
                            return false;
                        }

                        return $record->attendanceDate instanceof Carbon
                            && $record->attendanceDate->isToday();
                    })
                    ->requiresConfirmation()
                    ->action(function (HrmsAttendance $record): void {
                        try {
                            app(HrmsAttendanceService::class)->checkOut(
                                (int) $record->employeeId,
                                null,
                                now(),
                                (int) auth()->id()
                            );
                            Notification::make()->success()->title('Check-out recorded')->send();
                        } catch (LogicException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                EditAction::make()
                    ->visible(fn (): bool => Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'update')),
            ])
            ->recordActionsColumnLabel('Actions');
    }
}
