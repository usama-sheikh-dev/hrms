<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsAccommodationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HrmsAccommodationTypesSeeder extends Seeder
{
    /**
     * @var list<array{name: string, sortOrder: int, legacyCodes?: list<string>}>
     */
    public const TYPES = [
        [
            'name' => 'Govt. owned',
            'sortOrder' => 1,
            'legacyCodes' => ['government_owned', 'ACC-0001'],
        ],
        [
            'name' => 'Hired',
            'sortOrder' => 2,
            'legacyCodes' => ['hired', 'ACC-0002'],
        ],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $type) {
            $legacyCodes = $type['legacyCodes'] ?? [];

            $row = HrmsAccommodationType::query()
                ->where('name', $type['name'])
                ->orderBy('id')
                ->first();

            if ($row) {
                $row->forceFill([
                    'name' => $type['name'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                ])->save();
            } else {
                $row = HrmsAccommodationType::query()->create([
                    'name' => $type['name'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                ]);
            }

            $this->remapHouseRequisitionCodes((string) $row->getKey(), $legacyCodes);
        }
    }

    /**
     * @param  list<string>  $legacyCodes
     */
    private function remapHouseRequisitionCodes(string $typeId, array $legacyCodes): void
    {
        if ($legacyCodes === [] || ! Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employee_house_requisitions', 'typeOfAccommodation')) {
            return;
        }

        DB::table('hrms_employee_house_requisitions')
            ->whereIn('typeOfAccommodation', $legacyCodes)
            ->update(['typeOfAccommodation' => $typeId]);
    }
}
