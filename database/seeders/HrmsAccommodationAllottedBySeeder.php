<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsAccommodationAllottedBy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsAccommodationAllottedBySeeder extends Seeder
{
    /**
     * @var list<array{name: string, sortOrder: int, legacyCodes: list<string>}>
     */
    public const ROWS = [
        [
            'name' => 'Estate Office',
            'sortOrder' => 1,
            'legacyCodes' => ['estate_office'],
        ],
        [
            'name' => 'PTCL',
            'sortOrder' => 2,
            'legacyCodes' => ['ptcl'],
        ],
        [
            'name' => 'ETC',
            'sortOrder' => 3,
            'legacyCodes' => ['etc'],
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_accommodation_allotted_by')) {
            return;
        }

        foreach (self::ROWS as $row) {
            $model = HrmsAccommodationAllottedBy::query()
                ->where('name', $row['name'])
                ->orderBy('id')
                ->first();

            if ($model) {
                $model->forceFill([
                    'name' => $row['name'],
                    'sortOrder' => $row['sortOrder'],
                    'status' => 'active',
                ])->save();
            } else {
                $model = HrmsAccommodationAllottedBy::query()->create([
                    'name' => $row['name'],
                    'sortOrder' => $row['sortOrder'],
                    'status' => 'active',
                ]);
            }

            $this->remapHouseRequisitionCodes((string) $model->getKey(), $row['legacyCodes']);
        }
    }

    /**
     * @param  list<string>  $legacyCodes
     */
    private function remapHouseRequisitionCodes(string $id, array $legacyCodes): void
    {
        if ($legacyCodes === [] || ! Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employee_house_requisitions', 'accommodationAllottedBy')) {
            return;
        }

        DB::table('hrms_employee_house_requisitions')
            ->whereIn('accommodationAllottedBy', $legacyCodes)
            ->update(['accommodationAllottedBy' => $id]);
    }
}
