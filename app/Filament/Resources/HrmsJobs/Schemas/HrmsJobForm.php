<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class HrmsJobForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Job details')
                    ->schema([
                        View::make('filament.resources.hrms.jobs.job-form-fields'),
                    ])
                    ->columns(1),
            ]);
    }
}
