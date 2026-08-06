<?php

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgWing;
use App\Support\HrmsEmployeeTypeCatalog;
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
        $hqWingId = $this->firstValidWingId($wings['HQ'] ?? null)
            ?? $this->firstValidWingId(HrmsOrgWing::query()->orderBy('id')->value('id'));
        $regularTypeId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
            ->value('id');

        if ($hqWingId === null) {
            $this->command?->warn('HrmsNavttcMasterDesignationsSeeder: no org wings found; seeding designations without wing placement.');
        }

        $created = 0;
        $updated = 0;

        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $title = mb_substr($title, 0, 100);
            $legacyLevel = $row['level'] ?? (isset($row['bps']) ? 'BPS '.$row['bps'] : null);
            $payScaleGrade = isset($row['bps'])
                ? 'BPS-'.(int) $row['bps']
                : (is_string($legacyLevel) ? str_replace('BPS ', 'BPS-', $legacyLevel) : null);
            $orgWingId = $this->resolveOrgWingId($title, $wings, $hqWingId);

            $designationQuery = HrmsDesignation::query()->where('name', $title);
            if ($orgWingId === null) {
                $designationQuery->whereNull('orgWingId');
            } else {
                $designationQuery->where('orgWingId', $orgWingId);
            }
            $designation = $designationQuery->first();

            // Fall back to same-name row so re-seeds update instead of duplicating.
            if (! $designation) {
                $designation = HrmsDesignation::query()
                    ->where('name', $title)
                    ->orderBy('id')
                    ->first();
            }

            if ($designation) {
                $designation->payScaleGrade = $payScaleGrade;
                $designation->status = 'active';
                $designation->orgWingId = $orgWingId;
                if ($regularTypeId && blank($designation->employeeTypeId)) {
                    $designation->employeeTypeId = (int) $regularTypeId;
                }
                $designation->save();
                $updated++;

                continue;
            }

            HrmsDesignation::query()->create([
                'name' => $title,
                'orgWingId' => $orgWingId,
                'payScaleGrade' => $payScaleGrade,
                'status' => 'active',
                'employeeTypeId' => $regularTypeId ? (int) $regularTypeId : null,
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

            if ($wingId && $this->firstValidWingId((int) $wingId) !== null) {
                $out[$key] = (int) $wingId;
            }
        }

        return $out;
    }

    private function firstValidWingId(mixed $wingId): ?int
    {
        $id = is_numeric($wingId) ? (int) $wingId : 0;
        if ($id <= 0) {
            return null;
        }

        return HrmsOrgWing::query()->whereKey($id)->exists() ? $id : null;
    }

    /**
     * @param  array<string, int>  $wings
     */
    private function resolveOrgWingId(
        string $title,
        array $wings,
        ?int $hqWingId,
    ): ?int {
        $t = strtolower($title);

        if (preg_match('/\b(pd&a|p&bd|planning|nsis|m&e|innovation|project appraisal)\b/', $t)) {
            return $this->firstValidWingId($wings['PD'] ?? null) ?? $hqWingId;
        }
        if (preg_match('/\b(finance|accounts|admin|hr|estate|a&f|procurement|audit)\b/', $t)) {
            return $this->firstValidWingId($wings['AF'] ?? null) ?? $hqWingId;
        }
        if (preg_match('/\b(accreditation|certification|affiliation|registration|quality)\b/', $t)) {
            return $this->firstValidWingId($wings['AC'] ?? null) ?? $hqWingId;
        }
        if (preg_match('/\b(curricula|standards|s&c|assessment|trade|ttb|training)\b/', $t)) {
            return $this->firstValidWingId($wings['SC'] ?? null) ?? $hqWingId;
        }

        return $hqWingId;
    }
}
