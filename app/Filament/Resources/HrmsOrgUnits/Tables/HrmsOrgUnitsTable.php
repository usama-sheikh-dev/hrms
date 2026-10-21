<?php

namespace App\Filament\Resources\HrmsOrgUnits\Tables;

use App\Filament\Actions\HrmsDeleteAction;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsSeatCapacityService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HrmsOrgUnitsTable
{
    public static function configure(Table $table, string $level): Table
    {
        $filters = [
            SelectFilter::make('status')
                ->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ])
                ->default('active'),
        ];

        if (HrmsOrganogram::usesOfficeScope($level)) {
            $filters[] = SelectFilter::make('officeScope')
                ->label('Office type')
                ->options(collect(HrmsOfficeScope::dropdownOptions())->pluck('name', 'id')->all())
                ->query(function (Builder $query, array $data): Builder {
                    $value = $data['value'] ?? null;

                    return filled($value)
                        ? HrmsOfficeScope::constrainQueryToType($query, (string) $value)
                        : $query;
                });
        }

        return $table
            ->modifyQueryUsing(function (Builder $query) use ($level) {
                // Query is already scoped to the tier model for this level.
                if ($level === HrmsOrganogram::LEVEL_WING) {
                    HrmsOrganogram::applyTierWingListScope($query);
                }
            })
            ->columns(self::columnsForLevel($level))
            ->filters($filters)
            ->recordActions([
                EditAction::make(),
                HrmsDeleteAction::make()
                    ->visible(fn (Model $record): bool => ! $record->isFixed && HrmsOrganogram::canDeleteUnit($record))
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
                    ->visible(fn (Model $record): bool => HrmsOrganogram::canActivateUnit($record))
                    ->action(function (Model $record): void {
                        $record->status = 'active';
                        $record->save();
                    }),
            ])
            ->recordActionsColumnLabel('Actions')
            ->defaultSort('id', 'desc');
    }

    /**
     * @return list<\Filament\Tables\Columns\Column>
     */
    private static function columnsForLevel(string $level): array
    {
        $cols = [
            TextColumn::make('name')->searchable()->sortable(),
        ];

        if (HrmsOrganogram::usesOfficeScope($level)) {
            $cols[] = TextColumn::make('officeScope')
                ->label('Office type')
                ->badge()
                ->color(fn (?string $state): string => HrmsOfficeScope::filamentBadgeColor($state))
                ->formatStateUsing(fn (?string $state): string => HrmsOfficeScope::label($state));
        }

        if ($level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $cols[] = TextColumn::make('parent.name')->label('Regional Office');
        }

        if ($level === HrmsOrganogram::LEVEL_SECTION) {
            $cols[] = TextColumn::make('parent.name')->label('Wing');
        }
        if ($level === HrmsOrganogram::LEVEL_SUB_SECTION_1) {
            $cols[] = TextColumn::make('parent.name')->label('Director');
            $cols[] = TextColumn::make('parent.parent.name')->label('Wing');
        }
        if ($level === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $cols[] = TextColumn::make('parent.name')->label('Deputy Director');
            $cols[] = TextColumn::make('parent.parent.name')->label('Director');
            $cols[] = TextColumn::make('parent.parent.parent.name')->label('Wing');
        }

        $cols[] = TextColumn::make('status')
            ->badge()
            ->color(fn (?string $state): string => $state === 'inactive' ? 'danger' : 'success');
        $cols[] = TextColumn::make('seat_capacity')
            ->label('Seats (filled / sanctioned)')
            ->getStateUsing(function (Model $record) use ($level): string {
                if (! in_array($level, [
                    HrmsOrganogram::LEVEL_WING,
                    HrmsOrganogram::LEVEL_SECTION,
                    HrmsOrganogram::LEVEL_SUB_SECTION_1,
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                ], true)) {
                    return '—';
                }

                $tierId = HrmsOrganogram::tierIdForRecord($record);

                if (! $tierId) {
                    return '—';
                }

                return HrmsSeatCapacityService::capacitySummary($level, $tierId);
            })
            ->badge()
            ->color(function (string $state): string {
                if (str_starts_with($state, 'Full')) {
                    return 'danger';
                }
                if ($state === '—') {
                    return 'gray';
                }

                return 'success';
            });

        return $cols;
    }
}
