<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Settings sidebar submenu (custom Blade nav — Filament navigation is disabled).
 */
final class HrmsSettingsNav
{
    /**
     * @return list<array{key: string, label: string, slug: string, permission: string, icon: string}>
     */
    public static function items(): array
    {
        return [
            [
                'key' => 'psdp_projects',
                'label' => 'PSDP Project List',
                'slug' => HrmsRouting::RESOURCE_PSDP_PROJECTS,
                'permission' => 'HRMS_PSDP_PROJECTS',
                'icon' => 'psdp_projects',
            ],
            [
                'key' => 'short_term_projects',
                'label' => 'Short Term Project List',
                'slug' => HrmsRouting::RESOURCE_SHORT_TERM_PROJECTS,
                'permission' => 'HRMS_SHORT_TERM_PROJECTS',
                'icon' => 'short_term_projects',
            ],
            [
                'key' => 'designations',
                'label' => 'Designations',
                'slug' => HrmsRouting::RESOURCE_DESIGNATIONS,
                'permission' => 'HRMS_DESIGNATIONS',
                'icon' => 'designations',
            ],
            [
                'key' => 'employment_types',
                'label' => 'Employment Type',
                'slug' => HrmsRouting::RESOURCE_EMPLOYEE_TYPES,
                'permission' => 'HRMS_EMPLOYEE_TYPES',
                'icon' => 'employee_types',
            ],
            [
                'key' => 'accommodation_types',
                'label' => 'Accommodation Types',
                'slug' => HrmsRouting::RESOURCE_ACCOMMODATION_TYPES,
                'permission' => 'HRMS_ACCOMMODATION_TYPES',
                'icon' => 'accommodation_types',
            ],
            [
                'key' => 'quotas',
                'label' => 'Quotas',
                'slug' => HrmsRouting::RESOURCE_QUOTAS,
                'permission' => 'HRMS_QUOTAS',
                'icon' => 'quotas',
            ],
        ];
    }

    public static function sidebarMenuIsOpen(): bool
    {
        foreach (self::items() as $item) {
            if (HrmsRouting::routeIsFilamentResource($item['slug'])) {
                return true;
            }
        }

        return false;
    }

    public static function userCanSeeAny(?\App\Models\User $user = null): bool
    {
        $user = $user ?? auth()->user();

        // Settings master data is Administrator-only (not AD-I / AD-II).
        if (! HrmsAdPortalAccess::canAccessSettings($user)) {
            return false;
        }

        foreach (self::items() as $item) {
            if (Hrms::can($user, $item['permission'], 'read')) {
                return true;
            }
        }

        return false;
    }
}
