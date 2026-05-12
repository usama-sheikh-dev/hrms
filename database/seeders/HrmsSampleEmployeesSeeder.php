<?php

namespace Database\Seeders;

use App\Models\HrmsDepartment;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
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
                'department_id' => $deptIt->id,
            ],
            ['level' => 'L2', 'status' => 'active']
        );

        $desigLead = HrmsDesignation::firstOrCreate(
            [
                'name' => 'Team Lead',
                'department_id' => $deptIt->id,
            ],
            ['level' => 'L3', 'status' => 'active']
        );

        $desigHrOfficer = HrmsDesignation::firstOrCreate(
            [
                'name' => 'HR Officer',
                'department_id' => $deptHr->id,
            ],
            ['level' => 'L1', 'status' => 'active']
        );

        $base = [
            'phone' => '0300-0000000',
            'joining_date' => now()->subMonths(8)->toDateString(),
            'employment_type' => 'full_time',
            'status' => 'active',
            'gender' => 'male',
        ];

        $definitions = [
            [
                'first_name' => 'Sara',
                'last_name' => 'Malik',
                'email' => 'sara.malik@hrms-sample.local',
                'emp_number' => 'OFF-1001',
                'department_id' => $deptIt->id,
                'designation_id' => $desigEngineer->id,
            ],
            [
                'first_name' => 'Omar',
                'last_name' => 'Hassan',
                'email' => 'omar.hassan@hrms-sample.local',
                'emp_number' => 'OFF-1002',
                'department_id' => $deptIt->id,
                'designation_id' => $desigEngineer->id,
            ],
            [
                'first_name' => 'Fatima',
                'last_name' => 'Raza',
                'email' => 'fatima.raza@hrms-sample.local',
                'emp_number' => 'OFF-1003',
                'department_id' => $deptIt->id,
                'designation_id' => $desigLead->id,
            ],
            [
                'first_name' => 'Bilal',
                'last_name' => 'Ahmed',
                'email' => 'bilal.ahmed@hrms-sample.local',
                'emp_number' => 'OFF-1004',
                'department_id' => $deptHr->id,
                'designation_id' => $desigHrOfficer->id,
            ],
            [
                'first_name' => 'Ayesha',
                'last_name' => 'Khan',
                'email' => 'ayesha.khan@hrms-sample.local',
                'emp_number' => 'OFF-1005',
                'department_id' => $deptHr->id,
                'designation_id' => $desigHrOfficer->id,
            ],
            [
                'first_name' => 'Hassan',
                'last_name' => 'Siddiqui',
                'email' => 'hassan.siddiqui@hrms-sample.local',
                'emp_number' => 'OFF-1006',
                'department_id' => $deptIt->id,
                'designation_id' => $desigEngineer->id,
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
                ->update(['manager_id' => $lead->getKey()]);
        }
    }
}
