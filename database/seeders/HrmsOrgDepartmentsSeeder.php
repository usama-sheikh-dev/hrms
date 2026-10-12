<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsOrgDepartment;
use Illuminate\Database\Seeder;

class HrmsOrgDepartmentsSeeder extends Seeder
{
    /**
     * Default organogram department labels.
     *
     * @var list<string>
     */
    public const DEPARTMENTS = [
        'ED',
        'DG',
        'Dir',
        'DD',
        'AD',
    ];

    public function run(): void
    {
        foreach (self::DEPARTMENTS as $index => $name) {
            HrmsOrgDepartment::query()->updateOrCreate(
                ['name' => $name],
                [
                    'sortOrder' => $index + 1,
                    'status' => 'active',
                ],
            );
        }
    }
}
