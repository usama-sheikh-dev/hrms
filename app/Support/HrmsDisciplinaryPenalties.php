<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsPenalty;
use App\Models\HrmsPenaltyType;
use Illuminate\Support\Facades\Schema;

/**
 * Disciplinary dropdown helpers — options come from hrms_penalty_types / hrms_penalties.
 */
final class HrmsDisciplinaryPenalties
{
    /**
     * @return array<int|string, string>
     */
    public static function typeOptions(): array
    {
        if (! self::tablesReady()) {
            return [];
        }

        return HrmsPenaltyType::selectOptions();
    }

    /**
     * @return array<int|string, string>
     */
    public static function penaltyOptions(int|string|null $penaltyTypeId = null): array
    {
        if (! self::tablesReady()) {
            return [];
        }

        return HrmsPenalty::selectOptionsForType($penaltyTypeId);
    }

    public static function typeLabel(int|string|null $type): string
    {
        if (! filled($type)) {
            return '—';
        }

        if (self::tablesReady() && is_numeric($type)) {
            $name = HrmsPenaltyType::query()->whereKey((int) $type)->value('name');
            if (filled($name)) {
                return (string) $name;
            }
        }

        $options = self::typeOptions();
        if (array_key_exists($type, $options)) {
            return (string) $options[$type];
        }

        $needle = strtolower(trim((string) $type));
        foreach ($options as $name) {
            if (strtolower((string) $name) === $needle) {
                return (string) $name;
            }
        }

        return match ($needle) {
            'major' => __('Major'),
            'minor' => __('Minor'),
            default => (string) $type,
        };
    }

    public static function penaltyLabel(int|string|null $penalty): string
    {
        if (! filled($penalty)) {
            return '—';
        }

        if (self::tablesReady() && is_numeric($penalty)) {
            $name = HrmsPenalty::query()->whereKey((int) $penalty)->value('name');
            if (filled($name)) {
                return (string) $name;
            }
        }

        $all = self::tablesReady()
            ? HrmsPenalty::query()->active()->orderBy('sortOrder')->pluck('name', 'id')->all()
            : [];

        if (array_key_exists($penalty, $all)) {
            return (string) $all[$penalty];
        }

        $needle = strtolower(trim((string) $penalty));
        foreach ($all as $name) {
            if (strtolower((string) $name) === $needle) {
                return (string) $name;
            }
        }

        return ucfirst(str_replace('_', ' ', (string) $penalty));
    }

    public static function isValidPenaltyForType(int|string|null $type, int|string|null $penalty): bool
    {
        if (! filled($penalty) || ! filled($type)) {
            return false;
        }

        if (! self::tablesReady()) {
            return false;
        }

        return HrmsPenalty::belongsToType($penalty, $type);
    }

    /**
     * @return list<string>
     */
    public static function activeTypeIds(): array
    {
        if (! self::tablesReady()) {
            return [];
        }

        return HrmsPenaltyType::activeIds();
    }

    private static function tablesReady(): bool
    {
        static $ready = null;

        if ($ready !== null) {
            return $ready;
        }

        try {
            $ready = Schema::hasTable('hrms_penalty_types') && Schema::hasTable('hrms_penalties');
        } catch (\Throwable) {
            $ready = false;
        }

        return $ready;
    }
}
