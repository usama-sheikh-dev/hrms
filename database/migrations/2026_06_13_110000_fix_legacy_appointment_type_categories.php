<?php

declare(strict_types=1);

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsAppointmentTypeCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        $canonicalSppsId = HrmsEmployeeType::query()->where('code', 'spps')->value('id');
        $legacySppsId = HrmsEmployeeType::query()->where('code', 'spps_1_year')->value('id');

        if ($legacySppsId) {
            if ($canonicalSppsId && Schema::hasTable('hrms_employees')) {
                HrmsEmployee::query()
                    ->where('employeeTypeId', $legacySppsId)
                    ->update(['employeeTypeId' => $canonicalSppsId]);
            }

            HrmsEmployeeType::query()->whereKey($legacySppsId)->delete();
        }

        foreach (HrmsEmployeeType::query()->get() as $type) {
            $name = trim((string) $type->name);
            $category = filled($type->category) ? (string) $type->category : null;

            foreach (array_keys(HrmsAppointmentTypeCatalog::categoryOptions()) as $categoryLabel) {
                $prefix = $categoryLabel.' — ';
                if (! str_starts_with($name, $prefix)) {
                    continue;
                }

                $name = trim(substr($name, strlen($prefix)));
                $category = $categoryLabel;
                break;
            }

            $name = trim((string) preg_replace('/ — (?:6 months|1 year|5 years)$/u', '', $name));

            $catalogCategory = HrmsAppointmentTypeCatalog::categoryForCode((string) $type->code);
            if ($catalogCategory !== __('Other')) {
                $category = $catalogCategory;
            }

            if ($category === null || $category === __('Other')) {
                $category = $catalogCategory !== __('Other') ? $catalogCategory : $category;
            }

            $updates = [];
            if ($name !== $type->name) {
                $updates['name'] = $name;
            }
            if ($category !== null && $category !== $type->category) {
                $updates['category'] = $category;
            }

            if ($updates !== []) {
                DB::table('hrms_employee_types')->where('id', $type->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Legacy rows are not restored.
    }
};
