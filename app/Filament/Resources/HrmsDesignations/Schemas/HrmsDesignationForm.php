<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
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
                        ViewField::make('allowsTimeScale')
                            ->hiddenLabel()
                            ->view('filament.resources.hrms.designations.partials.time-scale-checkbox')
                            ->default(false)
                            ->dehydrated(true),
                        ViewField::make('timeScaleDetails')
                            ->hiddenLabel()
                            ->view('filament.resources.hrms.designations.partials.time-scale-details')
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        Hidden::make('timeScaleBps')->dehydrated(true)->default(null),
                        Hidden::make('timeScaleDate')->dehydrated(true)->default(null),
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
