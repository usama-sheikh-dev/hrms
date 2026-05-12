<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AmsPermissionsSeeder extends Seeder
{
    /**
     * Seed application permissions in sys_permissions (AMS_* permission codes).
     */
    public function run(): void
    {
        $systemId = 4;
        $permissionColumns = collect(Schema::getColumnListing('sys_permissions'));

        $permissions = [
            [
                'systemId' => $systemId,
                'permissionName' => 'Dashboard Access',
                'permissionCode' => 'AMS_DASHBOARD',
                'resourceType' => 'page',
                'resourcePath' => '/dashboard',
                'parentPermissionId' => null,
                'description' => 'Access admin dashboard',
                'displayOrder' => 1,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Applications',
                'permissionCode' => 'AMS_APPLICATIONS',
                'resourceType' => 'module',
                'resourcePath' => '/applications',
                'parentPermissionId' => null,
                'description' => 'Manage institute applications',
                'displayOrder' => 2,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Visit Management',
                'permissionCode' => 'AMS_VISITS',
                'resourceType' => 'module',
                'resourcePath' => '/visits',
                'parentPermissionId' => null,
                'description' => 'Manage institute visits',
                'displayOrder' => 3,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Assessments',
                'permissionCode' => 'AMS_ASSESSMENTS',
                'resourceType' => 'module',
                'resourcePath' => '/assessments',
                'parentPermissionId' => null,
                'description' => 'Manage assessments',
                'displayOrder' => 4,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'User Management',
                'permissionCode' => 'AMS_USER_MANAGEMENT',
                'resourceType' => 'module',
                'resourcePath' => '/users',
                'parentPermissionId' => null,
                'description' => 'Manage users',
                'displayOrder' => 5,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'systemId' => $systemId,
                'permissionName' => 'Profile',
                'permissionCode' => 'AMS_PROFILE',
                'resourceType' => 'feature',
                'resourcePath' => '/profile',
                'parentPermissionId' => null,
                'description' => 'View and update own profile',
                'displayOrder' => 6,
                'isActive' => 1,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
        ];

        foreach ($permissions as $permission) {
            $filteredPermission = collect($permission)
                ->filter(fn ($value, $key) => $permissionColumns->contains($key))
                ->all();

            DB::table('sys_permissions')->updateOrInsert(
                [
                    'systemId' => $systemId,
                    'permissionCode' => $permission['permissionCode'],
                ],
                $filteredPermission
            );
        }
    }
}
