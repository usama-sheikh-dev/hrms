<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AmsLoginUsersSeeder extends Seeder
{
    /**
     * Seed demo login users in login table (for RBAC / QA).
     */
    public function run(): void
    {
        $defaultPassword = 'password';
        $loginColumns = collect(Schema::getColumnListing('login'));

        $users = [
            [
                'Name' => 'Institute User',
                'email' => 'ams.institute.user@test.com',
                'username' => 'ams_inst_user',
                'password' => Hash::make($defaultPassword),
                'systemId' => 4,
                'status' => 1,
                'isDeleted' => 0,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'Name' => 'TEVTA User',
                'email' => 'ams.tevta.user@test.com',
                'username' => 'ams_tevta_user',
                'password' => Hash::make($defaultPassword),
                'systemId' => 4,
                'status' => 1,
                'isDeleted' => 0,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'Name' => 'Convenor User',
                'email' => 'ams.convenor.user@test.com',
                'username' => 'ams_convenor_user',
                'password' => Hash::make($defaultPassword),
                'systemId' => 4,
                'status' => 1,
                'isDeleted' => 0,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'Name' => 'Assessor User',
                'email' => 'ams.assessor.user@test.com',
                'username' => 'ams_assessor_user',
                'password' => Hash::make($defaultPassword),
                'systemId' => 4,
                'status' => 1,
                'isDeleted' => 0,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
            [
                'Name' => 'Lead Assessor User',
                'email' => 'ams.lead.assessor.user@test.com',
                'username' => 'ams_lead_assessor_user',
                'password' => Hash::make($defaultPassword),
                'systemId' => 4,
                'status' => 1,
                'isDeleted' => 0,
                'createdAt' => now(),
                'updatedAt' => now(),
            ],
        ];

        foreach ($users as $user) {
            $filteredUser = collect($user)
                ->filter(fn ($value, $key) => $loginColumns->contains($key))
                ->all();

            DB::table('login')->updateOrInsert(
                ['email' => $user['email']],
                $filteredUser
            );
        }
    }
}
