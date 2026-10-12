<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsProject;
use Illuminate\Database\Seeder;

/**
 * Seeds standalone projects for Settings → Projects (`hrms_projects`).
 *
 * Idempotent: resolves by name (case-insensitive) so re-seed does not duplicate.
 */
class HrmsProjectsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/hrms_projects.php');
        if (! is_file($path)) {
            $this->command?->warn('Projects data file missing.');

            return;
        }

        /** @var list<array{name: string, status?: string}> $rows */
        $rows = require $path;

        $created = 0;
        $updated = 0;

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $status = in_array(($row['status'] ?? null), ['active', 'inactive'], true)
                ? (string) $row['status']
                : 'active';

            $project = HrmsProject::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                ->orderBy('id')
                ->first();

            if ($project) {
                $project->fill([
                    'name' => $name,
                    'status' => $status,
                ])->save();
                $updated++;

                continue;
            }

            HrmsProject::query()->create([
                'name' => $name,
                'status' => $status,
            ]);
            $created++;
        }

        $this->command?->info(sprintf(
            'Projects seeded: %d created, %d updated.',
            $created,
            $updated,
        ));
    }
}
