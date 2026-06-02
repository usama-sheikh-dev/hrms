<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Demo HRMS HR login: use to access Filament HRMS as HR (not platform super-admin).
 *
 * Default credentials: email hrms.hr@hrms.local — password: password
 */
class HrmsHrLoginUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('login') || ! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return;
        }

        $hrmsSystemId = (int) config('hrms.system_id', 8);
        $defaultPassword = 'password';

        $roleId = DB::table('sys_roles')
            ->where('systemId', $hrmsSystemId)
            ->where('roleCode', 'HRMS_HR')
            ->value('roleId');

        if (! $roleId) {
            if ($this->command) {
                $this->command->warn('HrmsHrLoginUserSeeder: HRMS_HR role not found for system '.$hrmsSystemId.'. Run HrmsRolesSeeder first.');
            }

            return;
        }

        $email = 'hrms.hr@hrms.local';
        $loginColumns = collect(Schema::getColumnListing('login'));

        $user = [
            'Name' => 'HRMS HR User',
            'email' => $email,
            'username' => 'hrms_hr',
            'password' => Hash::make($defaultPassword),
            'systemId' => $hrmsSystemId,
            'status' => 1,
            'isDeleted' => 0,
            'createdAt' => now(),
            'updatedAt' => now(),
        ];

        if ($loginColumns->contains('emailVerifiedAt')) {
            $user['emailVerifiedAt'] = now();
        }

        if ($loginColumns->contains('super')) {
            $user['super'] = 0;
        }

        $filteredUser = collect($user)
            ->filter(fn ($value, $key) => $loginColumns->contains($key))
            ->all();

        DB::table('login')->updateOrInsert(
            ['email' => $email],
            $filteredUser
        );

        $uid = (int) DB::table('login')->where('email', $email)->value('loginId');
        if ($uid < 1) {
            return;
        }

        $userRoleColumns = collect(Schema::getColumnListing('sys_user_roles'));

        $payload = [
            'uid' => $uid,
            'roleId' => (int) $roleId,
            'systemId' => $hrmsSystemId,
            'scopeId' => null,
            'scopeType' => 'global',
            'assignedBy' => $uid,
            'assignedAt' => now(),
            'expiresAt' => null,
            'isActive' => 1,
            'notes' => 'Seeded HRMS HR login',
            'createdAt' => now(),
            'updatedAt' => now(),
        ];

        $filteredPayload = collect($payload)
            ->filter(fn ($value, $key) => $userRoleColumns->contains($key))
            ->all();

        DB::table('sys_user_roles')->updateOrInsert(
            [
                'uid' => $uid,
                'roleId' => (int) $roleId,
                'systemId' => $hrmsSystemId,
                'scopeType' => 'global',
            ],
            $filteredPayload
        );

        if ($this->command) {
            $this->command->info('HRMS HR user ready: '.$email.' / password: '.$defaultPassword);
        }
    }
}
