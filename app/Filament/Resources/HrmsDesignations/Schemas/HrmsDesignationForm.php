<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HrmsDesignationForm
{
    public static function configure(Schema $schema): Schema
    {
        $cols = HrmsFormLayout::sectionColumns();

        return $schema
            ->components([
                Section::make('Designation details')
                    ->schema([
                        Select::make('employeeTypeId')
                            ->label('Employment Type')
                            ->options(fn (): array => HrmsEmployeeType::employmentDetailSelectOptions())
                            ->native(true)
                            ->required()
                            ->placeholder('Select employment type')
                            ->dehydrated(false),
                        TextInput::make('name')
                            ->label('Designation name')
                            ->placeholder('e.g. Assistant Director')
                            ->required()
                            ->maxLength(255),
                        Select::make('payScaleLabel')
                            ->label('Pay Scale')
                            ->options(fn (): array => self::payScaleSelectOptions())
                            ->native(true)
                            ->placeholder('Select pay scale')
                            ->nullable(),
                        Select::make('allowsTimeScale')
                            ->label('Time scale')
                            ->options([
                                '1' => 'Yes',
                                '0' => 'No',
                            ])
                            ->native(true)
                            ->required()
                            ->default('0')
                            ->placeholder('Select')
                            ->formatStateUsing(fn (mixed $state): string => filter_var($state, FILTER_VALIDATE_BOOLEAN) ? '1' : '0')
                            ->dehydrateStateUsing(fn (mixed $state): bool => (string) $state === '1'),
                    ])
                    ->columns($cols),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function payScaleSelectOptions(): array
    {
        return HrmsPayScale::query()
            ->orderBy('scaleType')
            ->orderBy('numericGrade')
            ->orderBy('label')
            ->get(['label', 'code'])
            ->mapWithKeys(function (HrmsPayScale $scale): array {
                $label = trim((string) ($scale->label ?: $scale->code));

                return $label !== '' ? [$label => $label] : [];
            })
            ->all();
    }
}
