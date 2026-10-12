<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsRelationship;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsRelationshipsSeeder extends Seeder
{
    /**
     * Family Tree Relationship dropdown catalog (`hrms_relationship`).
     *
     * @var list<string>
     */
    public const RELATIONSHIPS = [
        'Spouse',
        'Father',
        'Mother',
        'Son',
        'Daughter',
        'Brother',
        'Sister',
        'Other',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_relationship')) {
            return;
        }

        foreach (self::RELATIONSHIPS as $index => $name) {
            $existing = HrmsRelationship::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->first();

            if ($existing) {
                $existing->forceFill([
                    'name' => $name,
                    'sortOrder' => $index + 1,
                    'isActive' => true,
                ])->save();

                continue;
            }

            HrmsRelationship::query()->create([
                'name' => $name,
                'sortOrder' => $index + 1,
                'isActive' => true,
            ]);
        }
    }
}
