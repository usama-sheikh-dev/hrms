<?php

namespace App\Filament\Resources\HrmsDesignations\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class HrmsDesignationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Designation details')
                    ->schema([
                        View::make('filament.resources.hrms.designations.designation-form-fields'),
                    ])
                    ->columns(1),
            ]);
    }
}
