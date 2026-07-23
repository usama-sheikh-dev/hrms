<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsPositionProjects;

use App\Filament\Resources\HrmsPositionProjects\Pages\CreateHrmsPositionProject;
use App\Filament\Resources\HrmsPositionProjects\Pages\EditHrmsPositionProject;
use App\Filament\Resources\HrmsPositionProjects\Pages\ListHrmsPositionProjects;
use App\Filament\Resources\HrmsPositionProjects\Schemas\HrmsPositionProjectForm;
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

class HrmsPositionProjectResource extends Resource
{
    protected static ?string $model = HrmsPositionProject::class;

    protected static ?string $slug = 'psdp-projects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'PSDP Project List';

    protected static ?string $modelLabel = 'PSDP project';

    protected static ?string $pluralModelLabel = 'PSDP projects';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('category', HrmsPositionProject::CATEGORY_PSDP);
    }

    public static function form(Schema $schema): Schema
    {
        return HrmsPositionProjectForm::configure($schema, isCreate: false, category: HrmsPositionProject::CATEGORY_PSDP);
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
            'index' => ListHrmsPositionProjects::route('/'),
            'create' => CreateHrmsPositionProject::route('/create'),
            'edit' => EditHrmsPositionProject::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PSDP_PROJECTS', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PSDP_PROJECTS', 'create');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PSDP_PROJECTS', 'update');
    }

    public static function canDisable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_PSDP_PROJECTS', 'update')) {
            return false;
        }

        return $record instanceof HrmsPositionProject && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_PSDP_PROJECTS', 'update')) {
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
        return Hrms::can(auth()->user(), 'HRMS_PSDP_PROJECTS', 'delete');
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
            : 'This PSDP project was marked as inactive.';

        return Notification::make()
            ->success()
            ->title('PSDP project disabled')
            ->body($body);
    }
}
