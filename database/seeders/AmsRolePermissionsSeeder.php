<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AmsRolePermissionsSeeder extends Seeder
{
    /**
     * Seed role-permission mappings in sys_role_permissions (AMS_* codes).
     */
    public function run(): void
    {
        $rolePermissionColumns = collect(Schema::getColumnListing('sys_role_permissions'));

        $matrix = [
            'AMS_INST_USER' => [
                'AMS_DASHBOARD' => ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0],
                'AMS_APPLICATIONS' => ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 0],
                'AMS_PROFILE' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
            ],
            'AMS_TEVTA' => [
                'AMS_DASHBOARD' => ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0],
                'AMS_APPLICATIONS' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
                'AMS_VISITS' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
                'AMS_ASSESSMENTS' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
            ],
            'AMS_CONVENOR' => [
                'AMS_DASHBOARD' => ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0],
                'AMS_VISITS' => ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 0],
                'AMS_ASSESSMENTS' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
                'AMS_PROFILE' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
            ],
            'AMS_ASSESSOR' => [
                'AMS_DASHBOARD' => ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0],
                'AMS_VISITS' => ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0],
                'AMS_ASSESSMENTS' => ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 0],
                'AMS_PROFILE' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
            ],
            'AMS_LEAD_ASSESSOR' => [
                'AMS_DASHBOARD' => ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0],
                'AMS_VISITS' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
                'AMS_ASSESSMENTS' => ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 0],
                'AMS_USER_MANAGEMENT' => ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0],
                'AMS_PROFILE' => ['create' => 0, 'read' => 1, 'update' => 1, 'delete' => 0],
            ],
        ];

        foreach ($matrix as $roleCode => $permissions) {
            $roleId = DB::table('sys_roles')
                ->where('roleCode', $roleCode)
                ->value('roleId');

            if (! $roleId) {
                continue;
            }

            foreach ($permissions as $permissionCode => $ops) {
                $permissionId = DB::table('sys_permissions')
                    ->where('permissionCode', $permissionCode)
                    ->value('permissionId');

                if (! $permissionId) {
                    continue;
                }

                $payload = [
                    'roleId' => $roleId,
                    'permissionId' => $permissionId,
                    'canCreate' => $ops['create'],
                    'canRead' => $ops['read'],
                    'canUpdate' => $ops['update'],
                    'canDelete' => $ops['delete'],
                    'conditions' => null,
                    'isActive' => 1,
                    'createdAt' => now(),
                    'updatedAt' => now(),
                ];

                $filteredPayload = collect($payload)
                    ->filter(fn ($value, $key) => $rolePermissionColumns->contains($key))
                    ->all();

                DB::table('sys_role_permissions')->updateOrInsert(
                    [
                        'roleId' => $roleId,
                        'permissionId' => $permissionId,
                    ],
                    $filteredPayload
                );
            }
        }
    }
}
