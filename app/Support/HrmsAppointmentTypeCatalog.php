<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Official NAVTTC appointment types and tenure rules (HR policy).
 */
final class HrmsAppointmentTypeCatalog
{
    public const CATEGORY_REGULAR = 'Regular';

    public const CATEGORY_CONTRACT = 'Contract';

    public const CATEGORY_DEPUTATION = 'Deputation';

    public const CATEGORY_CHARGE = 'Charge';

    /** @var list<string> */
    public const CANONICAL_CODES = [
        'regular',
        'promotion',
        'pps_6_months',
        'pps_1_year',
        'pps_5_years',
        'spps',
        'short_term_expert',
        'deputation',
        'acting_charge',
        'additional_charge',
        'current_charge',
        'resource_person',
    ];

    public static function isCanonical(?string $code): bool
    {
        return filled($code) && in_array($code, self::CANONICAL_CODES, true);
    }

    public static function categoryForCode(?string $code): string
    {
        return match ($code) {
            'regular', 'promotion' => self::CATEGORY_REGULAR,
            'pps_6_months', 'pps_1_year', 'pps_5_years', 'spps', 'short_term_expert' => self::CATEGORY_CONTRACT,
            'deputation' => self::CATEGORY_DEPUTATION,
            'acting_charge', 'additional_charge', 'current_charge', 'resource_person' => self::CATEGORY_CHARGE,
            default => __('Other'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_REGULAR => self::CATEGORY_REGULAR,
            self::CATEGORY_CONTRACT => self::CATEGORY_CONTRACT,
            self::CATEGORY_DEPUTATION => self::CATEGORY_DEPUTATION,
            self::CATEGORY_CHARGE => self::CATEGORY_CHARGE,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function defaultDefinitionForCategory(?string $category): ?array
    {
        if (! filled($category)) {
            return null;
        }

        foreach (self::definitions() as $def) {
            if (self::categoryForCode((string) $def['code']) === $category) {
                return $def;
            }
        }

        return null;
    }

    public static function normalizeNameForLookup(string $name): string
    {
        $name = trim($name);

        foreach (array_keys(self::categoryOptions()) as $categoryLabel) {
            $prefix = $categoryLabel.' — ';
            if (str_starts_with($name, $prefix)) {
                $name = trim(substr($name, strlen($prefix)));
                break;
            }
        }

        return trim((string) preg_replace('/ — (?:6 months|1 year|5 years)$/u', '', $name));
    }

    public static function resolveCodeForName(string $name, ?string $category = null): string
    {
        $name = trim($name);
        $normalized = self::normalizeNameForLookup($name);

        foreach (self::definitions() as $def) {
            $defName = (string) $def['name'];
            if (
                strcasecmp($defName, $name) !== 0
                && strcasecmp($defName, $normalized) !== 0
            ) {
                continue;
            }

            if (filled($category) && self::categoryForCode((string) $def['code']) !== $category) {
                continue;
            }

            return (string) $def['code'];
        }

        return HrmsAppointmentTypeCodes::fromName($normalized !== '' ? $normalized : $name);
    }

    /**
     * @return array<string, string> code => name
     */
    public static function typeOptionsForCategory(?string $category): array
    {
        if (! filled($category)) {
            return [];
        }

        $options = [];
        foreach (self::definitions() as $def) {
            $code = (string) $def['code'];
            if (self::categoryForCode($code) === $category) {
                $options[$code] = (string) $def['name'];
            }
        }

        return $options;
    }

    /**
     * @return array<string, string> name => name (for appointment-type selects)
     */
    public static function typeNameOptionsForCategory(?string $category): array
    {
        $names = array_values(self::typeOptionsForCategory($category));

        return array_combine($names, $names) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function definitionForNameInCategory(string $name, ?string $category): ?array
    {
        $name = trim($name);
        $normalized = self::normalizeNameForLookup($name);
        if ($name === '' && $normalized === '') {
            return null;
        }

        foreach (self::definitions() as $def) {
            $defName = (string) $def['name'];
            if ($defName !== $name && $defName !== $normalized) {
                continue;
            }

            if (filled($category) && self::categoryForCode((string) $def['code']) !== $category) {
                continue;
            }

            return $def;
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        $joining = HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION;
        $dobAge = HrmsEmployeeAppointmentTerms::BASIS_DOB_RETIREMENT_AGE;

        return [
            [
                'code' => 'regular',
                'name' => 'Regular',
                'sortOrder' => 1,
                'calculationBasis' => $dobAge,
                'retirementAgeYears' => 60,
                'durationLabel' => 'Till the age of 60 years',
                'appointmentNotes' => 'Regular appointment — tenure till the age of 60 years (from date of birth).',
                'isExtendable' => false,
            ],
            [
                'code' => 'promotion',
                'name' => 'Promotion',
                'sortOrder' => 2,
                'calculationBasis' => $dobAge,
                'retirementAgeYears' => 60,
                'durationLabel' => 'Till the age of 60 years',
                'appointmentNotes' => 'Promotion — tenure till the age of 60 years (from date of birth).',
                'isExtendable' => false,
            ],
            [
                'code' => 'pps_6_months',
                'name' => 'Project Pay Scale (PPS) — 6 months',
                'sortOrder' => 3,
                'calculationBasis' => $joining,
                'durationMonths' => 6,
                'durationLabel' => '6 months (extendable)',
                'appointmentNotes' => 'Project Pay Scale (PPS) — 6 months from joining date (extendable).',
                'isExtendable' => true,
            ],
            [
                'code' => 'pps_1_year',
                'name' => 'Project Pay Scale (PPS) — 1 year',
                'sortOrder' => 4,
                'calculationBasis' => $joining,
                'durationYears' => 1,
                'durationLabel' => '1 year (extendable)',
                'appointmentNotes' => 'Project Pay Scale (PPS) — 1 year from joining date (extendable).',
                'isExtendable' => true,
            ],
            [
                'code' => 'pps_5_years',
                'name' => 'Project Pay Scale (PPS) — 5 years',
                'sortOrder' => 5,
                'calculationBasis' => $joining,
                'durationYears' => 5,
                'durationLabel' => '5 years (extendable)',
                'appointmentNotes' => 'Project Pay Scale (PPS) — 5 years from joining date (extendable).',
                'isExtendable' => true,
            ],
            [
                'code' => 'spps',
                'name' => 'Special Professional Pay Scale (SPPS)',
                'sortOrder' => 6,
                'calculationBasis' => $joining,
                'durationYears' => 1,
                'durationLabel' => '1 year (extendable)',
                'appointmentNotes' => 'Special Professional Pay Scale (SPPS) — 1 year from joining date (extendable).',
                'isExtendable' => true,
            ],
            [
                'code' => 'short_term_expert',
                'name' => 'Short Term Expert',
                'sortOrder' => 7,
                'calculationBasis' => $joining,
                'durationDays' => 89,
                'durationLabel' => '89 days (extendable)',
                'appointmentNotes' => 'Short Term Expert — 89 days from joining date (extendable).',
                'isExtendable' => true,
            ],
            [
                'code' => 'deputation',
                'name' => 'Deputation',
                'sortOrder' => 8,
                'calculationBasis' => $joining,
                'durationYears' => 3,
                'maxExtensionYears' => 2,
                'durationLabel' => '3 years + 2 years extension',
                'appointmentNotes' => 'Deputation — initially for 3 years, extendable for a further period of 2 years.',
                'isExtendable' => true,
            ],
            [
                'code' => 'acting_charge',
                'name' => 'Acting Charge',
                'sortOrder' => 9,
                'calculationBasis' => $joining,
                'durationDays' => 89,
                'durationLabel' => '89 days',
                'appointmentNotes' => 'Acting Charge — 89 days from joining date.',
                'isExtendable' => false,
            ],
            [
                'code' => 'additional_charge',
                'name' => 'Additional Charge',
                'sortOrder' => 10,
                'calculationBasis' => $joining,
                'durationDays' => 89,
                'durationLabel' => '89 days',
                'appointmentNotes' => 'Additional Charge — 89 days from joining date.',
                'isExtendable' => false,
            ],
            [
                'code' => 'current_charge',
                'name' => 'Current Charge',
                'sortOrder' => 11,
                'calculationBasis' => $joining,
                'durationDays' => 89,
                'durationLabel' => '89 days',
                'appointmentNotes' => 'Current Charge — 89 days from joining date.',
                'isExtendable' => false,
            ],
            [
                'code' => 'resource_person',
                'name' => 'Resource Person',
                'sortOrder' => 12,
                'calculationBasis' => $joining,
                'durationDays' => 89,
                'durationLabel' => '89 days',
                'appointmentNotes' => 'Resource Person — 89 days from joining date.',
                'isExtendable' => false,
            ],
        ];
    }

    /**
     * @return array<string, string> code => label
     */
    public static function templateOptions(): array
    {
        $options = [];
        foreach (self::definitions() as $def) {
            $code = (string) $def['code'];
            $category = self::categoryForCode($code);
            $tenure = (string) ($def['durationLabel'] ?? '');
            $options[$code] = trim($category.' — '.$def['name'].($tenure !== '' ? ' ('.$tenure.')' : ''));
        }

        return $options;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function definitionForCode(?string $code): ?array
    {
        if (! filled($code)) {
            return null;
        }

        foreach (self::definitions() as $def) {
            if ($def['code'] === $code) {
                return $def;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function missingCanonicalCodes(): array
    {
        $existing = \App\Models\HrmsEmployeeType::query()
            ->whereIn('code', self::CANONICAL_CODES)
            ->pluck('code')
            ->all();

        return array_values(array_diff(self::CANONICAL_CODES, $existing));
    }
}
