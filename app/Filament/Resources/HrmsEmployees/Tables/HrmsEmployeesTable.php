<?php

namespace App\Filament\Resources\HrmsEmployees\Tables;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Actions\HrmsDeleteBulkAction;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployee;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HrmsEmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('fullName')
            ->columnManager(false)
            ->modifyQueryUsing(fn ($query) => $query
                ->with([
                    'orgWing.department:id,name',
                    'position',
                    'designation',
                    'employeeType',
                    'domicileProvince',
                    'hrQualification',
                ])
                ->orderByDesc('createdAt')
                ->orderByDesc('id'))
            ->emptyStateHeading('No employee yet')
            ->emptyStateDescription('Add an employee to see them listed here.')
            ->columns([
                TextColumn::make('fullName')
                    ->label('Full name')
                    ->getStateUsing(fn (HrmsEmployee $record): string => $record->full_name)
                    ->searchable(query: function ($query, string $search): void {
                        $query->where('fullName', 'LIKE', "%{$search}%");
                    }),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->placeholder('—'),
                TextColumn::make('cnic')
                    ->label('CNIC Number')
                    ->placeholder('—'),
                TextColumn::make('gender')
                    ->label('Gender')
                    ->formatStateUsing(fn (mixed $state): string => \App\Models\RefGender::labelFor($state))
                    ->placeholder('—'),
                TextColumn::make('dateOfBirth')
                    ->label('Date of birth')
                    ->date()
                    ->placeholder('—'),
                TextColumn::make('empNumber')
                    ->label('File Number')
                    ->getStateUsing(fn (HrmsEmployee $record): string => filled($record->empNumber)
                        ? (string) $record->empNumber
                        : '—')
                    ->description(fn (HrmsEmployee $record): string => $record->full_name)
                    ->searchable(query: function ($query, string $search): void {
                        $query->where(function ($nested) use ($search): void {
                            $nested
                                ->where('empNumber', 'LIKE', "%{$search}%")
                                ->orWhere('fullName', 'LIKE', "%{$search}%");
                        });
                    }),
                TextColumn::make('bioEmpId')
                    ->label('Employ ID (Bio)')
                    ->getStateUsing(fn (HrmsEmployee $record): string => filled($record->bioEmpId)
                        ? (string) $record->bioEmpId
                        : '—')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('orgWing.name')
                    ->label('Wing')
                    ->getStateUsing(fn (HrmsEmployee $record): string => (string) (
                        $record->orgWing?->name ?: '—'
                    )),
                TextColumn::make('position.name')
                    ->label('Designation')
                    ->getStateUsing(fn (HrmsEmployee $record): string => $record->position?->name
                        ?? $record->designation?->name
                        ?? '—'),
                TextColumn::make('employeeType.name')
                    ->label('Employee type')
                    ->badge(),
                TextColumn::make('joiningDate')
                    ->label('Joining date')
                    ->date(),
                TextColumn::make('specialization')
                    ->label('Specialization')
                    ->placeholder('—')
                    ->limit(40),
                TextColumn::make('employmentEnd')
                    ->label('Retirement')
                    ->getStateUsing(fn (HrmsEmployee $record): mixed => \App\Support\HrmsEmployeeTypeDetail::endDateString($record))
                    ->date()
                    ->placeholder('—'),
                TextColumn::make('domicileProvince.provinceName')
                    ->label('Domicile')
                    ->placeholder('—'),
                TextColumn::make('hrQualification.name')
                    ->label('Highest Qualification')
                    ->placeholder('—'),
                TextColumn::make('manager.full_name')
                    ->label('Manager')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('orgWingId')
                    ->label('Wing')
                    ->options(fn (): array => \App\Models\HrmsOrgWing::selectOptions()),
            ])
            ->recordActions([
                EditAction::make(),
                HrmsDeleteAction::make()
                    ->label('Delete')
                    ->modalHeading('Delete employee')
                    ->modalSubmitActionLabel('Delete')
                    ->successNotification(null)
                    ->after(function (DeleteAction $action): void {
                        HrmsEmployeeResource::flashDeleteSuccess($action->getRecord());
                    }),
            ])
            ->recordActionsColumnLabel('Actions')
            ->toolbarActions([
                BulkActionGroup::make([
                    HrmsDeleteBulkAction::make()
                        ->label('Delete selected')
                        ->modalHeading('Delete selected employee')
                        ->modalSubmitActionLabel('Delete'),
                ]),
            ]);
    }
}
