<?php

namespace App\Filament\Resources\Concerns;

use Illuminate\Contracts\Support\Htmlable;

trait InteractsWithHrmsFilamentTheme
{
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
