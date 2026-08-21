<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsPositionProjects\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Models\HrmsProject;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class HrmsPositionProjectForm
{
    public static function configure(
        Schema $schema,
        bool $isCreate = false,
        string $category = HrmsProject::CATEGORY_PSDP,
    ): Schema {
        $cols = HrmsFormLayout::sectionColumns();
        $sectionTitle = $category === HrmsProject::CATEGORY_SHORT_TERM
            ? 'Short Term project'
            : 'PSDP project';

        return $schema
            ->components([
                Section::make($sectionTitle)
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Enter name'),
                        TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->maxLength(80)
                            ->disabled()
                            ->dehydrated()
                            ->default(fn (): string => $isCreate
                                ? \App\Services\HrmsCodeGenerator::next('PROJ', 'hrms_projects', 'code')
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
