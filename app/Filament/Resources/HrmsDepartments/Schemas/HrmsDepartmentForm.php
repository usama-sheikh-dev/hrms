<?php

namespace App\Filament\Resources\HrmsDepartments\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HrmsDepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Department details')
                    ->schema([
                        TextInput::make('name')
                            ->label('Department name')
                            ->placeholder('Department name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->label('Code')
                            ->placeholder('Optional')
                            ->maxLength(50)
                            ->default(null),
                    ])
                    ->columns(HrmsFormLayout::sectionColumns()),
            ]);
    }
}
