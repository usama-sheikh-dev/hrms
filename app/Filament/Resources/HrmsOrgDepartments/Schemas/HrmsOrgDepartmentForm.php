<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsOrgDepartments\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class HrmsOrgDepartmentForm
{
    public static function configure(Schema $schema, bool $isCreate = false): Schema
    {
        $cols = HrmsFormLayout::sectionColumns();

        return $schema
            ->components([
                Section::make('Section/Portfolio')
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('Enter name'),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->searchable()
                            ->placeholder('Select Status')
                            ->required(),
                    ])
                    ->columns($cols),
            ]);
    }
}
