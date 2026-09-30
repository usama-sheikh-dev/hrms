<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pay-scale name normalization helpers (legacy string matching / imports).
 * Canonical per-type options live in hrms_pay_scales.name.
 */
final class HrmsPayScaleGrades
{
    /**
     * @return list<string>
     * @deprecated Prefer HrmsPayScale::selectOptionsForEmployeeType()
     */
    public static function all(): array
    {
        $grades = [];

        for ($i = 1; $i <= 22; $i++) {
            $grades[] = 'BPS-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $grades[] = 'BPS-'.$i;
        }

        for ($i = 1; $i <= 12; $i++) {
            $grades[] = 'PPS-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $grades[] = 'PPS-'.$i;
        }

        $grades[] = 'SPPS-I';
        $grades[] = 'SPPS-II';
        $grades[] = 'SPPS-III';
        $grades[] = 'Lump-Sum Pay';

        return array_values(array_unique($grades));
    }

    /**
     * @return array<string, string>
     * @deprecated Prefer HrmsPayScale::selectOptionsForEmployeeType()
     */
    public static function selectOptions(): array
    {
        $options = [];

        for ($i = 1; $i <= 22; $i++) {
            $label = 'BPS-'.$i;
            $options[$label] = $label;
        }

        for ($i = 1; $i <= 12; $i++) {
            $label = 'PPS-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $options[$label] = $label;
        }

        foreach (['SPPS-I', 'SPPS-II', 'SPPS-III', 'Lump-Sum Pay'] as $label) {
            $options[$label] = $label;
        }

        return $options;
    }

    public static function normalize(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $raw = trim((string) $value);
        $normalized = strtoupper(preg_replace('/\s+/', '-', $raw) ?: $raw);

        if (preg_match('/^BPS-?0*(\d{1,2})$/i', $normalized, $m)) {
            return 'BPS-'.(int) $m[1];
        }

        if (preg_match('/^PPS-?0*(\d{1,2})$/i', $normalized, $m)) {
            return 'PPS-'.str_pad((string) ((int) $m[1]), 2, '0', STR_PAD_LEFT);
        }

        if (preg_match('/^SPPS-?(I{1,3}|1|2|3)$/i', $normalized, $m)) {
            $roman = strtoupper((string) $m[1]);
            $map = ['1' => 'I', '2' => 'II', '3' => 'III', 'I' => 'I', 'II' => 'II', 'III' => 'III'];

            return 'SPPS-'.($map[$roman] ?? $roman);
        }

        if (preg_match('/^LUMP[-_]?SUM/i', $normalized)) {
            return 'Lump-Sum Pay';
        }

        return $raw;
    }
}
