<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAccommodationTypes\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class HrmsAccommodationTypeForm
{
    public static function configure(Schema $schema, bool $isCreate = false): Schema
    {
        $cols = HrmsFormLayout::sectionColumns();

        return $schema
            ->components([
                Section::make('Accommodation type')
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('Enter name'),
                        TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->maxLength(50)
                            ->disabled()
                            ->dehydrated()
                            ->default(fn (): string => $isCreate
                                ? \App\Services\HrmsCodeGenerator::next('ACC', 'hrms_accommodation_types', 'code')
                                : ''),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->searchable()
                            ->placeholder('Select status')
                            ->required(! $isCreate)
                            ->visible(! $isCreate),
                    ])
                    ->columns($cols),
            ]);
    }
}
