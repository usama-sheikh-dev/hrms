<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class RoleUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Common password for all test users
        $commonPassword = 'password123';

        // 1. Super Admin (super = 1)
        User::updateOrCreate(
            ['email' => 'superadmin@test.com'],
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@test.com',
                'password' => Hash::make($commonPassword),
                'super' => 1,
                'approve' => 1,
                'otp_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        // 2. Convenor (super = 2)
        User::updateOrCreate(
            ['email' => 'convenor@test.com'],
            [
                'name' => 'Convenor User',
                'email' => 'convenor@test.com',
                'password' => Hash::make($commonPassword),
                'super' => 2,
                'approve' => 1,
                'otp_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        // 3. Assessor (super = 3)
        User::updateOrCreate(
            ['email' => 'assessor@test.com'],
            [
                'name' => 'Assessor User',
                'email' => 'assessor@test.com',
                'password' => Hash::make($commonPassword),
                'super' => 3,
                'approve' => 1,
                'otp_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        // 4. Super Admin Alternative (super = 4)
        User::updateOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'Admin User',
                'email' => 'admin@test.com',
                'password' => Hash::make($commonPassword),
                'super' => 4,
                'approve' => 1,
                'otp_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        // 5. Institute/Regular User (super = 0)
        User::updateOrCreate(
            ['email' => 'institute@test.com'],
            [
                'name' => 'Institute User',
                'email' => 'institute@test.com',
                'password' => Hash::make($commonPassword),
                'super' => 0,
                'approve' => 1,
                'otp_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        // 6. Admin Alternative (super = 6)
        User::updateOrCreate(
            ['email' => 'admin2@test.com'],
            [
                'name' => 'Admin User 2',
                'email' => 'admin2@test.com',
                'password' => Hash::make($commonPassword),
                'super' => 6,
                'approve' => 1,
                'otp_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        // 7. Institute User (NOT APPROVED) (super = 0)
        User::updateOrCreate(
            ['email' => 'institute1@test.com'],
            [
                'name' => 'Institute User 1 (Pending)',
                'email' => 'institute1@test.com',
                'password' => Hash::make($commonPassword),
                'super' => 0,
                'approve' => 0, // NOT APPROVED
                'otp_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('✅ All role users created successfully!');
        $this->command->info('');
        $this->command->info('📋 Login Credentials:');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('Role: Super Admin (super = 1)');
        $this->command->info('Email: superadmin@test.com');
        $this->command->info('Password: ' . $commonPassword);
        $this->command->info('');
        $this->command->info('Role: Convenor (super = 2)');
        $this->command->info('Email: convenor@test.com');
        $this->command->info('Password: ' . $commonPassword);
        $this->command->info('');
        $this->command->info('Role: Assessor (super = 3)');
        $this->command->info('Email: assessor@test.com');
        $this->command->info('Password: ' . $commonPassword);
        $this->command->info('');
        $this->command->info('Role: Admin (super = 4)');
        $this->command->info('Email: admin@test.com');
        $this->command->info('Password: ' . $commonPassword);
        $this->command->info('');
        $this->command->info('Role: Institute/Regular User (super = 0)');
        $this->command->info('Email: institute@test.com');
        $this->command->info('Password: ' . $commonPassword);
        $this->command->info('');
        $this->command->info('Role: Admin Alternative (super = 6)');
        $this->command->info('Email: admin2@test.com');
        $this->command->info('Password: ' . $commonPassword);
        $this->command->info('');
        $this->command->info('Role: Institute User (NOT APPROVED) (super = 0)');
        $this->command->info('Email: institute1@test.com');
        $this->command->info('Password: ' . $commonPassword);
        $this->command->info('Status: ⚠️  NOT APPROVED (approve = 0)');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }
}
