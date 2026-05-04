<?php

namespace App\Filament\Resources\UserManagement\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserManagementTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function ($query) {
                return $query->whereHas('roles', function ($q) {
                        $q->whereHas('role', function ($r) {
                            $r->whereIn('roleCode', ['INST_REG_CONVENOR', 'INST_REG_ASSESSOR', 'INST_REG_COMMITTEE']);
                        });
                    })
                    ->with(['convenorInfo.wing', 'convenorInfo.designation', 'assessorInfo', 'roles']);
            })
            ->columns([
                TextColumn::make('name')
                    ->label('Full Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                
                TextColumn::make('username')
                    ->label('Username')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->color(fn (string $state): string => match (strtolower($state ?? '')) {
                        'convenor', 'convener' => 'info',
                        'assessor' => 'warning',
                        'committee' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match (strtolower($state ?? '')) {
                        'convenor', 'convener' => 'Convener',
                        'assessor' => 'Assessor',
                        'committee' => 'Committee',
                        default => ucfirst($state ?? ''),
                    })
                    ->sortable(),
                
                TextColumn::make('convenorInfo.convenerPhone')
                    ->label('Mobile')
                    ->default('-')
                    ->visible(fn ($record) => $record && $record->hasRole('INST_REG_CONVENOR')),
                
                TextColumn::make('assessorInfo.Mobile')
                    ->label('Mobile')
                    ->default('-')
                    ->visible(fn ($record) => $record && $record->hasRole('INST_REG_ASSESSOR')),
                
                TextColumn::make('convenorInfo.wing.wingName')
                    ->label('Wing/Section')
                    ->default('-')
                    ->visible(fn ($record) => $record && $record->hasRole('INST_REG_CONVENOR')),
                
                TextColumn::make('convenorInfo.designation.designationName')
                    ->label('Designation')
                    ->default('-')
                    ->visible(fn ($record) => $record && $record->hasRole('INST_REG_CONVENOR')),
                
                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('M d, Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}

