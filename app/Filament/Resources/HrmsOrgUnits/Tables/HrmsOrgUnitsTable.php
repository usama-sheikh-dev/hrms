<?php

namespace App\Filament\Resources\HrmsOrgUnits\Tables;

use App\Filament\Actions\HrmsDeleteAction;
use App\Models\HrmsOrgUnit;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                ->options([
                    HrmsOfficeScope::HEAD_OFFICE => HrmsOfficeScope::label(HrmsOfficeScope::HEAD_OFFICE),
                    HrmsOfficeScope::REGIONAL_OFFICE => HrmsOfficeScope::label(HrmsOfficeScope::REGIONAL_OFFICE),
                    HrmsOfficeScope::SUB_OFFICE => HrmsOfficeScope::label(HrmsOfficeScope::SUB_OFFICE),
                ]);
        }

        return $table
            ->modifyQueryUsing(function (Builder $query) use ($level) {
                $query->where('level', $level)->with(['parent.parent.parent.parent']);

                if ($level === HrmsOrganogram::LEVEL_WING) {
                    HrmsOrganogram::applyDirectorGeneralWingScope($query);
                }
            })
            ->columns(self::columnsForLevel($level))
            ->filters($filters)
            ->recordActions([
                EditAction::make(),
                HrmsDeleteAction::make()
                    ->visible(fn (HrmsOrgUnit $record): bool => ! $record->isFixed)
                    ->label('Delete')
                    ->modalHeading('Remove organogram unit')
                    ->modalSubmitActionLabel('Remove'),
            ])
            ->recordActionsColumnLabel('Actions')
            ->defaultSort('name');
    }

    /**
     * @return list<\Filament\Tables\Columns\Column>
     */
    private static function columnsForLevel(string $level): array
    {
        $cols = [
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('code')->searchable()->sortable(),
        ];

        if (HrmsOrganogram::usesOfficeScope($level)) {
            $cols[] = TextColumn::make('officeScope')
                ->label('Office type')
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

        $cols[] = TextColumn::make('status')->badge();
        $cols[] = TextColumn::make('employee_placement_count')
            ->label('Staff')
            ->getStateUsing(fn (HrmsOrgUnit $record): int => $record->employeePlacementCount());

        return $cols;
    }
}
