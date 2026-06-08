<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsDesignations\Schemas;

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
                            ->placeholder('e.g. Assistant Director')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('level')
                            ->label('Level / BPS')
                            ->placeholder('Optional — auto-filled from role')
                            ->maxLength(50),
                    ])
                    ->columns(2),
                Section::make('NAVTTC role & hierarchy')
                    ->schema(array_merge(
                        HrmsDesignationNavttcHierarchyForm::schema(),
                        HrmsDesignationLegacyOrgForm::schema(),
                    ))
                    ->columns(1),
            ]);
    }
}
