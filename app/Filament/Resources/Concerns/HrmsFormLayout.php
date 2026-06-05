<?php

declare(strict_types=1);

namespace App\Filament\Resources\Concerns;

/**
 * Shared Filament section column layout for HRMS reference screens.
 */
final class HrmsFormLayout
{
    /**
     * Single column on small viewports, two columns from md up.
     *
     * @return array<string, int>
     */
    public static function sectionColumns(): array
    {
        return [
            'default' => 1,
            'sm' => 1,
            'md' => 2,
            'lg' => 2,
            'xl' => 2,
            '2xl' => 2,
        ];
    }
}
