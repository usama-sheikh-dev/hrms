<?php

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds the shared NAVTTC designation name/BPS catalog.
 *
 * Intentionally does NOT set organogram placement (orgWingId, etc.).
 * Placement belongs on the employee (and on HQ role-mapped designation rows
 * that carry roleLevelCode). Stamping a wing on catalog titles caused
 * "designation does not match organogram placement" on Create Employee.
 */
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

        $regularTypeId = HrmsEmployeeType::query()
            ->where('code', HrmsEmployeeTypeCatalog::CODE_REGULAR)
            ->value('id');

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

            $designation = HrmsDesignation::query()
                ->where('name', $title)
                ->orderBy('id')
                ->first();

            if ($designation) {
                $designation->payScaleGrade = $payScaleGrade;
                $designation->status = 'active';
                if ($regularTypeId && blank($designation->employeeTypeId)) {
                    $designation->employeeTypeId = (int) $regularTypeId;
                }
                // Catalog rows must not force a wing; clear only when not HQ-mapped.
                if (blank($designation->roleLevelCode)) {
                    $designation->orgWingId = null;
                    $designation->orgRegionalOfficeId = null;
                    $designation->orgSubOfficeId = null;
                    $designation->orgSectionId = null;
                    $designation->orgSubSection1Id = null;
                    $designation->orgSubSection2Id = null;
                }
                $designation->save();
                $updated++;

                continue;
            }

            HrmsDesignation::query()->create([
                'name' => $title,
                'payScaleGrade' => $payScaleGrade,
                'status' => 'active',
                'employeeTypeId' => $regularTypeId ? (int) $regularTypeId : null,
            ]);
            $created++;
        }

        $cleared = $this->clearCatalogOrganogramStamps();

        $this->command?->info(sprintf(
            'NAVTTC master designations: %d created, %d updated (%d rows in catalog)%s.',
            $created,
            $updated,
            count($rows),
            $cleared > 0 ? ", cleared organogram stamps on {$cleared} catalog row(s)" : '',
        ));
    }

    /**
     * Remove wing/section stamps left on shared catalog titles (no roleLevelCode).
     * Keeps placement on HQ-mapped designations that carry a role level.
     */
    private function clearCatalogOrganogramStamps(): int
    {
        if (! Schema::hasTable('hrms_designations')) {
            return 0;
        }

        $columns = [
            'orgWingId',
            'orgRegionalOfficeId',
            'orgSubOfficeId',
            'orgSectionId',
            'orgSubSection1Id',
            'orgSubSection2Id',
        ];
        $columns = array_values(array_filter(
            $columns,
            fn (string $col): bool => Schema::hasColumn('hrms_designations', $col),
        ));
        if ($columns === []) {
            return 0;
        }

        $query = DB::table('hrms_designations')
            ->where(function ($q): void {
                $q->whereNull('roleLevelCode')->orWhere('roleLevelCode', '');
            })
            ->where(function ($q) use ($columns): void {
                foreach ($columns as $column) {
                    $q->orWhereNotNull($column);
                }
            });

        $count = (clone $query)->count();
        if ($count === 0) {
            return 0;
        }

        $payload = [];
        foreach ($columns as $column) {
            $payload[$column] = null;
        }
        $query->update($payload);

        return $count;
    }
}
