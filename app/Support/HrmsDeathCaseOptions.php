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
     * Soft badge classes per death cause (Employee Records list chips).
     */
    public static function badgeClassForCause(?string $name, int|string|null $causeId = null): string
    {
        return self::badgeClassFromPalette($name, $causeId);
    }

    /**
     * Soft badge classes per place of death (Employee Records list chips).
     */
    public static function badgeClassForPlace(?string $place): string
    {
        return self::badgeClassFromPalette($place, null, 3);
    }

    /**
     * Soft badge classes for document Yes/No (Employee Records list chips).
     */
    public static function badgeClassForDocument(?string $value): string
    {
        $needle = strtolower(trim((string) $value));

        return match ($needle) {
            'yes', '1', 'true' => 'bg-success/10 text-success',
            'no', '0', 'false' => 'bg-danger/10 text-danger',
            default => 'bg-secondary/10 text-secondary',
        };
    }

    /**
     * Stable unique slot from the theme soft-badge palette.
     */
    private static function badgeClassFromPalette(?string $label, int|string|null $id = null, int $offset = 0): string
    {
        $palette = [
            'bg-primary/10 text-primary',
            'bg-info/10 text-info',
            'bg-tealmain/10 text-tealmain',
            'bg-indigomain/10 text-indigomain',
            'bg-purplemain/10 text-purplemain',
            'bg-orangemain/10 text-orangemain',
            'bg-success/10 text-success',
            'bg-secondary/10 text-secondary',
        ];

        if (filled($id) && is_numeric($id)) {
            $index = (((int) $id) - 1 + $offset) % count($palette);
            if ($index < 0) {
                $index = 0;
            }

            return $palette[$index];
        }

        $needle = strtolower(trim((string) $label));
        if ($needle === '') {
            return 'bg-secondary/10 text-secondary';
        }

        $hash = crc32($needle);

        return $palette[($hash + $offset) % count($palette)];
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
