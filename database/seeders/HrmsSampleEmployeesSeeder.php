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
            ['level' => 'L2', 'status' => 'active']
        );

        $desigLead = HrmsDesignation::firstOrCreate(
            [
                'name' => 'Team Lead',
                'orgWingId' => $wingIt->id,
            ],
            ['level' => 'L3', 'status' => 'active']
        );

        $desigHrOfficer = HrmsDesignation::firstOrCreate(
            [
                'name' => 'HR Officer',
                'orgWingId' => $wingHr->id,
            ],
            ['level' => 'L1', 'status' => 'active']
        );

        $fullTimeTypeId = HrmsEmployeeType::query()->where('code', 'full_time')->value('id');

        $base = [
            'phone' => '0300-0000000',
            'joiningDate' => now()->subMonths(8)->toDateString(),
            'employeeTypeId' => $fullTimeTypeId,
            'status' => 'active',
            'gender' => 'male',
        ];

        $definitions = [
            [
                'firstName' => 'Sara',
                'lastName' => 'Malik',
                'email' => 'sara.malik@hrms-sample.local',
                'empNumber' => 'OFF-1001',
                'orgWingId' => $wingIt->id,
                'designationId' => $desigEngineer->id,
            ],
            [
                'firstName' => 'Omar',
                'lastName' => 'Hassan',
                'email' => 'omar.hassan@hrms-sample.local',
                'empNumber' => 'OFF-1002',
                'orgWingId' => $wingIt->id,
                'designationId' => $desigEngineer->id,
            ],
            [
                'firstName' => 'Fatima',
                'lastName' => 'Raza',
                'email' => 'fatima.raza@hrms-sample.local',
                'empNumber' => 'OFF-1003',
                'orgWingId' => $wingIt->id,
                'designationId' => $desigLead->id,
            ],
            [
                'firstName' => 'Bilal',
                'lastName' => 'Ahmed',
                'email' => 'bilal.ahmed@hrms-sample.local',
                'empNumber' => 'OFF-1004',
                'orgWingId' => $wingHr->id,
                'designationId' => $desigHrOfficer->id,
            ],
            [
                'firstName' => 'Ayesha',
                'lastName' => 'Khan',
                'email' => 'ayesha.khan@hrms-sample.local',
                'empNumber' => 'OFF-1005',
                'orgWingId' => $wingHr->id,
                'designationId' => $desigHrOfficer->id,
            ],
            [
                'firstName' => 'Hassan',
                'lastName' => 'Siddiqui',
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

        $lead = HrmsEmployee::query()->where('email', 'fatima.raza@hrms-sample.local')->first();
        if ($lead) {
            HrmsEmployee::query()
                ->whereIn('email', [
                    'sara.malik@hrms-sample.local',
                    'omar.hassan@hrms-sample.local',
                    'hassan.siddiqui@hrms-sample.local',
                ])
                ->whereKeyNot($lead->getKey())
                ->update(['managerId' => $lead->getKey()]);
        }
    }
}
