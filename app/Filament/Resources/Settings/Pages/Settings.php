<?php

namespace App\Filament\Resources\Settings\Pages;

use Filament\Pages\Page;

class Settings extends Page
{
    protected static ?string $title = 'Settings';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?int $navigationSort = 100;

    protected string $view = 'filament.resources.settings.settings';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }
}

