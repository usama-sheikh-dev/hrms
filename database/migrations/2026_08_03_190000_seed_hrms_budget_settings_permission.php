<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seed HRMS_BUDGET_SETTINGS permission and grant to Admin (full) / Director (read).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sys_permissions')) {
            return;
        }

        $systemId = (int) config('hrms.system_id', 8);
        $permissionId = 8023;
        $now = now();

        $exists = DB::table('sys_permissions')
            ->where('permissionCode', 'HRMS_BUDGET_SETTINGS')
            ->where('systemId', $systemId)
            ->exists();

        if (! $exists) {
            DB::table('sys_permissions')->insert([
                'permissionId' => $permissionId,
                'systemId' => $systemId,
                'permissionName' => 'Budget Settings',
                'permissionCode' => 'HRMS_BUDGET_SETTINGS',
                'resourceType' => 'module',
                'resourcePath' => '/admin/budget-settings',
                'parentPermissionId' => null,
                'description' => 'Manage Medical Reimbursement and House Requisition FY budgets',
                'displayOrder' => 22,
                'isActive' => 1,
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
        } else {
            $permissionId = (int) DB::table('sys_permissions')
                ->where('permissionCode', 'HRMS_BUDGET_SETTINGS')
                ->where('systemId', $systemId)
                ->value('permissionId');
        }

        if (! Schema::hasTable('sys_roles') || ! Schema::hasTable('sys_role_permissions')) {
            return;
        }

        $roleMap = [
            'HRMS_ADMIN' => ['create' => 1, 'read' => 1, 'update' => 1, 'delete' => 1],
            'HRMS_DIRECTOR' => ['create' => 0, 'read' => 1, 'update' => 0, 'delete' => 0],
        ];

        foreach ($roleMap as $roleCode => $flags) {
            $roleId = DB::table('sys_roles')
                ->where('roleCode', $roleCode)
                ->where('systemId', $systemId)
                ->value('roleId');

            if (! $roleId) {
                continue;
            }

            DB::table('sys_role_permissions')->updateOrInsert(
                [
                    'roleId' => $roleId,
                    'permissionId' => $permissionId,
                ],
                [
                    'canCreate' => $flags['create'],
                    'canRead' => $flags['read'],
                    'canUpdate' => $flags['update'],
                    'canDelete' => $flags['delete'],
                    'conditions' => null,
                    'isActive' => 1,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('sys_permissions')) {
            return;
        }

        $systemId = (int) config('hrms.system_id', 8);
        $permissionId = DB::table('sys_permissions')
            ->where('permissionCode', 'HRMS_BUDGET_SETTINGS')
            ->where('systemId', $systemId)
            ->value('permissionId');

        if (! $permissionId) {
            return;
        }

        if (Schema::hasTable('sys_role_permissions')) {
            DB::table('sys_role_permissions')->where('permissionId', $permissionId)->delete();
        }

        DB::table('sys_permissions')->where('permissionId', $permissionId)->delete();
    }
};
