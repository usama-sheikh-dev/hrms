<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsMedicalReimbursementOptions
{
    public const NATURE_EMERGENCY = 'emergency';

    public const NATURE_NORMAL = 'normal';

    /**
     * @return array<string, string>
     */
    public static function natureOfTreatmentOptions(): array
    {
        return [
            self::NATURE_EMERGENCY => __('Emergency'),
            self::NATURE_NORMAL => __('Normal'),
        ];
    }

    public static function natureLabel(?string $value): string
    {
        return self::natureOfTreatmentOptions()[$value] ?? (string) ($value ?: '—');
    }

    /**
     * Soft badge classes per nature of treatment (Employee Records list chips).
     * Each known type gets a unique palette hue.
     */
    public static function badgeClassForNature(?string $value): string
    {
        $needle = strtolower(trim((string) $value));

        return match ($needle) {
            self::NATURE_EMERGENCY => 'bg-danger/10 text-danger',
            self::NATURE_NORMAL => 'bg-info/10 text-info',
            default => 'bg-secondary/10 text-secondary',
        };
    }
}
