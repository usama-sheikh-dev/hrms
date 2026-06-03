<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsJobs\Schemas;

use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class HrmsJobForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.hrms.jobs.job-form-fields')
                    ->columnSpanFull(),
            ]);
    }
}
