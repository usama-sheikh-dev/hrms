<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsQualification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsQualificationsSeeder extends Seeder
{
    /**
     * Catalog for Highest Qualification dropdowns (`hrms_qualifications`).
     * `hrms_employee_educations` stores per-employee rows that reference these IDs.
     *
     * @var list<string>
     */
    public const QUALIFICATIONS = [
        'Below Matric',
        'Middle',
        'Matric',
        'Intermediate',
        'FA',
        'FSc',
        'Diploma',
        'Certificate',
        "Bachelor's",
        'BA',
        'B.Sc',
        'BS',
        'BBA',
        'BBA (Hons)',
        'B-Tech (Hons)',
        "Master's",
        'MA',
        'M.Sc',
        'MS',
        'MBA',
        'M.Com',
        'M.Phil',
        'Ph.D',
        'LLB',
        'Other',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_qualifications')) {
            return;
        }

        foreach (self::QUALIFICATIONS as $index => $name) {
            $existing = HrmsQualification::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->first();

            if ($existing) {
                $existing->forceFill([
                    'index_no' => $index + 1,
                    'name' => $name,
                    'active' => 1,
                ])->save();

                continue;
            }

            HrmsQualification::query()->create([
                'index_no' => $index + 1,
                'name' => $name,
                'active' => 1,
            ]);
        }
    }
}
