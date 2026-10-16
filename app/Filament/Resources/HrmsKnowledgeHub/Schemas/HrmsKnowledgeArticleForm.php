<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsKnowledgeHub\Schemas;

use App\Filament\Resources\Concerns\HrmsFormLayout;
use App\Support\HrmsKnowledgeHubCatalog;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class HrmsKnowledgeArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Article details'))
                    ->description(__('Office policies, procedures, and organizational information for each employee.'))
                    ->schema([
                        Select::make('category')
                            ->label(__('Category'))
                            ->options(HrmsKnowledgeHubCatalog::categoryOptions())
                            ->searchable()
                            ->placeholder('Select category')
                            ->required(),
                        TextInput::make('title')
                            ->label(__('Title'))
                            ->required()
                            ->maxLength(255),
                        Textarea::make('summary')
                            ->label(__('Summary'))
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label(__('Content'))
                            ->rows(12)
                            ->required()
                            ->columnSpanFull(),
                        Select::make('status')
                            ->label(__('Status'))
                            ->options(HrmsKnowledgeHubCatalog::statusOptions())
                            ->searchable()
                            ->placeholder('Select Status')
                            ->required()
                            ->default('draft'),
                        TextInput::make('sortOrder')
                            ->label(__('Sort order'))
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                    ])
                    ->columns(HrmsFormLayout::sectionColumns()),
            ]);
    }
}
