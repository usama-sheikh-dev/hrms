<?php

namespace App\Filament\Resources\HrmsDepartments\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class HrmsDepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Department details')
                    ->schema([
                        View::make('filament.resources.hrms.departments.department-form-fields'),
                    ])
                    ->columns(1),
            ]);
    }
}
