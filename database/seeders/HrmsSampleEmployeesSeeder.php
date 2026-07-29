<?php

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgWing;
use Illuminate\Database\Seeder;

/**
 * Sample HRMS employees for local/demo lists (safe to re-run: keyed by email).
 */
class HrmsSampleEmployeesSeeder extends Seeder
{
    public function run(): void
    {
        $wingIt = HrmsOrgWing::query()->firstOrCreate(
            ['code' => 'WING-IT-SEED'],
            ['externalId' => 'org-wing-it-seed', 'name' => 'Information Technology', 'status' => 'active', 'sortOrder' => 0, 'isFixed' => false]
        );

        $wingHr = HrmsOrgWing::query()->firstOrCreate(
            ['code' => 'WING-HR-SEED'],
            ['externalId' => 'org-wing-hr-seed', 'name' => 'Human Resources', 'status' => 'active', 'sortOrder' => 1, 'isFixed' => false]
        );

        $desigEngineer = HrmsDesignation::firstOrCreate(
            [
                'name' => 'Software Engineer',
                'orgWingId' => $wingIt->id,
            ],
            ['status' => 'active']
        );

        $desigLead = HrmsDesignation::firstOrCreate(
            [
                'name' => 'Team Lead',
                'orgWingId' => $wingIt->id,
            ],
            ['status' => 'active']
        );

        $desigHrOfficer = HrmsDesignation::firstOrCreate(
            [
                'name' => 'HR Officer',
                'orgWingId' => $wingHr->id,
            ],
            ['status' => 'active']
        );

        $fullTimeTypeId = HrmsEmployeeType::query()->where('code', 'regular')->value('id');

        $base = [
            'phone' => '0300-0000000',
            'joiningDate' => now()->subMonths(8)->toDateString(),
            'employeeTypeId' => $fullTimeTypeId,
            'status' => 'active',
            'gender' => 'male',
        ];

        $definitions = [
            [
                'fullName' => 'Sara Malik',
                'email' => 'sara.malik@hrms-sample.local',
                'empNumber' => 'OFF-1001',
                'orgWingId' => $wingIt->id,
                'designationId' => $desigEngineer->id,
            ],
            [
                'fullName' => 'Omar Hassan',
                'email' => 'omar.hassan@hrms-sample.local',
                'empNumber' => 'OFF-1002',
                'orgWingId' => $wingIt->id,
                'designationId' => $desigEngineer->id,
            ],
            [
                'fullName' => 'Fatima Raza',
                'email' => 'fatima.raza@hrms-sample.local',
                'empNumber' => 'OFF-1003',
                'orgWingId' => $wingIt->id,
                'designationId' => $desigLead->id,
            ],
            [
                'fullName' => 'Bilal Ahmed',
                'email' => 'bilal.ahmed@hrms-sample.local',
                'empNumber' => 'OFF-1004',
                'orgWingId' => $wingHr->id,
                'designationId' => $desigHrOfficer->id,
            ],
            [
                'fullName' => 'Ayesha Khan',
                'email' => 'ayesha.khan@hrms-sample.local',
                'empNumber' => 'OFF-1005',
                'orgWingId' => $wingHr->id,
                'designationId' => $desigHrOfficer->id,
            ],
            [
                'fullName' => 'Hassan Siddiqui',
                'email' => 'hassan.siddiqui@hrms-sample.local',
                'empNumber' => 'OFF-1006',
                'orgWingId' => $wingIt->id,
                'designationId' => $desigEngineer->id,
            ],
        ];

        foreach ($definitions as $row) {
            HrmsEmployee::firstOrCreate(
                ['email' => $row['email']],
                array_merge($base, $row)
            );
        }

        // Legacy managerId wiring removed — no reporting-manager concept in current HRMS.
    }
}
