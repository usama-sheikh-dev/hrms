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
