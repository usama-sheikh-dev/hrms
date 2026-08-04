<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOffice;

final class HrmsOfficeScope
{
    public const HEAD_OFFICE = 'head_office';

    public const REGIONAL_OFFICE = 'regional_office';

    public const SUB_OFFICE = 'sub_office';

    public const ADMIN_POOL = 'admin_pool';

    /**
     * Fallback when hrms_offices is empty / unavailable.
     *
     * @return array<int, array{id: string, name: string}>
     */
    private static function fallbackDropdownOptions(): array
    {
        return [
            ['id' => self::HEAD_OFFICE, 'name' => __('Head Office')],
            ['id' => self::REGIONAL_OFFICE, 'name' => __('Regional Office')],
            ['id' => self::SUB_OFFICE, 'name' => __('Sub Office')],
            ['id' => self::ADMIN_POOL, 'name' => __('Admin Pool')],
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        $fromDb = HrmsOffice::typeValues();

        return $fromDb !== [] ? $fromDb : array_column(self::fallbackDropdownOptions(), 'id');
    }

    /**
     * Office types from hrms_offices (active rows), for all portal dropdowns.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function dropdownOptions(): array
    {
        $fromDb = HrmsOffice::typeDropdownOptions();

        return $fromDb !== [] ? $fromDb : self::fallbackDropdownOptions();
    }

    /**
     * Office types available on employee Posting Details (same as {@see dropdownOptions()}).
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function postingDropdownOptions(): array
    {
        return self::dropdownOptions();
    }

    public static function isAdminPool(?string $scope): bool
    {
        return $scope === self::ADMIN_POOL;
    }

    /**
     * Head Office and Admin Pool share HQ / head-office hierarchy behaviour.
     */
    public static function isHeadOfficeLike(?string $scope): bool
    {
        $scope = filled($scope) ? (string) $scope : self::HEAD_OFFICE;

        return $scope === self::HEAD_OFFICE || self::isAdminPool($scope);
    }

    /**
     * Organogram tiers are shared with Head Office for Admin Pool.
     */
    public static function organogramScope(?string $scope): string
    {
        if (self::isAdminPool($scope) || ! filled($scope)) {
            return self::HEAD_OFFICE;
        }

        return (string) $scope;
    }

    public static function usesPeriodFields(?string $scope): bool
    {
        return true;
    }

    /**
     * Organogram office types shown in Office type dropdowns.
     *
     * @return list<string>
     */
    public static function organogramScopeValues(): array
    {
        return self::values();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function organogramDropdownOptions(): array
    {
        return self::dropdownOptions();
    }

    /**
     * @deprecated Prefer {@see organogramScopeValues()} — kept for callers that still mean HQ+Regional only.
     *
     * @return list<string>
     */
    public static function hqRegionalScopeValues(): array
    {
        return [
            self::HEAD_OFFICE,
            self::REGIONAL_OFFICE,
        ];
    }

    /**
     * @deprecated Prefer {@see organogramDropdownOptions()}.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function hqRegionalDropdownOptions(): array
    {
        return array_values(array_filter(
            self::dropdownOptions(),
            static fn (array $option): bool => in_array($option['id'], self::hqRegionalScopeValues(), true),
        ));
    }

    /**
     * @return list<string>
     */
    public static function wingScopeValues(): array
    {
        return self::organogramScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingDropdownOptions(): array
    {
        return self::organogramDropdownOptions();
    }

    /**
     * @return list<string>
     */
    public static function sectionScopeValues(): array
    {
        return self::organogramScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function sectionDropdownOptions(): array
    {
        return self::organogramDropdownOptions();
    }

    /**
     * @return list<string>
     */
    public static function deputyDirectorScopeValues(): array
    {
        return self::organogramScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function deputyDirectorDropdownOptions(): array
    {
        return self::organogramDropdownOptions();
    }

    /**
     * Assistant Directors can sit under Head, Regional, Sub, or Admin Pool.
     *
     * @return list<string>
     */
    public static function assistantDirectorScopeValues(): array
    {
        return self::organogramScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function assistantDirectorDropdownOptions(): array
    {
        return self::organogramDropdownOptions();
    }

    public static function label(?string $scope): string
    {
        if (! filled($scope)) {
            return '—';
        }

        foreach (self::dropdownOptions() as $option) {
            if ($option['id'] === $scope) {
                return $option['name'];
            }
        }

        return match ($scope) {
            self::HEAD_OFFICE => __('Head Office'),
            self::REGIONAL_OFFICE => __('Regional Office'),
            self::SUB_OFFICE => __('Sub Office'),
            self::ADMIN_POOL => __('Admin Pool'),
            default => '—',
        };
    }

    public static function parentLevelForWing(string $scope): ?string
    {
        return match ($scope) {
            self::HEAD_OFFICE, self::ADMIN_POOL => HrmsOrganogram::LEVEL_HEAD,
            self::REGIONAL_OFFICE => HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
            self::SUB_OFFICE => HrmsOrganogram::LEVEL_SUB_OFFICE,
            default => null,
        };
    }
}
