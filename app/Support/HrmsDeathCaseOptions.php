<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDeathCause;
use Illuminate\Support\Facades\Schema;

final class HrmsDeathCaseOptions
{
    /**
     * @return array<int|string, string>
     */
    public static function causeOptions(): array
    {
        if (! self::catalogReady()) {
            return [];
        }

        return HrmsDeathCause::selectOptions();
    }

    public static function causeLabel(int|string|null $value): string
    {
        if (! self::catalogReady()) {
            return filled($value) ? (string) $value : '—';
        }

        return HrmsDeathCause::labelFor($value);
    }

    /**
     * @return list<string>
     */
    public static function activeCauseIds(): array
    {
        if (! self::catalogReady()) {
            return [];
        }

        return HrmsDeathCause::activeIds();
    }

    private static function catalogReady(): bool
    {
        try {
            return Schema::hasTable('hrms_death_cause');
        } catch (\Throwable) {
            return false;
        }
    }
}
