<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsAttendances\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class HrmsAttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Attendance record')
                    ->schema([
                        View::make('filament.resources.hrms.attendances.attendance-form-fields'),
                    ])
                    ->columns(1),
            ]);
    }
}
