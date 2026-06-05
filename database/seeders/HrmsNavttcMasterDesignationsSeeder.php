<?php

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgWing;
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

        $wings = $this->resolveWingsByCode();
        $hqWingId = $wings['HQ'] ?? HrmsOrgWing::query()->orderBy('id')->value('id');

        $created = 0;
        $updated = 0;

        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $title = mb_substr($title, 0, 100);
            $level = $row['level'] ?? (isset($row['bps']) ? 'BPS '.$row['bps'] : null);
            $orgWingId = $this->resolveOrgWingId($title, $level, $wings, $hqWingId);

            $designation = HrmsDesignation::query()
                ->where('orgWingId', $orgWingId)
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
                'orgWingId' => $orgWingId,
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
     * @return array<string, int>
     */
    private function resolveWingsByCode(): array
    {
        $map = [
            'HQ' => ['WING-HQ', 'HEAD-ED'],
            'PD' => ['WING-PD', 'org-wing-pd'],
            'AF' => ['WING-AF', 'org-wing-af'],
            'AC' => ['WING-AC', 'org-wing-ac'],
            'SC' => ['WING-SC', 'org-wing-sc'],
        ];

        $out = [];
        foreach ($map as $key => $codes) {
            $wingId = HrmsOrgWing::query()
                ->where(function ($q) use ($codes, $key): void {
                    $q->whereIn('code', $codes)
                        ->orWhereIn('externalId', $codes)
                        ->orWhere('code', 'LIKE', '%'.$key.'%');
                })
                ->value('id');

            if ($wingId) {
                $out[$key] = (int) $wingId;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $wings
     */
    private function resolveOrgWingId(
        string $title,
        ?string $level,
        array $wings,
        ?int $hqWingId,
    ): ?int {
        $t = strtolower($title);

        if (preg_match('/\b(pd&a|p&bd|planning|nsis|m&e|innovation|project appraisal)\b/', $t)) {
            return $wings['PD'] ?? $hqWingId;
        }
        if (preg_match('/\b(finance|accounts|admin|hr|estate|a&f|procurement|audit)\b/', $t)) {
            return $wings['AF'] ?? $hqWingId;
        }
        if (preg_match('/\b(accreditation|certification|affiliation|registration|quality)\b/', $t)) {
            return $wings['AC'] ?? $hqWingId;
        }
        if (preg_match('/\b(curricula|standards|s&c|assessment|trade|ttb|training)\b/', $t)) {
            return $wings['SC'] ?? $hqWingId;
        }

        return $hqWingId;
    }
}
