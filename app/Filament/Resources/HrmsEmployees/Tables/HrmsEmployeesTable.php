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
            ->recordTitleAttribute('employeeCode')
            ->columnManager(false)
            ->modifyQueryUsing(fn ($query) => $query
                ->where('isActive', true)
                ->with([
                    'orgWing',
                    'position',
                    'designation',
                    'employeeType',
                    'manager',
                    'domicileProvince',
                    'hrQualification',
                ])
                ->orderBy('lastName')
                ->orderBy('firstName'))
            ->emptyStateHeading('No employee yet')
            ->emptyStateDescription('Add an employee to see them listed here.')
            ->columns([
                TextColumn::make('fullName')
                    ->label('Full name')
                    ->getStateUsing(fn (HrmsEmployee $record): string => $record->full_name)
                    ->searchable(query: function ($query, string $search): void {
                        $query->where(function ($q) use ($search) {
                            $q->where('fullName', 'LIKE', "%{$search}%")
                                ->orWhere('firstName', 'LIKE', "%{$search}%")
                                ->orWhere('lastName', 'LIKE', "%{$search}%");
                        });
                    }),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->placeholder('—'),
                TextColumn::make('cnic')
                    ->label('CNIC')
                    ->placeholder('—'),
                TextColumn::make('gender')
                    ->label('Gender')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'male' => 'Male',
                        'female' => 'Female',
                        'other' => 'Other',
                        default => '—',
                    })
                    ->placeholder('—'),
                TextColumn::make('dateOfBirth')
                    ->label('Date of birth')
                    ->date()
                    ->placeholder('—'),
                TextColumn::make('employeeCode')
                    ->label('Employee code')
                    ->searchable(),
                TextColumn::make('empNumber')
                    ->label('File Number')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('orgWing.name')
                    ->label('Wing'),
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
                TextColumn::make('dateOfRetirement')
                    ->label('Retirement')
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
                    ->relationship('orgWing', 'name')
                    ->label('Wing'),
            ])
            ->recordActions([
                EditAction::make(),
                HrmsDeleteAction::make()
                    ->label('Delete')
                    ->modalHeading('Delete employee')
                    ->modalSubmitActionLabel('Delete')
                    ->successNotification(
                        fn (DeleteAction $action): Notification => HrmsEmployeeResource::deleteSuccessNotification($action->getRecord())
                    ),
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
