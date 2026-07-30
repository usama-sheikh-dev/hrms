<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AmsUserRolesSeeder extends Seeder
{
    /**
     * Seed user-role assignments in sys_user_roles (AMS_* codes).
     */
    public function run(): void
    {
        $systemId = 4;
        $userRoleColumns = collect(Schema::getColumnListing('sys_user_roles'));

        $assignments = [
            'ams.institute.user@test.com' => 'AMS_INST_USER',
            'ams.tevta.user@test.com' => 'AMS_TEVTA',
            'ams.convenor.user@test.com' => 'AMS_CONVENOR',
            'ams.assessor.user@test.com' => 'AMS_ASSESSOR',
            'ams.lead.assessor.user@test.com' => 'AMS_LEAD_ASSESSOR',
        ];

        foreach ($assignments as $email => $roleCode) {
            $uid = DB::table('login')->where('email', $email)->value('loginId');
            $roleId = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->where('roleCode', $roleCode)
                ->value('roleId');

            if (! $uid || ! $roleId) {
                continue;
            }

            $payload = [
                'uid' => $uid,
                'roleId' => $roleId,
                'systemId' => $systemId,
                'scopeId' => null,
                'scopeType' => 'global',
                'assignedBy' => $uid,
                'assignedAt' => now(),
                'expiresAt' => null,
                'isActive' => 1,
                'notes' => 'Seeded default role mapping',
                'createdAt' => now(),
                'updatedAt' => now(),
            ];

            $filteredPayload = collect($payload)
                ->filter(fn ($value, $key) => $userRoleColumns->contains($key))
                ->all();

            DB::table('sys_user_roles')->updateOrInsert(
                [
                    'uid' => $uid,
                    'roleId' => $roleId,
                    'systemId' => $systemId,
                    'scopeType' => 'global',
                ],
                $filteredPayload
            );
        }
    }
}
