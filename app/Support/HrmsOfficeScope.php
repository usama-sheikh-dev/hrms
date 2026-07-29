<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsOfficeScope
{
    public const HEAD_OFFICE = 'head_office';

    public const REGIONAL_OFFICE = 'regional_office';

    public const SUB_OFFICE = 'sub_office';

    public const ADMIN_POOL = 'admin_pool';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return [
            self::HEAD_OFFICE,
            self::REGIONAL_OFFICE,
            self::SUB_OFFICE,
            self::ADMIN_POOL,
        ];
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function dropdownOptions(): array
    {
        return [
            ['id' => self::HEAD_OFFICE, 'name' => __('Head Office')],
            ['id' => self::REGIONAL_OFFICE, 'name' => __('Regional Office')],
            ['id' => self::SUB_OFFICE, 'name' => __('Sub Office')],
        ];
    }

    /**
     * Office types available on employee Posting Details (includes Admin Pool).
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function postingDropdownOptions(): array
    {
        return [
            ...self::dropdownOptions(),
            ['id' => self::ADMIN_POOL, 'name' => __('Admin Pool')],
        ];
    }

    public static function isAdminPool(?string $scope): bool
    {
        return $scope === self::ADMIN_POOL;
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
     * Wings and sections exist only at HQ or regional level — not under sub offices.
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
     * @return array<int, array{id: string, name: string}>
     */
    public static function hqRegionalDropdownOptions(): array
    {
        return [
            ['id' => self::HEAD_OFFICE, 'name' => __('Head Office')],
            ['id' => self::REGIONAL_OFFICE, 'name' => __('Regional Office')],
        ];
    }

    /**
     * @return list<string>
     */
    public static function wingScopeValues(): array
    {
        return self::hqRegionalScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingDropdownOptions(): array
    {
        return self::hqRegionalDropdownOptions();
    }

    /**
     * @return list<string>
     */
    public static function sectionScopeValues(): array
    {
        return self::hqRegionalScopeValues();
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function sectionDropdownOptions(): array
    {
        return self::hqRegionalDropdownOptions();
    }

    /**
     * @return list<string>
     */
    public static function deputyDirectorScopeValues(): array
    {
        return self::hqRegionalScopeValues();
    }

    /**
     * Assistant Directors can sit under Head, Regional, or Sub Office.
     *
     * @return list<string>
     */
    public static function assistantDirectorScopeValues(): array
    {
        return [
            self::HEAD_OFFICE,
            self::REGIONAL_OFFICE,
            self::SUB_OFFICE,
        ];
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    public static function assistantDirectorDropdownOptions(): array
    {
        return self::dropdownOptions();
    }

    public static function label(?string $scope): string
    {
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
