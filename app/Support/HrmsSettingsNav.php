<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Settings sidebar submenu (custom Blade nav — Filament navigation is disabled).
 */
final class HrmsSettingsNav
{
    /**
     * @return list<array{key: string, label: string, slug: string, permission: string, icon: string, kind?: string, activeSlugs?: list<string>}>
     */
    public static function items(): array
    {
        return [
            [
                'key' => 'quotas',
                'label' => 'Quotas',
                'slug' => HrmsRouting::RESOURCE_QUOTAS,
                'permission' => 'HRMS_QUOTAS',
                'icon' => 'quotas',
                'kind' => 'resource',
            ],
            [
                'key' => 'projects',
                'label' => 'Projects',
                'slug' => HrmsRouting::RESOURCE_PROJECTS,
                'permission' => 'HRMS_PROJECTS',
                'icon' => 'projects',
            ],
            [
                'key' => 'pay_scales',
                'label' => 'Pay Scales',
                'slug' => HrmsRouting::RESOURCE_PAY_SCALES,
                'permission' => 'HRMS_PAY_SCALES',
                'icon' => 'pay_scales',
            ],
            [
                'key' => 'org_departments',
                'label' => 'Departments',
                'slug' => HrmsRouting::RESOURCE_ORG_DEPARTMENTS,
                'permission' => 'HRMS_ORG_DEPARTMENTS',
                'icon' => 'org_departments',
            ],
            [
                'key' => 'designations',
                'label' => 'Designations',
                'slug' => HrmsRouting::RESOURCE_DESIGNATIONS,
                'permission' => 'HRMS_DESIGNATIONS',
                'icon' => 'designations',
            ],
            [
                'key' => 'sanctioned_strengths',
                'label' => 'Sanctioned Strengths',
                'slug' => HrmsRouting::RESOURCE_SANCTIONED_STRENGTHS,
                'permission' => 'HRMS_SANCTIONED_STRENGTHS',
                'icon' => 'sanctioned_strength',
            ],
            [
                'key' => 'accommodation_types',
                'label' => 'Accommodation Types',
                'slug' => HrmsRouting::RESOURCE_ACCOMMODATION_TYPES,
                'permission' => 'HRMS_ACCOMMODATION_TYPES',
                'icon' => 'accommodation_types',
            ],
            [
                'key' => 'budget_settings',
                'label' => 'Budget Settings',
                'slug' => HrmsRouting::PAGE_BUDGET_SETTINGS,
                'permission' => 'HRMS_BUDGET_SETTINGS',
                'icon' => 'budget_settings',
                'kind' => 'page',
                // Keep Settings → Budget Settings active on Medical/House child routes.
                'activeSlugs' => [
                    HrmsRouting::PAGE_BUDGET_SETTINGS,
                    HrmsRouting::PAGE_MEDICAL_BUDGET_SETTINGS,
                    HrmsRouting::PAGE_HOUSE_BUDGET_SETTINGS,
                ],
            ],
            [
                'key' => 'organizational_structure',
                'label' => 'Organizational Structure',
                'slug' => HrmsRouting::PAGE_ORGANIZATIONAL_STRUCTURE,
                'permission' => 'HRMS_ORGANIZATIONAL_STRUCTURE',
                'icon' => 'organizational_structure',
                'kind' => 'page',
            ],
        ];
    }

    public static function sidebarItemIsActive(array $item): bool
    {
        if (($item['kind'] ?? 'resource') === 'page') {
            $slugs = $item['activeSlugs'] ?? [$item['slug']];

            foreach ($slugs as $slug) {
                if (HrmsRouting::routeIsFilamentPage((string) $slug)) {
                    return true;
                }
            }

            return false;
        }

        return HrmsRouting::routeIsFilamentResource($item['slug']);
    }

    public static function sidebarMenuIsOpen(): bool
    {
        foreach (self::items() as $item) {
            if (self::sidebarItemIsActive($item)) {
                return true;
            }
        }

        return false;
    }

    public static function userCanSeeAny(?\App\Models\User $user = null): bool
    {
        $user = $user ?? auth()->user();

        // Settings: Administrator + Director. Hidden from AD-I / AD-II.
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
