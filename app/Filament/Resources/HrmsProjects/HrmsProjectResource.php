<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsProjects;

use App\Filament\Resources\HrmsProjects\Pages\CreateHrmsProject;
use App\Filament\Resources\HrmsProjects\Pages\EditHrmsProject;
use App\Filament\Resources\HrmsProjects\Pages\ListHrmsProjects;
use App\Filament\Resources\HrmsProjects\Pages\ViewHrmsProject;
use App\Filament\Resources\HrmsProjects\Schemas\HrmsProjectForm;
use App\Models\HrmsProject;
use App\Support\Hrms;
use App\Support\HrmsPageAlert;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class HrmsProjectResource extends Resource
{
    protected static ?string $model = HrmsProject::class;

    protected static ?string $slug = 'projects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Projects';

    protected static ?string $modelLabel = 'Project';

    protected static ?string $pluralModelLabel = 'Projects';

    public static function form(Schema $schema): Schema
    {
        return HrmsProjectForm::configure($schema, isCreate: false);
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
            'index' => ListHrmsProjects::route('/'),
            'create' => CreateHrmsProject::route('/create'),
            'view' => ViewHrmsProject::route('/{record}'),
            'edit' => EditHrmsProject::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PROJECTS', 'read');
    }

    public static function canCreate(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PROJECTS', 'create');
    }

    public static function canView($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PROJECTS', 'read');
    }

    public static function canEdit($record): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PROJECTS', 'update');
    }

    public static function canDisable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_PROJECTS', 'update')) {
            return false;
        }

        return $record instanceof HrmsProject && $record->status === 'active';
    }

    public static function canEnable($record): bool
    {
        if (! Hrms::can(auth()->user(), 'HRMS_PROJECTS', 'update')) {
            return false;
        }

        return $record instanceof HrmsProject && $record->status === 'inactive';
    }

    public static function canDelete($record): bool
    {
        return static::canDisable($record);
    }

    public static function canDeleteAny(): bool
    {
        return Hrms::can(auth()->user(), 'HRMS_PROJECTS', 'delete');
    }

    public static function flashDeleteSuccess(Model|array|null $record): void
    {
        $name = null;

        if ($record instanceof HrmsProject) {
            $name = $record->name;
        } elseif (is_array($record)) {
            $name = $record['name'] ?? null;
        }

        HrmsPageAlert::success(
            filled($name)
                ? $name.' has been marked inactive.'
                : 'This project has been marked inactive.'
        );
    }
}
