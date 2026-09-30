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
     * Display codes match create UI: ACC-#### via HrmsCodeGenerator.
     *
     * @var list<array{code: string, name: string, sortOrder: int, legacyCodes?: list<string>}>
     */
    public const TYPES = [
        [
            'code' => 'ACC-0001',
            'name' => 'Govt. owned',
            'sortOrder' => 1,
            'legacyCodes' => ['government_owned'],
        ],
        [
            'code' => 'ACC-0002',
            'name' => 'Hired',
            'sortOrder' => 2,
            'legacyCodes' => ['hired'],
        ],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $type) {
            $legacyCodes = $type['legacyCodes'] ?? [];

            $row = HrmsAccommodationType::query()
                ->where(function ($q) use ($type, $legacyCodes): void {
                    $q->where('code', $type['code'])
                        ->orWhere('name', $type['name']);

                    if ($legacyCodes !== []) {
                        $q->orWhereIn('code', $legacyCodes);
                    }
                })
                ->orderBy('id')
                ->first();

            if ($row) {
                $row->forceFill([
                    'code' => $type['code'],
                    'name' => $type['name'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                ])->save();
            } else {
                HrmsAccommodationType::query()->create([
                    'code' => $type['code'],
                    'name' => $type['name'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                ]);
            }

            $this->remapHouseRequisitionCodes($type['code'], $legacyCodes);
        }
    }

    /**
     * @param  list<string>  $legacyCodes
     */
    private function remapHouseRequisitionCodes(string $newCode, array $legacyCodes): void
    {
        if ($legacyCodes === [] || ! Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employee_house_requisitions', 'typeOfAccommodation')) {
            return;
        }

        DB::table('hrms_employee_house_requisitions')
            ->whereIn('typeOfAccommodation', $legacyCodes)
            ->update(['typeOfAccommodation' => $newCode]);
    }
}
