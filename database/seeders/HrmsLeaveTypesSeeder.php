<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsLeaveType;
use App\Support\HrmsLeaveNature;
use Illuminate\Database\Seeder;

class HrmsLeaveTypesSeeder extends Seeder
{
    public function run(): void
    {
        $legacyNames = ['Casual', 'Sick', 'Annual', 'Emergency'];
        HrmsLeaveType::query()
            ->whereIn('name', $legacyNames)
            ->update(['status' => 'inactive']);

        $rows = [
            ['code' => HrmsLeaveNature::CODE_LFP, 'name' => 'Leave on Full Pay (LFP)', 'maxDays' => 365, 'isPaid' => true, 'sortOrder' => 1],
            ['code' => HrmsLeaveNature::CODE_LHP, 'name' => 'Leave on Half Pay (LHP)', 'maxDays' => 365, 'isPaid' => false, 'sortOrder' => 2],
            ['code' => HrmsLeaveNature::CODE_EOL, 'name' => 'Extraordinary Leave (EOL)', 'maxDays' => 730, 'isPaid' => false, 'sortOrder' => 3],
            ['code' => HrmsLeaveNature::CODE_RR, 'name' => 'Rest & Recreation Leave (R&R Leave)', 'maxDays' => 30, 'isPaid' => true, 'sortOrder' => 4],
            ['code' => HrmsLeaveNature::CODE_NOT_DUE, 'name' => 'Leave not due', 'maxDays' => 365, 'isPaid' => true, 'sortOrder' => 5],
            ['code' => HrmsLeaveNature::CODE_MATERNITY, 'name' => 'Maternity Leave', 'maxDays' => 90, 'isPaid' => true, 'sortOrder' => 6],
            ['code' => HrmsLeaveNature::CODE_PATERNITY, 'name' => 'Paternity Leave', 'maxDays' => 15, 'isPaid' => true, 'sortOrder' => 7],
            ['code' => HrmsLeaveNature::CODE_EX_PAKISTAN, 'name' => 'Ex-Pakistan Leave', 'maxDays' => 365, 'isPaid' => true, 'sortOrder' => 8],
            ['code' => HrmsLeaveNature::CODE_DISABILITY, 'name' => 'Disability Leave', 'maxDays' => 365, 'isPaid' => true, 'sortOrder' => 9],
        ];

        foreach ($rows as $row) {
            HrmsLeaveType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'maxDays' => $row['maxDays'],
                    'isPaid' => $row['isPaid'],
                    'sortOrder' => $row['sortOrder'],
                    'status' => 'active',
                ]
            );
        }

        HrmsLeaveNature::migrateLegacyLeaveRecords();
    }
}
