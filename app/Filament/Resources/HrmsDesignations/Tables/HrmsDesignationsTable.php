<?php

namespace App\Filament\Resources\HrmsDesignations\Tables;

use App\Filament\Actions\HrmsDeleteAction;
use App\Filament\Actions\HrmsDeleteBulkAction;
use App\Filament\Resources\HrmsDesignations\HrmsDesignationResource;
use App\Models\HrmsDesignation;
use Filament\Actions\Action;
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
            ->modifyQueryUsing(fn ($query) => $query->with(['orgWing.department:id,name', 'payScale']))
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('orgWing.name')
                    ->label('Wing')
                    ->getStateUsing(fn ($record): string => (string) ($record->orgWing?->name ?: '—')),
                TextColumn::make('payScale.name')
                    ->label('Pay Scale Grade')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'inactive' ? 'danger' : 'success'),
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
                    ->label('Inactive')
                    ->modalHeading('Inactive')
                    ->modalSubmitActionLabel('Inactive'),
                Action::make('activate')
                    ->label('Active')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Active')
                    ->modalSubmitActionLabel('Active')
                    ->visible(fn (HrmsDesignation $record): bool => HrmsDesignationResource::canEnable($record))
                    ->action(function (HrmsDesignation $record): void {
                        $record->status = 'active';
                        $record->save();
                    }),
            ])
            ->recordActionsColumnLabel('Actions')
            ->toolbarActions([
                BulkActionGroup::make([
                    HrmsDeleteBulkAction::make()
                        ->label('Inactive')
                        ->modalHeading('Inactive')
                        ->modalSubmitActionLabel('Inactive'),
                ]),
            ]);
    }
}
