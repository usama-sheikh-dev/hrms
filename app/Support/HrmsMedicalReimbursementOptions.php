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
}
