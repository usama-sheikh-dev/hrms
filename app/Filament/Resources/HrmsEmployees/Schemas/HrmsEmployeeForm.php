<?php

namespace App\Filament\Resources\HrmsEmployees\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;
use App\Models\AmsHrQualification;
use App\Models\HrmsDepartment;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsProject;
use App\Models\Province;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HrmsEmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        $cols = HrmsFormLayout::sectionColumns();

        $isCreate = fn ($livewire): bool => $livewire instanceof CreateHrmsEmployee;

        return $schema
            ->components([
                Section::make('Personal information')
                    ->description(fn ($livewire): ?string => $isCreate($livewire)
                        ? 'Enter name and contact details first. This step only creates the employee record.'
                        : null)
                    ->schema([
                        TextInput::make('first_name')
                            ->placeholder('First name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('last_name')
                            ->placeholder('Last name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->tel()
                            ->placeholder('Optional')
                            ->maxLength(20)
                            ->nullable(),
                        TextInput::make('cnic')
                            ->placeholder('Optional')
                            ->maxLength(20)
                            ->nullable(),
                        DatePicker::make('date_of_birth')
                            ->native(false),
                        Select::make('gender')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                                'other' => 'Other',
                            ])
                            ->native(true)
                            ->nullable(),
                        Textarea::make('address')
                            ->rows(3)
                            ->columnSpanFull(),
                        FileUpload::make('profile_photo')
                            ->label('Profile photo')
                            ->image()
                            ->disk('public')
                            ->directory('hrms/profile-photos')
                            ->imageResizeMode('cover')
                            ->maxSize(2048)
                            ->nullable()
                            ->columnSpanFull(),
                    ])
                    ->columns($cols),

                Section::make('Job information')
                    ->description(fn ($livewire): ?string => $isCreate($livewire)
                        ? 'Department, role, and employment type. Further service details can be set after the employee is saved.'
                        : null)
                    ->schema([
                        TextInput::make('employee_code')
                            ->label('Employee code')
                            ->disabled()
                            ->dehydrated()
                            ->visible(fn ($livewire) => ! $isCreate($livewire)),
                        Select::make('department_id')
                            ->label('Department')
                            ->options(fn () => HrmsDepartment::query()
                                ->where('status', 'active')
                                ->orderBy('name')
                                ->pluck('name', 'id'))
                            ->native(true)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (callable $set, $state) => $set('designation_id', null)),
                        Select::make('designation_id')
                            ->label('Designation')
                            ->options(function (callable $get) {
                                $deptId = $get('department_id');
                                if (! $deptId) {
                                    return [];
                                }

                                return HrmsDesignation::query()
                                    ->where('department_id', $deptId)
                                    ->where('status', 'active')
                                    ->orderBy('name')
                                    ->pluck('name', 'id');
                            })
                            ->native(true)
                            ->required()
                            ->disabled(fn (callable $get) => ! $get('department_id')),
                        Select::make('manager_id')
                            ->label('Manager')
                            ->options(function ($livewire): array {
                                $query = HrmsEmployee::query()
                                    ->where('status', 'active')
                                    ->where('is_active', true)
                                    ->orderBy('first_name')
                                    ->orderBy('last_name');

                                if (property_exists($livewire, 'record')
                                    && $livewire->record instanceof HrmsEmployee
                                    && $livewire->record->exists) {
                                    $query->whereKeyNot($livewire->record->getKey());
                                }

                                return $query->get()->mapWithKeys(fn (HrmsEmployee $e): array => [
                                    $e->id => $e->full_name.' ('.$e->employee_code.')',
                                ])->all();
                            })
                            ->native(true)
                            ->nullable(),
                        Select::make('employment_type')
                            ->options([
                                'full_time' => 'Full time',
                                'part_time' => 'Part time',
                                'contract' => 'Contract',
                                'intern' => 'Intern',
                            ])
                            ->default('full_time')
                            ->native(true)
                            ->required(),
                        DatePicker::make('joining_date')
                            ->required()
                            ->native(false),
                        Select::make('project_id')
                            ->label('Project')
                            ->options(fn () => HrmsProject::query()->orderBy('project_name')->get()->mapWithKeys(fn (HrmsProject $p) => [
                                $p->id => trim(($p->project_code ? $p->project_code.' — ' : '').$p->project_name),
                            ]))
                            ->native(true)
                            ->nullable(),
                    ])
                    ->columns($cols),

                Section::make('Official service and qualifications')
                    ->description('Official employee number, area of specialization, expected retirement, domicile for service rules, and highest recorded qualification.')
                    ->schema([
                        TextInput::make('emp_number')
                            ->label('Official employee number')
                            ->placeholder('Optional')
                            ->maxLength(50)
                            ->nullable()
                            ->unique(ignoreRecord: true),
                        TextInput::make('specialization')
                            ->label('Specialization')
                            ->placeholder('Optional')
                            ->maxLength(255)
                            ->nullable(),
                        DatePicker::make('date_of_retirement')
                            ->label('Date of retirement')
                            ->native(false)
                            ->nullable(),
                        Select::make('domicile_province_id')
                            ->label('Domicile (province)')
                            ->options(fn () => Province::query()->orderBy('provinceName')->pluck('provinceName', 'provinceId'))
                            ->native(true)
                            ->nullable(),
                        Select::make('qualification_id')
                            ->label('Qualification')
                            ->options(fn () => AmsHrQualification::query()
                                ->where('active', 1)
                                ->orderBy('index_no')
                                ->pluck('name', 'id'))
                            ->native(true)
                            ->nullable(),
                    ])
                    ->columns($cols)
                    ->collapsible()
                    ->collapsed(fn ($livewire): bool => $isCreate($livewire)),
            ]);
    }
}
