<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsDisciplinaryPenalties
{
    public const TYPE_MAJOR = 'major';

    public const TYPE_MINOR = 'minor';

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_MAJOR => __('Major'),
            self::TYPE_MINOR => __('Minor'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function penaltyOptions(?string $type = null): array
    {
        $minor = [
            'censure' => __('Censure'),
            'withholding_increment' => __('Withholding of increment'),
            'withholding_promotion' => __('Withholding of promotion'),
            'recovery_from_pay' => __('Recovery from pay'),
            'reduction_lower_stage' => __('Reduction to a lower stage in time-scale'),
        ];

        $major = [
            'reduction_lower_post' => __('Reduction to a lower post / time-scale'),
            'compulsory_retirement' => __('Compulsory retirement'),
            'removal_from_service' => __('Removal from service'),
            'dismissal_from_service' => __('Dismissal from service'),
        ];

        return match ($type) {
            self::TYPE_MINOR => $minor,
            self::TYPE_MAJOR => $major,
            default => $minor + $major,
        };
    }

    public static function typeLabel(?string $type): string
    {
        return self::typeOptions()[$type] ?? (string) ($type ?: '—');
    }

    public static function penaltyLabel(?string $penalty): string
    {
        if (! filled($penalty)) {
            return '—';
        }

        $all = self::penaltyOptions();

        return $all[$penalty] ?? ucfirst(str_replace('_', ' ', (string) $penalty));
    }

    public static function isValidPenaltyForType(?string $type, ?string $penalty): bool
    {
        if (! filled($penalty)) {
            return false;
        }

        return array_key_exists((string) $penalty, self::penaltyOptions($type));
    }
}
