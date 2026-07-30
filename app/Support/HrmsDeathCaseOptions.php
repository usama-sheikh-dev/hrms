<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsDeathCaseOptions
{
    public const CAUSE_NATURAL = 'natural';

    public const CAUSE_ACCIDENTAL = 'accidental';

    public const CAUSE_ILLNESS = 'illness';

    public const CAUSE_IN_SERVICE = 'in_service';

    public const CAUSE_OTHER = 'other';

    /**
     * @return array<string, string>
     */
    public static function causeOptions(): array
    {
        return [
            self::CAUSE_NATURAL => __('Natural'),
            self::CAUSE_ACCIDENTAL => __('Accidental'),
            self::CAUSE_ILLNESS => __('Illness'),
            self::CAUSE_IN_SERVICE => __('In service / Martyrdom'),
            self::CAUSE_OTHER => __('Other'),
        ];
    }

    public static function causeLabel(?string $value): string
    {
        return self::causeOptions()[$value] ?? (string) ($value ?: '—');
    }

    /**
     * @return array<string, string>
     */
    public static function nextOfKinRelationOptions(): array
    {
        return [
            'spouse' => __('Spouse'),
            'father' => __('Father'),
            'mother' => __('Mother'),
            'son' => __('Son'),
            'daughter' => __('Daughter'),
            'brother' => __('Brother'),
            'sister' => __('Sister'),
            'other' => __('Other'),
        ];
    }

    public static function relationLabel(?string $value): string
    {
        return self::nextOfKinRelationOptions()[$value] ?? (string) ($value ?: '—');
    }
}
