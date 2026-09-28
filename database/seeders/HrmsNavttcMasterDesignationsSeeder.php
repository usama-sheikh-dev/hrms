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
 * Create-if-missing only: does not overwrite BPS or other fields on titles
 * already seeded by employment-path seeders (Regular/Deputation, PSDP, SPPS, etc.).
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
        $skipped = 0;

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

            $exists = HrmsDesignation::query()
                ->where('name', $title)
                ->exists();

            if ($exists) {
                $skipped++;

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
            'NAVTTC master designations: %d created, %d skipped (already exist), %d rows in catalog%s.',
            $created,
            $skipped,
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
