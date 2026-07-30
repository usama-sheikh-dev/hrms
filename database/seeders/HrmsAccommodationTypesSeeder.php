<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsAccommodationType;
use Illuminate\Database\Seeder;

class HrmsAccommodationTypesSeeder extends Seeder
{
    /**
     * @var list<array{code: string, name: string, sortOrder: int}>
     */
    public const TYPES = [
        ['code' => 'government_owned', 'name' => 'Govt. owned', 'sortOrder' => 1],
        ['code' => 'hired', 'name' => 'Hired', 'sortOrder' => 2],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $type) {
            HrmsAccommodationType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'sortOrder' => $type['sortOrder'],
                    'status' => 'active',
                ],
            );
        }
    }
}
