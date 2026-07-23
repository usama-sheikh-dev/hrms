<?php

namespace App\Filament\Resources\HrmsDesignations\Tables;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Actions\HrmsDeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HrmsDesignationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['orgWing']))
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('orgWing.name')
                    ->label('Wing')
                    ->searchable(),
                TextColumn::make('level')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('createdAt')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updatedAt')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ])
                    ->default('active')
                    ->selectablePlaceholder(false)
                    ->indicateUsing(function (SelectFilter $filter, array $state): array {
                        $value = $state['value'] ?? null;

                        if (blank($value) || $value === 'active') {
                            return [];
                        }

                        $label = collect($filter->getOptions())
                            ->mapWithKeys(fn (string|array $optionLabel, string $optionValue): array => is_array($optionLabel) ? $optionLabel : [$optionValue => $optionLabel])
                            ->get($value);

                        if (blank($label)) {
                            return [];
                        }

                        $indicator = $filter->getIndicator();

                        if (! $indicator instanceof Indicator) {
                            $indicator = Indicator::make("{$indicator}: {$label}");
                        }

                        return [$indicator];
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                HrmsDeleteAction::make()
                    ->label('Mark as inactive')
                    ->modalHeading('Mark designation as inactive')
                    ->modalSubmitActionLabel('Mark as inactive'),
            ])
            ->recordActionsColumnLabel('Actions')
            ->toolbarActions([
                BulkActionGroup::make([
                    HrmsDeleteBulkAction::make()
                        ->label('Mark selected as inactive')
                        ->modalHeading('Mark selected designations as inactive')
                        ->modalSubmitActionLabel('Mark as inactive'),
                ]),
            ]);
    }
}
