<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDeathCause;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsDeathCauseSeeder extends Seeder
{
    /**
     * @var list<array{name: string, sortOrder: int}>
     */
    public const CATALOG = [
        ['name' => 'Natural', 'sortOrder' => 1],
        ['name' => 'Accidental', 'sortOrder' => 2],
        ['name' => 'Illness', 'sortOrder' => 3],
        ['name' => 'In service / Martyrdom', 'sortOrder' => 4],
        ['name' => 'Other', 'sortOrder' => 5],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_death_cause')) {
            $this->command?->warn('HrmsDeathCauseSeeder: hrms_death_cause table missing.');

            return;
        }

        foreach (self::CATALOG as $row) {
            HrmsDeathCause::query()->updateOrCreate(
                ['name' => $row['name']],
                [
                    'sortOrder' => $row['sortOrder'],
                    'status' => 'active',
                ],
            );
        }

        $this->command?->info('HrmsDeathCauseSeeder: death causes seeded.');
    }
}
