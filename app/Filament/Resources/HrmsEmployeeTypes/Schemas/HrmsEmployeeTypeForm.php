<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployeeTypes\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsEmployeeTypeTerms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Checkbox;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class HrmsEmployeeTypeForm
{
    public static function configure(Schema $schema, bool $isCreate = false): Schema
    {
        $cols = HrmsFormLayout::sectionColumns();

        return $schema
            ->components([
                Section::make('Employee type')
                    ->description('Select a category, then enter the name. It is shown in the listing next to the category.')
                    ->schema([
                        Select::make('employeeTypeCategory')
                            ->label('Category')
                            ->options(fn (): array => $isCreate
                                ? HrmsEmployeeTypeCatalog::categoryOptions()
                                : [])
                            ->searchable()
                            ->required($isCreate)
                            ->live()
                            ->visible($isCreate)
                            ->dehydrated(false)
                            ->placeholder('Select category')
                            ->afterStateUpdated(function (callable $set, ?string $state): void {
                                $set('code', null);
                                $set('name', null);

                                $def = HrmsEmployeeTypeCatalog::defaultDefinitionForCategory($state);
                                if ($def === null) {
                                    return;
                                }

                                foreach ($def as $field => $value) {
                                    if (in_array($field, ['code', 'name', 'employeeTypeNotes'], true)) {
                                        continue;
                                    }

                                    $set($field, $value);
                                }
                            }),
                        TextInput::make('category')
                            ->label('Category')
                            ->visible(! $isCreate)
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(100)
                            ->visible(fn (callable $get): bool => ! $isCreate || filled($get('employeeTypeCategory')))
                            ->placeholder('Enter name')
                            ->disabled(fn (callable $get): bool => ! $isCreate && HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                        Hidden::make('code')
                            ->dehydrated(),
                        Hidden::make('sortOrder')
                            ->dehydrated(),
                        Select::make('calculationBasis')
                            ->label('Term calculation')
                            ->options([
                                HrmsEmployeeTypeTerms::BASIS_DOB_RETIREMENT_AGE => 'Till retirement age (from date of birth)',
                                HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION => 'Fixed term (from joining date)',
                            ])
                            ->searchable()
                            ->placeholder('Select term calculation')
                            ->required()
                            ->live()
                            ->disabled(fn (callable $get): bool => HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                        TextInput::make('retirementAgeYears')
                            ->label('Retirement age (years)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(100)
                            ->visible(fn (callable $get): bool => $get('calculationBasis') === HrmsEmployeeTypeTerms::BASIS_DOB_RETIREMENT_AGE)
                            ->required(fn (callable $get): bool => $get('calculationBasis') === HrmsEmployeeTypeTerms::BASIS_DOB_RETIREMENT_AGE)
                            ->disabled(fn (callable $get): bool => HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                        TextInput::make('durationYears')
                            ->label('Duration (years)')
                            ->numeric()
                            ->minValue(0)
                            ->visible(fn (callable $get): bool => $get('calculationBasis') === HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION)
                            ->disabled(fn (callable $get): bool => HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                        TextInput::make('durationMonths')
                            ->label('Duration (months)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(11)
                            ->visible(fn (callable $get): bool => $get('calculationBasis') === HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION)
                            ->disabled(fn (callable $get): bool => HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                        TextInput::make('durationDays')
                            ->label('Duration (days)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(366)
                            ->visible(fn (callable $get): bool => $get('calculationBasis') === HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION)
                            ->disabled(fn (callable $get): bool => HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                        Checkbox::make('isExtendable')
                            ->label('Term can be extended beyond the initial duration')
                            ->live()
                            ->visible(fn (callable $get): bool => $get('calculationBasis') === HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION)
                            ->disabled(fn (callable $get): bool => HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                        TextInput::make('maxExtensionYears')
                            ->label('Maximum extension (years)')
                            ->numeric()
                            ->minValue(1)
                            ->visible(fn (callable $get): bool => $get('calculationBasis') === HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION
                                && (bool) $get('isExtendable'))
                            ->disabled(fn (callable $get): bool => HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                        TextInput::make('durationLabel')
                            ->label('Tenure (display)')
                            ->maxLength(100)
                            ->disabled(fn (callable $get): bool => HrmsEmployeeTypeCatalog::isCanonical($get('code'))),
                    ])
                    ->columns($cols),
            ]);
    }
}
