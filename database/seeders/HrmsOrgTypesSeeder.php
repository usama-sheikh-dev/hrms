<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsOrgType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class HrmsOrgTypesSeeder extends Seeder
{
    /**
     * Org types for Regular/Deputation designations at BPS-17 and above.
     *
     * @var list<string>
     */
    public const TYPES = [
        'Head',
        'Director General (Wing)',
        'Director',
        'Deputy Director',
        'Assistant Director',
    ];

    public function run(): void
    {
        if (! Schema::hasTable('hrms_org_types')) {
            $this->command?->warn('hrms_org_types table missing; run migrations first.');

            return;
        }

        foreach (self::TYPES as $index => $name) {
            HrmsOrgType::query()->updateOrCreate(
                ['name' => $name],
                [
                    'sortOrder' => $index + 1,
                    'status' => 'active',
                ],
            );
        }

        HrmsOrgType::query()
            ->whereNotIn('name', self::TYPES)
            ->update(['status' => 'inactive']);

        $count = HrmsOrgType::query()->where('status', 'active')->count();
        $this->command?->info("Org types seeded: {$count} active rows.");
    }
}
