<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsShortTermProjects;

use App\Filament\Resources\HrmsPositionProjects\Schemas\HrmsPositionProjectForm;
use App\Filament\Resources\HrmsShortTermProjects\Pages\CreateHrmsShortTermProject;
use App\Filament\Resources\HrmsShortTermProjects\Pages\EditHrmsShortTermProject;
use App\Filament\Resources\HrmsShortTermProjects\Pages\ListHrmsShortTermProjects;
use App\Models\HrmsPositionProject;
use App\Support\Hrms;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HrmsShortTermProjectResource extends Resource
{
    protected static ?string $model = HrmsPositionProject::class;

    protected static ?string $slug = 'short-term-projects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Short Term Project List';

    protected static ?string $modelLabel = 'Short Term project';

    protected static ?string $pluralModelLabel = 'Short Term projects';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('category', HrmsPositionProject::CATEGORY_SHORT_TERM);
    }

    public static function form(Schema $schema): Schema
    {
        return HrmsPositionProjectForm::configure(
            $schema,
            isCreate: false,
            category: HrmsPositionProject::CATEGORY_SHORT_TERM,
        );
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
            'index' => ListHrmsShortTermProjects::route('/'),
            'create' => CreateHrmsShortTermProject::route('/create'),
            'edit' => EditHrmsShortTermProject::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SHORT_TERM_PROJECTS', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SHORT_TERM_PROJECTS', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SHORT_TERM_PROJECTS', 'update');
    }

    public static function canDisable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_SHORT_TERM_PROJECTS', 'update')) {
            return false;
        }

        return $record instanceof HrmsPositionProject && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_SHORT_TERM_PROJECTS', 'update')) {
            return false;
        }

        return $record instanceof HrmsPositionProject && $record->status === 'inactive';
    }

    public static function canDelete($record): bool
    {
        return static::canDisable($record);
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_SHORT_TERM_PROJECTS', 'delete');
    }

    public static function deleteSuccessNotification(Model|array|null $record): Notification
    {
        $name = null;

        if ($record instanceof HrmsPositionProject) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        $body = filled($name)
            ? 'You marked "'.$name.'" as inactive.'
            : 'This Short Term project was marked as inactive.';

        return Notification::make()
            ->success()
            ->title('Short Term project disabled')
            ->body($body);
    }
}
