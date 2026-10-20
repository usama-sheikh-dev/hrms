<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsJobAppointmentMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsJobAppointmentModesSeeder extends Seeder
{
    /**
     * Canonical appointment modes previously hard-coded on job postings.
     *
     * @var list<array{name: string, sortOrder: int}>
     */
    public const ROWS = [
        ['name' => 'Regular', 'sortOrder' => 1],
        ['name' => 'Contract', 'sortOrder' => 2],
        ['name' => 'Deputation', 'sortOrder' => 3],
        ['name' => 'Contingent', 'sortOrder' => 4],
        ['name' => 'Project-based', 'sortOrder' => 5],
        ['name' => 'Internship', 'sortOrder' => 6],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_job_appointment_modes')) {
            return;
        }

        foreach (self::ROWS as $row) {
            $this->upsertActive($row['name'], $row['sortOrder']);
        }

        // Preserve any appointment modes already stored on jobs but missing from the catalog.
        if (! Schema::hasTable('hrms_jobs') || ! Schema::hasColumn('hrms_jobs', 'employmentType')) {
            return;
        }

        $existing = DB::table('hrms_jobs')
            ->whereNotNull('employmentType')
            ->where('employmentType', '!=', '')
            ->distinct()
            ->orderBy('employmentType')
            ->pluck('employmentType');

        $nextSort = (int) (HrmsJobAppointmentMode::query()->max('sortOrder') ?? 0);

        foreach ($existing as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            if (HrmsJobAppointmentMode::query()->where('name', $name)->exists()) {
                continue;
            }

            $nextSort++;
            $this->upsertActive($name, $nextSort);
        }
    }

    private function upsertActive(string $name, int $sortOrder): void
    {
        $model = HrmsJobAppointmentMode::query()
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

        HrmsJobAppointmentMode::query()->create([
            'name' => $name,
            'sortOrder' => $sortOrder,
            'status' => 'active',
        ]);
    }
}
