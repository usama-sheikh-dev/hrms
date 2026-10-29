<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Official NAVTTC Employee types and tenure rules (HR policy).
 *
 * Employment Detail dropdown types:
 * Regular, Deputation, Short Term, Resource Person, Contract (SPPS), Contract (PSDP).
 *
 * Contract (PSDP), Contract (SPPS), and Short Term designations/employees
 * are scoped by project (hrms_projects).
 */
final class HrmsEmployeeTypeCatalog
{
    public const CATEGORY_REGULAR = 'Regular';

    public const CATEGORY_CONTRACT = 'Contract';

    public const CATEGORY_DEPUTATION = 'Deputation';

    public const CATEGORY_CHARGE = 'Charge';

    public const CODE_REGULAR = 'regular';

    public const CODE_DEPUTATION = 'deputation';

    public const CODE_SHORT_TERM = 'short_term_expert';

    public const CODE_RESOURCE_PERSON = 'resource_person';

    /** Contract (SPPS) — project-scoped. */
    public const CODE_CONTRACT_SPPS = 'contract_spps';

    /** Contract (PSDP) — project-scoped. */
    public const CODE_CONTRACT_PSDP = 'contract_psdp';

    /**
     * @deprecated Use CODE_CONTRACT_SPPS
     */
    public const CODE_CONTRACT_1 = self::CODE_CONTRACT_SPPS;

    /**
     * @deprecated Use CODE_CONTRACT_PSDP
     */
    public const CODE_CONTRACT_2 = self::CODE_CONTRACT_PSDP;

    /**
     * Alias for Contract (PSDP).
     *
     * @deprecated Prefer CODE_CONTRACT_PSDP — kept so older call sites keep compiling.
     */
    public const CODE_CONTRACT = self::CODE_CONTRACT_PSDP;

    /** Pre-rename DB code for Contract (PSDP). */
    public const CODE_CONTRACT_LEGACY = 'contract';

    /** Pre-rename DB code for Contract (SPPS). */
    public const CODE_CONTRACT_1_LEGACY = 'contract_1';

    /** Pre-rename DB code for Contract (PSDP). */
    public const CODE_CONTRACT_2_LEGACY = 'contract_2';

    /** @var list<string> */
    public const CANONICAL_CODES = [
        self::CODE_REGULAR,
        self::CODE_DEPUTATION,
        self::CODE_CONTRACT_1,
        self::CODE_CONTRACT_2,
        self::CODE_RESOURCE_PERSON,
        self::CODE_SHORT_TERM,
    ];

    /**
     * Legacy codes replaced by the current type model.
     *
     * @var list<string>
     */
    public const LEGACY_CODES = [
        self::CODE_CONTRACT_LEGACY,
        self::CODE_CONTRACT_1_LEGACY,
        self::CODE_CONTRACT_2_LEGACY,
        'promotion',
        'pps',
        'pps_6_months',
        'pps_1_year',
        'pps_5_years',
        'spps',
        'acting_charge',
        'additional_charge',
        'current_charge',
    ];

    public static function isCanonical(?string $code): bool
    {
        return filled($code) && in_array($code, self::CANONICAL_CODES, true);
    }

    /**
     * All contract employment types (SPPS + PSDP and legacy aliases).
     * For project-scoped UI/validation use {@see usesProjectDesignations()} instead.
     */
    public static function isContractCode(?string $code): bool
    {
        return in_array($code, [
            self::CODE_CONTRACT_SPPS,
            self::CODE_CONTRACT_PSDP,
            self::CODE_CONTRACT_1_LEGACY,
            self::CODE_CONTRACT_2_LEGACY,
            self::CODE_CONTRACT_LEGACY,
        ], true);
    }

    /**
     * Whether this employment type uses project-scoped designations
     * (Contract PSDP, Contract SPPS, and Short Term).
     */
    public static function usesProjectDesignations(?string $code): bool
    {
        return self::isContractPsdpCode($code)
            || self::isContractSppsCode($code)
            || $code === self::CODE_SHORT_TERM;
    }

    /**
     * Map historical query-string / DB codes onto the current canonical code.
     */
    public static function canonicalizeCode(?string $code): ?string
    {
        if (! filled($code)) {
            return null;
        }

        $code = trim($code);

        return match ($code) {
            self::CODE_CONTRACT_1_LEGACY, 'spps' => self::CODE_CONTRACT_SPPS,
            self::CODE_CONTRACT_2_LEGACY, self::CODE_CONTRACT_LEGACY => self::CODE_CONTRACT_PSDP,
            default => $code,
        };
    }

    /**
     * Contract (SPPS) including the former `contract_1` code.
     */
    public static function isContract1Code(?string $code): bool
    {
        return in_array($code, [self::CODE_CONTRACT_SPPS, self::CODE_CONTRACT_1_LEGACY, 'spps'], true);
    }

    public static function isContractPsdpCode(?string $code): bool
    {
        return in_array($code, [self::CODE_CONTRACT_PSDP, self::CODE_CONTRACT_2_LEGACY, self::CODE_CONTRACT_LEGACY], true);
    }

    public static function isContractSppsCode(?string $code): bool
    {
        return self::isContract1Code($code);
    }

    /**
     * Soft badge classes per employment type (employee list / leave report chips).
     * One unique hue per type — uses filament-hrms.css `.hrms-emp-type-badge--*` so
     * colors are not purged by Tailwind (PHP-only utility class names are not scanned).
     */
    public static function badgeClassForCode(?string $code): string
    {
        $normalized = strtolower(trim((string) (self::canonicalizeCode($code) ?? $code)));

        $tone = match ($normalized) {
            self::CODE_REGULAR, 'promotion' => 'regular',
            self::CODE_DEPUTATION => 'deputation',
            self::CODE_SHORT_TERM => 'short-term',
            self::CODE_RESOURCE_PERSON => 'resource-person',
            self::CODE_CONTRACT_SPPS => 'contract-spps',
            self::CODE_CONTRACT_PSDP,
            'pps', 'pps_6_months', 'pps_1_year', 'pps_5_years'
                => 'contract-psdp',
            'acting_charge', 'additional_charge', 'current_charge'
                => 'charge',
            default => 'default',
        };

        return 'hrms-emp-type-badge hrms-emp-type-badge--'.$tone;
    }

    /**
     * Settings catalogs (Pay Scales / Designations / Sanctioned Strengths):
     * Deputation is paired with Regular — no separate hub card.
     */
    public const SETTINGS_REGULAR_DEPUTATION_LABEL = 'Regular/Deputation';

    public static function typeIdForCode(string $code): ?int
    {
        $code = self::canonicalizeCode(trim($code)) ?? trim($code);
        if ($code === '') {
            return null;
        }

        static $cache = [];
        if (array_key_exists($code, $cache)) {
            return $cache[$code];
        }

        $id = \App\Models\HrmsEmployeeType::query()
            ->where('code', $code)
            ->value('id');

        return $cache[$code] = ($id !== null ? (int) $id : null);
    }

    public static function codeForTypeId(int|string|null $employeeTypeId): ?string
    {
        $typeId = filled($employeeTypeId) ? (int) $employeeTypeId : 0;
        if ($typeId <= 0) {
            return null;
        }

        static $cache = [];
        if (array_key_exists($typeId, $cache)) {
            return $cache[$typeId];
        }

        $code = \App\Models\HrmsEmployeeType::query()->whereKey($typeId)->value('code');

        return $cache[$typeId] = (is_string($code) && $code !== '' ? $code : null);
    }

    public static function isRegularTypeId(int|string|null $employeeTypeId): bool
    {
        return self::codeForTypeId($employeeTypeId) === self::CODE_REGULAR;
    }

    public static function isDeputationTypeId(int|string|null $employeeTypeId): bool
    {
        return self::codeForTypeId($employeeTypeId) === self::CODE_DEPUTATION;
    }

    public static function regularTypeId(): ?int
    {
        return self::typeIdForCode(self::CODE_REGULAR);
    }

    public static function deputationTypeId(): ?int
    {
        return self::typeIdForCode(self::CODE_DEPUTATION);
    }

    /**
     * If the type is Deputation, return Regular id (settings catalog entry point).
     */
    public static function coerceSettingsCatalogTypeId(int|string|null $employeeTypeId): ?int
    {
        $typeId = filled($employeeTypeId) ? (int) $employeeTypeId : 0;
        if ($typeId <= 0) {
            return null;
        }

        if (self::isDeputationTypeId($typeId)) {
            return self::regularTypeId();
        }

        return $typeId;
    }

    /**
     * Hub / breadcrumb label for settings catalogs (hides Deputation as its own type).
     */
    public static function settingsCatalogLabelForTypeId(int|string|null $employeeTypeId): ?string
    {
        $typeId = filled($employeeTypeId) ? (int) $employeeTypeId : 0;
        if ($typeId <= 0) {
            return null;
        }

        $code = self::codeForTypeId($typeId);
        if ($code === self::CODE_REGULAR || $code === self::CODE_DEPUTATION) {
            return self::SETTINGS_REGULAR_DEPUTATION_LABEL;
        }

        $name = \App\Models\HrmsEmployeeType::query()->whereKey($typeId)->value('name');

        return filled($name) ? (string) $name : null;
    }

    /**
     * Employment types for settings hub cards: Deputation omitted; Regular labeled Regular/Deputation.
     *
     * @return array<int, string> id => label
     */
    public static function settingsCatalogTypeOptions(): array
    {
        $options = [];
        foreach (\App\Models\HrmsEmployeeType::employmentDetailSelectOptions() as $typeId => $typeName) {
            $code = self::codeForTypeId((int) $typeId);
            if ($code === self::CODE_DEPUTATION) {
                continue;
            }
            $options[(int) $typeId] = $code === self::CODE_REGULAR
                ? self::SETTINGS_REGULAR_DEPUTATION_LABEL
                : (string) $typeName;
        }

        return $options;
    }

    public static function categoryForCode(?string $code): string
    {
        return match ($code) {
            self::CODE_REGULAR, 'promotion' => self::CATEGORY_REGULAR,
            self::CODE_CONTRACT_SPPS,
            self::CODE_CONTRACT_PSDP,
            self::CODE_CONTRACT_1_LEGACY,
            self::CODE_CONTRACT_2_LEGACY,
            self::CODE_CONTRACT_LEGACY,
            'pps_6_months',
            'pps_1_year',
            'pps_5_years',
            'pps',
            'spps',
            self::CODE_SHORT_TERM => self::CATEGORY_CONTRACT,
            self::CODE_DEPUTATION => self::CATEGORY_DEPUTATION,
            'acting_charge',
            'additional_charge',
            'current_charge',
            self::CODE_RESOURCE_PERSON => self::CATEGORY_CHARGE,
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

        if (strcasecmp($normalized, 'Contract 1') === 0 || strcasecmp($normalized, 'Contract (SPPS)') === 0) {
            return self::CODE_CONTRACT_1;
        }

        // Legacy labels that map to Contract (PSDP).
        if (preg_match('/^contract\s*\(/i', $normalized) || strcasecmp($normalized, 'Contract (PSDP)') === 0
            || strcasecmp($normalized, 'Contract') === 0
            || strcasecmp($normalized, 'Contract 2') === 0) {
            return self::CODE_CONTRACT_2;
        }

        return HrmsEmployeeTypeCodes::fromName($normalized !== '' ? $normalized : $name);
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
     * @return array<string, string> name => name (for employee-type selects)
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
        $joining = HrmsEmployeeTypeTerms::BASIS_JOINING_DURATION;
        $dobAge = HrmsEmployeeTypeTerms::BASIS_DOB_RETIREMENT_AGE;

        return [
            [
                'code' => self::CODE_REGULAR,
                'name' => 'Regular',
                'sortOrder' => 1,
                'calculationBasis' => $dobAge,
                'retirementAgeYears' => 60,
                'durationLabel' => 'Till the age of 60 years',
                'employeeTypeNotes' => 'Regular appointment — tenure till the age of 60 years (from date of birth).',
                'isExtendable' => false,
            ],
            [
                'code' => self::CODE_DEPUTATION,
                'name' => 'Deputation',
                'sortOrder' => 2,
                'calculationBasis' => $joining,
                'durationYears' => 3,
                'maxExtensionYears' => 2,
                'durationLabel' => '3 years + 2 years extension',
                'employeeTypeNotes' => 'Deputation — initially for 3 years, extendable for a further period of 2 years.',
                'isExtendable' => true,
            ],
            [
                'code' => self::CODE_CONTRACT_1,
                'name' => 'Contract (SPPS)',
                'sortOrder' => 3,
                'calculationBasis' => $joining,
                'durationYears' => 1,
                'durationLabel' => 'Contract term (extendable)',
                'employeeTypeNotes' => 'Contract (SPPS) — designations are scoped by project. Term from joining date (extendable).',
                'isExtendable' => true,
            ],
            [
                'code' => self::CODE_CONTRACT_2,
                'name' => 'Contract (PSDP)',
                'sortOrder' => 4,
                'calculationBasis' => $joining,
                'durationYears' => 1,
                'durationLabel' => 'Project term (extendable)',
                'employeeTypeNotes' => 'Contract (PSDP) — designations are scoped by project. Term from joining date (extendable).',
                'isExtendable' => true,
            ],
            [
                'code' => self::CODE_RESOURCE_PERSON,
                'name' => 'Resource Person',
                'sortOrder' => 5,
                'calculationBasis' => $joining,
                'durationDays' => 89,
                'durationLabel' => '89 days',
                'employeeTypeNotes' => 'Resource Person — 89 days from joining date.',
                'isExtendable' => false,
            ],
            [
                'code' => self::CODE_SHORT_TERM,
                'name' => 'Short Term',
                'sortOrder' => 6,
                'calculationBasis' => $joining,
                'durationDays' => 89,
                'durationLabel' => '89 days (extendable)',
                'employeeTypeNotes' => 'Short Term — 89 days from joining date (extendable). Project required; designations are scoped by project.',
                'isExtendable' => true,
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
