<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed trades master list
        // $this->call(TradesTableSeeder::class);

        // Seed legal entity types (Firm, Company, Society, etc.)
        $this->call(\Database\Seeders\LegalEntityTypeSeeder::class);

        // Seed ownership statuses (Owner, Leased/Rented) for Lease Agreement step
        $this->call(\Database\Seeders\OwnershipStatusSeeder::class);

        // Seed issuing authorities (SECP, Registrar of Firms, etc.) for Firm Registration
        $this->call(\Database\Seeders\IssuingAuthoritySeeder::class);

        // Seed application types (New Registration, Renewal)
        $this->call(\Database\Seeders\ApplicationTypeSeeder::class);

        // Seed evaluation rubric (Proforma v2)
        $this->call(\Database\Seeders\EvaluationRubricSeeder::class);

        // Seed employment types (tbl_ref_jobs) for Profile convenor and Administrative Staff
        $this->call(\Database\Seeders\JobSeeder::class);

        // Seed core sys_roles for institute registration RBAC
        $this->call(\Database\Seeders\SysRolesSeeder::class);

        // Seed RBAC login users (legacy AMS_* role codes)
        $this->call(\Database\Seeders\AmsLoginUsersSeeder::class);

        // Seed RBAC permissions (AMS_* codes)
        $this->call(\Database\Seeders\AmsPermissionsSeeder::class);

        // Seed RBAC role-permission matrix
        $this->call(\Database\Seeders\AmsRolePermissionsSeeder::class);

        // Seed RBAC user-role assignments
        $this->call(\Database\Seeders\AmsUserRolesSeeder::class);

        // HRMS (Sprint 1) — roles & permissions for sys_systems.systemId = 8
        $this->call(\Database\Seeders\HrmsRolesSeeder::class);
        $this->call(\Database\Seeders\HrmsPermissionsSeeder::class);
        $this->call(\Database\Seeders\HrmsRolePermissionsSeeder::class);
    }
}
