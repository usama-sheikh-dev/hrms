<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsAccommodationType;
use Illuminate\Support\Facades\Schema;

final class HrmsHouseRequisitionOptions
{
    public const ACCOMMODATION_GOVT = 'government_owned';

    public const ACCOMMODATION_HIRED = 'hired';

    public const ALLOTTED_ESTATE = 'estate_office';

    public const ALLOTTED_PTCL = 'ptcl';

    public const ALLOTTED_ETC = 'etc';

    public const HIRING_SELF = 'self';

    public const HIRING_RENTED = 'rented';

    /**
     * @return array<string, string>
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
        return self::accommodationTypeOptions()[$value] ?? (string) ($value ?: '—');
    }
}
