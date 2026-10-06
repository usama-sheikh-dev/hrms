<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsAccommodationType;
use Illuminate\Support\Facades\Schema;

final class HrmsHouseRequisitionOptions
{
    /** @deprecated Legacy stored value before id-based catalog */
    public const ACCOMMODATION_GOVT = 'government_owned';

    /** @deprecated Legacy stored value before id-based catalog */
    public const ACCOMMODATION_HIRED = 'hired';

    public const ALLOTTED_ESTATE = 'estate_office';

    public const ALLOTTED_PTCL = 'ptcl';

    public const ALLOTTED_ETC = 'etc';

    public const HIRING_SELF = 'self';

    public const HIRING_RENTED = 'rented';

    /**
     * @return array<int|string, string>
     */
    public static function accommodationTypeOptions(): array
    {
        try {
            if (Schema::hasTable('hrms_accommodation_types')) {
                $options = HrmsAccommodationType::selectOptions();
                if ($options !== []) {
                    return $options;
                }
            }
        } catch (\Throwable) {
            // Fall back to hard-coded defaults before migration/seed.
        }

        return [
            self::ACCOMMODATION_GOVT => __('Govt. owned'),
            self::ACCOMMODATION_HIRED => __('Hired'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function allottedByOptions(): array
    {
        return [
            self::ALLOTTED_ESTATE => __('Estate Office'),
            self::ALLOTTED_PTCL => __('PTCL'),
            self::ALLOTTED_ETC => __('ETC'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function hiringTypeOptions(): array
    {
        return [
            self::HIRING_SELF => __('Self accommodation'),
            self::HIRING_RENTED => __('Rented accommodation'),
        ];
    }

    public static function accommodationLabel(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $options = self::accommodationTypeOptions();

        return $options[$value] ?? $options[(int) $value] ?? (string) $value;
    }

    public static function isGovernmentOwned(?string $value): bool
    {
        $code = strtolower(trim((string) $value));
        if ($code === '') {
            return false;
        }

        if (self::matchesHiredCode($code)) {
            return false;
        }

        if (self::matchesGovtCode($code)) {
            return true;
        }

        $label = strtolower(self::accommodationLabel($value));

        return str_contains($label, 'govt')
            || str_contains($label, 'government');
    }

    public static function isHired(?string $value): bool
    {
        $code = strtolower(trim((string) $value));
        if ($code === '') {
            return false;
        }

        if (self::matchesHiredCode($code)) {
            return true;
        }

        if (self::matchesGovtCode($code)) {
            return false;
        }

        $label = strtolower(self::accommodationLabel($value));

        return str_contains($label, 'hir')
            || str_contains($label, 'rent');
    }

    private static function matchesGovtCode(string $code): bool
    {
        return $code === strtolower(self::ACCOMMODATION_GOVT)
            || $code === 'acc-0001'
            || str_contains($code, 'govt')
            || str_contains($code, 'government');
    }

    private static function matchesHiredCode(string $code): bool
    {
        return $code === strtolower(self::ACCOMMODATION_HIRED)
            || $code === 'acc-0002'
            || ($code !== 'acc-0001' && str_contains($code, 'hir'));
    }
}
