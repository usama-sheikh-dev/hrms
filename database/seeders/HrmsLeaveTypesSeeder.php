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
        $rows = [
            ['code' => HrmsLeaveNature::CODE_CASUAL, 'name' => 'Casual', 'maxDays' => 20, 'isPaid' => true, 'sortOrder' => 1],
            ['code' => HrmsLeaveNature::CODE_SICK, 'name' => 'Sick', 'maxDays' => 30, 'isPaid' => true, 'sortOrder' => 2],
            ['code' => HrmsLeaveNature::CODE_ANNUAL, 'name' => 'Annual', 'maxDays' => 30, 'isPaid' => true, 'sortOrder' => 3],
            ['code' => HrmsLeaveNature::CODE_EMERGENCY, 'name' => 'Emergency', 'maxDays' => 10, 'isPaid' => true, 'sortOrder' => 4],
            ['code' => HrmsLeaveNature::CODE_LFP, 'name' => 'Leave on Full Pay (LFP)', 'maxDays' => 365, 'isPaid' => true, 'sortOrder' => 5],
            ['code' => HrmsLeaveNature::CODE_LHP, 'name' => 'Leave on Half Pay (LHP)', 'maxDays' => 365, 'isPaid' => false, 'sortOrder' => 6],
            ['code' => HrmsLeaveNature::CODE_EOL, 'name' => 'Extraordinary Leave (EOL)', 'maxDays' => 730, 'isPaid' => false, 'sortOrder' => 7],
            ['code' => HrmsLeaveNature::CODE_RR, 'name' => 'Rest & Recreation Leave (R&R Leave)', 'maxDays' => 30, 'isPaid' => true, 'sortOrder' => 8],
            ['code' => HrmsLeaveNature::CODE_NOT_DUE, 'name' => 'Leave not due', 'maxDays' => 365, 'isPaid' => true, 'sortOrder' => 9],
            ['code' => HrmsLeaveNature::CODE_MATERNITY, 'name' => 'Maternity Leave', 'maxDays' => 90, 'isPaid' => true, 'sortOrder' => 10],
            ['code' => HrmsLeaveNature::CODE_PATERNITY, 'name' => 'Paternity Leave', 'maxDays' => 15, 'isPaid' => true, 'sortOrder' => 11],
            ['code' => HrmsLeaveNature::CODE_EX_PAKISTAN, 'name' => 'Ex-Pakistan Leave', 'maxDays' => 365, 'isPaid' => true, 'sortOrder' => 12],
            ['code' => HrmsLeaveNature::CODE_DISABILITY, 'name' => 'Disability Leave', 'maxDays' => 365, 'isPaid' => true, 'sortOrder' => 13],
        ];

        foreach ($rows as $row) {
            // Prefer matching by name for legacy rows that had empty codes.
            $existing = HrmsLeaveType::query()
                ->where('code', $row['code'])
                ->orWhere(function ($q) use ($row): void {
                    $q->where('name', $row['name'])->where(function ($inner): void {
                        $inner->whereNull('code')->orWhere('code', '');
                    });
                })
                ->orderBy('id')
                ->first();

            if ($existing) {
                $existing->fill([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'maxDays' => $row['maxDays'],
                    'isPaid' => $row['isPaid'],
                    'sortOrder' => $row['sortOrder'],
                    'status' => 'active',
                ])->save();

                continue;
            }

            HrmsLeaveType::query()->create([
                'code' => $row['code'],
                'name' => $row['name'],
                'maxDays' => $row['maxDays'],
                'isPaid' => $row['isPaid'],
                'sortOrder' => $row['sortOrder'],
                'status' => 'active',
            ]);
        }
    }
}
