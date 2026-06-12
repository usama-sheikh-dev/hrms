<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsKnowledgeHub;

use App\Filament\Resources\HrmsKnowledgeHub\Pages\CreateHrmsKnowledgeArticle;
use App\Filament\Resources\HrmsKnowledgeHub\Pages\EditHrmsKnowledgeArticle;
use App\Filament\Resources\HrmsKnowledgeHub\Pages\ListHrmsKnowledgeArticles;
use App\Filament\Resources\HrmsKnowledgeHub\Pages\ViewHrmsKnowledgeArticle;
use App\Filament\Resources\HrmsKnowledgeHub\Schemas\HrmsKnowledgeArticleForm;
use App\Models\HrmsKnowledgeArticle;
use App\Support\Hrms;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmsKnowledgeHubResource extends Resource
{
    protected static ?string $model = HrmsKnowledgeArticle::class;

    protected static ?string $slug = 'knowledge-hub';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Knowledge Hub';

    protected static ?string $modelLabel = 'Knowledge article';

    protected static ?string $pluralModelLabel = 'Knowledge Hub';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return HrmsKnowledgeArticleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmsKnowledgeArticles::route('/'),
            'create' => CreateHrmsKnowledgeArticle::route('/create'),
            'edit' => EditHrmsKnowledgeArticle::route('/{record}/edit'),
            'view' => ViewHrmsKnowledgeArticle::route('/{record}'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ! Hrms::isEssOnlyUser($user)
            && (
                Hrms::can($user, 'HRMS_KNOWLEDGE_HUB', 'create')
                || Hrms::can($user, 'HRMS_KNOWLEDGE_HUB', 'update')
            );
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_KNOWLEDGE_HUB', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_KNOWLEDGE_HUB', 'update');
    }

    public static function canDelete($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_KNOWLEDGE_HUB', 'delete');
    }
}
