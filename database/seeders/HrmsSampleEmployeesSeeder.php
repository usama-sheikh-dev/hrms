<?php

namespace Database\Seeders;

use App\Models\HrmsDepartment;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use Illuminate\Database\Seeder;

/**
 * Sample HRMS employees for local/demo lists (safe to re-run: keyed by email).
 */
class HrmsSampleEmployeesSeeder extends Seeder
{
    public function run(): void
    {
        $deptIt = HrmsDepartment::firstOrCreate(
            ['code' => 'IT-SEED'],
            ['name' => 'Information Technology', 'status' => 'active']
        );

        $deptHr = HrmsDepartment::firstOrCreate(
            ['code' => 'HR-SEED'],
            ['name' => 'Human Resources', 'status' => 'active']
        );

        $desigEngineer = HrmsDesignation::firstOrCreate(
            [
                'name' => 'Software Engineer',
                'departmentId' => $deptIt->id,
            ],
            ['level' => 'L2', 'status' => 'active']
        );

        $desigLead = HrmsDesignation::firstOrCreate(
            [
                'name' => 'Team Lead',
                'departmentId' => $deptIt->id,
            ],
            ['level' => 'L3', 'status' => 'active']
        );

        $desigHrOfficer = HrmsDesignation::firstOrCreate(
            [
                'name' => 'HR Officer',
                'departmentId' => $deptHr->id,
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
                'departmentId' => $deptIt->id,
                'designationId' => $desigEngineer->id,
            ],
            [
                'firstName' => 'Omar',
                'lastName' => 'Hassan',
                'email' => 'omar.hassan@hrms-sample.local',
                'empNumber' => 'OFF-1002',
                'departmentId' => $deptIt->id,
                'designationId' => $desigEngineer->id,
            ],
            [
                'firstName' => 'Fatima',
                'lastName' => 'Raza',
                'email' => 'fatima.raza@hrms-sample.local',
                'empNumber' => 'OFF-1003',
                'departmentId' => $deptIt->id,
                'designationId' => $desigLead->id,
            ],
            [
                'firstName' => 'Bilal',
                'lastName' => 'Ahmed',
                'email' => 'bilal.ahmed@hrms-sample.local',
                'empNumber' => 'OFF-1004',
                'departmentId' => $deptHr->id,
                'designationId' => $desigHrOfficer->id,
            ],
            [
                'firstName' => 'Ayesha',
                'lastName' => 'Khan',
                'email' => 'ayesha.khan@hrms-sample.local',
                'empNumber' => 'OFF-1005',
                'departmentId' => $deptHr->id,
                'designationId' => $desigHrOfficer->id,
            ],
            [
                'firstName' => 'Hassan',
                'lastName' => 'Siddiqui',
                'email' => 'hassan.siddiqui@hrms-sample.local',
                'empNumber' => 'OFF-1006',
                'departmentId' => $deptIt->id,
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
