<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployeeType;
use Illuminate\Database\Seeder;

class HrmsEmployeeTypesSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'full_time', 'name' => 'Full time', 'sortOrder' => 1],
            ['code' => 'part_time', 'name' => 'Part time', 'sortOrder' => 2],
            ['code' => 'contract', 'name' => 'Contract', 'sortOrder' => 3],
            ['code' => 'intern', 'name' => 'Intern', 'sortOrder' => 4],
            ['code' => 'project_based', 'name' => 'Project based', 'sortOrder' => 5],
            ['code' => 'adp', 'name' => 'ADP project', 'sortOrder' => 6],
            ['code' => 'nvqf', 'name' => 'NVQF project', 'sortOrder' => 7],
            ['code' => 'skills', 'name' => 'Skills development project', 'sortOrder' => 8],
        ];

        foreach ($rows as $row) {
            HrmsEmployeeType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'sortOrder' => $row['sortOrder'],
                    'status' => 'active',
                ]
            );
        }
    }
}
