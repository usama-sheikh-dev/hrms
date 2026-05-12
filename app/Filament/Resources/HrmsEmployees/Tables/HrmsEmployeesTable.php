<?php

namespace App\Filament\Resources\HrmsEmployees\Tables;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Actions\HrmsDeleteBulkAction;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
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
            ->recordTitleAttribute('employee_code')
            ->columnManager(false)
            ->modifyQueryUsing(fn ($query) => $query
                ->where('is_active', true)
                ->with([
                    'department',
                    'designation',
                    'manager',
                    'project',
                    'domicileProvince',
                    'hrQualification',
                ])
                ->orderBy('last_name')
                ->orderBy('first_name'))
            ->emptyStateHeading('No employees yet')
            ->emptyStateDescription('Add an employee to see them listed here.')
            ->columns([
                TextColumn::make('first_name')
                    ->label('First name')
                    ->searchable(),
                TextColumn::make('last_name')
                    ->label('Last name')
                    ->searchable(),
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
                TextColumn::make('date_of_birth')
                    ->label('Date of birth')
                    ->date()
                    ->placeholder('—'),
                TextColumn::make('employee_code')
                    ->label('Employee code')
                    ->searchable(),
                TextColumn::make('emp_number')
                    ->label('Emp #')
                    ->searchable(),
                TextColumn::make('department.name')
                    ->label('Department'),
                TextColumn::make('designation.name')
                    ->label('Designation'),
                TextColumn::make('employment_type')
                    ->badge(),
                TextColumn::make('joining_date')
                    ->label('Joining date')
                    ->date(),
                TextColumn::make('specialization')
                    ->label('Specialization')
                    ->placeholder('—')
                    ->limit(40),
                TextColumn::make('date_of_retirement')
                    ->label('Retirement')
                    ->date()
                    ->placeholder('—'),
                TextColumn::make('domicileProvince.provinceName')
                    ->label('Domicile')
                    ->placeholder('—'),
                TextColumn::make('hrQualification.name')
                    ->label('Qualification')
                    ->placeholder('—'),
                TextColumn::make('project.project_name')
                    ->label('Project')
                    ->placeholder('—'),
                TextColumn::make('manager.full_name')
                    ->label('Manager')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('department_id')
                    ->relationship('department', 'name')
                    ->label('Department'),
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
                        ->modalHeading('Delete selected employees')
                        ->modalSubmitActionLabel('Delete'),
                ]),
            ]);
    }
}
