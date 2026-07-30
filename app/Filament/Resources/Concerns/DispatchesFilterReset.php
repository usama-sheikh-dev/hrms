<?php

declare(strict_types=1);

namespace App\Filament\Resources\Concerns;

trait DispatchesFilterReset
{
    protected function dispatchFiltersReset(): void
    {
        $this->dispatch('filters-reset');
    }
}
