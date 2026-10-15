<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsHiringType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsHiringTypesSeeder extends Seeder
{
    /**
     * @var list<array{name: string, sortOrder: int, legacyCodes: list<string>}>
     */
    public const ROWS = [
        [
            'name' => 'Self accommodation',
            'sortOrder' => 1,
            'legacyCodes' => ['self'],
        ],
        [
            'name' => 'Rented accommodation',
            'sortOrder' => 2,
            'legacyCodes' => ['rented'],
        ],
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_hiring_types')) {
            return;
        }

        foreach (self::ROWS as $row) {
            $model = HrmsHiringType::query()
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
                $model = HrmsHiringType::query()->create([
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

        if (! Schema::hasColumn('hrms_employee_house_requisitions', 'hiringType')) {
            return;
        }

        DB::table('hrms_employee_house_requisitions')
            ->whereIn('hiringType', $legacyCodes)
            ->update(['hiringType' => $id]);
    }
}
