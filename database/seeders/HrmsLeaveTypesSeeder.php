<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsLeaveType;
use Illuminate\Database\Seeder;

class HrmsLeaveTypesSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Casual', 'maxDays' => 10, 'isPaid' => true],
            ['name' => 'Sick', 'maxDays' => 8, 'isPaid' => true],
            ['name' => 'Annual', 'maxDays' => 14, 'isPaid' => true],
            ['name' => 'Emergency', 'maxDays' => 3, 'isPaid' => true],
        ];

        foreach ($rows as $row) {
            HrmsLeaveType::query()->updateOrCreate(
                ['name' => $row['name']],
                [
                    'maxDays' => $row['maxDays'],
                    'isPaid' => $row['isPaid'],
                    'status' => 'active',
                ]
            );
        }
    }
}
