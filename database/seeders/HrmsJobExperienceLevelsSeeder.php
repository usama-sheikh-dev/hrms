<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsJobExperienceLevel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsJobExperienceLevelsSeeder extends Seeder
{
    /**
     * Canonical experience levels previously hard-coded on job postings.
     *
     * @var list<array{name: string, sortOrder: int}>
     */
    public const ROWS = [
        ['name' => 'Entry level', 'sortOrder' => 1],
        ['name' => 'Mid level', 'sortOrder' => 2],
        ['name' => 'Senior', 'sortOrder' => 3],
        ['name' => 'Executive', 'sortOrder' => 4],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_job_experience_levels')) {
            return;
        }

        foreach (self::ROWS as $row) {
            $this->upsertActive($row['name'], $row['sortOrder']);
        }

        // Preserve any experience levels already stored on jobs but missing from the catalog.
        if (! Schema::hasTable('hrms_jobs') || ! Schema::hasColumn('hrms_jobs', 'experienceLevel')) {
            return;
        }

        $existing = DB::table('hrms_jobs')
            ->whereNotNull('experienceLevel')
            ->where('experienceLevel', '!=', '')
            ->distinct()
            ->orderBy('experienceLevel')
            ->pluck('experienceLevel');

        $nextSort = (int) (HrmsJobExperienceLevel::query()->max('sortOrder') ?? 0);

        foreach ($existing as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            if (HrmsJobExperienceLevel::query()->where('name', $name)->exists()) {
                continue;
            }

            $nextSort++;
            $this->upsertActive($name, $nextSort);
        }
    }

    private function upsertActive(string $name, int $sortOrder): void
    {
        $model = HrmsJobExperienceLevel::query()
            ->where('name', $name)
            ->orderBy('id')
            ->first();

        if ($model) {
            $model->forceFill([
                'name' => $name,
                'sortOrder' => $sortOrder,
                'status' => 'active',
            ])->save();

            return;
        }

        HrmsJobExperienceLevel::query()->create([
            'name' => $name,
            'sortOrder' => $sortOrder,
            'status' => 'active',
        ]);
    }
}
