<?php

namespace App\Filament\Resources\HrmsOrgUnits\Schemas;

use App\Support\HrmsOrganogram;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class HrmsOrgUnitForm
{
    public static function configure(Schema $schema, string $level): Schema
    {
        $label = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$level] ?? 'Unit';

        return $schema->components([
            Section::make($label.' details')
                ->schema([
                    View::make('filament.resources.hrms.orgunits.org-unit-form-fields'),
                ])
                ->columns(1),
        ]);
    }
}
