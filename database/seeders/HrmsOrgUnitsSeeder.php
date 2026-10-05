<?php

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgDepartment;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgType;
use App\Models\HrmsOrgUnit;
use App\Services\Hrms\HrmsOrganogramTierSync;
use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Seeds HQ organogram tiers for the designation + department Organization flow.
 *
 * Prerequisites (DatabaseSeeder order):
 * - HrmsOrgTypesSeeder
 * - HrmsOrgDepartmentsSeeder (ED / DG / Dir / DD / AD)
 * - HrmsRegularDeputationDesignationsSeeder (Regular designations with orgTypeId)
 *
 * Empty DB: full tree seed + unified org_units mirror rebuild.
 * Partial DB: upserts missing tier nodes only (does not wipe existing organogram).
 */
class HrmsOrgUnitsSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->prerequisitesReady()) {
            return;
        }

        $tree = require database_path('seeders/data/navttc_hq_org_tree.php');
        $sync = app(HrmsOrganogramTierSync::class);

        if (! HrmsOrgHead::query()->exists()) {
            $sync->seedTree($tree);
            $this->command?->info('Organogram: seeded HQ tree (Head → Wings → Directors → DD → AD).');

            return;
        }

        $created = $sync->seedMissingFromTree($tree);

        if ($created > 0 || ! HrmsOrgUnit::query()->exists()) {
            $sync->rebuildUnifiedOrgUnits();
        }

        $this->command?->info($created > 0
            ? "Organogram: added {$created} missing tier node(s)."
            : 'Organogram: all seed nodes already present.');
    }

    private function prerequisitesReady(): bool
    {
        if (! Schema::hasTable('hrms_org_departements') || ! Schema::hasTable('hrms_org_types')) {
            $this->command?->warn('Organogram: department/org-type tables missing — run migrations first.');

            return false;
        }

        $requiredDepartments = HrmsOrgDepartmentsSeeder::DEPARTMENTS;
        $present = HrmsOrgDepartment::query()->whereIn('name', $requiredDepartments)->pluck('name')->all();
        $missingDepartments = array_values(array_diff($requiredDepartments, $present));
        if ($missingDepartments !== []) {
            $this->command?->warn(
                'Organogram: missing departments ('.implode(', ', $missingDepartments)
                .'). Run HrmsOrgDepartmentsSeeder first.'
            );

            return false;
        }

        $regularTypeId = HrmsEmployeeTypeCatalog::regularTypeId();
        if (! $regularTypeId) {
            $this->command?->warn('Organogram: Regular employee type missing — run HrmsEmployeeTypesSeeder first.');

            return false;
        }

        $requiredOrgTypes = [
            HrmsOrgType::NAME_HEAD,
            HrmsOrgType::NAME_DIRECTOR_GENERAL_WING,
            HrmsOrgType::NAME_DIRECTOR,
            HrmsOrgType::NAME_DEPUTY_DIRECTOR,
            HrmsOrgType::NAME_ASSISTANT_DIRECTOR,
        ];

        foreach ($requiredOrgTypes as $orgTypeName) {
            $orgTypeId = HrmsOrgType::query()->where('name', $orgTypeName)->value('id');
            if (! $orgTypeId) {
                $this->command?->warn(
                    "Organogram: org type \"{$orgTypeName}\" missing — run HrmsOrgTypesSeeder first."
                );

                return false;
            }

            $hasDesignation = HrmsDesignation::query()
                ->active()
                ->where('orgTypeId', $orgTypeId)
                ->where('employeeTypeId', $regularTypeId)
                ->exists();

            if (! $hasDesignation) {
                $this->command?->warn(
                    "Organogram: no Regular designation for org type \"{$orgTypeName}\" — run HrmsRegularDeputationDesignationsSeeder first."
                );

                return false;
            }
        }

        return true;
    }
}
