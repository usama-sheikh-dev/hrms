<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsLeaveRequests\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class HrmsLeaveRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Leave request')
                    ->schema([
                        View::make('filament.resources.hrms.leave-requests.leave-request-form-fields'),
                    ])
                    ->columns(1),
            ]);
    }
}
