<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Actions\HrmsDeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Username')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Email copied!'),
                
                TextColumn::make('roles.name')
                    ->label('Role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'user' => 'gray',
                        'admin' => 'success',
                        'convenor' => 'info',
                        'assessor' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'user' => 'User',
                        'admin' => 'Admin',
                        'convenor' => 'Convenor',
                        'assessor' => 'Assessor',
                        default => ucfirst($state),
                    })
                    ->sortable(),
                
                TextColumn::make('approve')
                    ->label('Status')
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        0 => 'warning',
                        1 => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (int $state): string => match ($state) {
                        0 => 'Pending',
                        1 => 'Approved',
                        default => 'Unknown',
                    })
                    ->sortable(),
                
                TextColumn::make('otp_verified')
                    ->label('Email Verified')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Verified' : 'Not Verified')
                    ->sortable(),
                
                TextColumn::make('email_verified_at')
                    ->label('Verified At')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->toggleable(),
                
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('M d, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles.name')
                    ->label('Role')
                    ->relationship('roles', 'name')
                    ->options([
                        'user' => 'User',
                        'admin' => 'Admin',
                        'convenor' => 'Convenor',
                        'assessor' => 'Assessor',
                    ]),
                
                SelectFilter::make('approve')
                    ->label('Approval Status')
                    ->options([
                        0 => 'Pending',
                        1 => 'Approved',
                    ]),
                
                SelectFilter::make('otp_verified')
                    ->label('Email Verified')
                    ->options([
                        1 => 'Verified',
                        0 => 'Not Verified',
                    ]),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    HrmsDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
