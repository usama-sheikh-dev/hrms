<?php

namespace Database\Seeders;

use App\Models\HrmsDepartment;
use App\Models\HrmsDesignation;
use Illuminate\Database\Seeder;

class HrmsNavttcMasterDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/navttc_master_designations.php');
        if (! is_file($path)) {
            $this->command?->warn('HrmsNavttcMasterDesignationsSeeder: data file missing at '.$path);

            return;
        }

        /** @var list<array{title: string, bps: ?int, level: ?string}> $rows */
        $rows = require $path;

        $departments = $this->ensureNavttcDepartments();
        $hqDeptId = $departments['HQ']->id;

        $created = 0;
        $updated = 0;

        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $title = mb_substr($title, 0, 100);
            $level = $row['level'] ?? (isset($row['bps']) ? 'BPS '.$row['bps'] : null);
            $departmentId = $this->resolveDepartmentId($title, $level, $departments, $hqDeptId);

            $designation = HrmsDesignation::query()
                ->where('departmentId', $departmentId)
                ->where('name', $title)
                ->first();

            if ($designation) {
                $designation->level = $level;
                $designation->status = 'active';
                $designation->save();
                $updated++;

                continue;
            }

            HrmsDesignation::query()->create([
                'name' => $title,
                'departmentId' => $departmentId,
                'level' => $level,
                'status' => 'active',
            ]);
            $created++;
        }

        $this->command?->info(sprintf(
            'NAVTTC master designations: %d created, %d updated (%d rows in catalog).',
            $created,
            $updated,
            count($rows),
        ));
    }

    /**
     * @return array<string, HrmsDepartment>
     */
    private function ensureNavttcDepartments(): array
    {
        $defs = [
            'HQ' => ['name' => 'NAVTTC HQs', 'code' => 'HQ'],
            'PD' => ['name' => 'Planning & Development', 'code' => 'PD'],
            'AF' => ['name' => 'Administration & Finance', 'code' => 'AF'],
            'AC' => ['name' => 'Accreditation & Certification', 'code' => 'AC'],
            'SC' => ['name' => 'Standards & Curriculum', 'code' => 'SC'],
        ];

        $out = [];
        foreach ($defs as $key => $def) {
            $out[$key] = HrmsDepartment::query()->firstOrCreate(
                ['code' => $def['code']],
                ['name' => $def['name'], 'status' => 'active'],
            );
        }

        return $out;
    }

    /**
     * @param  array<string, HrmsDepartment>  $departments
     */
    private function resolveDepartmentId(
        string $title,
        ?string $level,
        array $departments,
        int $hqDeptId,
    ): int {
        $t = strtolower($title);

        if (preg_match('/\b(pd&a|p&bd|planning|nsis|m&e|innovation|project appraisal)\b/', $t)) {
            return $departments['PD']->id;
        }
        if (preg_match('/\b(finance|accounts|admin|hr|estate|a&f|procurement|audit)\b/', $t)) {
            return $departments['AF']->id;
        }
        if (preg_match('/\b(accreditation|certification|affiliation|registration|quality)\b/', $t)) {
            return $departments['AC']->id;
        }
        if (preg_match('/\b(curricula|standards|s&c|assessment|trade|ttb|training)\b/', $t)) {
            return $departments['SC']->id;
        }

        return $hqDeptId;
    }
}
