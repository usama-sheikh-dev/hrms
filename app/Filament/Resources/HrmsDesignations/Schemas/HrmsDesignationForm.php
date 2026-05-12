<?php

namespace App\Filament\Resources\HrmsDesignations\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Models\HrmsDepartment;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HrmsDesignationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Designation details')
                    ->schema([
                        TextInput::make('name')
                            ->label('Designation name')
                            ->placeholder('Designation name')
                            ->required()
                            ->maxLength(255),
                        Select::make('department_id')
                            ->label('Department')
                            ->options(fn () => HrmsDepartment::query()
                                ->where('status', 'active')
                                ->orderBy('name')
                                ->pluck('name', 'id'))
                            ->required()
                            ->native(true),
                        TextInput::make('level')
                            ->label('Level')
                            ->placeholder('Optional')
                            ->maxLength(50)
                            ->default(null),
                        Hidden::make('status')
                            ->default('active')
                            ->dehydrated(),
                    ])
                    ->columns(HrmsFormLayout::sectionColumns()),
            ]);
    }
}
