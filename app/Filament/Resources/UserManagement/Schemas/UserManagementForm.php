<?php

namespace App\Filament\Resources\UserManagement\Schemas;

use App\Models\Designation;
use App\Models\Wing;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class UserManagementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->schema([
                        TextInput::make('name')
                            ->label('Full Name')
                            ->required()
                            ->maxLength(255),
                        
                        TextInput::make('username')
                            ->label('Username')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Username must be unique'),
                        
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn ($livewire) => $livewire instanceof \App\Filament\Resources\UserManagement\Pages\CreateUserManagement)
                            ->dehydrated(fn ($state) => filled($state))
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->helperText(fn ($livewire) => $livewire instanceof \App\Filament\Resources\UserManagement\Pages\CreateUserManagement 
                                ? 'Minimum 8 characters' 
                                : 'Leave blank to keep current password'),
                        
                        Select::make('role')
                            ->label('Role')
                            ->options([
                                'convener' => 'Convener',
                                'assessor' => 'Assessor',
                                'committee' => 'Committee',
                            ])
                            ->required()
                            ->default('convener')
                            ->native(false)
                            ->live()
                            ->dehydrated(false) // Don't save this to database
                            ->afterStateUpdated(function ($state, $set) {
                                // Clear role-specific fields when role changes
                                if ($state === 'convener') {
                                    $set('cnic', null);
                                    $set('permanent_address', null);
                                    $set('bank_name', null);
                                    $set('account_no', null);
                                    $set('account_title', null);
                                    $set('qualification', null);
                                    $set('date_of_birth', null);
                                    $set('assessor_mobile', null);
                                } elseif ($state === 'assessor') {
                                    $set('mobile', null);
                                    $set('wing_id', null);
                                    $set('designation_id', null);
                                } else {
                                    // committee or other: clear both convener and assessor fields
                                    $set('mobile', null);
                                    $set('wing_id', null);
                                    $set('designation_id', null);
                                    $set('cnic', null);
                                    $set('permanent_address', null);
                                    $set('bank_name', null);
                                    $set('account_no', null);
                                    $set('account_title', null);
                                    $set('qualification', null);
                                    $set('date_of_birth', null);
                                    $set('assessor_mobile', null);
                                }
                            })
                            ->helperText('Select the user role'),
                    ])
                    ->columns(2),
                
                Section::make('Convener Information')
                    ->schema([
                        TextInput::make('mobile')
                            ->label('Mobile')
                            ->required(fn ($get) => $get('role') === 'convener')
                            ->maxLength(20)
                            ->visible(fn ($get) => $get('role') === 'convener'),
                        
                        Select::make('wing_id')
                            ->label('Wing/Section')
                            ->options(function () {
                                return Wing::all()->mapWithKeys(function ($wing) {
                                    return [$wing->wingId => $wing->wingName . ' - ' . $wing->departmentName];
                                });
                            })
                            ->required(fn ($get) => $get('role') === 'convener')
                            ->searchable()
                            ->visible(fn ($get) => $get('role') === 'convener'),
                        
                        Select::make('designation_id')
                            ->label('Designation')
                            ->options(function () {
                                return Designation::all()->pluck('designationName', 'id');
                            })
                            ->required(fn ($get) => $get('role') === 'convener')
                            ->searchable()
                            ->visible(fn ($get) => $get('role') === 'convener'),
                    ])
                    ->columns(3)
                    ->visible(fn ($get) => $get('role') === 'convener'),
                
                Section::make('Assessor Information')
                    ->schema([
                        TextInput::make('assessor_mobile')
                            ->label('Mobile')
                            ->required(fn ($get) => $get('role') === 'assessor')
                            ->maxLength(20)
                            ->visible(fn ($get) => $get('role') === 'assessor'),
                        
                        TextInput::make('cnic')
                            ->label('CNIC')
                            ->required(fn ($get) => $get('role') === 'assessor')
                            ->maxLength(20)
                            ->visible(fn ($get) => $get('role') === 'assessor'),
                        
                        Textarea::make('permanent_address')
                            ->label('Permanent Address')
                            ->required(fn ($get) => $get('role') === 'assessor')
                            ->rows(3)
                            ->maxLength(500)
                            ->visible(fn ($get) => $get('role') === 'assessor'),
                        
                        TextInput::make('bank_name')
                            ->label('Bank Name')
                            ->required(fn ($get) => $get('role') === 'assessor')
                            ->maxLength(255)
                            ->visible(fn ($get) => $get('role') === 'assessor'),
                        
                        TextInput::make('account_no')
                            ->label('Account Number')
                            ->required(fn ($get) => $get('role') === 'assessor')
                            ->maxLength(50)
                            ->visible(fn ($get) => $get('role') === 'assessor'),
                        
                        TextInput::make('account_title')
                            ->label('Account Title')
                            ->required(fn ($get) => $get('role') === 'assessor')
                            ->maxLength(255)
                            ->visible(fn ($get) => $get('role') === 'assessor'),
                        
                        TextInput::make('qualification')
                            ->label('Qualification')
                            ->required(fn ($get) => $get('role') === 'assessor')
                            ->maxLength(255)
                            ->visible(fn ($get) => $get('role') === 'assessor'),
                        
                        DatePicker::make('date_of_birth')
                            ->label('Date of Birth')
                            ->required(fn ($get) => $get('role') === 'assessor')
                            ->displayFormat('d/m/Y')
                            ->native(false)
                            ->visible(fn ($get) => $get('role') === 'assessor'),
                    ])
                    ->columns(2)
                    ->visible(fn ($get) => $get('role') === 'assessor'),
            ]);
    }
}

