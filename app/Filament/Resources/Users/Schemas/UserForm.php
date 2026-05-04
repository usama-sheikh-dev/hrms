<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account Information')
                    ->schema([
                        TextInput::make('name')
                            ->label('Username')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->lowercase()
                            ->helperText('Username must be unique and lowercase'),
                        
                        TextInput::make('email')
                            ->label('Email Address')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->lowercase()
                            ->helperText('Email must be unique and lowercase'),
                        
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn ($livewire) => $livewire instanceof \App\Filament\Resources\Users\Pages\CreateUser)
                            ->dehydrated(fn ($state) => filled($state))
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->helperText(fn ($livewire) => $livewire instanceof \App\Filament\Resources\Users\Pages\EditUser 
                                ? 'Leave blank to keep current password' 
                                : 'Minimum 8 characters'),
                        
                        TextInput::make('password_confirmation')
                            ->label('Confirm Password')
                            ->password()
                            ->revealable()
                            ->required(fn ($livewire, $get) => filled($get('password')))
                            ->same('password')
                            ->dehydrated(false)
                            ->visible(fn ($livewire, $get) => filled($get('password')))
                            ->helperText('Must match the password above'),
                    ])
                    ->columns(2),
                
                Section::make('Role & Status')
                    ->schema([
                        Select::make('roles')
                            ->label('Role')
                            ->relationship('roles', 'name')
                            ->multiple(false)
                            ->options([
                                'user' => 'User',
                                'admin' => 'Admin',
                                'convenor' => 'Convenor',
                                'assessor' => 'Assessor',
                            ])
                            ->required()
                            ->preload()
                            ->native(false)
                            ->helperText('Select the user role'),
                        
                        Select::make('approve')
                            ->label('Approval Status')
                            ->options([
                                0 => 'Pending',
                                1 => 'Approved',
                            ])
                            ->required()
                            ->default(0)
                            ->native(false)
                            ->helperText('User approval status'),
                        
                        Toggle::make('otp_verified')
                            ->label('OTP Verified')
                            ->default(false)
                            ->helperText('Email verification status'),
                        
                        DateTimePicker::make('email_verified_at')
                            ->label('Email Verified At')
                            ->displayFormat('d M Y, H:i')
                            ->disabled()
                            ->dehydrated()
                            ->visible(fn ($record) => $record && $record->email_verified_at),
                    ])
                    ->columns(2),
            ]);
    }
}
